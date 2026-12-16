@extends('admin-panel.layout')
@section('title', 'Credit Wallets & Liquidity')

@section('content')
<style>
/* Modern Glass & Dashboard Variables */
:root {
    --cw-emerald: #059669;
    --cw-blue: #1677ff;
    --cw-cyan: #0284c7;
    --cw-amber: #d97706;
    --cw-purple: #7c3aed;
}

.credits-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 24px;
}

.page-badge-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 20px;
    background: #ecfdf5;
    color: #059669;
    font-size: 12px;
    font-weight: 700;
    border: 1px solid #a7f3d0;
    margin-bottom: 8px;
}

.header-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.btn-nav-action {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 16px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}
.btn-nav-action.primary {
    background: linear-gradient(135deg, #059669 0%, #047857 100%);
    color: #ffffff;
    box-shadow: 0 4px 14px rgba(5, 150, 105, 0.25);
}
.btn-nav-action.primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(5, 150, 105, 0.35);
}
.btn-nav-action.secondary {
    background: #ffffff;
    color: var(--navy);
    border: 1px solid #d9e2ef;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
}
.btn-nav-action.secondary:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
    transform: translateY(-2px);
}

/* KPI Cards Grid */
.kpi-cw-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 18px;
    margin-bottom: 24px;
}

.kpi-cw-card {
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 20px;
    border-radius: 16px;
    background: #ffffff;
    border: 1px solid #e3eaf4;
    box-shadow: 0 4px 20px rgba(6, 26, 58, 0.05);
    transition: all 0.28s cubic-bezier(0.4, 0, 0.2, 1);
}
.kpi-cw-card:hover {
    transform: translateY(-4px);
}

