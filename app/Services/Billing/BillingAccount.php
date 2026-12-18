<?php

namespace App\Services\Billing;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * One account = one owner and every business they own. The Monthly Bundle sells one subscription per account,
 * shares one wallet across it, and counts limits across all its businesses and branches.
 *
 * The subscription and the wallet live on the account's main business: the business that holds the current
 * subscription, or the owner's first business when there is none.
 */
final class BillingAccount
{
    public const LIVE = ['active', 'trialing', 'trial'];

    /** @param array<int, int> $businessIds */
    private function __construct(
        public readonly int $ownerId,
        public readonly array $businessIds,
        public readonly int $mainBusinessId,
        public readonly ?object $subscription,
        public readonly ?string $planCode,
    ) {}

    public static function forBusiness(int $businessId): self
    {
        $owner = (int) DB::table('businesses')->where('id', $businessId)->value('owner_user_id');
        $ids = $owner ? DB::table('businesses')->where('owner_user_id', $owner)->whereNull('deleted_at')->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all() : [];
        if (! in_array($businessId, $ids, true)) {
            $ids[] = $businessId;
            sort($ids);
        }
        $subscriptions = DB::table('subscriptions')->whereIn('business_id', $ids)->orderByDesc('id')->get();
        $current = $subscriptions->first(fn ($s) => self::isLive($s)) ?? $subscriptions->first();
        $plan = $current ? DB::table('plans')->where('id', $current->plan_id)->value('code') : null;

        return new self($owner, $ids, (int) ($current->business_id ?? $ids[0]), $current, $plan);
    }

    public static function isLive(?object $subscription): bool
    {
        return $subscription !== null && in_array($subscription->status, self::LIVE, true)
            && ($subscription->current_period_end === null || Carbon::parse($subscription->current_period_end)->isFuture());
    }

    public static function billingAddress(int $businessId): ?object
    {
        return DB::table('business_addresses as address')->join('countries', 'countries.id', '=', 'address.country_id')
            ->leftJoin('states', 'states.id', '=', 'address.state_id')
            ->where('address.business_id', $businessId)
            ->orderByRaw("CASE WHEN address.address_type = 'billing' THEN 0 ELSE 1 END")
            ->orderByDesc('address.is_primary')->orderBy('address.id')
            ->first(['address.*', 'countries.iso2', 'countries.name as country', 'states.name as state']);
    }

    public function live(): bool
    {
        return self::isLive($this->subscription);
    }

    public function onTrial(): bool
    {
        return $this->live() && $this->planCode === 'trial';
    }

    /** The package whose limits apply. The trial and an account without a live plan use Launch limits. */
    public function packageCode(): string
    {
        return $this->live() && MonthlyBundle::has($this->planCode) ? $this->planCode : 'launch';
    }

    public function packageName(): string
    {
        if ($this->onTrial()) {
            return 'Free trial';
        }

        return $this->live() && MonthlyBundle::has($this->planCode) ? MonthlyBundle::name($this->planCode) : 'No active package';
    }

    /** The currency recorded for the current billing cycle. */
    public function currency(): string
    {
        $currency = strtoupper((string) ($this->subscription->currency ?? ''));

        return $this->live() && in_array($currency, MonthlyBundle::CURRENCIES, true) ? $currency : 'INR';
    }

    /** Key of the current billing cycle, or null when no package is live. Included credits belong to one cycle. */
    public function cycleKey(): ?string
    {
        return $this->live() ? 's'.$this->subscription->id.':'.Carbon::parse($this->subscription->current_period_start ?? $this->subscription->starts_at ?? $this->subscription->created_at)->format('YmdHis') : null;
    }

    /** @return array<string, mixed> Terms agreed for an Empire account: fee, currency, credits, limits, team access, support. */
    public function quote(): array
    {
        $meta = json_decode((string) ($this->subscription->metadata ?? ''), true) ?: [];

        return (array) ($meta['quote'] ?? []);
    }

    /** @return array<string, int> Extra users, WhatsApp numbers and branches bought for this cycle. */
    public function addOns(): array
    {
        // Add-ons belong to a live cycle; an ended cycle has none.
        $saved = $this->live() ? (json_decode((string) ($this->subscription->add_ons ?? ''), true) ?: []) : [];

        return array_map(fn ($resource) => max(0, (int) ($saved[$resource] ?? 0)), array_combine(array_keys(MonthlyBundle::addOns()), array_keys(MonthlyBundle::addOns())));
    }

    /** Credits included in this cycle, in wallet units. */
    public function allowanceUnits(): int
    {
        if (! $this->live()) {
            return 0;
        }
        if ($this->planCode === 'trial') {
            return MonthlyBundle::trialUnits();
        }
        if ($this->planCode === 'empire') {
            return MonthlyBundle::creditsToUnits((string) ($this->quote()['included_credits'] ?? '0'));
        }

        return MonthlyBundle::has($this->planCode) ? MonthlyBundle::includedUnits($this->planCode) : 0;
    }

    /** The limit for a resource: the package limit plus add-ons. Null means no limit was agreed. */
    public function limit(string $resource): ?int
    {
        if ($this->live() && $this->planCode === 'empire') {
            $agreed = $this->quote()['limits'][$resource] ?? null;

            return $agreed === null ? null : (int) $agreed;
        }
        $base = (int) MonthlyBundle::limit($this->packageCode(), $resource);

        return $base + ($this->addOns()[$resource] ?? 0);
    }

    public function teamAccess(): string
    {
        if ($this->live() && $this->planCode === 'empire') {
            return (string) ($this->quote()['team_access'] ?? 'owner_overview');
        }

        return (string) MonthlyBundle::package($this->packageCode())['team_access'];
    }

    public function support(): string
    {
        if ($this->live() && $this->planCode === 'empire') {
            return (string) ($this->quote()['support'] ?? 'priority');
        }

        return (string) MonthlyBundle::package($this->packageCode())['support'];
    }
}
