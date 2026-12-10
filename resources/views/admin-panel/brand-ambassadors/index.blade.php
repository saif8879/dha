@extends('admin-panel.layout')
@section('title', 'Brand Ambassadors & Subscriptions')

@section('content')
<style>
:root {
    --amb-blue: #1677ff;
    --amb-indigo: #6366f1;
    --amb-purple: #7c3aed;
    --amb-emerald: #059669;
    --amb-amber: #d97706;
}

.hub-header {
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

/* KPI Cards Grid */
.kpi-amb-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}

.kpi-amb-card {
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 18px 20px;
    border-radius: 16px;
    background: #ffffff;
    box-shadow: 0 4px 18px rgba(6, 26, 58, 0.04);
    text-decoration: none;
    cursor: pointer;
    transition: all 0.28s cubic-bezier(0.4, 0, 0.2, 1);
}
.kpi-amb-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 28px rgba(22, 119, 255, 0.12);
}
.kpi-amb-card.active-card {
    background: linear-gradient(135deg, #ffffff 0%, #f0f7ff 100%);
    box-shadow: 0 8px 24px rgba(22, 119, 255, 0.14);
}

.kpi-amb-card .card-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}
.kpi-amb-card .card-head span {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: #64748b;
}
.kpi-amb-card .card-icon {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.kpi-amb-card .card-number {
    font-size: 26px;
    font-weight: 900;
    color: var(--navy);
    line-height: 1;
    margin-bottom: 4px;
}
.kpi-amb-card .card-subtext {
    font-size: 11px;
    color: #64748b;
    font-weight: 500;
}

/* Tabs */
.capsule-tabs {
    display: inline-flex;
    gap: 8px;
    padding: 6px;
    background: #ffffff;
    border-radius: 16px;
    margin-bottom: 22px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.03);
    flex-wrap: wrap;
}
.capsule-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 18px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 750;
    color: #64748b;
    text-decoration: none;
    transition: all 0.2s ease;
}
.capsule-tab-btn:hover {
    color: var(--blue);
    background: #f8fafc;
}
.capsule-tab-btn.active {
    background: #1677ff;
    color: #ffffff;
    box-shadow: 0 4px 14px rgba(22, 119, 255, 0.3);
}
.capsule-tab-badge {
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 800;
    background: rgba(0, 0, 0, 0.06);
}
.capsule-tab-btn.active .capsule-tab-badge {
    background: rgba(255, 255, 255, 0.25);
    color: #ffffff;
}

/* Filter Card */
.filter-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 16px 20px;
    margin-bottom: 22px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.03);
}

/* Ambassador Cards Grid */
.amb-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
    margin-bottom: 24px;
}

.amb-card {
    background: #ffffff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 18px rgba(6, 26, 58, 0.04);
    display: flex;
    flex-direction: column;
    transition: all 0.28s cubic-bezier(0.16, 1, 0.3, 1);
    position: relative;
}
.amb-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 30px rgba(22, 119, 255, 0.12);
}

.amb-media-wrap {
    position: relative;
    width: 100%;
    height: 320px;
    background: #0f172a;
    overflow: hidden;
}
.amb-media-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.4s ease;
}
.amb-card:hover .amb-media-wrap img {
    transform: scale(1.04);
}

.amb-media-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(15, 23, 42, 0.1) 0%, rgba(15, 23, 42, 0.85) 100%);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 14px;
}

.amb-badges-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 6px;
}

.amb-body {
    padding: 16px 18px;
    display: flex;
    flex-direction: column;
    flex: 1;
    justify-content: space-between;
}