.kpi-cw-card.card-available {
    border-left: 4px solid #059669;
    background: linear-gradient(145deg, #ffffff 0%, #ecfdf5 100%);
}
.kpi-cw-card.card-available:hover {
    box-shadow: 0 14px 28px rgba(5, 150, 105, 0.16);
    border-color: #059669;
}

.kpi-cw-card.card-reserved {
    border-left: 4px solid #d97706;
    background: linear-gradient(145deg, #ffffff 0%, #fffbeb 100%);
}
.kpi-cw-card.card-reserved:hover {
    box-shadow: 0 14px 28px rgba(217, 119, 6, 0.16);
    border-color: #d97706;
}

.kpi-cw-card.card-purchased {
    border-left: 4px solid #0284c7;
    background: linear-gradient(145deg, #ffffff 0%, #f0f9ff 100%);
}
.kpi-cw-card.card-purchased:hover {
    box-shadow: 0 14px 28px rgba(2, 132, 199, 0.16);
    border-color: #0284c7;
}

.kpi-cw-card.card-consumed {
    border-left: 4px solid #7c3aed;
    background: linear-gradient(145deg, #ffffff 0%, #f5f3ff 100%);
}
.kpi-cw-card.card-consumed:hover {
    box-shadow: 0 14px 28px rgba(124, 58, 237, 0.16);
    border-color: #7c3aed;
}

.kpi-cw-card .card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.kpi-cw-card .card-label {
    font-size: 13px;
    font-weight: 700;
    color: var(--navy);
    letter-spacing: 0.2px;
}
.kpi-cw-card .icon-box {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.25s ease;
}

.kpi-cw-card.card-available .icon-box { background: #d1fae5; color: #059669; }
.kpi-cw-card.card-available:hover .icon-box { background: #059669; color: #fff; transform: scale(1.1) rotate(-4deg); }

.kpi-cw-card.card-reserved .icon-box { background: #fef3c7; color: #d97706; }
.kpi-cw-card.card-reserved:hover .icon-box { background: #d97706; color: #fff; transform: scale(1.1) rotate(4deg); }

.kpi-cw-card.card-purchased .icon-box { background: #e0f2fe; color: #0284c7; }
.kpi-cw-card.card-purchased:hover .icon-box { background: #0284c7; color: #fff; transform: scale(1.1) rotate(-4deg); }

.kpi-cw-card.card-consumed .icon-box { background: #ede9fe; color: #7c3aed; }
.kpi-cw-card.card-consumed:hover .icon-box { background: #7c3aed; color: #fff; transform: scale(1.1) rotate(4deg); }

.kpi-cw-card .kpi-val {
    font-size: 28px;
    font-weight: 850;
    color: var(--navy);
    margin: 12px 0 6px;
    line-height: 1.1;
}
.kpi-cw-card .kpi-sub {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 10px;
    border-radius: 12px;
    width: fit-content;
}
.kpi-cw-card.card-available .kpi-sub { color: #065f46; background: #d1fae5; border: 1px solid #a7f3d0; }
.kpi-cw-card.card-reserved .kpi-sub { color: #92400e; background: #fef3c7; border: 1px solid #fde68a; }
.kpi-cw-card.card-purchased .kpi-sub { color: #0369a1; background: #e0f2fe; border: 1px solid #bae6fd; }
.kpi-cw-card.card-consumed .kpi-sub { color: #5b21b6; background: #ede9fe; border: 1px solid #ddd6fe; }

/* Filter Card */
.filter-card {
    background: #ffffff;
    border-radius: 14px;
    padding: 16px 20px;
    border: 1px solid #e3eaf4;
    box-shadow: 0 4px 14px rgba(6, 26, 58, 0.04);
    margin-bottom: 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
}
.filter-form {
    display: flex;
    flex: 1;
    max-width: 480px;
    gap: 10px;
    align-items: center;
}
.search-group {
    flex: 1;
    position: relative;
}
.search-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
}
.search-input {
    width: 100%;
    padding: 10px 14px 10px 42px;
    border-radius: 10px;
    border: 1px solid #d9e2ef;
    font-size: 13px;
    outline: none;
    transition: all 0.2s ease;
}
.search-input:focus {
    border-color: #059669;
    box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.15);
}
.info-rule-tag {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 700;
    color: #475569;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    padding: 8px 14px;
    border-radius: 10px;
}

/* Modern Wallets Table */
.table-card {
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid #e3eaf4;
    box-shadow: 0 4px 20px rgba(6, 26, 58, 0.05);
    overflow: hidden;
}
.table-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px;
    border-bottom: 1px solid #edf1f7;
    background: #fafcff;
}
.table-card-title {
    font-size: 15px;
    font-weight: 800;
    color: var(--navy);
    display: flex;
    align-items: center;
    gap: 8px;
}

.table-wallets {
    width: 100%;
    border-collapse: collapse;
}
.table-wallets th {
    padding: 13px 16px;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: #64748b;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    white-space: nowrap;
    font-weight: 700;
}
.table-wallets td {
    padding: 14px 16px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
    font-size: 13px;
    transition: background 0.15s ease;
}
.table-wallets tbody tr:hover td {
    background: #fbfdff;
}

/* Cell Components */
.avatar-business-wallet {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    background: linear-gradient(135deg, #059669, #047857);
    color: #ffffff;
    font-weight: 800;
    font-size: 13px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 2px 6px rgba(5, 150, 105, 0.2);
}
.business-info {
    display: flex;
    align-items: center;
    gap: 12px;
}
.business-name {
    font-weight: 750;
    color: var(--navy);
    transition: color 0.15s ease;
}
.business-name:hover {
    color: #059669;
}
.business-meta-row {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 3px;
}
.business-id-tag {
    font-size: 10px;
    font-family: monospace;
    color: #64748b;
    background: #f1f5f9;
    padding: 2px 6px;
    border-radius: 6px;
}
.status-mini-tag {
    font-size: 10px;
    font-weight: 700;
    padding: 1px 6px;
    border-radius: 6px;
    text-transform: capitalize;
}
.status-mini-tag.active {
    background: #ecfdf5;
    color: #065f46;
}
.status-mini-tag.suspended {
    background: #fef2f2;
    color: #991b1b;
}

/* Balance display */
.balance-main {
    font-size: 15px;
    font-weight: 850;
    color: #059669;
    font-family: monospace;
    display: flex;
    align-items: center;
    gap: 4px;
}
.balance-cash {
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    margin-top: 2px;
}

.pill-reserved {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 8px;
    border-radius: 8px;
    background: #fef3c7;
    border: 1px solid #fde68a;
    font-size: 11px;
    font-weight: 750;
    color: #b45309;
    font-family: monospace;
}

/* Usage Progress Bar */
.usage-wrap {
    min-width: 170px;
    max-width: 220px;
}
.usage-meta {
    display: flex;
    justify-content: space-between;
    font-size: 11px;
    font-weight: 600;
    color: #64748b;
    margin-bottom: 4px;
}
.progress-bar-bg {
    height: 7px;
    width: 100%;
    background: #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
}
.progress-bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #1677ff, #7c3aed);
    border-radius: 10px;
    transition: width 0.4s ease;
}

.version-pill {
    display: inline-block;
    padding: 2px 7px;
    border-radius: 6px;
    background: #f1f5f9;
    color: #475569;
    font-size: 11px;
    font-family: monospace;
    font-weight: 700;
    border: 1px solid #e2e8f0;
}

/* Actions */
.btn-action-view {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #d4e5fb;
    background: #eef5ff;
    color: #1677ff;
    cursor: pointer;
    transition: all 0.2s ease;
    text-decoration: none;
}
.btn-action-view:hover {
    background: #1677ff;
    color: #ffffff;
    border-color: #1677ff;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(22, 119, 255, 0.3);
}

.btn-action-ai {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #a7f3d0;
    background: #ecfdf5;
    color: #059669;
    cursor: pointer;
    transition: all 0.2s ease;
    text-decoration: none;
}
.btn-action-ai:hover {
    background: #059669;
    color: #ffffff;
    border-color: #059669;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(5, 150, 105, 0.3);
}

/* Empty state */
.empty-state-wrap {
    padding: 60px 20px;
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}
.empty-state-icon {
    width: 64px;
    height: 64px;
    border-radius: 20px;
    background: #ecfdf5;
    color: #059669;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 16px;
}
</style>

<!-- Header Section -->
<div class="credits-header">
    <div>
        <div class="page-badge-pill">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
            Financial Ledger & Liquidity Engine
        </div>
        <h1 class="title" style="display:flex;align-items:center;gap:10px;">
            Credit Wallets & Tenant Liquidity
        </h1>
        <div class="subtitle">Live tenant credit balances, reservation locks, lifetime velocity, and real-time cash valuation. 1 Credit = ₹1.00 platform value.</div>
    </div>
    <div class="header-actions">
        <a href="{{ route('platform-admin.ai') }}" class="btn-nav-action secondary" title="Inspect Provider Dispatch Audits">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            AI Operations
        </a>
        <a href="{{ route('platform-admin.generation-control') }}" class="btn-nav-action secondary" title="Generation Model Rate Cards">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            Generation Control
        </a>
        <a href="{{ route('platform-admin.businesses.index') }}" class="btn-nav-action secondary" title="View All Registered Businesses">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            Tenant Businesses
        </a>
    </div>
</div>

<!-- KPI Cards -->
<div class="kpi-cw-grid">
    <!-- Available Balance -->
    <div class="kpi-cw-card card-available">
        <div class="card-head">
            <span class="card-label">Liquid Credit Balance</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><line x1="12" y1="6" x2="12" y2="8"/><line x1="12" y1="16" x2="12" y2="18"/></svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($summary['total_balance']) }}</div>
        <div>
            <span class="kpi-sub">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                ₹{{ number_format($summary['total_balance']) }} Platform Liquid Value
            </span>
        </div>
    </div>

    <!-- Reserved In Flight -->
    <div class="kpi-cw-card card-reserved">
        <div class="card-head">
            <span class="card-label">Reserved In Flight</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($summary['total_reserved']) }}</div>
        <div>
            <span class="kpi-sub">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                Committed in Dispatch Queue
            </span>
        </div>
    </div>

    <!-- Credits bought with a settled payment -->
    <div class="kpi-cw-card card-purchased">
        <div class="card-head">
            <span class="card-label">Bought by Customers</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($summary['bought']) }}</div>
        <div>
            <span class="kpi-sub">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/></svg>
                ₹{{ number_format($summary['bought_minor'] / 100) }} received · {{ number_format($summary['granted']) }} added without payment
            </span>
        </div>
    </div>

    <!-- Lifetime Consumed -->
    <div class="kpi-cw-card card-consumed">
        <div class="card-head">
            <span class="card-label">Lifetime Burned</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($summary['total_consumed']) }}</div>
        <div>
            <span class="kpi-sub">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 10h-1.26A8 8 0 1 0 9 20h9a5 5 0 0 0 0-10z"/></svg>
                ₹{{ number_format($summary['total_consumed']) }} · AI runs and add-ons
            </span>
        </div>
    </div>
</div>

<!-- Search & Filter Bar -->
<div class="filter-card">
    <form method="GET" action="{{ route('platform-admin.credits') }}" class="filter-form">
        <div class="search-group">
            <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Search business name or public ID..." class="search-input">
        </div>
        <button type="submit" class="btn" style="display:inline-flex;align-items:center;gap:6px;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            Search
        </button>
        @if(!empty($q))
            <a href="{{ route('platform-admin.credits') }}" class="btn secondary" style="display:inline-flex;align-items:center;gap:6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                Clear
            </a>
        @endif
    </form>

    <div class="info-rule-tag">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
        <span>Platform Rule: <b>1 Credit = ₹1 · $1 = 80 credits</b> · Total Wallets: <b>{{ number_format($summary['wallets_count']) }}</b></span>
    </div>
</div>

<!-- Wallets Table Card -->
<div class="table-card">
    <div class="table-card-head">
        <div class="table-card-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
            Tenant Wallets Ledger
            <span style="font-size:12px;font-weight:700;color:var(--muted);margin-left:6px;">({{ $wallets->total() }} tenants)</span>
        </div>
        <div style="font-size:12px;color:var(--muted);font-weight:600;">
            Showing page {{ $wallets->currentPage() }} of {{ $wallets->lastPage() }}
        </div>
    </div>

    @if($wallets->count() > 0)
        <div class="table-wrap">
            <table class="table-wallets">
                <thead>
                    <tr>
                        <th>Tenant Business</th>
                        <th>Available Balance</th>
                        <th>Reserved</th>
                        <th>Consumption Velocity</th>
                        <th>Cash Valuation</th>
                        <th>Lock Ver.</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($wallets as $w)
                        @php
                            $bizName = $w->business_name ?? $w->name ?? 'Business #' . $w->business_id;
                            $bizInitial = strtoupper(substr($bizName, 0, 1));
                            $consumed = (int)($w->lifetime_consumed ?? 0);
                            // The same rule as the owner's wallet page: used credits out of all credits the business ever had.
                            $everHad = $consumed + max(0, (int)$w->balance);
                            $ratio = $everHad > 0 ? min(100, round(($consumed / $everHad) * 100)) : 0;
                            $cashVal = (int)$w->balance; // 1 credit = ₹1
                        @endphp
                        <tr>
                            <!-- Tenant Business -->
                            <td>
                                <div class="business-info">
                                    <div class="avatar-business-wallet">{{ $bizInitial }}</div>
                                    <div>
                                        @if(!empty($w->public_id))
                                            <a href="{{ route('platform-admin.businesses.show', $w->public_id) }}" class="business-name">
                                                {{ $bizName }}
                                            </a>
                                        @else
                                            <span class="business-name">{{ $bizName }}</span>
                                        @endif
                                        <div class="business-meta-row">
                                            <span class="business-id-tag">{{ $w->public_id ?? 'ID: ' . $w->business_id }}</span>
                                            @if(!empty($w->business_status))
                                                <span class="status-mini-tag {{ $w->business_status }}">{{ $w->business_status }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Available Balance -->
                            <td>
                                <div class="balance-main">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><line x1="12" y1="6" x2="12" y2="8"/><line x1="12" y1="16" x2="12" y2="18"/></svg>
                                    {{ number_format($w->balance) }}
                                </div>
                                <div class="balance-cash">≈ ₹{{ number_format($cashVal) }}</div>
                            </td>

                            <!-- Reserved Balance -->
                            <td>
                                @if(($w->reserved_balance ?? 0) > 0)
                                    <span class="pill-reserved">
                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                        {{ number_format($w->reserved_balance) }} locked
                                    </span>
                                @else
                                    <span style="color:#94a3b8;font-size:12px;font-family:monospace;">0</span>
                                @endif
                            </td>

                            <!-- Usage Velocity Bar -->
                            <td>
                                <div class="usage-wrap">
                                    <div class="usage-meta">
                                        <span>Burned: <b>{{ number_format($consumed) }}</b></span>
                                        <span>Bought: <b>{{ number_format($w->bought) }}</b></span>
                                    </div>
                                    <div style="font-size:11px;color:#64748b;margin-bottom:4px;">Added without payment: <b>{{ number_format($w->granted) }}</b></div>
                                    <div class="progress-bar-bg" title="{{ $ratio }}% of all credits used">
                                        <div class="progress-bar-fill" style="width: {{ $ratio }}%;"></div>
                                    </div>
                                    <div style="font-size:10px;color:#94a3b8;margin-top:3px;text-align:right;">
                                        {{ $ratio }}% utilized
                                    </div>
                                </div>
                            </td>

                            <!-- Valuation -->
                            <td>
                                <span style="font-weight:800;font-size:14px;color:#0f172a;">
                                    ₹{{ number_format($cashVal) }}
                                </span>
                            </td>

                            <!-- Concurrency Version -->
                            <td>
                                <span class="version-pill">v{{ $w->version ?? 1 }}</span>
                            </td>

                            <!-- Actions -->
                            <td style="text-align:right;">
                                <div style="display:inline-flex;align-items:center;gap:6px;">
                                    @if(!empty($w->public_id))
                                        <a href="{{ route('platform-admin.businesses.show', $w->public_id) }}" class="btn-action-view" title="View Business Overview">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </a>
                                    @endif

                                    @if(!empty($w->public_id))
                                        <a href="{{ route('platform-admin.businesses.show', $w->public_id) }}#credits" class="btn secondary" style="padding:6px 11px;font-size:12px;white-space:nowrap;">Add / adjust credits</a>
                                    @endif

                                    <a href="{{ route('platform-admin.ai', ['q' => $bizName]) }}" class="btn-action-ai" title="View AI Operations for {{ $bizName }}">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="padding:16px 20px;border-top:1px solid #edf1f7;">
            {{ $wallets->links() }}
        </div>
    @else
        <div class="empty-state-wrap">
            <div class="empty-state-icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </div>
            <div style="font-size:16px;font-weight:800;color:var(--navy);margin-bottom:6px;">No Credit Wallets Found</div>
            <div style="font-size:13px;color:#64748b;max-width:380px;margin-bottom:18px;">No tenant wallets match your search keyword. Clear the search input to view all business ledgers.</div>
            <a href="{{ route('platform-admin.credits') }}" class="btn secondary">Reset Search</a>
        </div>
    @endif
</div>
@endsection