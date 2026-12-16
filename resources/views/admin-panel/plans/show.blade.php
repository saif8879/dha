@extends('admin-panel.layout')
@section('title', 'Plan - ' . $plan->name)

@section('content')
<style>
.plan-show-header {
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

.kpi-plan-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}
@media (max-width: 900px) {
    .kpi-plan-summary {
        grid-template-columns: 1fr 1fr;
    }
}
@media (max-width: 540px) {
    .kpi-plan-summary {
        grid-template-columns: 1fr;
    }
}

.cool-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 22px;
    box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04);
    margin-bottom: 22px;
    border: 1px solid #e2e8f0;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}
.cool-card:hover {
    box-shadow: 0 10px 25px -4px rgba(22, 119, 255, 0.08);
}

.section-title {
    font-size: 15px;
    font-weight: 800;
    color: var(--navy);
    margin: 0 0 18px 0;
    display: flex;
    align-items: center;
    gap: 8px;
}

.plan-show-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
    margin-bottom: 22px;
}
@media (max-width: 900px) {
    .plan-show-grid {
        grid-template-columns: 1fr;
    }
}

.meta-table {
    width: 100%;
    border-collapse: collapse;
}
.meta-table tr:hover {
    background: #f8fafc;
}
.meta-table th {
    font-size: 12px;
    color: var(--muted);
    padding: 11px 8px;
    border-bottom: 1px solid #f1f5f9;
    font-weight: 600;
    text-align: left;
    width: 38%;
}
.meta-table td {
    padding: 11px 8px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13px;
    color: var(--ink);
}

.plan-code-badge {
    display: inline-flex;
    align-items: center;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 800;
    font-family: monospace;
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #cbd5e1;
}

.featured-pill {
    background: #fef3c7;
    color: #b45309;
    border: 1px solid #fde68a;
    padding: 3px 9px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
}
.trial-pill {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    padding: 3px 9px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
}

.feature-record-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 18px 20px;
    margin-bottom: 14px;
    transition: all 0.2s ease;
}
.feature-record-card:hover {
    border-color: #93c5fd;
    box-shadow: 0 4px 16px rgba(22, 119, 255, 0.08);
}
.feature-record-card:last-child {
    margin-bottom: 0;
}

.payload-inspector {
    margin-top: 12px;
    padding: 10px 14px;
    background: #f8fafc;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
}
.payload-inspector summary {
    font-size: 12px;
    font-weight: 700;
    color: var(--blue);
    cursor: pointer;
    user-select: none;
    outline: none;
}
.payload-inspector summary:hover {
    text-decoration: underline;
}
.payload-box {
    margin-top: 8px;
    background: #0f172a;
    color: #f1f5f9;
    padding: 14px;
    border-radius: 10px;
    font-family: monospace;
    font-size: 11px;
    line-height: 1.5;
    max-height: 280px;
    overflow-y: auto;
    white-space: pre-wrap;
    word-break: break-all;
}
</style>

<div class="plan-show-header">
    <div>
        <div class="breadcrumbs">
            <a href="{{ route('platform-admin.dashboard') }}">Dashboard</a>
            <span>/</span>
            <a href="{{ route('platform-admin.plans.index') }}">Plans & Features</a>
            <span>/</span>
            <span style="color:var(--blue);">{{ $plan->name }}</span>
        </div>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <h1 class="title" style="margin:0;">{{ $plan->name }} Plan</h1>
            <span class="plan-code-badge">{{ $plan->code }}</span>
            <span class="badge {{ $plan->is_active ? 'active' : '' }}">
                {{ $plan->is_active ? 'ACTIVE' : 'INACTIVE' }}
            </span>
            @if($plan->is_featured)
                <span class="featured-pill">★ Featured Plan</span>
            @endif
            @if($plan->trial_days > 0)
                <span class="trial-pill">{{ $plan->trial_days }} Days Trial</span>
            @endif
        </div>
        <div class="subtitle" style="margin-top:4px;">
            Public Reference ID: <b>{{ $plan->public_id }}</b> &bull; Sort Rank: #{{ $plan->sort_order }}
        </div>
    </div>
    <div>
        <a href="{{ route('platform-admin.plans.index') }}" class="btn secondary" style="font-size:13px;">
            &larr; Back to Plans List
        </a>
    </div>
