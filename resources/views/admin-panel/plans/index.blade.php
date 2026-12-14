@extends('admin-panel.layout')
@section('title', 'Plans & Features - Super Admin')

@section('content')
<style>
.plans-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 22px;
}
.breadcrumbs {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 600;
    color: var(--muted);
    margin-bottom: 6px;
}
.breadcrumbs a {
    color: var(--muted);
    text-decoration: none;
    transition: color 0.15s;
}
.breadcrumbs a:hover {
    color: var(--blue);
}

.kpi-plan-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}
@media (max-width: 900px) {
    .kpi-plan-grid {
        grid-template-columns: 1fr 1fr;
    }
}
@media (max-width: 540px) {
    .kpi-plan-grid {
        grid-template-columns: 1fr;
    }
}

.kpi-plan-card {
    background: #ffffff;
    border-radius: 14px;
    padding: 16px 18px;
    box-shadow: 0 2px 12px -2px rgba(15, 23, 42, 0.05);
    border: 1px solid #e2e8f0;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    position: relative;
    overflow: hidden;
}
.kpi-plan-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px -3px rgba(22, 119, 255, 0.12);
}
.kpi-plan-card .card-title {
    font-size: 12px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 6px;
}
.kpi-plan-card .card-value {
    font-size: 26px;
    font-weight: 850;
    color: var(--navy);
    line-height: 1.1;
}
.kpi-plan-card .card-sub {
    font-size: 11px;
    color: var(--muted);
    margin-top: 5px;
}

/* Capsule Tab Navigation */
.plan-tabs {
    display: flex;
    gap: 8px;
    margin-bottom: 20px;
    background: #e2e8f0;
    padding: 4px;
    border-radius: 12px;
    width: fit-content;
}
.plan-tab-btn {
    padding: 8px 18px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    color: #475569;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.plan-tab-btn.active {
    background: #ffffff;
    color: var(--blue);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}
.plan-tab-btn .badge-count {
    background: #f1f5f9;
    color: #475569;
    font-size: 11px;
    padding: 1px 7px;
    border-radius: 10px;
}
.plan-tab-btn.active .badge-count {
    background: #eff6ff;
    color: var(--blue);
}

/* Filter Card */
.filter-card {
    background: #ffffff;
    border-radius: 14px;
    padding: 16px 20px;
    margin-bottom: 22px;
    box-shadow: 0 2px 12px -2px rgba(15, 23, 42, 0.05);
    border: 1px solid #e2e8f0;
}
.filter-form {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    align-items: center;
}
.filter-form .input-search {
    flex: 1;
    min-width: 240px;
}

/* Table Card */
.table-card {
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05);
    border: 1px solid #e2e8f0;
    overflow: hidden;
}

.plan-code-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 7px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    font-family: monospace;
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #e2e8f0;
}
.featured-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 7px;
    border-radius: 6px;
    font-size: 10px;
    font-weight: 800;
    background: #fef3c7;
    color: #b45309;
    border: 1px solid #fde68a;
    text-transform: uppercase;
}
.trial-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 7px;
    border-radius: 6px;
    font-size: 10px;
    font-weight: 800;
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    text-transform: uppercase;
}

.features-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #f0fdf4;
    color: #15803d;
    border: 1px solid #bbf7d0;
    padding: 3px 9px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 700;
}
</style>

<div class="plans-header">
    <div>
        <div class="breadcrumbs">
            <a href="{{ route('platform-admin.dashboard') }}">Dashboard</a>
            <span>/</span>
            <span style="color:var(--blue);">Plans & Features</span>
        </div>
        <h1 class="title" style="margin:0;">Platform Plans & Feature Tiers</h1>
        <div class="subtitle">Manage subscription plans, billing intervals, trial periods, feature quotas, and tenant subscribers.</div>
    </div>
</div>

<!-- 4 Top KPI Summary Cards -->
<div class="kpi-plan-grid">
    <div class="kpi-plan-card" style="border-left: 4px solid var(--blue);">
        <div class="card-title">Total Plans</div>
        <div class="card-value">{{ number_format($stats['total_plans']) }}</div>
        <div class="card-sub">{{ number_format($stats['active_plans']) }} active billing tiers</div>
    </div>
    <div class="kpi-plan-card" style="border-left: 4px solid #10b981;">
        <div class="card-title">Active Plans</div>
        <div class="card-value" style="color:#059669;">{{ number_format($stats['active_plans']) }}</div>
        <div class="card-sub">Available for tenant purchase</div>
    </div>
    <div class="kpi-plan-card" style="border-left: 4px solid #f59e0b;">
        <div class="card-title">Featured Tiers</div>
        <div class="card-value" style="color:#d97706;">{{ number_format($stats['featured_plans']) }}</div>
        <div class="card-sub">Highlighted on pricing page</div>
    </div>
    <div class="kpi-plan-card" style="border-left: 4px solid #8b5cf6;">
        <div class="card-title">Configured Features</div>
        <div class="card-value" style="color:#7c3aed;">{{ number_format($stats['total_features']) }}</div>
        <div class="card-sub">{{ number_format($stats['total_subscriptions']) }} active tenant subscriptions</div>
    </div>
