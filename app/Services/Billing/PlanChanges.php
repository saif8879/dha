<?php

namespace App\Services\Billing;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * What the Refund and Cancellation Policy (sections 1 and 2) promises about a package:
 * - Cancel any time. The package stays until the end of the paid period, and it does not renew after that.
 * - Upgrade: starts at once, and the unused value of the current month is taken off the new price.
 * - Downgrade: starts on the next billing date. The current package stays until then.
 * - Add-ons can be removed any time. The removal applies from the next billing date.
 * Plans are paid month by month (no automatic debit), so "does not renew" means no renewal is taken or queued.
 */
final class PlanChanges
{
    public const NEW = 'new';

    public const RENEW = 'renew';

    public const UPGRADE = 'upgrade';

    public const DOWNGRADE = 'downgrade';

    /** A live Launch, Grow or Scale cycle that was paid for. The trial and Empire (by agreement) are not. */
    public function paidCycle(BillingAccount $account): bool
    {
        return $account->live() && ! $account->onTrial() && in_array((string) $account->planCode, MonthlyBundle::checkoutCodes(), true);
    }

    /** What paying for this package would do now. */
    public function kind(BillingAccount $account, string $code): string
    {
        if (! $this->paidCycle($account)) {
            return self::NEW;
        }
        if ($account->planCode === $code) {
            return self::RENEW;
        }

        return MonthlyBundle::price($code, 'INR') > MonthlyBundle::price((string) $account->planCode, 'INR') ? self::UPGRADE : self::DOWNGRADE;
    }

    /**
     * The unused part of the current cycle: the package and its add-ons at the published price in this currency,
     * for the time left. Rounded down to a paisa or cent.
     */
    public function unusedValue(BillingAccount $account, string $currency, ?Carbon $at = null): int
    {
        if (! $this->paidCycle($account) || ! $account->subscription->current_period_start) {
            return 0;
        }
        $start = Carbon::parse($account->subscription->current_period_start)->getTimestamp();
        $end = Carbon::parse($account->subscription->current_period_end)->getTimestamp();
        $left = max(0, $end - ($at ?? now())->getTimestamp());
        $value = MonthlyBundle::price((string) $account->planCode, $currency);
        foreach ($account->addOns() as $resource => $quantity) {
            $value += $quantity * MonthlyBundle::addOnPrice($resource, $currency);
        }

        return intdiv($value * min($left, max(1, $end - $start)), max(1, $end - $start));
    }

    /** The paid cycle that starts when this one ends, if any. */
    public function queuedCycle(BillingAccount $account): ?array
    {
        return $this->meta($account->subscription)['next_cycle'] ?? null;
    }

    /** The day the package ends if it is not renewed: the end of the last paid cycle. */
    public function lastPaidDay(BillingAccount $account): ?Carbon
    {
        if (! $account->live() || ! $account->subscription->current_period_end) {
            return null;
        }
        $end = Carbon::parse($account->subscription->current_period_end);

        return $this->queuedCycle($account) ? $end->copy()->addMonth() : $end;
    }

    public static function cancelled(?object $subscription): bool
    {
        return $subscription !== null && $subscription->cancelled_at !== null;
    }

    /** Stops the package after the paid period. Nothing already paid is taken away. */
    public function cancel(BillingAccount $account, int $userId, ?string $reason = null): object
    {
        $this->assertCancellable($account);

        return DB::transaction(function () use ($account, $userId, $reason): object {
            $subscription = DB::table('subscriptions')->where('id', $account->subscription->id)->lockForUpdate()->first();
            if (! self::cancelled($subscription)) {
                $ends = $this->lastPaidDay($account);
                DB::table('subscriptions')->where('id', $subscription->id)->update(['cancelled_at' => now(), 'ends_at' => $ends, 'auto_renew' => false, 'updated_at' => now()]);
                $this->record($subscription, $userId, 'cancelled', ['ends_at' => $ends?->toIso8601String(), 'reason' => $reason ? mb_substr($reason, 0, 500) : null]);
            }

            return DB::table('subscriptions')->where('id', $subscription->id)->first();
        });
    }

    /** Undoes a cancellation before the package ends. */
    public function resume(BillingAccount $account, int $userId): object
    {
        $this->assertCancellable($account);

        return DB::transaction(function () use ($account, $userId): object {
            $subscription = DB::table('subscriptions')->where('id', $account->subscription->id)->lockForUpdate()->first();
            if (self::cancelled($subscription)) {
                DB::table('subscriptions')->where('id', $subscription->id)->update(['cancelled_at' => null, 'ends_at' => null, 'updated_at' => now()]);
                $this->record($subscription, $userId, 'resumed');
            }

            return DB::table('subscriptions')->where('id', $subscription->id)->first();
        });
    }

    /**
     * Lowers add-ons from the next billing date. This cycle keeps what was paid for. The renewal offers the lower
     * numbers, and the limits drop when the next cycle starts.
     *
     * @param array<string, int> $keep
     */
    public function scheduleAddOnRemoval(BillingAccount $account, array $keep, int $userId): array
    {
        if (! $this->paidCycle($account)) {
            throw ValidationException::withMessages(['add_ons' => 'There are no paid add-ons to remove.']);
        }
        $held = $account->addOns();
        $next = [];
        foreach ($held as $resource => $quantity) {
            $next[$resource] = max(0, min($quantity, (int) ($keep[$resource] ?? $quantity)));
        }

        return DB::transaction(function () use ($account, $held, $next, $userId): array {
            $subscription = DB::table('subscriptions')->where('id', $account->subscription->id)->lockForUpdate()->first();
            $meta = $this->meta($subscription);
            if ($next === $held) {
                unset($meta['add_ons_next']);
            } else {
                $meta['add_ons_next'] = $next;
            }
            DB::table('subscriptions')->where('id', $subscription->id)->update(['metadata' => json_encode($meta ?: null), 'updated_at' => now()]);
            $this->record($subscription, $userId, 'add_ons_scheduled', ['from_next_billing_date' => $next]);

            return $next;
        });
    }

    /** The add-on numbers the next renewal offers: the scheduled lower numbers, or what is held now. */
    public function addOnsForRenewal(BillingAccount $account): array
    {
        $held = $account->addOns();

        return array_merge($held, array_intersect_key((array) ($this->meta($account->subscription)['add_ons_next'] ?? []), $held));
    }

    private function assertCancellable(BillingAccount $account): void
    {
        if (! $account->live() || ! $account->subscription) {
            throw ValidationException::withMessages(['subscription' => 'There is no active package to change.']);
        }
        if ($account->planCode === 'empire') {
            throw ValidationException::withMessages(['subscription' => 'Empire cancellation follows the agreement signed with you. Please write to us.']);
        }
    }

    private function record(object $subscription, int $userId, string $type, array $details = []): void
    {
        DB::table('subscription_changes')->insert(['subscription_id' => $subscription->id, 'old_plan_id' => $subscription->plan_id, 'new_plan_id' => $subscription->plan_id,
            'change_type' => $type, 'effective_at' => now(), 'proration_amount_minor' => 0, 'requested_by' => $userId,
            'metadata' => $details ? json_encode($details) : null, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function meta(?object $subscription): array
    {
        return json_decode((string) ($subscription->metadata ?? ''), true) ?: [];
    }
}
