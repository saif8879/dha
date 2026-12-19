<?php

namespace App\Services\Billing;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The plans table mirrors config/monthly-bundle.json (Launch, Grow, Scale, Empire and the free trial).
 * Prices, credits and limits are changed in that file only; syncFromBundle() writes them to the plans table,
 * so the website, the business panel, invoices and the app all show the same numbers.
 */
final class PlanCatalogService
{
    /** Feature rows shown for every package: [name, unit or null]. Limits come from the bundle. */
    public const FEATURES = [
        'included_credits' => ['Included AI credits', 'AI credits / month'],
        'users' => ['Team users (owner included)', 'team users'],
        'whatsapp_numbers' => ['WhatsApp numbers', 'WhatsApp numbers'],
        'businesses' => ['Businesses', 'businesses'],
        'branches' => ['Branches', 'branches'],
        'customer_records' => ['Customer records', 'customer records'],
        'team_access' => ['Team access', null],
        'support' => ['Support', null],
        'crm' => ['CRM', null],
        'whatsapp_lead_capture' => ['WhatsApp lead capture', null],
        'assignments' => ['Assignments', null],
        'followups' => ['Follow-ups', null],
        'employee_roles' => ['Employee access by role', null],
        'human_handover' => ['Human handover', null],
        'ai_training' => ['AI training', null],
    ];

    public const TRIAL = 'trial';

    /**
     * Writes the bundle into the plans table. Old feature rows are replaced, because the bundle is the price list now.
     * The trial uses Launch limits and its own one-time credits.
     */
    public function syncFromBundle(bool $replaceFeatures = true): void
    {
        $now = now();
        $rows = [[
            'code' => self::TRIAL, 'name' => 'Free trial', 'description' => MonthlyBundle::trialDays().'-day free trial with '.MonthlyBundle::credits(MonthlyBundle::trialUnits()).' credits, once.',
            'price_minor' => 0, 'price_usd_minor' => 0, 'trial_days' => MonthlyBundle::trialDays(), 'is_featured' => false, 'sort_order' => 1,
        ]];
        foreach (MonthlyBundle::packages() as $index => $package) {
            $rows[] = [
                'code' => $package['code'], 'name' => $package['name'], 'description' => '“'.$package['tagline'].'”',
                'price_minor' => $package['price_minor']['INR'] ?? 0, 'price_usd_minor' => $package['price_minor']['USD'] ?? null,
                'trial_days' => 0, 'is_featured' => (bool) ($package['featured'] ?? false), 'sort_order' => $index + 2,
            ];
        }
        foreach ($rows as $row) {
            $values = $row + ['billing_interval' => 'month', 'currency' => 'INR', 'is_active' => '1', 'updated_at' => $now];
            $values['is_featured'] = $values['is_featured'] ? '1' : '0';
            $values['sort_order'] = (string) $values['sort_order'];
            if (DB::table('plans')->where('code', $row['code'])->exists()) {
                DB::table('plans')->where('code', $row['code'])->update($values);
            } else {
                DB::table('plans')->insert($values + ['public_id' => (string) Str::ulid(), 'created_at' => $now]);
            }
        }
        $this->syncFeatures($replaceFeatures);
    }

    /** Kept for old callers (seeders, migrations): fills only plans that have no features yet. */
    public function seedMissingFeatures(): void
    {
        $this->syncFeatures(false);
    }

    /** Active plans with the features they include, ready to show. Empire is listed but never sold online. */
    public function plans(bool $paidOnly = false): Collection
    {
        $plans = DB::table('plans')->where('is_active', true)->when($paidOnly, fn ($q) => $q->where('code', '!=', self::TRIAL))->get()
            ->sortBy(fn ($plan) => (int) $plan->sort_order)->values();
        $features = DB::table('plan_features')->join('features', 'features.id', '=', 'plan_features.feature_id')->whereIn('plan_features.plan_id', $plans->pluck('id'))
            ->orderBy('plan_features.id')->get(['plan_features.plan_id', 'features.code', 'features.name', 'features.unit', 'plan_features.is_enabled', 'plan_features.limit_value', 'plan_features.config'])->groupBy('plan_id');

        return $plans->each(function ($plan) use ($features): void {
            $plan->features = $features->get($plan->id, collect())->filter(fn ($f) => filter_var($f->is_enabled, FILTER_VALIDATE_BOOLEAN))
                ->each(fn ($f) => $f->label = $this->label($f))->values();
            $plan->package = MonthlyBundle::has($plan->code) ? MonthlyBundle::package($plan->code) : null;
            $plan->self_checkout = (bool) ($plan->package['self_checkout'] ?? false);
            $plan->custom_quote = (bool) ($plan->package['custom_quote'] ?? false);
        });
    }

