@extends('admin-panel.layout')
@section('title', 'Order - ' . $order->order_number)

@section('content')
<style>
.order-show-header {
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

.kpi-ord-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}
@media (max-width: 900px) {
    .kpi-ord-summary {
        grid-template-columns: 1fr 1fr;
    }
}

.cool-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 22px;
    box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04);
    margin-bottom: 22px;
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
    gap: 10px;
}
.section-title svg {
    color: var(--blue);
}

.order-show-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
    margin-bottom: 22px;
}
@media (max-width: 960px) {
    .order-show-grid {
        grid-template-columns: 1fr;
    }
}

.meta-table {
    width: 100%;
    border-collapse: collapse;
}
.meta-table tr:hover td, .meta-table tr:hover th {
    background: #f8fbff;
}
.meta-table th {
    width: 34%;
    font-size: 12px;
    color: var(--muted);
    padding: 10px 8px;
    border-bottom: 1px solid #f1f5f9;
    font-weight: 600;
    text-align: left;
}
.meta-table td {
    padding: 10px 8px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13px;
    color: var(--ink);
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

.payment-record-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 20px;
    margin-bottom: 16px;
    transition: all 0.2s ease;
}
.payment-record-card:hover {
    border-color: #93c5fd;
    box-shadow: 0 4px 16px rgba(22, 119, 255, 0.08);
}
.payment-record-card:last-child {
    margin-bottom: 0;
}

.provider-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 9px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 800;
    background: #f1f5f9;
    color: #334155;
    text-transform: uppercase;
}

.payload-inspector {
    margin-top: 14px;
    border-top: 1px dashed #e2e8f0;
    padding-top: 12px;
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
    max-height: 320px;
    overflow-y: auto;
    white-space: pre-wrap;
    word-break: break-all;
}
</style>

<div class="order-show-header">
    <div>
        <div class="breadcrumbs">
            <a href="{{ route('platform-admin.dashboard') }}">Dashboard</a>
            <span>/</span>
            <a href="{{ route('platform-admin.orders.index') }}">Orders & Payments</a>
            <span>/</span>
            <span style="color:var(--blue);">{{ $order->order_number }}</span>
        </div>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <h1 class="title" style="margin:0;">Order #{{ $order->order_number }}</h1>
            <span class="type-pill {{ $order->order_type === 'credit_pack' ? 'type-credit' : 'type-sub' }}">
                {{ ucwords(str_replace('_', ' ', $order->order_type ?: 'Order')) }}
            </span>
            @php $st = strtolower($order->status ?? 'pending'); @endphp
            <span class="badge {{ $st === 'paid' ? 'active' : (in_array($st, ['failed', 'cancelled', 'expired'], true) ? 'failed' : '') }}" style="font-size:11px; padding:3px 10px;">
                {{ strtoupper($order->status) }}
            </span>
        </div>
        <div class="subtitle" style="margin-top:4px;">
            Public ID: <b>{{ $order->public_id }}</b> &bull; Placed {{ \Carbon\Carbon::parse($order->created_at)->format('d M Y, h:i A') }} ({{ \Carbon\Carbon::parse($order->created_at)->diffForHumans() }})
        </div>
    </div>
    <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
        @if(isset($invoices) && count($invoices) > 0)
            <a href="{{ route('platform-admin.invoices.show', $invoices->first()->public_id) }}" class="btn secondary" style="font-size:13px; display:inline-flex; align-items:center; gap:6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                View Invoice
            </a>
            <a href="{{ route('platform-admin.invoices.download', $invoices->first()->public_id) }}" class="btn" style="font-size:13px; display:inline-flex; align-items:center; gap:6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                Download Invoice
            </a>
        @endif
        <a href="{{ route('platform-admin.orders.index') }}" class="btn secondary" style="font-size:13px;">
            &larr; Back to Orders List
        </a>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="kpi-ord-summary">
    <div class="card kpi" style="border-top: 3px solid var(--blue);">
        <span>Order Amount</span>
        <b style="color:var(--blue); font-size:22px;">
            {{ $order->currency ?? 'INR' }} {{ number_format(($order->total_minor ?: 0) / 100, 2) }}
        </b>
        <span style="font-size:11px;">Subtotal: {{ $order->currency }} {{ number_format(($order->subtotal_minor ?: 0) / 100, 2) }}</span>
    </div>
    <div class="card kpi" style="border-top: 3px solid {{ $st === 'paid' ? '#10b981' : '#f59e0b' }};">
        <span>Settlement Status</span>
        <b style="font-size:20px; color:{{ $st === 'paid' ? '#059669' : '#d97706' }};">
            {{ strtoupper($order->status) }}
        </b>
        <span style="font-size:11px;">{{ count($payments) }} payment {{ Str::plural('attempt', count($payments)) }}</span>
    </div>
    <div class="card kpi" style="border-top: 3px solid #8b5cf6;">
        <span>Tenant Business</span>
        <b style="font-size:16px; color:#7c3aed; text-overflow:ellipsis; overflow:hidden; white-space:nowrap;">
            {{ $order->business_name ?? 'Tenant #' . $order->business_id }}
        </b>
        <span style="font-size:11px;">Placed by: {{ $order->user_name ?? 'Staff' }}</span>
    </div>
    <div class="card kpi" style="border-top: 3px solid #06b6d4;">
        <span>Order Type</span>
        <b style="font-size:16px; color:#0891b2;">
            {{ ucwords(str_replace('_', ' ', $order->order_type ?: 'Standard')) }}
        </b>
        <span style="font-size:11px;">
            {{ !empty($order->plan_name) ? 'Plan: ' . $order->plan_name : 'Credit Package' }}
        </span>
    </div>
