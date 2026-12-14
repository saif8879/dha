@extends('admin-panel.layout')
@section('title', 'Orders & Payments')

@section('content')
<style>
:root {
    --ord-blue: #1677ff;
    --ord-emerald: #059669;
    --ord-amber: #d97706;
    --ord-purple: #7c3aed;
    --ord-rose: #e11d48;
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
.kpi-ord-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}

.kpi-ord-card {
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
.kpi-ord-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 28px rgba(22, 119, 255, 0.12);
}
.kpi-ord-card.active-card {
    background: linear-gradient(135deg, #ffffff 0%, #f0f7ff 100%);
    box-shadow: 0 8px 24px rgba(22, 119, 255, 0.14);
}

.kpi-ord-card .card-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}
.kpi-ord-card .card-head span {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: #64748b;
}
.kpi-ord-card .card-icon {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.kpi-ord-card .card-number {
    font-size: 26px;
    font-weight: 900;
    color: var(--navy);
    line-height: 1;
    margin-bottom: 4px;
}
.kpi-ord-card .card-subtext {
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

.cool-table-card {
    background: #ffffff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(6, 26, 58, 0.04);
}

.type-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.type-credit { background: #eff6ff; color: #1d4ed8; }
.type-sub { background: #f3e8ff; color: #7e22ce; }

.provider-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    background: #f1f5f9;
    color: #334155;
}
</style>

<div class="hub-header">
    <div>
        <div class="breadcrumbs">
            <a href="{{ route('platform-admin.dashboard') }}">Dashboard</a>
            <span>/</span>
            <span style="color:var(--blue);">Orders & Payments</span>
        </div>
        <h1 class="title" style="margin:0; display:flex; align-items:center; gap:10px;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color:var(--blue);"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            Platform Orders & Payments Hub
        </h1>
        <div class="subtitle" style="margin-top:4px;">
            Audit platform customer orders, subscription upgrades, credit pack purchases, and payment transactions.
        </div>
    </div>
</div>

<!-- KPI Cards -->
<div class="kpi-ord-grid">
    <a href="{{ route('platform-admin.orders.index', ['tab' => 'orders']) }}" class="kpi-ord-card {{ $tab === 'orders' ? 'active-card' : '' }}">
        <div class="card-head">
            <span>Total Orders</span>
            <div class="card-icon" style="background:#eff6ff; color:#1677ff;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            </div>
        </div>
        <div class="card-number">{{ number_format($stats['total_orders']) }}</div>
        <div class="card-subtext">{{ $stats['paid_orders'] }} Paid &bull; {{ $stats['pending_orders'] }} Pending</div>
    </a>

    <a href="{{ route('platform-admin.orders.index', ['tab' => 'orders', 'status' => 'paid']) }}" class="kpi-ord-card">
        <div class="card-head">
            <span>Paid Revenue</span>
            <div class="card-icon" style="background:#ecfdf5; color:#059669;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </div>
        </div>
        <div class="card-number" style="color:#059669;">₹{{ number_format($stats['total_revenue_minor'] / 100, 2) }}</div>
        <div class="card-subtext">{{ $stats['settled_orders'] }} {{ \Illuminate\Support\Str::plural('order', $stats['settled_orders']) }} with a settled payment</div>
    </a>

    <a href="{{ route('platform-admin.orders.index', ['tab' => 'orders', 'status' => 'pending']) }}" class="kpi-ord-card">
        <div class="card-head">
            <span>Pending Orders</span>
            <div class="card-icon" style="background:#fef3c7; color:#d97706;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
        </div>
        <div class="card-number" style="color:#d97706;">{{ number_format($stats['pending_orders']) }}</div>
        <div class="card-subtext">Awaiting payment or settlement</div>
    </a>

    <a href="{{ route('platform-admin.orders.index', ['tab' => 'payments']) }}" class="kpi-ord-card {{ $tab === 'payments' ? 'active-card' : '' }}">
        <div class="card-head">
            <span>Gateway Payments</span>
            <div class="card-icon" style="background:#f3e8ff; color:#7c3aed;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
            </div>
        </div>
        <div class="card-number" style="color:#7c3aed;">{{ number_format($stats['total_payments']) }}</div>
        <div class="card-subtext">{{ $stats['paid_payments'] }} Settled Transactions</div>
    </a>

    <a href="{{ route('platform-admin.orders.index', ['tab' => 'invoices']) }}" class="kpi-ord-card {{ $tab === 'invoices' ? 'active-card' : '' }}">
        <div class="card-head">
            <span>Invoices Generated</span>
            <div class="card-icon" style="background:#f0fdf4; color:#16a34a;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            </div>
        </div>
        <div class="card-number" style="color:#16a34a;">{{ number_format($stats['total_invoices']) }}</div>
        <div class="card-subtext">₹{{ number_format(($stats['invoiced_revenue_minor'] ?? 0) / 100, 2) }} Invoiced Value</div>
    </a>
</div>

@if($stats['unreconciled_orders'] > 0)
<div class="card" role="status" style="margin-bottom:16px;border-left:4px solid #d97706;background:#fffbeb">{{ $stats['unreconciled_orders'] }} paid {{ \Illuminate\Support\Str::plural('order', $stats['unreconciled_orders']) }} (₹{{ number_format($stats['unreconciled_minor'] / 100, 2) }}) without a settled payment and invoice. They are not counted as revenue. <a href="{{ route('platform-admin.orders.index', ['tab' => 'orders', 'status' => 'unreconciled']) }}">Show them and record the payments</a></div>
@endif

@if($open['overdue'] + $open['invoices'] + $open['subscriptions'] > 0)
<div class="card" role="status" style="margin-bottom:16px;border-left:4px solid #1677ff;display:flex;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap">
    <div>
        <b>Can be fixed automatically:</b> {{ $open['overdue'] }} unpaid past the time limit · {{ $open['invoices'] }} settled without an invoice · {{ $open['subscriptions'] }} settled plan {{ \Illuminate\Support\Str::plural('order', $open['subscriptions']) }} without a subscription.
        @unless($schedulerRunning)<div style="color:#b45309;margin-top:4px">The server has not run its scheduled tasks in the last 5 minutes, so overdue orders do not close by themselves. Check the cron entry for <code>php artisan schedule:run</code>.</div>@endunless
    </div>
    <form method="post" action="{{ route('platform-admin.orders.reconcile') }}">@csrf<button class="btn">Fix now</button></form>
</div>
@endif

<!-- Capsule Tabs -->
<div class="capsule-tabs">
    <a href="{{ route('platform-admin.orders.index', ['tab' => 'orders']) }}" class="capsule-tab-btn {{ $tab === 'orders' ? 'active' : '' }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
        All Orders
        <span class="capsule-tab-badge">{{ $stats['total_orders'] }}</span>
    </a>
    <a href="{{ route('platform-admin.orders.index', ['tab' => 'payments']) }}" class="capsule-tab-btn {{ $tab === 'payments' ? 'active' : '' }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
        Payments Ledger
        <span class="capsule-tab-badge">{{ $stats['total_payments'] }}</span>
    </a>
    <a href="{{ route('platform-admin.orders.index', ['tab' => 'invoices']) }}" class="capsule-tab-btn {{ $tab === 'invoices' ? 'active' : '' }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
        Invoices
        <span class="capsule-tab-badge">{{ $stats['total_invoices'] }}</span>
    </a>
</div>

<!-- Tab 1: All Orders -->
@if($tab === 'orders')
    <div class="filter-card">
        <form method="GET" action="{{ route('platform-admin.orders.index') }}" style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
            <input type="hidden" name="tab" value="orders">
            <input type="text" name="q" value="{{ $q }}" placeholder="Search by order #, business, user name/email..." class="input" style="min-width:280px; flex:1;">
            
            <select name="status" class="input" style="min-width:140px;">
                <option value="all">All Statuses</option>
                <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>Paid</option>
                <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="pending_payment" {{ $status === 'pending_payment' ? 'selected' : '' }}>Pending Payment</option>
                <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>Failed</option>
                <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                <option value="expired" {{ $status === 'expired' ? 'selected' : '' }}>Expired</option>
                <option value="unreconciled" {{ $status === 'unreconciled' ? 'selected' : '' }}>Paid, payment missing</option>
            </select>

            <select name="order_type" class="input" style="min-width:160px;">
                <option value="all">All Order Types</option>
                <option value="credit_pack" {{ $orderType === 'credit_pack' ? 'selected' : '' }}>Credit Pack</option>
                <option value="subscription_change" {{ $orderType === 'subscription_change' ? 'selected' : '' }}>Subscription Change</option>
            </select>

            <button type="submit" class="btn">Filter</button>
            @if($q !== '' || ($status && $status !== 'all') || ($orderType && $orderType !== 'all'))
                <a href="{{ route('platform-admin.orders.index', ['tab' => 'orders']) }}" class="btn secondary">Clear</a>
            @endif
        </form>
    </div>

    <div class="cool-table-card">
        @if($orders && $orders->count() > 0)
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Order Details</th>
                            <th>Tenant Business</th>
                            <th>Placed By</th>
                            <th>Order Type</th>
                            <th>Total Amount</th>
                            <th>Order Status</th>
                            <th>Payment Gateway</th>
                            <th>Created Date</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orders as $ord)
                        <tr>
                            <td>
                                <div style="font-weight:800; color:var(--navy); font-size:13px;">
                                    {{ $ord->order_number }}
                                </div>
                                <div style="font-size:11px; color:var(--muted); font-family:monospace;">
                                    {{ $ord->public_id }}
                                </div>
                            </td>
                            <td>
                                @if(!empty($ord->business_public_id))
                                    <a href="{{ route('platform-admin.businesses.show', $ord->business_public_id) }}" style="font-weight:750; color:var(--blue); text-decoration:none;">
                                        {{ $ord->business_name ?? 'Tenant #' . $ord->business_id }}
                                    </a>
                                @else
                                    <b>{{ $ord->business_name ?? 'Tenant #' . $ord->business_id }}</b>
                                @endif
                            </td>
                            <td>
                                <div style="font-weight:600; color:var(--ink);">{{ $ord->user_name ?? 'Customer' }}</div>
                                <div style="font-size:11px; color:var(--muted);">{{ $ord->user_email }}</div>
                            </td>
                            <td>
                                <span class="type-pill {{ $ord->order_type === 'credit_pack' ? 'type-credit' : 'type-sub' }}">
                                    {{ ucwords(str_replace('_', ' ', $ord->order_type ?: 'Order')) }}
                                </span>
                            </td>
                            <td>
                                <b style="font-size:14px; color:var(--navy);">
                                    {{ $ord->currency ?? 'INR' }} {{ number_format(($ord->total_minor ?: 0) / 100, 2) }}
                                </b>
                            </td>
                            <td>
                                @php $st = strtolower($ord->status ?? 'pending'); @endphp
                                <span class="badge {{ $st === 'paid' ? 'active' : (in_array($st, ['failed', 'cancelled', 'expired'], true) ? 'failed' : '') }}">
                                    {{ strtoupper($ord->status) }}
                                </span>
                            </td>
                            <td>
                                @if(!empty($ord->latest_payment_provider))
                                    <span class="provider-badge">
                                        💳 {{ strtoupper($ord->latest_payment_provider) }}
                                    </span>
                                    <div style="font-size:10px; color:var(--muted); margin-top:2px;">
                                        Status: <b>{{ strtoupper($ord->latest_payment_status ?? 'N/A') }}</b>
                                    </div>
                                @else
                                    <span style="font-size:11px; color:var(--muted); font-style:italic;">No gateway log</span>
                                @endif
                            </td>
                            <td>
                                <div style="font-size:12px; color:var(--navy); font-weight:600;">
                                    {{ \Carbon\Carbon::parse($ord->created_at)->format('d M Y') }}
                                </div>
                                <div style="font-size:11px; color:var(--muted);">
                                    {{ \Carbon\Carbon::parse($ord->created_at)->format('h:i A') }} ({{ \Carbon\Carbon::parse($ord->created_at)->diffForHumans() }})
                                </div>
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

            <div class="pagination-wrapper" style="padding:16px 20px; border-top:1px solid #edf1f7;">
                {{ $orders->links() }}
            </div>
        @else
            <div style="padding:60px 20px; text-align:center; color:var(--muted);">
                <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="opacity:0.35; margin-bottom:12px;"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                <div style="font-weight:700; font-size:15px; color:var(--navy);">No Orders Found</div>
                <div style="font-size:13px; margin-top:4px;">No customer orders match your active filter criteria.</div>
            </div>
        @endif
    </div>
@endif

<!-- Tab 2: Payments Ledger -->
@if($tab === 'payments')
    <div class="filter-card">
        <form method="GET" action="{{ route('platform-admin.orders.index') }}" style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
            <input type="hidden" name="tab" value="payments">
            <input type="text" name="q" value="{{ $q }}" placeholder="Search by payment ID, provider ID, order #, business..." class="input" style="min-width:300px; flex:1;">
            
            <select name="status" class="input" style="min-width:140px;">
                <option value="all">All Statuses</option>
                <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>Paid</option>
                <option value="initiated" {{ $status === 'initiated' ? 'selected' : '' }}>Initiated</option>
                <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>Failed</option>
            </select>

            <button type="submit" class="btn">Filter</button>
            @if($q !== '' || ($status && $status !== 'all'))
                <a href="{{ route('platform-admin.orders.index', ['tab' => 'payments']) }}" class="btn secondary">Clear</a>
            @endif
        </form>
    </div>

    <div class="cool-table-card">
        @if($payments && $payments->count() > 0)
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Order Number</th>
                            <th>Tenant Business</th>
                            <th>Gateway Provider</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Method</th>
                            <th>Created / Paid</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $pmt)
                        <tr>
                            <td>
                                <code>{{ $pmt->public_id }}</code>
                            </td>
                            <td>
                                @if(!empty($pmt->order_public_id))
                                    <a href="{{ route('platform-admin.orders.show', $pmt->order_public_id) }}" style="font-weight:750; color:var(--blue); text-decoration:none;">
                                        {{ $pmt->order_number ?? 'Order #' . $pmt->order_id }} &rarr;
                                    </a>
                                @else
                                    <b>{{ $pmt->order_number ?? 'Order #' . $pmt->order_id }}</b>
                                @endif
                            </td>
                            <td>
                                @if(!empty($pmt->business_public_id))
                                    <a href="{{ route('platform-admin.businesses.show', $pmt->business_public_id) }}" style="font-weight:700; color:var(--navy); text-decoration:none;">
                                        {{ $pmt->business_name ?? 'Tenant #' . $pmt->business_id }}
                                    </a>
                                @else
                                    {{ $pmt->business_name ?? 'Tenant #' . $pmt->business_id }}
                                @endif
                            </td>
                            <td>
                                <span class="provider-badge">
                                    {{ strtoupper($pmt->provider) }}
                                </span>
                            </td>
                            <td>
                                <b style="font-size:13px; color:var(--navy);">
                                    {{ $pmt->currency }} {{ number_format(($pmt->amount_minor ?: 0) / 100, 2) }}
                                </b>
                            </td>
                            <td>
                                @php $pst = strtolower($pmt->status ?? 'initiated'); @endphp
                                <span class="badge {{ $pst === 'paid' ? 'active' : ($pst === 'failed' ? 'failed' : '') }}">
                                    {{ strtoupper($pmt->status) }}
                                </span>
                            </td>
                            <td>
                                <span style="font-size:12px; color:var(--ink); font-weight:600;">
                                    {{ $pmt->method ? strtoupper($pmt->method) : 'N/A' }}
                                </span>
                            </td>
                            <td>
                                <div style="font-size:12px; color:var(--navy); font-weight:600;">
                                    {{ \Carbon\Carbon::parse($pmt->created_at)->format('d M Y, h:i A') }}
                                </div>
                                <div style="font-size:11px; color:var(--muted);">
                                    {{ \Carbon\Carbon::parse($pmt->created_at)->diffForHumans() }}
                                </div>
                            </td>
                            <td style="text-align:right;">
                                <div style="display:flex; align-items:center; justify-content:flex-end; gap:6px; flex-wrap:nowrap;">
                                    @if(strtolower($pmt->status ?? '') === 'paid')
                                        @if(!empty($pmt->invoice_public_id))
                                            <a href="{{ route('platform-admin.invoices.show', $pmt->invoice_public_id) }}" class="action-icon-btn" title="View Invoice {{ $pmt->invoice_number }}" style="color:var(--blue); background:#eff6ff;">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                                    <polyline points="14 2 14 8 20 8"></polyline>
                                                    <line x1="16" y1="13" x2="8" y2="13"></line>
                                                    <line x1="16" y1="17" x2="8" y2="17"></line>
                                                </svg>
                                            </a>
                                            <a href="{{ route('platform-admin.invoices.download', $pmt->invoice_public_id) }}" class="action-icon-btn" title="Download Invoice PDF" style="color:#059669; background:#ecfdf5;">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                    <polyline points="7 10 12 15 17 10"></polyline>
                                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                                </svg>
                                            </a>
                                        @else
                                            <form method="POST" action="{{ route('platform-admin.invoices.generate', $pmt->public_id) }}" style="display:inline-block; margin:0;">
                                                @csrf
                                                <button type="submit" class="btn" style="padding:4px 10px; font-size:11px; font-weight:750; background:#059669; border-color:#059669; color:#ffffff; display:inline-flex; align-items:center; gap:5px; border-radius:8px; cursor:pointer;" title="Generate Tax Invoice for this paid payment">
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                                        <polyline points="14 2 14 8 20 8"></polyline>
                                                        <line x1="12" y1="18" x2="12" y2="12"></line>
                                                        <line x1="9" y1="15" x2="15" y2="15"></line>
                                                    </svg>
                                                    Generate Invoice
                                                </button>
                                            </form>
                                        @endif
                                    @endif

                                    @if(!empty($pmt->order_public_id))
                                        <a href="{{ route('platform-admin.orders.show', $pmt->order_public_id) }}" class="action-icon-btn" title="View Order & Payment Details">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pagination-wrapper" style="padding:16px 20px; border-top:1px solid #edf1f7;">
                {{ $payments->links() }}
            </div>
        @else
            <div style="padding:60px 20px; text-align:center; color:var(--muted);">
                <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="opacity:0.35; margin-bottom:12px;"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                <div style="font-weight:700; font-size:15px; color:var(--navy);">No Payments Found</div>
                <div style="font-size:13px; margin-top:4px;">No gateway transactions match your active filter criteria.</div>
            </div>
        @endif
    </div>
@endif

<!-- Tab 3: Invoices -->
@if($tab === 'invoices')
    <div class="filter-card">
        <form method="GET" action="{{ route('platform-admin.orders.index') }}" style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
            <input type="hidden" name="tab" value="invoices">
            <input type="text" name="q" value="{{ $q }}" placeholder="Search by invoice #, order #, business name..." class="input" style="min-width:300px; flex:1;">
            
            <button type="submit" class="btn">Filter</button>
            @if($q !== '')
                <a href="{{ route('platform-admin.orders.index', ['tab' => 'invoices']) }}" class="btn secondary">Clear</a>
            @endif
        </form>
    </div>

    <div class="cool-table-card">
        @if($invoices && $invoices->count() > 0)
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Invoice Number</th>
                            <th>Order Number</th>
                            <th>Tenant Business</th>
                            <th>Amount</th>
                            <th>Payment Gateway &amp; Ref</th>
                            <th>Invoice Date</th>
                            <th>Status</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoices as $inv)
                        <tr>
                            <td>
                                <a href="{{ route('platform-admin.invoices.show', $inv->public_id) }}" style="display:inline-flex; align-items:center; gap:6px; font-weight:800; color:var(--blue); text-decoration:none;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                                    {{ $inv->invoice_number }}
                                </a>
                            </td>
                            <td>
                                @if(!empty($inv->order_public_id))
                                    <a href="{{ route('platform-admin.orders.show', $inv->order_public_id) }}" style="font-weight:700; color:var(--navy); text-decoration:none;">
                                        {{ $inv->order_number ?? 'Order #' . $inv->order_id }} &rarr;
                                    </a>
                                @else
                                    <b>{{ $inv->order_number ?? 'Order #' . $inv->order_id }}</b>
                                @endif
                            </td>
                            <td>
                                @if(!empty($inv->business_public_id))
                                    <a href="{{ route('platform-admin.businesses.show', $inv->business_public_id) }}" style="font-weight:700; color:var(--navy); text-decoration:none;">
                                        {{ $inv->business_name ?? 'Tenant #' . $inv->business_id }}
                                    </a>
                                @else
                                    {{ $inv->business_name ?? 'Tenant #' . $inv->business_id }}
                                @endif
                            </td>
                            <td>
                                <b style="font-size:13px; color:var(--navy);">
                                    {{ $inv->currency ?? 'INR' }} {{ number_format(($inv->total_minor ?: 0) / 100, 2) }}
                                </b>
                            </td>
                            <td>
                                <span class="provider-badge">
                                    💳 {{ strtoupper($inv->payment_provider ?? 'ONLINE') }}
                                </span>
                                @if(!empty($inv->payment_provider_id))
                                    <div style="font-size:10px; color:var(--muted); margin-top:2px; font-family:monospace;">
                                        Ref: {{ $inv->payment_provider_id }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div style="font-size:12px; color:var(--navy); font-weight:600;">
                                    {{ \Carbon\Carbon::parse($inv->invoice_date ?? $inv->created_at)->format('d M Y') }}
                                </div>
                                <div style="font-size:11px; color:var(--muted);">
                                    {{ \Carbon\Carbon::parse($inv->created_at)->diffForHumans() }}
                                </div>
                            </td>
                            <td>
                                <span class="badge active">
                                    {{ strtoupper($inv->status ?? 'PAID') }}
                                </span>
                            </td>
                            <td style="text-align:right;">
                                <div style="display:flex; align-items:center; justify-content:flex-end; gap:6px;">
                                    <a href="{{ route('platform-admin.invoices.show', $inv->public_id) }}" class="action-icon-btn" title="View Details & Preview Invoice" style="color:var(--blue); background:#eff6ff;">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                    </a>
                                    <a href="{{ route('platform-admin.invoices.download', $inv->public_id) }}" class="action-icon-btn" title="Download Invoice PDF" style="color:#059669; background:#ecfdf5;">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                            <polyline points="7 10 12 15 17 10"></polyline>
                                            <line x1="12" y1="15" x2="12" y2="3"></line>
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pagination-wrapper" style="padding:16px 20px; border-top:1px solid #edf1f7;">
                {{ $invoices->links() }}
            </div>
        @else
            <div style="padding:60px 20px; text-align:center; color:var(--muted);">
                <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="opacity:0.35; margin-bottom:12px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                <div style="font-weight:700; font-size:15px; color:var(--navy);">No Invoices Found</div>
                <div style="font-size:13px; margin-top:4px;">Invoices will appear here once generated for settled customer payments.</div>
            </div>
        @endif
    </div>
@endif

@endsection