</div>

@if($plan->code === 'trial' || \App\Services\Billing\MonthlyBundle::has($plan->code))
<div class="alert alert-info" style="margin-bottom:16px;">Monthly Bundle v{{ \App\Services\Billing\MonthlyBundle::version() }}: this package's name, INR and USD price and trial length come from <code>config/monthly-bundle.json</code>. Change them there, so the website, checkout and invoices stay the same. Description, status and features can be edited here.</div>
@endif
<!-- KPI Summary Cards -->
<div class="kpi-plan-summary">
    <div class="card kpi" style="border-top: 3px solid var(--blue);">
        <span>Plan Rate</span>
        <b style="color:var(--blue); font-size:22px;">
            @if(\App\Services\Billing\MonthlyBundle::has($plan->code) && \App\Services\Billing\MonthlyBundle::isCustomQuote($plan->code))
                Custom quote
            @elseif($plan->price_minor > 0)
                {{ $plan->currency }} {{ number_format($plan->price_minor / 100, 2) }}@if($plan->price_usd_minor ?? null) · USD {{ number_format($plan->price_usd_minor / 100, 2) }}@endif
            @else
                FREE
            @endif
        </b>
        <span style="font-size:11px;">Per {{ ucfirst($plan->billing_interval ?: 'month') }}</span>
    </div>
    <div class="card kpi" style="border-top: 3px solid #10b981;">
        <span>Billing Interval</span>
        <b style="font-size:20px; color:#059669; text-transform:capitalize;">
            {{ $plan->billing_interval ?: 'Monthly' }}
        </b>
        <span style="font-size:11px;">
            {{ $plan->trial_days > 0 ? $plan->trial_days . ' Days Trial Included' : 'No Trial Period' }}
        </span>
    </div>
    <div class="card kpi" style="border-top: 3px solid #8b5cf6;">
        <span>Configured Features</span>
        <b style="font-size:20px; color:#7c3aed;">
            {{ count($planFeatures) }}
        </b>
        <span style="font-size:11px;">Mapped feature quotas</span>
    </div>
    <div class="card kpi" style="border-top: 3px solid #06b6d4;">
        <span>Active Subscribers</span>
        <b style="font-size:20px; color:#0891b2;">
            {{ count($subscriptions) }}
        </b>
        <span style="font-size:11px;">Tenant businesses subscribed</span>
    </div>
</div>

<!-- Plan Database Attributes Grid -->
<div class="plan-show-grid">
    <!-- Card 1: Core Plan Specifications -->
    <div class="cool-card">
        <h3 class="section-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            Plan Specifications & Pricing Details
        </h3>
        <table class="meta-table">
            <tr>
                <th>Plan Name:</th>
                <td><b>{{ $plan->name }}</b></td>
            </tr>
            <tr>
                <th>Plan Internal Code:</th>
                <td><code>{{ $plan->code }}</code></td>
            </tr>
            <tr>
                <th>Public Reference ID:</th>
                <td><code>{{ $plan->public_id }}</code></td>
            </tr>
            <tr>
                <th>Database ID:</th>
                <td>#{{ $plan->id }}</td>
            </tr>
            <tr>
                <th>Description:</th>
                <td>{{ $plan->description ?: 'None configured' }}</td>
            </tr>
            <tr>
                <th>Billing Interval:</th>
                <td><b style="text-transform:capitalize;">{{ $plan->billing_interval }}</b></td>
            </tr>
            <tr>
                <th>Currency:</th>
                <td><b>{{ $plan->currency }}</b></td>
            </tr>
            <tr>
                <th>Price (Minor Units):</th>
                <td><code>{{ number_format($plan->price_minor) }}</code> (Raw integer in database)</td>
            </tr>
            <tr>
                <th>Price (Formatted):</th>
                <td>
                    <b style="font-size:15px; color:var(--blue);">
                        {{ $plan->currency }} {{ number_format($plan->price_minor / 100, 2) }}
                    </b>
                </td>
            </tr>
            <tr>
                <th>Trial Days:</th>
                <td>
                    @if($plan->trial_days > 0)
                        <b style="color:#2563eb;">{{ $plan->trial_days }} Days Free Trial</b>
                    @else
                        <span style="color:var(--muted);">0 (Immediate charge)</span>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <!-- Card 2: Status, Visibility & Timestamps -->
    <div class="cool-card">
        <h3 class="section-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            Visibility, Ranking & Lifecycle Timestamps
        </h3>
        <table class="meta-table">
            <tr>
                <th>Active Status:</th>
                <td>
                    <span class="badge {{ $plan->is_active ? 'active' : '' }}">
                        {{ $plan->is_active ? 'ACTIVE (Available for subscription)' : 'INACTIVE (Disabled)' }}
                    </span>
                </td>
            </tr>
            <tr>
                <th>Featured on Pricing:</th>
                <td>
                    @if($plan->is_featured)
                        <span class="featured-pill">★ Yes (Featured Tier)</span>
                    @else
                        <span style="color:var(--muted);">No (Standard Tier)</span>
                    @endif
                </td>
            </tr>
            <tr>
                <th>Display Sort Order:</th>
                <td>
                    <b style="background:#f1f5f9; padding:2px 8px; border-radius:6px;">Rank #{{ $plan->sort_order }}</b>
                </td>
            </tr>
            <tr>
                <th>Created Timestamp:</th>
                <td>
                    {{ \Carbon\Carbon::parse($plan->created_at)->format('d M Y, h:i:s A') }}
                    <div style="font-size:11px; color:var(--muted);">({{ \Carbon\Carbon::parse($plan->created_at)->diffForHumans() }})</div>
                </td>
            </tr>
            <tr>
                <th>Last Updated:</th>
                <td>
                    {{ \Carbon\Carbon::parse($plan->updated_at)->format('d M Y, h:i:s A') }}
                    <div style="font-size:11px; color:var(--muted);">({{ \Carbon\Carbon::parse($plan->updated_at)->diffForHumans() }})</div>
                </td>
            </tr>
        </table>
    </div>