</div>

@if($stats['orders_without_subscription'] + $stats['paid_without_payment'] > 0)
<div class="card" role="status" style="margin-bottom:16px;border-left:4px solid #d97706;background:#fffbeb">
    Orders and subscriptions do not match yet: {{ $stats['orders_without_subscription'] }} {{ \Illuminate\Support\Str::plural('business', $stats['orders_without_subscription']) }} with a settled plan order but no subscription, and {{ $stats['paid_without_payment'] }} paid plan {{ \Illuminate\Support\Str::plural('order', $stats['paid_without_payment']) }} without a recorded payment. <a href="{{ route('platform-admin.orders.index') }}">Open Orders to fix this</a>
</div>
@endif

<!-- Capsule Tabs -->
<div class="plan-tabs">
    <a href="{{ route('platform-admin.plans.index', ['tab' => 'plans']) }}" 
       class="plan-tab-btn {{ $tab === 'plans' ? 'active' : '' }}">
        <span>Subscription Plans</span>
        <span class="badge-count">{{ $stats['total_plans'] }}</span>
    </a>
    <a href="{{ route('platform-admin.plans.index', ['tab' => 'features']) }}" 
       class="plan-tab-btn {{ $tab === 'features' ? 'active' : '' }}">
        <span>Feature Mappings</span>
        <span class="badge-count">{{ $stats['total_features'] }}</span>
    </a>
</div>

<!-- Filters Card -->
<div class="filter-card">
    <form method="GET" action="{{ route('platform-admin.plans.index') }}" class="filter-form">
        <input type="hidden" name="tab" value="{{ $tab }}">
        
        <div class="input-search">
            <input type="text" 
                   name="q" 
                   class="input" 
                   placeholder="{{ $tab === 'plans' ? 'Search by plan name, code, currency...' : 'Search by plan, feature name, code...' }}" 
                   value="{{ $q }}" 
                   style="width:100%;">
        </div>

        @if($tab === 'plans')
        <div>
            <select name="status" class="input" style="min-width:140px;">
                <option value="all" @selected($status === 'all')>All Statuses</option>
                <option value="active" @selected($status === 'active')>Active Only</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive Only</option>
            </select>
        </div>

        <div>
            <select name="interval" class="input" style="min-width:140px;">
                <option value="all" @selected($interval === 'all')>All Intervals</option>
                <option value="month" @selected($interval === 'month')>Monthly</option>
                <option value="year" @selected($interval === 'year')>Yearly</option>
            </select>
        </div>
        @endif

        <button type="submit" class="btn" style="padding:9px 18px; font-size:13px;">
            Filter
        </button>

        @if($q !== '' || ($status !== 'all' && $status !== '') || ($interval !== 'all' && $interval !== ''))
            <a href="{{ route('platform-admin.plans.index', ['tab' => $tab]) }}" class="btn secondary" style="padding:9px 15px; font-size:13px;">
                Clear
            </a>
        @endif
    </form>
</div>

