<?php

namespace App\Http\Controllers\Web\Admin;

use App\Models\AiGeneration;
use App\Http\Controllers\Controller;
use App\Services\Billing\BillingReconciliationService;
use App\Services\Support\SupportDesk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class DashboardController extends Controller
{
    public function index(BillingReconciliationService $billing)
    {
        $warnings = [];
        $safe = function (string $label, callable $query, mixed $fallback = 0) use (&$warnings) {
            try {
                return $query();
            } catch (Throwable $e) {
                report($e);
                $warnings[] = $label.' is temporarily unavailable.';

                return $fallback;
            }
        };
        $metrics = [
            'businesses' => $safe('Business metrics', fn () => Schema::hasTable('businesses') ? DB::table('businesses')->whereNull('deleted_at')->count() : 0),
            'active_businesses' => $safe('Active business metrics', fn () => DB::table('businesses')->whereNull('deleted_at')->where('status', 'active')->count()),
            'users' => $safe('User metrics', fn () => DB::table('users')->whereNull('deleted_at')->count()),
            'active_users' => $safe('Active user metrics', fn () => DB::table('users')->whereNull('deleted_at')->where('status', 'active')->count()),
            'leads' => $safe('Lead metrics', fn () => DB::table('leads')->whereNull('deleted_at')->count()),
            'converted_leads' => $safe('Converted leads', fn () => DB::table('leads')->whereNull('deleted_at')->whereNotNull('converted_at')->count()),
            'active_leads' => $safe('Active pipeline leads', fn () => DB::table('leads')->whereNull('deleted_at')->whereNull('lost_at')->count()),
            'whatsapp' => $safe('Connected WhatsApp', fn () => DB::table('whatsapp_accounts')->whereNull('deleted_at')->where('connection_status', 'connected')->count()),
            'total_whatsapp' => $safe('Total WhatsApp', fn () => DB::table('whatsapp_accounts')->whereNull('deleted_at')->count()),
            'credits' => $safe('Credit totals', fn () => (int) DB::table('credit_wallets')->sum('balance')),
            'credits_wallets' => $safe('Credit wallets count', fn () => DB::table('credit_wallets')->count()),
            'credits_consumed' => $safe('Credits consumed', fn () => (int) DB::table('credit_wallets')->sum('lifetime_consumed')),
            'ai_requests' => $safe('AI request totals', fn () => AiGeneration::platformTotals()['requests']),
            'ai_completed' => $safe('AI completed count', fn () => AiGeneration::platformTotals()['completed']),
            'ai_cost_minor' => $safe('AI cost totals', fn () => AiGeneration::platformTotals()['cost_minor']),
            'ai_tokens' => $safe('AI tokens total', fn () => AiGeneration::platformTotals()['tokens']),
            'orders' => $safe('Order totals', fn () => DB::table('orders')->count()),
            // Orders marked paid without a settled payment are not revenue. The Orders page lists them.
            'paid_orders' => $safe('Paid order totals', fn () => $billing->settledOrders()->count()),
            'orders_revenue_minor' => $safe('Orders revenue total', fn () => (int) $billing->settledOrders()->sum('total_minor')),
            'plans' => $safe('Plans total', fn () => DB::table('plans')->count()),
            'support' => $safe('Support tickets', fn () => SupportDesk::counts(), ['open' => 0, 'waiting' => 0]),
            'active_plans' => $safe('Active plans total', fn () => DB::table('plans')->where('is_active', true)->count()),
        ];
        $metrics['conversion_coverage'] = $metrics['businesses'] > 0 ? round($metrics['leads'] / $metrics['businesses'], 1) : 0;

        $growth = collect(range(6, 0))->map(fn (int $d) => ['label' => now()->subDays($d)->format('d M'), 'businesses' => $safe('Business growth', fn () => DB::table('businesses')->whereDate('created_at', now()->subDays($d))->count()), 'users' => $safe('User growth', fn () => DB::table('users')->whereDate('created_at', now()->subDays($d))->count())]);

        $revenueGrowth = collect(range(6, 0))->map(function (int $d) use ($safe, $billing) {
            $targetDate = now()->subDays($d);
            $dateStr = $targetDate->toDateString();
            return [
                'date' => $dateStr,
                'label' => $targetDate->format('d M'),
                'orders' => $safe('Daily orders', fn () => Schema::hasTable('orders') ? DB::table('orders')->whereDate('created_at', $dateStr)->count() : 0),
                'paid_orders' => $safe('Daily paid orders', fn () => $billing->settledOrders()->whereDate('orders.created_at', $dateStr)->count()),
                'revenue_minor' => $safe('Daily revenue minor', fn () => (int) $billing->settledOrders()->whereDate('orders.created_at', $dateStr)->sum('total_minor')),
                'revenue' => $safe('Daily revenue', fn () => round(((int) $billing->settledOrders()->whereDate('orders.created_at', $dateStr)->sum('total_minor')) / 100, 2)),
            ];
        });

        $leadSourceData = $safe('Lead source analytics', function () {
            if (!Schema::hasTable('leads')) {
                return collect();
            }

            $raw = DB::table('leads')
                ->leftJoin('lead_sources', 'lead_sources.id', '=', 'leads.source_id')
                ->whereNull('leads.deleted_at')
                ->selectRaw("
                    COALESCE(lead_sources.name, leads.external_source, 'Direct / Organic') as source_name,
                    COALESCE(lead_sources.code, 'other') as source_code,
                    COUNT(*) as total_leads,
                    COUNT(CASE WHEN leads.converted_at IS NOT NULL THEN 1 END) as converted_leads,
                    COUNT(CASE WHEN leads.lost_at IS NOT NULL THEN 1 END) as lost_leads,
                    COUNT(CASE WHEN leads.converted_at IS NULL AND leads.lost_at IS NULL THEN 1 END) as active_leads
                ")
                ->groupBy('source_name', 'source_code')
                ->orderByDesc('total_leads')
                ->get();

            $totalAll = (int) $raw->sum('total_leads');

            return $raw->map(function ($row) use ($totalAll) {
                $row->total_leads = (int) $row->total_leads;
                $row->converted_leads = (int) $row->converted_leads;
                $row->lost_leads = (int) $row->lost_leads;
                $row->active_leads = (int) $row->active_leads;
                $row->conversion_rate = $row->total_leads > 0
                    ? round(($row->converted_leads / $row->total_leads) * 100, 1)
                    : 0;
                $row->share_pct = $totalAll > 0
                    ? round(($row->total_leads / $totalAll) * 100, 1)
                    : 0;

                $code = strtolower((string) ($row->source_code ?: $row->source_name));
                if (str_contains($code, 'whatsapp')) {
                    $row->color = '#10b981';
                    $row->gradient = 'linear-gradient(180deg, #34d399 0%, #059669 100%)';
                    $row->bg_light = '#ecfdf5';
                    $row->border = '#a7f3d0';
                    $row->icon_svg = '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>';
                } elseif (str_contains($code, 'manual')) {
                    $row->color = '#2563eb';
                    $row->gradient = 'linear-gradient(180deg, #60a5fa 0%, #2563eb 100%)';
                    $row->bg_light = '#eff6ff';
                    $row->border = '#bfdbfe';
                    $row->icon_svg = '<path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>';
                } elseif (str_contains($code, 'meta') || str_contains($code, 'facebook') || str_contains($code, 'instagram')) {
                    $row->color = '#0284c7';
                    $row->gradient = 'linear-gradient(180deg, #38bdf8 0%, #0284c7 100%)';
                    $row->bg_light = '#f0f9ff';
                    $row->border = '#bae6fd';
                    $row->icon_svg = '<rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>';
                } elseif (str_contains($code, 'web') || str_contains($code, 'site')) {
                    $row->color = '#8b5cf6';
                    $row->gradient = 'linear-gradient(180deg, #c084fc 0%, #7c3aed 100%)';
                    $row->bg_light = '#faf5ff';
                    $row->border = '#e9d5ff';
                    $row->icon_svg = '<circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>';
                } elseif (str_contains($code, 'referral')) {
                    $row->color = '#f59e0b';
                    $row->gradient = 'linear-gradient(180deg, #fbbf24 0%, #d97706 100%)';
                    $row->bg_light = '#fffbeb';
                    $row->border = '#fde68a';
                    $row->icon_svg = '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path>';
                } else {
                    $row->color = '#06b6d4';
                    $row->gradient = 'linear-gradient(180deg, #22d3ee 0%, #0891b2 100%)';
                    $row->bg_light = '#ecfeff';
                    $row->border = '#a5f3fc';
                    $row->icon_svg = '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>';
                }

                return $row;
            });
        }, collect());
        $recentBusinesses = $safe('Recent businesses', function () {
            if (!Schema::hasTable('businesses')) {
                return collect();
            }

            return DB::table('businesses')
                ->leftJoin('users', 'users.id', '=', 'businesses.owner_user_id')
                ->whereNull('businesses.deleted_at')
                ->latest('businesses.created_at')
                ->limit(8)
                ->get([
                    'businesses.id',
                    'businesses.public_id',
                    'businesses.name',
                    'businesses.status',
                    'businesses.created_at',
                    'users.name as owner_name',
                    'users.email as owner_email',
                ])
                ->map(function ($b) {
                    $b->branch_count = Schema::hasTable('branches')
                        ? DB::table('branches')->where('business_id', $b->id)->whereNull('deleted_at')->count()
                        : 0;
                    return $b;
                });
        }, collect());

        $recentAi = $safe('Recent AI operations', function () {
            if (Schema::hasTable('ai_generation_audits') && DB::table('ai_generation_audits')->exists()) {
                return DB::table('ai_generation_audits')
                    ->leftJoin('businesses', 'businesses.id', '=', 'ai_generation_audits.business_id')
                    ->leftJoin('ai_generations', 'ai_generations.id', '=', 'ai_generation_audits.ai_generation_id')
                    ->latest('ai_generation_audits.requested_at')
                    ->limit(6)
                    ->get([
                        'businesses.name as business_name',
                        'businesses.public_id as business_public_id',
                        'ai_generations.public_id as ai_public_id',
                        'ai_generation_audits.generation_type',
                        'ai_generation_audits.status',
                        'ai_generation_audits.total_tokens',
                        'ai_generation_audits.credits_charged',
                        'ai_generation_audits.duration_ms',
                        'ai_generation_audits.requested_at',
                    ]);
            }

            if (Schema::hasTable('ai_generations') && DB::table('ai_generations')->exists()) {
                return DB::table('ai_generations')
                    ->leftJoin('businesses', 'businesses.id', '=', 'ai_generations.business_id')
                    ->latest('ai_generations.created_at')
                    ->limit(6)
                    ->get([
                        'businesses.name as business_name',
                        'businesses.public_id as business_public_id',
                        'ai_generations.public_id as ai_public_id',
                        'ai_generations.generation_type',
                        'ai_generations.status',
                        DB::raw('(ai_generations.input_tokens + ai_generations.output_tokens) as total_tokens'),
                        'ai_generations.credits_charged',
                        DB::raw('ai_generations.latency_ms as duration_ms'),
                        'ai_generations.created_at as requested_at',
                    ]);
            }

            return collect();
        }, collect());

        return view('admin-panel.dashboard', compact('metrics', 'growth', 'revenueGrowth', 'recentBusinesses', 'recentAi', 'warnings', 'leadSourceData'));
    }
}