.badge-video {
    background: rgba(15, 23, 42, 0.75);
    color: #38bdf8;
    backdrop-filter: blur(4px);
    padding: 3px 8px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.badge-excl {
    background: #fef3c7;
    color: #b45309;
    padding: 3px 9px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.badge-status {
    padding: 3px 9px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
}
.badge-status.available { background: #dcfce7; color: #15803d; }
.badge-status.sold { background: #fee2e2; color: #dc2626; }
.badge-status.archived { background: #f1f5f9; color: #64748b; }

.amb-meta-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 10px;
    margin-top: 10px;
    border-top: 1px solid #f1f5f9;
    font-size: 12px;
}

.cool-table-card {
    background: #ffffff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(6, 26, 58, 0.04);
}

/* Pagination SVG Fix */
.pagination-wrapper nav[role="navigation"] svg,
nav[role="navigation"] svg {
    width: 16px !important;
    height: 16px !important;
    max-width: 16px !important;
    max-height: 16px !important;
    min-width: 16px !important;
    min-height: 16px !important;
    display: inline-block !important;
    vertical-align: middle !important;
}
</style>

<div class="hub-header">
    <div>
        <div class="breadcrumbs">
            <a href="{{ route('platform-admin.dashboard') }}">Dashboard</a>
            <span>/</span>
            <span style="color:var(--blue);">Brand Ambassadors</span>
        </div>
        <h1 class="title" style="margin:0; display:flex; align-items:center; gap:10px;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color:var(--blue);"><circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 1 0-16 0"/></svg>
            Brand Ambassadors & Subscriptions
        </h1>
        <div class="subtitle" style="margin-top:4px;">
            Manage platform digital talent, tenant subscription licenses, monthly credit consumption, and brand kits.
        </div>
    </div>
    <div style="display:flex; gap:10px; align-items:center;">
        <a href="{{ route('platform-admin.brand-ambassadors.create') }}" class="btn" style="display:inline-flex; align-items:center; gap:8px; padding:10px 18px; font-weight:700; border-radius:10px; box-shadow: 0 4px 14px rgba(22, 119, 255, 0.25); text-decoration:none;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Add New Ambassador
        </a>
    </div>
</div>

<!-- KPI Cards -->
<div class="kpi-amb-grid">
    <a href="{{ route('platform-admin.brand-ambassadors.index', ['tab' => 'ambassadors']) }}" class="kpi-amb-card {{ $tab === 'ambassadors' ? 'active-card' : '' }}">
        <div class="card-head">
            <span>Total Talent</span>
            <div class="card-icon" style="background:#eff6ff; color:#1677ff;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </div>
        </div>
        <div class="card-number">{{ number_format($stats['total_ambassadors']) }}</div>
        <div class="card-subtext">{{ $stats['available_ambassadors'] }} Available &bull; {{ $stats['exclusive_ambassadors'] }} Exclusive</div>
    </a>

    <a href="{{ route('platform-admin.brand-ambassadors.index', ['tab' => 'subscriptions']) }}" class="kpi-amb-card {{ $tab === 'subscriptions' ? 'active-card' : '' }}">
        <div class="card-head">
            <span>Active Subscriptions</span>
            <div class="card-icon" style="background:#ecfdf5; color:#059669;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            </div>
        </div>
        <div class="card-number" style="color:#059669;">{{ number_format($stats['active_subscriptions']) }}</div>
        <div class="card-subtext">{{ $stats['total_subscriptions'] }} Total lifetime licenses</div>
    </a>

    <a href="{{ route('platform-admin.brand-ambassadors.index', ['tab' => 'subscriptions', 'status' => 'active']) }}" class="kpi-amb-card">
        <div class="card-head">
            <span>Monthly Credit Rate</span>
            <div class="card-icon" style="background:#fef3c7; color:#d97706;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            </div>
        </div>
        <div class="card-number" style="color:#d97706;">{{ number_format($stats['total_monthly_credits']) }}</div>
        <div class="card-subtext">Active monthly credit generation</div>
    </a>
</div>

<!-- Capsule Tabs -->
<div class="capsule-tabs">
    <a href="{{ route('platform-admin.brand-ambassadors.index', ['tab' => 'ambassadors']) }}" class="capsule-tab-btn {{ $tab === 'ambassadors' ? 'active' : '' }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 1 0-16 0"/></svg>
        Ambassadors Catalog
        <span class="capsule-tab-badge">{{ $stats['total_ambassadors'] }}</span>
    </a>
    <a href="{{ route('platform-admin.brand-ambassadors.index', ['tab' => 'subscriptions']) }}" class="capsule-tab-btn {{ $tab === 'subscriptions' ? 'active' : '' }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
        Tenant Subscriptions
        <span class="capsule-tab-badge">{{ $stats['total_subscriptions'] }}</span>
    </a>
</div>

<!-- Tab 1: Ambassadors Catalog -->
@if($tab === 'ambassadors')
    <!-- Search & Filter Form -->
    <div class="filter-card">
        <form method="GET" action="{{ route('platform-admin.brand-ambassadors.index') }}" style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
            <input type="hidden" name="tab" value="ambassadors">
            <input type="text" name="q" value="{{ $q }}" placeholder="Search by name, industry, tagline..." class="input" style="min-width:280px; flex:1;">
            
            <select name="status" class="input" style="min-width:140px;">
                <option value="all">All Statuses</option>
                <option value="available" {{ $status === 'available' ? 'selected' : '' }}>Available</option>
                <option value="sold" {{ $status === 'sold' ? 'selected' : '' }}>Sold</option>
                <option value="archived" {{ $status === 'archived' ? 'selected' : '' }}>Archived</option>
            </select>

            <select name="exclusivity" class="input" style="min-width:160px;">
                <option value="all">All Exclusivity</option>
                <option value="exclusive" {{ $exclusivity === 'exclusive' ? 'selected' : '' }}>Exclusive Only</option>
                <option value="standard" {{ $exclusivity === 'standard' ? 'selected' : '' }}>Standard Talent</option>
            </select>

            <button type="submit" class="btn">Filter</button>
            @if($q !== '' || ($status && $status !== 'all') || ($exclusivity && $exclusivity !== 'all'))
                <a href="{{ route('platform-admin.brand-ambassadors.index', ['tab' => 'ambassadors']) }}" class="btn secondary">Clear</a>
            @endif
        </form>
    </div>

    @if($ambassadors && $ambassadors->count() > 0)
        <div class="amb-grid">
            @foreach($ambassadors as $amb)
            <div class="amb-card">
                <div class="amb-media-wrap">
                    <img src="{{ $amb->image_url }}" alt="{{ $amb->name }}" loading="lazy">
                    <div class="amb-media-overlay">
                        <div class="amb-badges-top">
                            <span class="badge-status {{ $amb->status }}">{{ strtoupper($amb->status) }}</span>
                            <div style="display:flex; gap:6px;">
                                @if($amb->is_exclusive)
                                    <span class="badge-excl">EXCLUSIVE</span>
                                @endif
                                @if(!empty($amb->video_url))
                                    <span class="badge-video">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                        Video
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div>
                            <span style="font-size:11px; text-transform:uppercase; color:#94a3b8; font-weight:700; letter-spacing:0.5px;">
                                {{ $amb->industry ?: 'Digital Talent' }}
                            </span>
                            <h3 style="margin:2px 0; color:#ffffff; font-size:20px; font-weight:800;">
                                {{ $amb->name }}
                            </h3>
                            <p style="margin:0; font-size:12px; color:#cbd5e1; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                {{ $amb->tagline ?: 'Digital Brand Ambassador' }}
                            </p>
                        </div>
                    </div>
                </div>
                <div class="amb-body">
                    <div>
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                            <span style="font-size:12px; color:var(--muted); font-weight:600;">Pricing Rate:</span>
                            <b style="color:var(--blue); font-size:14px;">{{ number_format($amb->monthly_credits) }} credits/mo</b>
                        </div>
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="font-size:12px; color:var(--muted); font-weight:600;">Active Subscribers:</span>
                            <span style="font-size:12px; font-weight:800; color:{{ $amb->active_subscribers_count > 0 ? '#059669' : '#64748b' }};">
                                {{ $amb->active_subscribers_count }} {{ Str::plural('business', $amb->active_subscribers_count) }}
                            </span>
                        </div>
                        @if(!empty($amb->buyer_business_name))
                            <div style="margin-top:8px; font-size:11px; color:#b45309; background:#fef3c7; padding:4px 8px; border-radius:6px;">
                                <b>Exclusive Buyer:</b> {{ $amb->buyer_business_name }}
                            </div>
                        @endif
                    </div>
                    <div style="margin-top:14px; display:flex; gap:8px; align-items:center;">
                        <a href="{{ route('platform-admin.brand-ambassadors.show', $amb->public_id) }}" class="btn secondary" style="flex:1; text-align:center; display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:8px 10px; font-size:12px; font-weight:700; text-decoration:none; border-radius:8px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            View
                        </a>
                        <a href="{{ route('platform-admin.brand-ambassadors.edit', $amb->public_id) }}" class="btn" style="flex:1; text-align:center; display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:8px 10px; font-size:12px; font-weight:700; text-decoration:none; background:#eff6ff; color:#1677ff; border:1px solid #bfdbfe; border-radius:8px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                            Edit
                        </a>
                        <form method="POST" action="{{ route('platform-admin.brand-ambassadors.destroy', $amb->public_id) }}" onsubmit="return confirm('Are you sure you want to delete ambassador &quot;{{ addslashes($amb->name) }}&quot;? This cannot be undone.');" style="margin:0; display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn danger" style="padding:8px 10px; font-size:12px; font-weight:700; background:#fef2f2; color:#ef4444; border:1px solid #fecaca; display:inline-flex; align-items:center; justify-content:center; border-radius:8px; cursor:pointer;" title="Delete Ambassador">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <div class="pagination-wrapper" style="margin-top:20px;">
            {{ $ambassadors->links() }}
        </div>
    @else
        <div class="cool-table-card" style="padding:60px 20px; text-align:center; color:var(--muted);">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="opacity:0.35; margin-bottom:12px;"><circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 1 0-16 0"/></svg>
            <div style="font-weight:700; font-size:15px; color:var(--navy);">No Brand Ambassadors Found</div>
            <div style="font-size:13px; margin-top:4px;">No ambassadors match your active search or filter criteria.</div>
        </div>
    @endif
@endif

<!-- Tab 2: Subscriptions Directory -->
@if($tab === 'subscriptions')
    <div class="filter-card">
        <form method="GET" action="{{ route('platform-admin.brand-ambassadors.index') }}" style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
            <input type="hidden" name="tab" value="subscriptions">
            <input type="text" name="q" value="{{ $q }}" placeholder="Search by tenant business, ambassador, public ID..." class="input" style="min-width:300px; flex:1;">
            
            <select name="status" class="input" style="min-width:140px;">
                <option value="all">All Statuses</option>
                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                <option value="expired" {{ $status === 'expired' ? 'selected' : '' }}>Expired</option>
            </select>

            <button type="submit" class="btn">Filter</button>
            @if($q !== '' || ($status && $status !== 'all'))
                <a href="{{ route('platform-admin.brand-ambassadors.index', ['tab' => 'subscriptions']) }}" class="btn secondary">Clear</a>
            @endif
        </form>
    </div>

    <div class="cool-table-card">
        @if($subscriptions && $subscriptions->count() > 0)
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Subscription ID</th>
                            <th>Tenant Business</th>
                            <th>Brand Ambassador</th>
                            <th>Monthly Credits</th>
                            <th>Status</th>
                            <th>Period Window</th>
                            <th>Created</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($subscriptions as $sub)
                        <tr>
                            <td>
                                <code>{{ $sub->public_id }}</code>
                            </td>
                            <td>
                                @if(!empty($sub->business_public_id))
                                    <a href="{{ route('platform-admin.businesses.show', $sub->business_public_id) }}" style="font-weight:750; color:var(--blue); text-decoration:none;">
                                        {{ $sub->business_name ?? 'Tenant #' . $sub->business_id }}
                                    </a>
                                @else
                                    <b>{{ $sub->business_name ?? 'Tenant #' . $sub->business_id }}</b>
                                @endif
                                <div style="font-size:11px; color:var(--muted);">ID: {{ $sub->business_public_id ?? $sub->business_id }}</div>
                            </td>
                            <td>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    @if(!empty($sub->ambassador_image_url))
                                        <img src="{{ $sub->ambassador_image_url }}" alt="" style="width:34px; height:34px; border-radius:8px; object-fit:cover;">
                                    @endif
                                    <div>
                                        <a href="{{ route('platform-admin.brand-ambassadors.show', $sub->ambassador_public_id) }}" style="font-weight:750; color:var(--navy); text-decoration:none;">
                                            {{ $sub->ambassador_name }}
                                        </a>
                                        @if($sub->ambassador_is_exclusive)
                                            <span style="font-size:10px; background:#fef3c7; color:#b45309; padding:1px 6px; border-radius:4px; font-weight:800;">EXCLUSIVE</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <b style="color:var(--navy);">{{ number_format($sub->monthly_credits) }} credits/mo</b>
                            </td>
                            <td>
                                <span class="badge {{ $sub->status === 'active' ? 'active' : 'failed' }}">
                                    {{ strtoupper($sub->status) }}
                                </span>
                            </td>
                            <td>
                                <div style="font-size:12px; color:var(--navy); font-weight:600;">
                                    {{ \Carbon\Carbon::parse($sub->current_period_start)->format('d M Y') }} &rarr; {{ \Carbon\Carbon::parse($sub->current_period_end)->format('d M Y') }}
                                </div>
                                <div style="font-size:11px; color:var(--muted);">
                                    @if(\Carbon\Carbon::parse($sub->current_period_end)->isFuture())
                                        Expires {{ \Carbon\Carbon::parse($sub->current_period_end)->diffForHumans() }}
                                    @else
                                        Expired {{ \Carbon\Carbon::parse($sub->current_period_end)->diffForHumans() }}
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span style="font-size:12px; color:var(--muted);">
                                    {{ \Carbon\Carbon::parse($sub->created_at)->format('d M Y, h:i A') }}
                                </span>
                            </td>
                            <td style="text-align:right;">
                                <a href="{{ route('platform-admin.brand-ambassadors.show', $sub->ambassador_public_id) }}" class="action-icon-btn" title="View Ambassador Profile">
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

            <div class="pagination-wrapper" style="padding:16px 20px; border-top:1px solid #edf1f7;">
                {{ $subscriptions->links() }}
            </div>
        @else
            <div style="padding:60px 20px; text-align:center; color:var(--muted);">
                No brand ambassador subscriptions found.
            </div>
        @endif
    </div>
@endif

@endsection