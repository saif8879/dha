<?php

namespace App\Services\Billing;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The plans table is the only price list. The website, the business panel and the app all read it,
 * so a price or a feature changed in Super Admin > Plans changes everywhere at once.
 */
final class PlanCatalogService
{
    /** Default features for each plan code: true = included, a number = limit, null = included without a fixed limit. */
    public const FEATURES = [
        'workspaces' => ['Workspaces', 'workspaces', ['trial' => 1, 'starter' => 1, 'growth' => 1, 'business' => null]],
        'ai_replies' => ['AI replies per month', 'AI replies / month', ['trial' => 1000, 'starter' => 1000, 'growth' => 10000, 'business' => null]],
        'team_workflows' => ['Team workflows', 'team workflows', ['growth' => 5, 'business' => null]],
        'whatsapp_setup' => ['WhatsApp setup guidance', null, ['trial' => true, 'starter' => true, 'growth' => true, 'business' => true]],
        'document_knowledge' => ['PDF and DOC knowledge upload', null, ['trial' => true, 'starter' => true, 'growth' => true, 'business' => true]],
        'lead_capture' => ['Lead capture', null, ['trial' => true, 'starter' => true, 'growth' => true, 'business' => true]],
        'whatsapp_campaigns' => ['WhatsApp automation and campaigns', null, ['growth' => true, 'business' => true]],
        'spreadsheet_knowledge' => ['Excel and CSV knowledge', null, ['growth' => true, 'business' => true]],
        'hot_lead_alerts' => ['Hot lead notifications', null, ['growth' => true, 'business' => true]],
        'human_handover' => ['Human handover rules', null, ['growth' => true, 'business' => true]],
        'multi_business' => ['Multi-business admin panel', null, ['business' => true]],
        'advanced_permissions' => ['Advanced permissions', null, ['business' => true]],
        'dedicated_onboarding' => ['Dedicated onboarding', null, ['business' => true]],
        'priority_support' => ['Priority support', null, ['business' => true]],
    ];

    /** Fills features for plans that have none. A plan that was already set up by the platform team is not touched. */
    public function seedMissingFeatures(): void
    {
        foreach (self::FEATURES as $code => [$name, $unit]) {
            if (! DB::table('features')->where('code', $code)->exists()) {
                DB::table('features')->insert(['code' => $code, 'name' => $name, 'feature_type' => $unit ? 'limit' : 'boolean', 'unit' => $unit, 'description' => null, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        $featureIds = DB::table('features')->pluck('id', 'code');
        foreach (DB::table('plans')->get(['id', 'code']) as $plan) {
            if (DB::table('plan_features')->where('plan_id', $plan->id)->exists()) {
                continue;
            }
            foreach (self::FEATURES as $code => [, , $plans]) {
                if (array_key_exists($plan->code, $plans)) {
                    DB::table('plan_features')->insert(['plan_id' => $plan->id, 'feature_id' => $featureIds[$code], 'is_enabled' => '1', 'limit_value' => is_int($plans[$plan->code]) ? $plans[$plan->code] : null, 'config' => null]);
                }
            }
        }
    }

    /** Active plans with the features they include, ready to show. */
    public function plans(bool $paidOnly = false): Collection
    {
        $plans = DB::table('plans')->where('is_active', true)->when($paidOnly, fn ($q) => $q->where('price_minor', '>', 0))->orderBy('sort_order')->get();
        $features = DB::table('plan_features')->join('features', 'features.id', '=', 'plan_features.feature_id')->whereIn('plan_features.plan_id', $plans->pluck('id'))
            ->orderBy('features.id')->get(['plan_features.plan_id', 'features.code', 'features.name', 'features.unit', 'plan_features.is_enabled', 'plan_features.limit_value'])->groupBy('plan_id');

        return $plans->each(function ($plan) use ($features): void {
            $plan->features = $features->get($plan->id, collect())->filter(fn ($f) => filter_var($f->is_enabled, FILTER_VALIDATE_BOOLEAN))
                ->each(fn ($f) => $f->label = $this->label($f))->values();
        });
    }

    /** @return array{plans: array<int, array<string, mixed>>, comparison: array<int, array<string, mixed>>, trialDays: int} */
    public function forWebsite(): array
    {
        $plans = $this->plans(true);

        return [
            'plans' => $plans->map(fn ($plan) => [
                'code' => $plan->code, 'name' => $plan->name, 'description' => (string) $plan->description, 'interval' => $plan->billing_interval ?: 'month',
                'price' => $this->price($plan), 'featured' => filter_var($plan->is_featured, FILTER_VALIDATE_BOOLEAN), 'features' => $plan->features->pluck('label')->all(),
            ])->values()->all(),
            'comparison' => $plans->flatMap(fn ($plan) => $plan->features)->unique('code')->map(fn ($feature) => [
                'name' => $feature->name,
                'values' => $plans->map(function ($plan) use ($feature): string {
                    $own = $plan->features->firstWhere('code', $feature->code);

                    return match (true) {
                        ! $own => 'No',
                        $own->limit_value !== null => number_format((int) $own->limit_value),
                        filled($own->unit) => 'Custom',
                        default => 'Yes',
                    };
                })->values()->all(),
            ])->values()->all(),
            'trialDays' => (int) DB::table('plans')->where('is_active', true)->where('price_minor', 0)->max('trial_days'),
        ];
    }

    public function price(object $plan): string
    {
        $amount = number_format($plan->price_minor / 100, $plan->price_minor % 100 ? 2 : 0);

        return strtoupper($plan->currency) === 'INR' ? '₹'.$amount : $plan->currency.' '.$amount;
    }

    private function label(object $feature): string
    {
        if ($feature->limit_value === null) {
            return filled($feature->unit) ? $feature->name.': custom' : $feature->name;
        }
        $limit = (int) $feature->limit_value;
        $unit = $feature->unit ?: $feature->name;

        return number_format($limit).' '.($limit === 1 ? Str::singular($unit) : $unit);
    }
}