<!-- Table Card -->
<div class="table-card">
    @if($tab === 'plans')
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th style="width:50px;">Order</th>
                        <th>Plan Name & Code</th>
                        <th>Pricing Rate</th>
                        <th>Billing Interval</th>
                        <th>Trial Period</th>
                        <th>Features</th>
                        <th>Subscribers</th>
                        <th>Status</th>
                        <th style="text-align:right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($plans as $p)
                    <tr>
                        <td>
                            <span style="font-weight:800; color:var(--muted); font-size:12px; background:#f1f5f9; padding:2px 7px; border-radius:6px;">
                                #{{ $p->sort_order }}
                            </span>
                        </td>
                        <td>
                            <div style="display:flex; flex-direction:column; gap:4px;">
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <a href="{{ route('platform-admin.plans.show', $p->public_id) }}" style="font-weight:750; font-size:14px; color:var(--navy); text-decoration:none;">
                                        {{ $p->name }}
                                    </a>
                                    @if($p->is_featured)
                                        <span class="featured-badge">★ Featured</span>
                                    @endif
                                    @if($p->trial_days > 0)
                                        <span class="trial-badge">Trial</span>
                                    @endif
                                </div>
                                <div style="display:flex; align-items:center; gap:6px;">
                                    <span class="plan-code-badge">{{ $p->code }}</span>
                                    <span style="font-size:10px; color:var(--muted); font-family:monospace;">{{ $p->public_id }}</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            @if($p->price_minor > 0)
                                <b style="font-size:14px; color:var(--navy);">
                                    {{ $p->currency }} {{ number_format($p->price_minor / 100, 2) }}
                                </b>
                            @else
                                <span style="font-size:13px; font-weight:800; color:#059669; background:#ecfdf5; padding:2px 8px; border-radius:6px;">
                                    FREE
                                </span>
                            @endif
                        </td>
                        <td>
                            <span style="text-transform:capitalize; font-size:12px; font-weight:600; color:var(--ink);">
                                {{ $p->billing_interval ?: 'Monthly' }}
                            </span>
                        </td>
                        <td>
                            @if($p->trial_days > 0)
                                <span style="font-size:12px; font-weight:700; color:#2563eb;">
                                    {{ $p->trial_days }} Days
                                </span>
                            @else
                                <span style="font-size:12px; color:var(--muted);">None</span>
                            @endif
                        </td>
                        <td>
                            <span class="features-pill">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                {{ $p->features_count }} features
                            </span>
                        </td>
                        <td>
                            <span style="font-size:12px; font-weight:700; color:var(--navy);">
                                {{ number_format($p->active_subscribers_count) }} active
                            </span>
                            @if($p->orders_count > 0)
                                <div style="font-size:10px; color:var(--muted);">{{ $p->orders_count }} {{ \Illuminate\Support\Str::plural('order', $p->orders_count) }} placed · {{ $p->paid_orders_count }} paid</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $p->is_active ? 'active' : '' }}">
                                {{ $p->is_active ? 'ACTIVE' : 'INACTIVE' }}
                            </span>
                        </td>
                        <td style="text-align:right;">
                            <a href="{{ route('platform-admin.plans.show', $p->public_id) }}" class="action-icon-btn" title="View Plan & Features Details">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" style="text-align:center; padding:40px; color:var(--muted);">
                            No subscription plans found matching your criteria.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($plans && $plans->hasPages())
        <div class="pagination-wrapper" style="padding:16px 20px; border-top:1px solid #edf1f7;">
            {{ $plans->links() }}
        </div>
        @endif

    @elseif($tab === 'features')
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Target Plan</th>
                        <th>Feature Code</th>
                        <th>Feature Name</th>
                        <th>Type & Unit</th>
                        <th>Limit Quota</th>
                        <th>Enabled</th>
                        <th style="text-align:right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($planFeatures as $pf)
                    <tr>
                        <td><code>#{{ $pf->id }}</code></td>
                        <td>
                            <div style="font-weight:750; color:var(--navy);">
                                {{ $pf->plan_name ?? 'Plan #' . $pf->plan_id }}
                            </div>
                            <span class="plan-code-badge">{{ $pf->plan_code }}</span>
                        </td>
                        <td>
                            <code>{{ $pf->feature_code ?? 'feature_' . $pf->feature_id }}</code>
                        </td>
                        <td>
                            <b>{{ $pf->feature_name ?? 'Custom Feature #' . $pf->feature_id }}</b>
                        </td>
                        <td>
                            <span style="font-size:11px; color:var(--muted); text-transform:uppercase;">
                                {{ $pf->feature_type ?? 'Quota' }} {{ $pf->feature_unit ? '(' . $pf->feature_unit . ')' : '' }}
                            </span>
                        </td>
                        <td>
                            @if(!is_null($pf->limit_value))
                                <b style="font-size:13px; color:var(--navy);">{{ number_format($pf->limit_value) }}</b>
                            @else
                                <span style="font-size:11px; color:#059669; font-weight:700;">Unlimited / Boolean</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $pf->is_enabled ? 'active' : '' }}">
                                {{ $pf->is_enabled ? 'ENABLED' : 'DISABLED' }}
                            </span>
                        </td>
                        <td style="text-align:right;">
                            @if(!empty($pf->plan_public_id))
                            <a href="{{ route('platform-admin.plans.show', $pf->plan_public_id) }}" class="action-icon-btn" title="View Plan">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" style="text-align:center; padding:40px; color:var(--muted);">
                            <div style="font-size:14px; font-weight:700; margin-bottom:4px;">No plan feature mappings recorded in the database.</div>
                            <div style="font-size:12px;">Feature quotas and capabilities can be defined per subscription tier.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($planFeatures && $planFeatures->hasPages())
        <div class="pagination-wrapper" style="padding:16px 20px; border-top:1px solid #edf1f7;">
            {{ $planFeatures->links() }}
        </div>
        @endif
    @endif
</div>
@endsection