    /** @return array<string, mixed> Everything the public pricing page shows, in both currencies. */
    public function forWebsite(string $currency): array
    {
        $both = fn (callable $price) => array_combine(MonthlyBundle::CURRENCIES, array_map(fn ($cur) => MonthlyBundle::money($price($cur), $cur), MonthlyBundle::CURRENCIES));
        $replies = intdiv(MonthlyBundle::trialUnits(), MonthlyBundle::rateUnits('ai_reply'));

        return [
            'version' => MonthlyBundle::version(),
            'currency' => $currency,
            'packages' => array_map(fn (array $p) => [
                'code' => $p['code'], 'name' => $p['name'], 'name_hi' => $p['name_hi'], 'tagline' => $p['tagline'],
                'featured' => (bool) ($p['featured'] ?? false), 'custom_quote' => (bool) ($p['custom_quote'] ?? false), 'self_checkout' => (bool) $p['self_checkout'],
                'price' => $p['price_minor'] === null ? null : $both(fn ($cur) => MonthlyBundle::price($p['code'], $cur)),
                'price_with_gst' => $p['price_minor'] === null ? null : MonthlyBundle::money(PackageGst::withGst(MonthlyBundle::price($p['code'], 'INR')), 'INR'),
                'credits' => $p['included_credits'] === null ? null : MonthlyBundle::count(intdiv(MonthlyBundle::includedUnits($p['code']), 100)),
                'limits' => $p['limits'] === null ? null : array_map(fn ($v) => MonthlyBundle::count((int) $v), $p['limits']),
                'team_access' => MonthlyBundle::label('team_access', $p['team_access']), 'support' => MonthlyBundle::label('support', $p['support']),
                'image' => '/assets/pricing/'.$p['code'].'.webp',
            ], MonthlyBundle::packages()),
            'add_ons' => array_values(array_map(fn (string $code, array $a) => ['code' => $code, 'name' => $a['name'], 'price' => $both(fn ($cur) => MonthlyBundle::addOnPrice($code, $cur))], array_keys(MonthlyBundle::addOns()), MonthlyBundle::addOns())),
            'add_on_example' => MonthlyBundle::money(MonthlyBundle::growExampleAddOns($currency), $currency),
            'rates' => array_values(array_map(fn (string $code, array $r) => [
                'code' => $code, 'name' => $r['name'], 'credits' => MonthlyBundle::credits(MonthlyBundle::rateUnits($code)),
                'price' => ['INR' => $this->exact(MonthlyBundle::rateUnits($code), 'INR'), 'USD' => $this->exact(MonthlyBundle::rateUnits($code), 'USD')],
            ], array_keys(MonthlyBundle::usageRates()), MonthlyBundle::usageRates())),
            'trial' => ['days' => MonthlyBundle::trialDays(), 'credits' => MonthlyBundle::credits(MonthlyBundle::trialUnits()), 'replies' => $replies, 'setup' => ['INR' => '₹0', 'USD' => '$0']],
            'included' => MonthlyBundle::includedEverywhere(),
            // Videos, prompts, captions, LinkedIn posts and brand ambassadors, priced where the app charges them.
            'more_rates' => app(CreditPriceList::class)->rows(),
            // How rupees and dollars turn into package prices and credits, so the page explains both from one place.
            'currency_rule' => [
                'credits_per' => ['INR' => MonthlyBundle::count(MonthlyBundle::unitsPerMinor('INR')), 'USD' => MonthlyBundle::count(MonthlyBundle::unitsPerMinor('USD'))],
                'credit_price' => ['INR' => CreditPriceList::price(MonthlyBundle::UNITS_PER_CREDIT, 'INR'), 'USD' => CreditPriceList::price(MonthlyBundle::UNITS_PER_CREDIT, 'USD')],
                'markup_percent' => (int) MonthlyBundle::data()['usd_rule']['markup_percent'],
                'gst_percent' => PackageGst::RATE_PERCENT,
            ],
        ];
    }