</div>

@if($payments->where('status', 'paid')->isEmpty() && $order->total_minor > 0)
<form class="cool-card" id="record-payment" method="post" action="{{ route('platform-admin.orders.payments.store', $order->public_id) }}">
    @csrf
    <h3 class="section-title">Record a received payment</h3>
    <p class="subtitle">{{ $st === 'paid' ? 'This order is marked paid but has no settled payment. Recording it creates the payment and the invoice. Credits or plan are not added again.' : 'Use this only after the money has arrived. The order becomes paid, the credits or plan are added, and the invoice is created.' }}</p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin:14px 0">
        <label>Method<select class="input" style="width:100%" name="method">@foreach(['bank_transfer' => 'Bank transfer', 'upi' => 'UPI', 'card' => 'Card', 'cash' => 'Cash', 'cheque' => 'Cheque'] as $value => $label)<option value="{{ $value }}" @selected(old('method') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label>Payment reference<input class="input" style="width:100%" name="reference" minlength="3" maxlength="100" value="{{ old('reference') }}" required></label>
        <label>Paid on<input class="input" style="width:100%" type="date" name="paid_on" max="{{ now()->toDateString() }}" value="{{ old('paid_on', now()->toDateString()) }}" required></label>
        <label>Reason<input class="input" style="width:100%" name="reason" minlength="10" maxlength="500" value="{{ old('reason') }}" placeholder="At least 10 characters" required></label>
    </div>
    <button class="btn">Record payment</button>
</form>
@endif

<!-- Order Overview Grid -->
<div class="order-show-grid">
    <!-- Card 1: Order Information & Financial Breakdown -->
    <div class="cool-card">
        <h3 class="section-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            Order Information & Financial Breakdown
        </h3>
        <table class="meta-table">
            <tr>
                <th>Order Number:</th>
                <td><b>{{ $order->order_number }}</b></td>
            </tr>
            <tr>
                <th>Public Reference ID:</th>
                <td><code>{{ $order->public_id }}</code></td>
            </tr>
            <tr>
                <th>Database ID:</th>
                <td>#{{ $order->id }}</td>
            </tr>
            <tr>
                <th>Order Type:</th>
                <td>
                    <span class="type-pill {{ $order->order_type === 'credit_pack' ? 'type-credit' : 'type-sub' }}">
                        {{ ucwords(str_replace('_', ' ', $order->order_type ?: 'Order')) }}
                    </span>
                </td>
            </tr>
            @if(!empty($order->plan_name))
            <tr>
                <th>Target Plan:</th>
                <td>
                    <b>{{ $order->plan_name }}</b>
                    @if(!empty($order->plan_price_minor))
                        <span style="font-size:11px; color:var(--muted);">({{ $order->plan_currency }} {{ number_format($order->plan_price_minor / 100, 2) }})</span>
                    @endif
                </td>
            </tr>
            @endif
            <tr>
                <th>Subtotal:</th>
                <td>{{ $order->currency }} {{ number_format(($order->subtotal_minor ?: 0) / 100, 2) }}</td>
            </tr>
            <tr>
                <th>Tax Charged:</th>
                <td>{{ $order->currency }} {{ number_format(($order->tax_minor ?: 0) / 100, 2) }}</td>
            </tr>
            <tr>
                <th>Discount:</th>
                <td>
                    @if($order->discount_minor > 0)
                        <span style="color:#059669; font-weight:700;">- {{ $order->currency }} {{ number_format($order->discount_minor / 100, 2) }}</span>
                    @else
                        {{ $order->currency }} 0.00
                    @endif
                </td>
            </tr>
            <tr>
                <th>Grand Total:</th>
                <td>
                    <b style="font-size:15px; color:var(--navy);">
                        {{ $order->currency }} {{ number_format(($order->total_minor ?: 0) / 100, 2) }}
                    </b>
                </td>
            </tr>
            <tr>
                <th>Order Status:</th>
                <td>
                    <span class="badge {{ $st === 'paid' ? 'active' : (in_array($st, ['failed', 'cancelled', 'expired'], true) ? 'failed' : '') }}">
                        {{ strtoupper($order->status) }}
                    </span>
                </td>
            </tr>
            @if(!empty($order->coupon_code))
            <tr>
                <th>Coupon Code:</th>
                <td>
                    <span style="background:#fef3c7; color:#b45309; padding:2px 8px; border-radius:6px; font-weight:800; font-family:monospace;">
                        {{ $order->coupon_code }}
                    </span>
                    <span style="font-size:11px; color:var(--muted); margin-left:4px;">
                        ({{ in_array($order->coupon_discount_type, ['percentage', 'percent'], true) ? (($order->coupon_discount_basis_points ?? ($order->coupon_discount_value * 100)) / 100).'% off' : 'Fixed discount' }})
                    </span>
                </td>
            </tr>
            @endif
            <tr>
                <th>Placed Timestamp:</th>
                <td>
                    {{ \Carbon\Carbon::parse($order->created_at)->format('d M Y, h:i A') }}
                    <span style="font-size:11px; color:var(--muted);">({{ \Carbon\Carbon::parse($order->created_at)->diffForHumans() }})</span>
                </td>
            </tr>
            <tr>
                <th>Last Updated:</th>
                <td>{{ \Carbon\Carbon::parse($order->updated_at)->format('d M Y, h:i A') }}</td>
            </tr>
        </table>
    </div>

    <!-- Card 2: Tenant & Customer Profile -->
    <div class="cool-card">
        <h3 class="section-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M12 6h.01"/><path d="M12 10h.01"/><path d="M12 14h.01"/><path d="M16 10h.01"/><path d="M16 14h.01"/><path d="M8 10h.01"/><path d="M8 14h.01"/></svg>
            Tenant Business & Customer Account
        </h3>
        <table class="meta-table">
            <tr>
                <th>Business Tenant:</th>
                <td>
                    @if(!empty($order->business_public_id))
                        <a href="{{ route('platform-admin.businesses.show', $order->business_public_id) }}" style="font-weight:750; color:var(--blue); text-decoration:none;">
                            {{ $order->business_name }} &rarr;
                        </a>
                        <div style="font-size:11px; color:var(--muted);">Tenant ID: {{ $order->business_public_id }}</div>
                    @else
                        <b>{{ $order->business_name ?? 'Tenant #' . $order->business_id }}</b>
                    @endif
                </td>
            </tr>
            <tr>
                <th>Business Email:</th>
                <td>{{ $order->business_email ?: 'N/A' }}</td>
            </tr>
            <tr>
                <th>Business Phone:</th>
                <td>{{ $order->business_phone ? (!empty($order->business_phone_country_code) ? $order->business_phone_country_code . ' ' : '') . $order->business_phone : 'N/A' }}</td>
            </tr>
            <tr>
                <th>Tenant Status:</th>
                <td>
                    <span class="badge {{ $order->business_status === 'active' ? 'active' : '' }}">
                        {{ strtoupper($order->business_status ?? 'ACTIVE') }}
                    </span>
                </td>
            </tr>
            <tr>
                <th>Customer / User:</th>
                <td>
                    <b>{{ $order->user_name ?? 'N/A' }}</b>
                    <div style="font-size:11px; color:var(--muted);">User ID: #{{ $order->user_id }}</div>
                </td>
            </tr>
            <tr>
                <th>Customer Email:</th>
                <td>
                    @if(!empty($order->user_email))
                        <a href="mailto:{{ $order->user_email }}" style="color:var(--blue);">
                            {{ $order->user_email }}
                        </a>
                    @else
                        <span style="color:var(--muted);">N/A</span>
                    @endif
                </td>
            </tr>
            <tr>
                <th>Customer Phone:</th>
                <td>{{ $order->user_phone ? (!empty($order->user_mobile_country_code) ? $order->user_mobile_country_code . ' ' : '') . $order->user_phone : 'N/A' }}</td>
            </tr>
        </table>
    </div>
</div>

<!-- All Payments & Transactions Section -->
<div class="cool-card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:8px;">
        <div>
            <h3 class="section-title" style="margin:0;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                Gateway Payments & Transaction Records
                <span style="font-size:12px; font-weight:700; color:var(--muted); background:#f1f5f9; padding:2px 8px; border-radius:12px;">{{ count($payments) }}</span>
            </h3>
            <div style="font-size:12px; color:var(--muted); margin-top:4px;">
                Complete audit of all payment attempts, gateway transaction IDs, webhook receipts, and raw response payloads for this order.
            </div>
        </div>
    </div>

    @if(count($payments) > 0)
        <div>
            @foreach($payments as $index => $pmt)
            <div class="payment-record-card">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <span style="font-size:13px; font-weight:800; color:var(--navy);">
                            Payment Attempt #{{ $index + 1 }}
                        </span>
                        <span class="provider-badge">
                            💳 {{ strtoupper($pmt->provider) }}
                        </span>
                        @php $pst = strtolower($pmt->status ?? 'initiated'); @endphp
                        <span class="badge {{ $pst === 'paid' ? 'active' : ($pst === 'failed' ? 'failed' : '') }}">
                            {{ strtoupper($pmt->status) }}
                        </span>
                    </div>
                    <div>
                        <b style="font-size:16px; color:var(--navy);">
                            {{ $pmt->currency }} {{ number_format(($pmt->amount_minor ?: 0) / 100, 2) }}
                        </b>
                    </div>
                </div>

                <table class="meta-table">
                    <tr>
                        <th style="width:25%;">Payment Public ID:</th>
                        <td><code>{{ $pmt->public_id }}</code> (DB ID: #{{ $pmt->id }})</td>
                    </tr>
                    <tr>
                        <th>Provider Payment ID:</th>
                        <td>
                            @if(!empty($pmt->provider_payment_id))
                                <code>{{ $pmt->provider_payment_id }}</code>
                            @else
                                <span style="color:var(--muted); font-style:italic;">Not issued</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Provider Order ID:</th>
                        <td>
                            @if(!empty($pmt->provider_order_id))
                                <code>{{ $pmt->provider_order_id }}</code>
                            @else
                                <span style="color:var(--muted); font-style:italic;">N/A</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Payment Method:</th>
                        <td><b>{{ $pmt->method ? strtoupper($pmt->method) : 'Online Gateway' }}</b></td>
                    </tr>
                    <tr>
                        <th>Created / Initiated:</th>
                        <td>
                            {{ \Carbon\Carbon::parse($pmt->created_at)->format('d M Y, h:i:s A') }}
                            <span style="font-size:11px; color:var(--muted);">({{ \Carbon\Carbon::parse($pmt->created_at)->diffForHumans() }})</span>
                        </td>
                    </tr>
                    @if(!empty($pmt->paid_at))
                    <tr>
                        <th>Paid At:</th>
                        <td>
                            <b style="color:#059669;">{{ \Carbon\Carbon::parse($pmt->paid_at)->format('d M Y, h:i:s A') }}</b>
                            <span style="font-size:11px; color:var(--muted);">({{ \Carbon\Carbon::parse($pmt->paid_at)->diffForHumans() }})</span>
                        </td>
                    </tr>
                    @endif
                    @if(!empty($pmt->failed_at))
                    <tr>
                        <th>Failed At:</th>
                        <td>
                            <span style="color:#dc2626; font-weight:700;">{{ \Carbon\Carbon::parse($pmt->failed_at)->format('d M Y, h:i:s A') }}</span>
                            @if(!empty($pmt->failure_reason))
                                <div style="font-size:12px; color:#dc2626; margin-top:2px;"><b>Reason:</b> {{ $pmt->failure_reason }}</div>
                            @endif
                        </td>
                    </tr>
                    @endif
                </table>

                <!-- Raw Gateway Provider Payload Inspector -->
                @if(!empty($pmt->provider_payload))
                <div class="payload-inspector">
                    <details>
                        <summary>View Raw Provider Gateway Payload (JSON)</summary>
                        <div class="payload-box">
@php
    $rawPayload = $pmt->provider_payload;
    if (is_string($rawPayload)) {
        $decoded = json_decode($rawPayload, true);
        echo htmlspecialchars($decoded ? json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : $rawPayload);
    } elseif (is_array($rawPayload)) {
        echo htmlspecialchars(json_encode($rawPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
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
        <div style="text-align:center; padding:36px 20px; color:var(--muted);">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="opacity:0.35; margin-bottom:8px;"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
            <div style="font-weight:700; font-size:14px;">No Gateway Transactions Recorded</div>
            <div style="font-size:12px; opacity:0.8;">No payment attempts or gateway webhooks have been logged for this order.</div>
        </div>
    @endif
</div>

<!-- Linked Wallet Credit Transactions (if any) -->
@if(isset($creditTransactions) && count($creditTransactions) > 0)
<div class="cool-card">
    <h3 class="section-title">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
        Credit Wallet Settlement & Ledger
    </h3>
    <table class="meta-table">
        <thead>
            <tr style="background:#f8fafc;">
                <th>Transaction ID</th>
                <th>Type / Direction</th>
                <th>Credits Added</th>
                <th>Balance Progression</th>
                <th>Description</th>
                <th>Timestamp</th>
            </tr>
        </thead>
        <tbody>
            @foreach($creditTransactions as $ctx)
            <tr>
                <td><code>{{ $ctx->public_id }}</code></td>
                <td>
                    <span style="font-size:11px; font-weight:800; background:#ecfdf5; color:#059669; padding:2px 8px; border-radius:6px; text-transform:uppercase;">
                        {{ $ctx->direction }} &bull; {{ $ctx->transaction_type }}
                    </span>
                </td>
                <td>
                    <b style="color:#059669; font-size:14px;">+{{ number_format($ctx->credits) }} credits</b>
                </td>
                <td>
                    <span style="font-size:12px; color:var(--muted);">
                        {{ number_format($ctx->balance_before) }} &rarr; <b style="color:var(--navy);">{{ number_format($ctx->balance_after) }}</b>
                    </span>
                </td>
                <td>{{ $ctx->description }}</td>
                <td>
                    {{ \Carbon\Carbon::parse($ctx->created_at)->format('d M Y, h:i A') }}
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<!-- Tax Invoices Section -->
<div class="cool-card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:8px;">
        <div>
            <h3 class="section-title" style="margin:0;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                Tax Invoices
                <span style="font-size:12px; font-weight:700; color:var(--muted); background:#f1f5f9; padding:2px 8px; border-radius:12px;">{{ count($invoices ?? []) }}</span>
            </h3>
            <div style="font-size:12px; color:var(--muted); margin-top:4px;">
                Official standard tax invoices generated for settled payments on this order.
            </div>
        </div>
    </div>

    @if(isset($invoices) && count($invoices) > 0)
        <table class="meta-table">
            <thead>
                <tr style="background:#f8fafc;">
                    <th>Invoice Number</th>
                    <th>Date</th>
                    <th>Amount</th>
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
                    <td>{{ \Carbon\Carbon::parse($inv->invoice_date ?? $inv->created_at)->format('d M Y') }}</td>
                    <td><b style="color:var(--navy);">{{ $inv->currency ?? 'INR' }} {{ number_format(($inv->total_minor ?: 0) / 100, 2) }}</b></td>
                    <td><span class="badge active">{{ strtoupper($inv->status ?? 'PAID') }}</span></td>
                    <td style="text-align:right;">
                        <div style="display:flex; align-items:center; justify-content:flex-end; gap:6px;">
                            <a href="{{ route('platform-admin.invoices.show', $inv->public_id) }}" class="action-icon-btn" title="View Details & Preview" style="color:var(--blue); background:#eff6ff;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </a>
                            <a href="{{ route('platform-admin.invoices.download', $inv->public_id) }}" class="action-icon-btn" title="Download PDF" style="color:#059669; background:#ecfdf5;">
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
    @else
        <div style="text-align:center; padding:30px 20px; color:var(--muted);">
            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="opacity:0.35; margin-bottom:8px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            <div style="font-weight:700; font-size:13px;">No Invoices Generated Yet</div>
            <div style="font-size:12px; opacity:0.8; margin-top:2px;">Invoices can be generated once a payment for this order is marked paid.</div>
        </div>
    @endif
</div>

@endsection