</div>

<!-- All Plan Features Section (plan_features database table) -->
<div class="cool-card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:8px;">
        <div>
            <h3 class="section-title" style="margin:0;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                Plan Features Quotas & Configuration
                <span style="font-size:12px; font-weight:700; color:var(--muted); background:#f1f5f9; padding:2px 8px; border-radius:12px;">{{ count($planFeatures) }}</span>
            </h3>
            <div style="font-size:12px; color:var(--muted); margin-top:4px;">
                What a business gets with this plan. Change it in the form at the bottom of this page.
            </div>
        </div>
    </div>

    @if(count($planFeatures) > 0)
        <div>
            @foreach($planFeatures as $index => $pf)
            <div class="feature-record-card">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <span style="font-size:13px; font-weight:800; color:var(--navy);">
                            Feature Record #{{ $index + 1 }}
                        </span>
                        <span class="plan-code-badge">
                            {{ $pf->feature_code ?? 'Feature #' . $pf->feature_id }}
                        </span>
                        <span class="badge {{ $pf->is_enabled ? 'active' : '' }}">
                            {{ $pf->is_enabled ? 'ENABLED' : 'DISABLED' }}
                        </span>
                    </div>
                    <div>
                        <span style="font-size:13px; font-weight:800; color:var(--blue);">
                            Limit: {{ !is_null($pf->limit_value) ? number_format($pf->limit_value) . ' ' . ($pf->feature_unit ?? 'units') : 'Unlimited' }}
                        </span>
                    </div>
                </div>

                <table class="meta-table">
                    <tr>
                        <th style="width:25%;">Plan Feature ID:</th>
                        <td><code>{{ $pf->id }}</code> (plan_id: #{{ $pf->plan_id }}, feature_id: #{{ $pf->feature_id }})</td>
                    </tr>
                    <tr>
                        <th>Feature Name:</th>
                        <td><b>{{ $pf->feature_name ?? 'Custom Feature #' . $pf->feature_id }}</b></td>
                    </tr>
                    <tr>
                        <th>Feature Code:</th>
                        <td><code>{{ $pf->feature_code ?? 'feature_' . $pf->feature_id }}</code></td>
                    </tr>
                    <tr>
                        <th>Feature Classification:</th>
                        <td>
                            <span style="text-transform:uppercase; font-size:11px; font-weight:700; color:var(--muted);">
                                {{ $pf->feature_type ?? 'Quota' }}
                            </span>
                            @if(!empty($pf->feature_unit))
                                <span style="font-size:11px; color:var(--ink);">({{ $pf->feature_unit }})</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Description:</th>
                        <td>{{ $pf->feature_description ?: 'No extended description recorded' }}</td>
                    </tr>
                    <tr>
                        <th>Status (is_enabled):</th>
                        <td>
                            <b>{{ $pf->is_enabled ? 'Enabled (1)' : 'Disabled (0)' }}</b>
                        </td>
                    </tr>
                    <tr>
                        <th>Limit Quota Value:</th>
                        <td>
                            @if(!is_null($pf->limit_value))
                                <code>{{ number_format($pf->limit_value) }}</code>
                            @else
                                <span style="color:#059669; font-weight:700;">Unlimited / Boolean flag</span>
                            @endif
                        </td>
                    </tr>
                </table>

                @if(!empty($pf->config))
                <div class="payload-inspector">
                    <details>
                        <summary>View Feature Config (JSON Payload)</summary>
                        <div class="payload-box">
@php
    $rawCfg = $pf->config;
    if (is_string($rawCfg)) {
        $decodedCfg = json_decode($rawCfg, true);
        echo htmlspecialchars($decodedCfg ? json_encode($decodedCfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : $rawCfg);
    } elseif (is_array($rawCfg)) {
        echo htmlspecialchars(json_encode($rawCfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
@endphp
                        </div>
                    </details>
                </div>
                @endif
            </div>
            @endforeach
        </div>
    @else
        <div style="text-align:center; padding:36px 20px; color:var(--muted); background:#f8fafc; border-radius:12px; border:1px dashed #cbd5e1;">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="opacity:0.4; margin-bottom:8px;"><polyline points="20 6 9 17 4 12"></polyline></svg>
            <div style="font-weight:750; font-size:14px; color:var(--navy);">No Feature Quotas Configured Yet</div>
            <div style="font-size:12px; margin-top:3px;">Choose the features of this plan in the form at the bottom of this page.</div>
        </div>
    @endif
</div>

<!-- Tenant Subscriptions for this Plan -->
<div class="cool-card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:8px;">
        <h3 class="section-title" style="margin:0;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
            Subscribed Tenant Businesses ({{ count($subscriptions) }})
        </h3>
    </div>

    @if(count($subscriptions) > 0)
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Subscription ID</th>
                        <th>Tenant Business</th>
                        <th>Provider</th>
                        <th>Current Period</th>
                        <th>Status</th>
                        <th>Auto Renew</th>
                        <th style="text-align:right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($subscriptions as $sub)
                    <tr>
                        <td><code>{{ $sub->public_id }}</code></td>
                        <td>
                            @if(!empty($sub->business_public_id))
                                <a href="{{ route('platform-admin.businesses.show', $sub->business_public_id) }}" style="font-weight:750; color:var(--blue); text-decoration:none;">
                                    {{ $sub->business_name }}
                                </a>
                            @else
                                <b>{{ $sub->business_name ?? 'Tenant #' . $sub->business_id }}</b>
                            @endif
                        </td>
                        <td>{{ strtoupper($sub->provider ?? 'Gateway') }}</td>
                        <td>
                            @if(!empty($sub->current_period_start) && !empty($sub->current_period_end))
                                <span style="font-size:12px;">
                                    {{ \Carbon\Carbon::parse($sub->current_period_start)->format('d M Y') }} &rarr; {{ \Carbon\Carbon::parse($sub->current_period_end)->format('d M Y') }}
                                </span>
                            @else
                                <span style="color:var(--muted); font-size:12px;">N/A</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $sub->status === 'active' || $sub->status === 'trialing' ? 'active' : 'failed' }}">
                                {{ strtoupper($sub->status) }}
                            </span>
                        </td>
                        <td>
                            <span style="font-size:12px; font-weight:600;">{{ $sub->auto_renew ? 'Yes' : 'No' }}</span>
                        </td>
                        <td style="text-align:right;">
                            @if(!empty($sub->business_public_id))
                                <a href="{{ route('platform-admin.businesses.show', $sub->business_public_id) }}" class="action-icon-btn" title="View Business Tenant">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </a>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div style="text-align:center; padding:28px 16px; color:var(--muted); font-size:13px;">
            No active or historical tenant subscriptions found for this plan.
        </div>
    @endif
</div>

<!-- Recent Orders for this Plan -->
@if(count($orders) > 0)
<div class="cool-card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:8px;">
        <h3 class="section-title" style="margin:0;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            Recent Orders for this Plan ({{ count($orders) }})
        </h3>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Tenant Business</th>
                    <th>Customer</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($orders as $ord)
                <tr>
                    <td><b>{{ $ord->order_number }}</b></td>
                    <td>{{ $ord->business_name ?? 'Tenant #' . $ord->business_id }}</td>
                    <td>{{ $ord->user_name ?? 'Customer' }}</td>
                    <td>
                        <b>{{ $ord->currency }} {{ number_format(($ord->total_minor ?: 0) / 100, 2) }}</b>
                    </td>
                    <td>
                        <span class="badge {{ $ord->status === 'paid' ? 'active' : '' }}">
                            {{ strtoupper($ord->status) }}
                        </span>
                    </td>
                    <td>
                        {{ \Carbon\Carbon::parse($ord->created_at)->format('d M Y, h:i A') }}
                    </td>
                    <td style="text-align:right;">
                        <a href="{{ route('platform-admin.orders.show', $ord->public_id) }}" class="action-icon-btn" title="View Order Details">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<form class="cool-card" id="edit-plan" method="post" action="{{ route('platform-admin.plans.update', $plan->public_id) }}">
    @csrf
    @method('PUT')
    <h3 class="section-title">Change this plan</h3>
    <p class="subtitle">The website, the business panel and the mobile app read these values. Businesses that already paid keep their current period.</p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin:14px 0">
        <label>Name<input class="input" style="width:100%" name="name" maxlength="100" value="{{ old('name', $plan->name) }}" required></label>
        <label>Price ({{ $plan->currency }} per {{ $plan->billing_interval ?: 'month' }})<input class="input" style="width:100%" type="number" min="0" step="0.01" name="price" value="{{ old('price', $plan->price_minor / 100) }}" required></label>
        <label>Trial days<input class="input" style="width:100%" type="number" min="0" max="365" name="trial_days" value="{{ old('trial_days', $plan->trial_days) }}" required></label>
        <label>Status<select class="input" style="width:100%" name="is_active"><option value="1" @selected((bool) old('is_active', $plan->is_active))>Active</option><option value="0" @selected(! (bool) old('is_active', $plan->is_active))>Inactive</option></select></label>
        <label>Highlighted<select class="input" style="width:100%" name="is_featured"><option value="1" @selected((bool) old('is_featured', $plan->is_featured))>Yes</option><option value="0" @selected(! (bool) old('is_featured', $plan->is_featured))>No</option></select></label>
    </div>
    <label>Short description<input class="input" style="width:100%" name="description" maxlength="255" value="{{ old('description', $plan->description) }}"></label>
    <div class="table-wrap" style="margin:14px 0"><table>
        <thead><tr><th>Feature</th><th>Included</th><th>Limit (empty = no fixed limit)</th></tr></thead>
        <tbody>
        @foreach($allFeatures as $feature)
            @php $own = $planFeatures->firstWhere('feature_id', $feature->id); @endphp
            <tr>
                <td>{{ $feature->name }}@if($feature->unit) <small style="color:var(--muted)">({{ $feature->unit }})</small>@endif</td>
                <td><input type="hidden" name="features[{{ $feature->id }}][enabled]" value="0"><input type="checkbox" name="features[{{ $feature->id }}][enabled]" value="1" aria-label="Include {{ $feature->name }}" @checked(old("features.{$feature->id}.enabled", $own?->is_enabled))></td>
                <td>@if($feature->unit || $own?->limit_value !== null)<input class="input" type="number" min="0" name="features[{{ $feature->id }}][limit]" aria-label="Limit for {{ $feature->name }}" value="{{ old("features.{$feature->id}.limit", $own?->limit_value) }}">@else Not needed @endif</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px">
        <label>Add a new feature (optional)<input class="input" style="width:100%" name="new_feature" maxlength="100" value="{{ old('new_feature') }}"></label>
        <label>Reason for this change<input class="input" style="width:100%" name="reason" minlength="10" maxlength="500" value="{{ old('reason') }}" placeholder="At least 10 characters" required></label>
    </div>
    <button class="btn" style="margin-top:14px">Save plan</button>
</form>
@endsection