    /** The money value of wallet units, to the smallest digit: 25 units = ₹0.25 = $0.003125. */
    private function exact(int $units, string $currency): string
    {
        $value = rtrim(number_format($units / (MonthlyBundle::unitsPerMinor($currency) * 100), 6, '.', ''), '0');
        [$whole, $fraction] = explode('.', $value) + [1 => ''];

        return MonthlyBundle::symbol($currency).$whole.'.'.str_pad($fraction, 2, '0');
    }

    public function price(object $plan, string $currency = 'INR'): string
    {
        if (MonthlyBundle::has($plan->code) && MonthlyBundle::isCustomQuote($plan->code)) {
            return 'Custom quote';
        }
        if (MonthlyBundle::has($plan->code)) {
            return MonthlyBundle::money(MonthlyBundle::price($plan->code, $currency), $currency);
        }

        return MonthlyBundle::money((int) $plan->price_minor, strtoupper($plan->currency ?: 'INR') === 'USD' ? 'USD' : 'INR');
    }

    private function syncFeatures(bool $replace): void
    {
        foreach (self::FEATURES as $code => [$name, $unit]) {
            $values = ['name' => $name, 'feature_type' => $unit ? 'limit' : 'boolean', 'unit' => $unit, 'updated_at' => now()];
            if (DB::table('features')->where('code', $code)->exists()) {
                DB::table('features')->where('code', $code)->update($values);
            } else {
                DB::table('features')->insert($values + ['code' => $code, 'description' => null, 'created_at' => now()]);
            }
        }
        $featureIds = DB::table('features')->pluck('id', 'code');
        foreach (DB::table('plans')->get(['id', 'code']) as $plan) {
            $package = MonthlyBundle::has($plan->code) ? MonthlyBundle::package($plan->code) : ($plan->code === self::TRIAL ? MonthlyBundle::package('launch') : null);
            if (! $package) {
                continue;
            }
            if (DB::table('plan_features')->where('plan_id', $plan->id)->exists()) {
                if (! $replace) {
                    continue;
                }
                DB::table('plan_features')->where('plan_id', $plan->id)->delete();
            }
            foreach (self::FEATURES as $code => [, $unit]) {
                [$limit, $label] = $this->featureValue($plan->code, $package, $code);
                DB::table('plan_features')->insert(['plan_id' => $plan->id, 'feature_id' => $featureIds[$code], 'is_enabled' => '1', 'limit_value' => $limit,
                    'config' => $label === null ? null : json_encode(['label' => $label])]);
            }
        }
    }

    /** @return array{0: int|null, 1: string|null} */
    private function featureValue(string $planCode, array $package, string $feature): array
    {
        $custom = (bool) ($package['custom_quote'] ?? false);

        return match (true) {
            $feature === 'included_credits' && $planCode === self::TRIAL => [null, MonthlyBundle::credits(MonthlyBundle::trialUnits()).' credits, once'],
            $feature === 'included_credits' => $custom ? [null, 'As agreed'] : [intdiv(MonthlyBundle::includedUnits($package['code']), 100), null],
            in_array($feature, MonthlyBundle::RESOURCES, true) => $custom ? [null, 'As agreed'] : [(int) $package['limits'][$feature], null],
            $feature === 'team_access', $feature === 'support' => [null, MonthlyBundle::label($feature, $package[$feature])],
            default => [null, null],
        };
    }

    private function label(object $feature): string
    {
        $config = is_string($feature->config) ? json_decode($feature->config, true) : (array) ($feature->config ?? []);
        if (! empty($config['label'])) {
            return filled($feature->unit) && $config['label'] === 'As agreed' ? $feature->name.': as agreed'
                : (filled($feature->unit) ? $config['label'] : $feature->name.': '.$config['label']);
        }
        if ($feature->limit_value === null) {
            return $feature->name;
        }
        $limit = (int) $feature->limit_value;
        $unit = $feature->unit ?: $feature->name;

        return MonthlyBundle::count($limit).' '.($limit === 1 ? Str::singular($unit) : $unit);
    }
}
