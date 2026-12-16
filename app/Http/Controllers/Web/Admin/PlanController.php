<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\Billing\BillingReconciliationService;
use App\Services\Platform\PlatformAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(Request $request, BillingReconciliationService $billing): View
    {
        $tab = $request->query('tab', 'plans');
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status', 'all');
        $interval = $request->query('interval', 'all');

        // Platform Summary Statistics
        $totalPlans = DB::table('plans')->count();
        $activePlans = DB::table('plans')->where('is_active', true)->count();
        $featuredPlans = DB::table('plans')->where('is_featured', true)->count();
        $totalFeatures = Schema::hasTable('plan_features') ? DB::table('plan_features')->count() : 0;
        $totalSubscriptions = Schema::hasTable('subscriptions')
            ? DB::table('subscriptions')->whereIn('status', ['active', 'trialing'])->count()
            : 0;

        $stats = [
            'total_plans' => $totalPlans,
            'active_plans' => $activePlans,
            'featured_plans' => $featuredPlans,
            'total_features' => $totalFeatures,
            'total_subscriptions' => $totalSubscriptions,
            'orders_without_subscription' => $billing->planOrdersWithoutSubscription()->distinct()->count('orders.business_id'),
            'paid_without_payment' => $billing->unreconciledOrders()->whereNotNull('orders.plan_id')->count(),
        ];

        $plans = null;
        $planFeatures = null;

        if ($tab === 'plans') {
            $query = DB::table('plans')
                ->select([
                    'plans.*',
                    DB::raw('(SELECT COUNT(*) FROM plan_features WHERE plan_features.plan_id = plans.id) as features_count'),
                    DB::raw("(SELECT COUNT(*) FROM subscriptions WHERE subscriptions.plan_id = plans.id AND subscriptions.status IN ('active', 'trialing')) as active_subscribers_count"),
                    DB::raw('(SELECT COUNT(*) FROM orders WHERE orders.plan_id = plans.id) as orders_count'),
                    DB::raw("(SELECT COUNT(*) FROM orders WHERE orders.plan_id = plans.id AND orders.status = 'paid') as paid_orders_count"),
                ]);

            if ($q !== '') {
                $query->where(function ($w) use ($q) {
                    $w->where('plans.name', 'like', "%{$q}%")
                      ->orWhere('plans.code', 'like', "%{$q}%")
                      ->orWhere('plans.public_id', 'like', "%{$q}%")
                      ->orWhere('plans.currency', 'like', "%{$q}%")
                      ->orWhere('plans.billing_interval', 'like', "%{$q}%");
                });
            }

            if ($status === 'active') {
                $query->where('plans.is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('plans.is_active', false);
            }

            if (!empty($interval) && $interval !== 'all') {
                $query->where('plans.billing_interval', $interval);
            }

            $plans = $query->orderBy('plans.sort_order')
                ->orderBy('plans.id')
                ->paginate(25)
                ->withQueryString();

        } elseif ($tab === 'features') {
            $query = DB::table('plan_features')
                ->leftJoin('plans', 'plans.id', '=', 'plan_features.plan_id')
                ->leftJoin('features', 'features.id', '=', 'plan_features.feature_id')
                ->select([
                    'plan_features.*',
                    'plans.name as plan_name',
                    'plans.code as plan_code',
                    'plans.public_id as plan_public_id',
                    'features.name as feature_name',
                    'features.code as feature_code',
                    'features.feature_type',
                    'features.unit as feature_unit',
                ]);

            if ($q !== '') {
                $query->where(function ($w) use ($q) {
                    $w->where('plans.name', 'like', "%{$q}%")
                      ->orWhere('plans.code', 'like', "%{$q}%")
                      ->orWhere('features.name', 'like', "%{$q}%")
                      ->orWhere('features.code', 'like', "%{$q}%")
                      ->orWhere('plan_features.limit_value', 'like', "%{$q}%");
                });
            }

            $planFeatures = $query->orderBy('plan_features.plan_id')
                ->orderBy('plan_features.id')
                ->paginate(25)
                ->withQueryString();
        }

        return view('admin-panel.plans.index', compact(
            'tab', 'stats', 'plans', 'planFeatures', 'q', 'status', 'interval'
        ));
    }

    public function show(string $id): View
    {
        $plan = DB::table('plans')
            ->where(is_numeric($id) ? 'plans.id' : 'plans.public_id', $id)
            ->first();

        abort_unless($plan, 404);

        // Fetch all plan_features for this plan with feature master details
        $planFeatures = DB::table('plan_features')
            ->leftJoin('features', 'features.id', '=', 'plan_features.feature_id')
            ->where('plan_features.plan_id', $plan->id)
            ->select([
                'plan_features.*',
                'features.code as feature_code',
                'features.name as feature_name',
                'features.feature_type',
                'features.unit as feature_unit',
                'features.description as feature_description',
            ])
            ->orderBy('plan_features.id')
            ->get();

        // Fetch tenant subscriptions associated with this plan
        $subscriptions = DB::table('subscriptions')
            ->leftJoin('businesses', 'businesses.id', '=', 'subscriptions.business_id')
            ->where('subscriptions.plan_id', $plan->id)
            ->select([
                'subscriptions.*',
                'businesses.name as business_name',
                'businesses.public_id as business_public_id',
                'businesses.email as business_email',
                'businesses.status as business_status',
            ])
            ->orderByDesc('subscriptions.id')
            ->limit(20)
            ->get();

        // Fetch recent orders placed for this plan
        $orders = DB::table('orders')
            ->leftJoin('businesses', 'businesses.id', '=', 'orders.business_id')
            ->leftJoin('users', 'users.id', '=', 'orders.user_id')
            ->where('orders.plan_id', $plan->id)
            ->select([
                'orders.*',
                'businesses.name as business_name',
                'businesses.public_id as business_public_id',
                'users.name as user_name',
                'users.email as user_email',
            ])
            ->orderByDesc('orders.id')
            ->limit(20)
            ->get();

        $allFeatures = DB::table('features')->orderBy('id')->get();

        return view('admin-panel.plans.show', compact(
            'plan', 'planFeatures', 'subscriptions', 'orders', 'allFeatures'
        ));
    }

    /** Changes the price, texts and features of a plan. The website, the business panel and the app read the same rows. */
    public function update(Request $request, PlatformAuditLogger $audit, string $plan): RedirectResponse
    {
        $row = DB::table('plans')->where('public_id', $plan)->first();
        abort_unless($row, 404);
        $d = $request->validate([
            'name' => 'required|string|max:100', 'description' => 'nullable|string|max:255', 'price' => 'required|numeric|min:0|max:10000000|decimal:0,2',
            'trial_days' => 'required|integer|min:0|max:365', 'is_active' => 'required|boolean', 'is_featured' => 'required|boolean',
            'features' => 'nullable|array', 'features.*.enabled' => 'nullable|boolean', 'features.*.limit' => 'nullable|integer|min:0|max:1000000000',
            'new_feature' => ['nullable', 'string', 'max:100', Rule::unique('features', 'name')], 'reason' => 'required|string|min:10|max:500',
        ]);
        // Monthly Bundle packages take their name, price and trial length from config/monthly-bundle.json,
        // so the website, checkout and invoices always agree. Only the description, status and features are edited here.
        $bundled = $row->code === \App\Services\Billing\PlanCatalogService::TRIAL || \App\Services\Billing\MonthlyBundle::has((string) $row->code);
        if ($bundled) {
            $d['name'] = $row->name;
            $d['price'] = ((int) $row->price_minor) / 100;
            $d['trial_days'] = (int) $row->trial_days;
            $d['is_featured'] = filter_var($row->is_featured, FILTER_VALIDATE_BOOLEAN);
        }
        DB::transaction(function () use ($request, $audit, $row, $d): void {
            $snapshot = fn (): array => [
                'plan' => (array) DB::table('plans')->where('id', $row->id)->first(['name', 'description', 'price_minor', 'trial_days', 'is_active', 'is_featured']),
                'features' => DB::table('plan_features')->join('features', 'features.id', '=', 'plan_features.feature_id')->where('plan_id', $row->id)->orderBy('features.id')->get(['features.code', 'is_enabled', 'limit_value'])->toArray(),
            ];
            $before = $snapshot();
            DB::table('plans')->where('id', $row->id)->update([
                'name' => $d['name'], 'description' => $d['description'] ?? null, 'price_minor' => (int) round($d['price'] * 100), 'trial_days' => $d['trial_days'],
                'is_active' => $d['is_active'] ? '1' : '0', 'is_featured' => $d['is_featured'] ? '1' : '0', 'updated_at' => now(),
            ]);
            $choices = $d['features'] ?? [];
            if (filled($d['new_feature'] ?? null)) {
                $id = DB::table('features')->insertGetId(['code' => Str::limit(Str::slug($d['new_feature'], '_'), 80, '').'_'.Str::lower(Str::random(5)), 'name' => $d['new_feature'], 'feature_type' => 'boolean', 'unit' => null, 'description' => null, 'created_at' => now(), 'updated_at' => now()]);
                $choices[$id] = ['enabled' => true, 'limit' => null];
            }
            foreach (DB::table('features')->whereIn('id', array_keys($choices))->pluck('id') as $featureId) {
                $enabled = ! empty($choices[$featureId]['enabled']);
                $values = ['is_enabled' => $enabled ? '1' : '0', 'limit_value' => $choices[$featureId]['limit'] ?? null];
                $own = DB::table('plan_features')->where('plan_id', $row->id)->where('feature_id', $featureId);
                if ($own->exists()) {
                    $own->update($values);
                } elseif ($enabled) {
                    DB::table('plan_features')->insert($values + ['plan_id' => $row->id, 'feature_id' => $featureId, 'config' => null]);
                }
            }
            $audit->record($request, 'platform.plan.updated', 'Plan', $row->public_id, $before, $snapshot(), $d['reason']);
        });

        return back()->with('success', $bundled
            ? 'Plan saved. The name, price and trial length of Monthly Bundle packages come from the price list file (config/monthly-bundle.json) and were not changed.'
            : 'Plan saved. The website, the business panel and the app now show these values.');
    }
}
