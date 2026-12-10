<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(Request $request): View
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
        ];

        $plans = null;
        $planFeatures = null;

        if ($tab === 'plans') {
            $query = DB::table('plans')
                ->select([
                    'plans.*',
                    DB::raw('(SELECT COUNT(*) FROM plan_features WHERE plan_features.plan_id = plans.id) as features_count'),
                    DB::raw('(SELECT COUNT(*) FROM subscriptions WHERE subscriptions.plan_id = plans.id AND (subscriptions.status = "active" OR subscriptions.status = "trialing")) as active_subscribers_count'),
                    DB::raw('(SELECT COUNT(*) FROM orders WHERE orders.plan_id = plans.id) as orders_count'),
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

        return view('admin-panel.plans.show', compact(
            'plan', 'planFeatures', 'subscriptions', 'orders'
        ));
    }
}
