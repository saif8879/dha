<?php

namespace App\Services\Billing;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Billing cycles of the Monthly Bundle. A renewal paid before the cycle ends is queued and starts when the cycle
 * ends, so no paid day is lost. A cycle that ends without a renewal is closed as expired.
 */
final class BillingCycles
{
    /** Starts the queued next cycle of this account when its current cycle is over. Safe to call often. */
    public function rollIfDue(int $businessId): void
    {
        $account = BillingAccount::forBusiness($businessId);
        if ($account->subscription && $this->due($account->subscription)) {
            DB::transaction(fn () => $this->roll((int) $account->subscription->id));
        }
    }

    /** For the hourly job: rolls queued renewals and closes cycles that ended without one. */
    public function closeEndedCycles(): int
    {
        $count = 0;
        DB::table('subscriptions')->whereIn('status', BillingAccount::LIVE)->whereNotNull('current_period_end')->where('current_period_end', '<=', now())
            ->orderBy('id')->pluck('id')->each(function ($id) use (&$count): void {
                $count += DB::transaction(fn () => $this->roll((int) $id, expire: true)) ? 1 : 0;
                rescue(fn () => app(BundleWallet::class)->refresh((int) DB::table('subscriptions')->where('id', $id)->value('business_id')));
            });

        return $count;
    }

    /**
     * Saves a paid renewal or downgrade that starts when the current cycle ends. A second payment never replaces a
     * cycle already paid for: it waits in line after it.
     */
    public function queue(object $subscription, int $planId, string $currency, array $addOns, int $userId, string $order): void
    {
        $meta = json_decode((string) $subscription->metadata, true) ?: [];
        $cycle = ['plan_id' => $planId, 'currency' => $currency, 'add_ons' => $addOns, 'order' => $order, 'paid_by' => $userId, 'queued_at' => now()->toIso8601String()];
        if (isset($meta['next_cycle'])) {
            $meta['later_cycles'][] = $cycle;
        } else {
            $meta['next_cycle'] = $cycle;
        }
        unset($meta['add_ons_next']); // The add-ons were chosen again with this payment.
        DB::table('subscriptions')->where('id', $subscription->id)->update(['metadata' => json_encode($meta), 'updated_at' => now()]);
    }

    private function due(object $subscription): bool
    {
        return in_array($subscription->status, BillingAccount::LIVE, true) && $subscription->current_period_end !== null
            && Carbon::parse($subscription->current_period_end)->lte(now());
    }

    private function roll(int $subscriptionId, bool $expire = false): bool
    {
        $subscription = DB::table('subscriptions')->where('id', $subscriptionId)->lockForUpdate()->first();
        if (! $subscription || ! $this->due($subscription)) {
            return false;
        }
        $meta = json_decode((string) $subscription->metadata, true) ?: [];
        $next = $meta['next_cycle'] ?? null;
        if ($next) {
            unset($meta['next_cycle']);
            if (! empty($meta['later_cycles'])) {
                $meta['next_cycle'] = array_shift($meta['later_cycles']);
            }
            if (empty($meta['later_cycles'])) {
                unset($meta['later_cycles']);
            }
            $start = Carbon::parse($subscription->current_period_end);
            DB::table('subscription_changes')->insert(['subscription_id' => $subscription->id, 'old_plan_id' => $subscription->plan_id, 'new_plan_id' => $next['plan_id'],
                'change_type' => 'renewal', 'effective_at' => $start, 'proration_amount_minor' => 0, 'requested_by' => (int) ($next['paid_by'] ?? 0),
                'metadata' => json_encode(['order' => $next['order'] ?? null]), 'created_at' => now(), 'updated_at' => now()]);
            DB::table('subscriptions')->where('id', $subscription->id)->update([
                'plan_id' => $next['plan_id'], 'currency' => $next['currency'], 'add_ons' => json_encode($next['add_ons'] ?? []), 'status' => 'active',
                'current_period_start' => $start, 'current_period_end' => $start->copy()->addMonth(), 'metadata' => $meta ? json_encode($meta) : null, 'updated_at' => now(),
            ]);

            return true;
        }
        if ($expire) {
            DB::table('subscriptions')->where('id', $subscription->id)->update(['status' => 'expired', 'ends_at' => $subscription->current_period_end, 'updated_at' => now()]);

            return true;
        }

        return false;
    }
}
