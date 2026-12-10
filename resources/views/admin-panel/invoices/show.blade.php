@extends('admin-panel.layout')
@section('title', 'Invoice - ' . $invoice->invoice_number)

@section('content')
<style>
:root {
    --inv-blue: #1677ff;
    --inv-emerald: #059669;
    --inv-navy: #0f172a;
}

.inv-page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 24px;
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
    color: var(--inv-blue);
}

.inv-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}

/* Stats Cards */
.inv-meta-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 14px;
    margin-bottom: 24px;
}
.inv-meta-card {
    background: #ffffff;
    border-radius: 14px;
    padding: 16px 20px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
    border: 1px solid #eef2f6;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.inv-meta-card .label {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #64748b;
    margin-bottom: 6px;
}
.inv-meta-card .val {
    font-size: 20px;
    font-weight: 800;
    color: var(--inv-navy);
    line-height: 1.2;
}
.inv-meta-card .sub {
    font-size: 11px;
    color: #94a3b8;
    margin-top: 4px;
    font-weight: 500;
}

/* Authentic Paper Invoice Container */
.paper-container {
    display: flex;
    justify-content: center;
    margin-bottom: 40px;
}
.paper-sheet {
    background: #ffffff;
    width: 100%;
    max-width: 860px;
    padding: 44px 48px;
    border-radius: 14px;
    box-shadow: 0 10px 40px rgba(15, 23, 42, 0.08);
    border: 1px solid #e2e8f0;
    color: #1e293b;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
}

.paper-sheet table {
    width: 100%;
    border-collapse: collapse;
}

.paper-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    border-bottom: 2px solid var(--inv-blue);
    padding-bottom: 20px;
    margin-bottom: 24px;
}
.brand-name {
    font-size: 26px;
    font-weight: 900;
    color: var(--inv-navy);
    letter-spacing: -0.5px;
}
.brand-name span {
    color: var(--inv-blue);
}
.brand-sub {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    color: #64748b;
    letter-spacing: 0.5px;
    margin-top: 2px;
}

.paper-inv-title {
    font-size: 24px;
    font-weight: 900;
    color: var(--inv-navy);
    text-transform: uppercase;
    letter-spacing: 1px;
    text-align: right;
    margin-bottom: 6px;
}

.paid-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #a7f3d0;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.8px;
    text-transform: uppercase;
}

/* Two-column Box */
.parties-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 24px;
}
.party-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 16px 18px;
}
.party-title {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: var(--inv-blue);
    margin-bottom: 8px;
    padding-bottom: 6px;
    border-bottom: 1px solid #e2e8f0;
}

/* Transaction Banner */
.paper-txn-banner {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 10px;
    padding: 12px 18px;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 12px;
    margin-bottom: 24px;
}
.paper-txn-item span {
    font-size: 10.5px;
    color: #64748b;
    display: block;
    margin-bottom: 2px;
}
.paper-txn-item strong {
    font-size: 12px;
    color: var(--inv-navy);
    font-weight: 700;
}

/* Sheet Table */
.sheet-table {
    width: 100%;
    margin-bottom: 22px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    overflow: hidden;
}
.sheet-table th {
    background: #f1f5f9;
    color: #0f172a;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 12px 14px;
    border-bottom: 1px solid #cbd5e1;
}
.sheet-table td {
    padding: 14px;
    font-size: 12px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
}

/* Totals Layout */
.sheet-totals-section {
    display: grid;
    grid-template-columns: 1.1fr 0.9fr;
    gap: 20px;
    margin-bottom: 24px;
}
.words-card {
    background: #f8fafc;
    border-left: 3px solid var(--inv-blue);
    border-radius: 0 8px 8px 0;
    padding: 12px 16px;
    height: fit-content;
}
.words-title {
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    color: #0f172a;
    margin-bottom: 4px;
}
.words-content {
    font-size: 12px;
    font-style: italic;
    color: #334155;
    font-weight: 600;
}

.totals-summary-card {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
    background: #ffffff;
}
.totals-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 16px;
    font-size: 12px;
    color: #475569;
    border-bottom: 1px solid #f1f5f9;
}
.totals-row.grand {
    background: #0f172a;
    color: #ffffff;
    font-size: 14px;
    font-weight: 800;
    padding: 12px 16px;
    border-bottom: none;
}

/* Footer elements */
.sheet-footer {
    display: grid;
    grid-template-columns: 1.2fr 0.8fr;
    gap: 20px;
    border-top: 1px solid #e2e8f0;
    padding-top: 20px;
    margin-top: 20px;
}
.sheet-terms h6 {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    color: #475569;
    margin: 0 0 6px 0;
}
.sheet-terms p {
    font-size: 10.5px;
    color: #64748b;
    line-height: 1.45;
    margin: 0;
}
.sheet-sign {
    text-align: right;
}
.sign-line {
    border-top: 1px dashed #94a3b8;
    display: inline-block;
    padding-top: 6px;
    min-width: 180px;
    font-size: 11px;
    font-weight: 800;
    color: #0f172a;
    margin-top: 35px;
}

@media print {
    body * {
        visibility: hidden;
    }
    .paper-sheet, .paper-sheet * {
        visibility: visible;
    }
    .paper-sheet {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        max-width: 100%;
        padding: 0;
        box-shadow: none;
        border: none;
    }
}
</style>

<div class="inv-page-header">
    <div>
        <div class="breadcrumbs">
            <a href="{{ route('platform-admin.dashboard') }}">Dashboard</a>
            <span>&bull;</span>
            <a href="{{ route('platform-admin.orders.index', ['tab' => 'invoices']) }}">Invoices</a>
            <span>&bull;</span>
            <span>{{ $invoice->invoice_number }}</span>
        </div>
        <div style="display:flex; align-items:center; gap:12px;">
            <h1 style="margin:0; font-size:24px; font-weight:900; color:var(--navy);">
                Invoice {{ $invoice->invoice_number }}
            </h1>
            <span class="paid-pill">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                Paid
            </span>
        </div>
    </div>

    <div class="inv-actions">
        <a href="{{ route('platform-admin.orders.index', ['tab' => 'invoices']) }}" class="btn secondary">
            &larr; Back to Invoices
        </a>
        <button onclick="window.print()" class="btn secondary" style="display:inline-flex; align-items:center; gap:6px;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
            Print
        </button>
        <a href="{{ route('platform-admin.invoices.download', $invoice->public_id) }}" class="btn" style="display:inline-flex; align-items:center; gap:8px;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
            Download PDF
        </a>
    </div>
</div>

<!-- Meta KPI Summary -->
<div class="inv-meta-grid">
    <div class="inv-meta-card">
        <div class="label">Total Amount Paid</div>
        <div class="val" style="color:var(--inv-emerald);">
            {{ $invoice->currency ?? 'INR' }} {{ number_format(($invoice->total_minor ?: 0) / 100, 2) }}
        </div>
        <div class="sub">Settled &bull; {{ \Carbon\Carbon::parse($invoice->paid_at ?? $invoice->created_at)->format('d M Y, h:i A') }}</div>
    </div>
    <div class="inv-meta-card">
        <div class="label">Payment Gateway</div>
        <div class="val" style="font-size:17px; text-transform:uppercase;">
            💳 {{ $payment->provider ?? 'Gateway' }}
        </div>
        <div class="sub">Txn ID: <code>{{ $payment->provider_payment_id ?? $payment->public_id ?? 'N/A' }}</code></div>
    </div>
    <div class="inv-meta-card">
        <div class="label">Billed Business</div>
        <div class="val" style="font-size:16px;">
            {{ $business->name ?? 'Customer' }}
        </div>
        <div class="sub">{{ $business->email ?? ($user->email ?? 'N/A') }}</div>
    </div>
    <div class="inv-meta-card">
        <div class="label">Linked Order</div>
        <div class="val" style="font-size:15px;">
            @if(!empty($order->public_id))
                <a href="{{ route('platform-admin.orders.show', $order->public_id) }}" style="color:var(--inv-blue); text-decoration:none;">
                    {{ $order->order_number ?? 'Order #' . $order->id }} &rarr;
                </a>
            @else
                {{ $order->order_number ?? 'Order #' . $order->id }}
            @endif
        </div>
        <div class="sub">Type: {{ ucwords(str_replace('_', ' ', $order->order_type ?? 'Subscription')) }}</div>
    </div>
</div>

<!-- Authentic Live Invoice Paper Preview -->
<div class="paper-container">
    <div class="paper-sheet">
        <!-- Header -->
        <div class="paper-header">
            <div>
                @php
                    $logoSrc = file_exists(public_path('assets/images/logo-mark.png')) 
                        ? asset('assets/images/logo-mark.png') 
                        : asset('assets/images/logo.png');
                @endphp
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 8px;">
                    <img src="{{ $logoSrc }}" alt="Dhanode" style="height: 46px; width: auto; display: block;">
                    <div style="font-size: 28px; font-weight: 900; color: #0f172a; letter-spacing: -0.5px; line-height: 1;">
                        Dhanode
                    </div>
                </div>
                <div style="font-size:11px; color:#64748b; line-height:1.45;">
                    <strong style="color: #334155;">Dhanode Technologies Llp</strong><br>
                    Website: www.dhanode.com &bull; Support: support@dhanode.com<br>
                    GSTIN: 27AABCD1234E1Z5 &bull; CIN: U72900MH2024PTC123456
                </div>
            </div>
            <div style="text-align:right;">
                <div class="paper-inv-title">Tax Invoice</div>
                <div style="margin-bottom:8px;">
                    <span class="paid-pill">Status: Paid</span>
                </div>
                <div style="font-size:12px; color:#334155; line-height:1.45;">
                    <strong>Invoice No:</strong> {{ $invoice->invoice_number }}<br>
                    <strong>Invoice Date:</strong> {{ \Carbon\Carbon::parse($invoice->invoice_date ?? $invoice->created_at)->format('d M Y') }}<br>
                    <strong>Paid Date:</strong> {{ \Carbon\Carbon::parse($invoice->paid_at ?? $invoice->created_at)->format('d M Y, h:i A') }}
                </div>
            </div>
        </div>

        <!-- Supplier & Buyer Info Boxes -->
        <div class="parties-grid">
            <div class="party-box">
                <div class="party-title">Sold By (Supplier)</div>
                <div style="font-size:12.5px; font-weight:700; color:#0f172a; margin-bottom:3px;">
                    Dhanode Technologies Llp
                </div>
                <div style="font-size:11.5px; color:#64748b; line-height:1.4; margin-bottom:6px;">
                    HQ Tech Hub, Level 4, Business Bay Complex<br>
                    Mumbai, Maharashtra - 400051, India
                </div>
                <div style="font-size:11.5px; color:#334155;">
                    <strong>GSTIN / Tax ID:</strong> 27AABCD1234E1Z5<br>
                    <strong>State:</strong> Maharashtra (Code: 27)<br>
                    <strong>Email:</strong> billing@dhanode.com
                </div>
            </div>

            <div class="party-box">
                <div class="party-title">Billed To (Customer)</div>
                @php
                    $bDetails = is_array($invoice->billing_details) ? $invoice->billing_details : json_decode($invoice->billing_details ?? '[]', true);
                    $bizName = $bDetails['business_name'] ?? ($business->name ?? 'Valued Business Customer');
                    $legalName = $bDetails['legal_name'] ?? ($business->legal_name ?? null);
                    $userName = $bDetails['user_name'] ?? ($user->name ?? 'Account Owner');
                    $userEmail = $bDetails['user_email'] ?? ($business->email ?? ($user->email ?? 'N/A'));
                    $userPhone = $bDetails['user_phone'] ?? ($business->phone ?? ($user->mobile ?? 'N/A'));
                    $gstNumber = $bDetails['gst_number'] ?? ($business->gst_number ?? null);
                    $address = $bDetails['address'] ?? null;
                @endphp
                <div style="font-size:12.5px; font-weight:700; color:#0f172a; margin-bottom:3px;">
                    {{ $bizName }} @if($legalName && $legalName !== $bizName)<span style="font-size:11px; color:#64748b; font-weight:normal;">({{ $legalName }})</span>@endif
                </div>
                <div style="font-size:11.5px; color:#334155; line-height:1.4; margin-bottom:4px;">
                    <strong>Contact:</strong> {{ $userName }} &bull; {{ $userEmail }}<br>
                    <strong>Phone:</strong> {{ $userPhone }}
                </div>
                @if(!empty($address))
                    <div style="font-size:11.5px; color:#64748b; margin-bottom:4px;">
                        {{ $address }}
                    </div>
                @endif
                <div style="font-size:11.5px; color:#334155;">
                    <strong>GSTIN:</strong> {{ $gstNumber ?: 'Unregistered / Consumer' }}
                </div>
            </div>
        </div>

        <!-- Transaction Details Banner -->
        <div class="paper-txn-banner">
            <div class="paper-txn-item">
                <span>Order Number</span>
                <strong>{{ $order->order_number ?? 'N/A' }}</strong>
            </div>
            <div class="paper-txn-item">
                <span>Gateway Provider</span>
                <strong>{{ strtoupper($payment->provider ?? 'GATEWAY') }}</strong>
            </div>
            <div class="paper-txn-item">
                <span>Transaction Ref ID</span>
                <strong style="font-family:monospace;">{{ $payment->provider_payment_id ?? ($payment->public_id ?? 'VERIFIED') }}</strong>
            </div>
            <div class="paper-txn-item">
                <span>Payment Method</span>
                <strong>{{ strtoupper($payment->method ?? 'ONLINE') }}</strong>
            </div>
        </div>

        <!-- Line Items Table -->
        <table class="sheet-table">
            <thead>
                <tr>
                    <th style="width:5%; text-align:center;">#</th>
                    <th style="width:45%; text-align:left;">Service Description</th>
                    <th style="width:12%; text-align:center;">SAC Code</th>
                    <th style="width:8%; text-align:center;">Qty</th>
                    <th style="width:15%; text-align:right;">Unit Price</th>
                    <th style="width:15%; text-align:right;">Amount ({{ $invoice->currency ?? 'INR' }})</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $curr = $invoice->currency ?? 'INR';
                    $subtotal = ($invoice->subtotal_minor ?: 0) / 100;
                    $tax = ($invoice->tax_minor ?: 0) / 100;
                    $total = ($invoice->total_minor ?: 0) / 100;

                    $itemTitle = 'Subscription Service';
                    if (!empty($order->order_type)) {
                        if ($order->order_type === 'plan_subscription') {
                            $itemTitle = ($plan->name ?? 'Platform Plan') . ' - Subscription';
                        } elseif ($order->order_type === 'credit_pack') {
                            $itemTitle = 'AI & Automation Credit Pack';
                        } else {
                            $itemTitle = ucwords(str_replace('_', ' ', $order->order_type));
                        }
                    }
                @endphp
                <tr>
                    <td style="text-align:center; color:#64748b;">1</td>
                    <td>
                        <strong style="color:#0f172a;">{{ $itemTitle }}</strong>
                        <div style="font-size:11px; color:#64748b; margin-top:3px;">
                            Digital Software-as-a-Service subscription access for Dhanode platform.
                        </div>
                    </td>
                    <td style="text-align:center; color:#64748b; font-family:monospace;">998314</td>
                    <td style="text-align:center; font-weight:600;">1</td>
                    <td style="text-align:right; font-weight:600;">{{ number_format($subtotal, 2) }}</td>
                    <td style="text-align:right; font-weight:800; color:#0f172a;">{{ number_format($subtotal, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Totals & Words Section -->
        <div class="sheet-totals-section">
            <div>
                <div class="words-card">
                    <div class="words-title">Amount in Words:</div>
                    <div class="words-content">{{ $amountInWords ?? 'Nine Hundred Ninety Nine Rupees Only' }}</div>
                </div>
                <div style="font-size:10px; color:#64748b; line-height:1.4; margin-top:8px; padding-left:4px;">
                    * All rates are inclusive of applicable taxes under the Goods and Services Tax Act.
                </div>
            </div>

            <div class="totals-summary-card">
                <div class="totals-row">
                    <span>Subtotal (Taxable Value)</span>
                    <strong>{{ $curr }} {{ number_format($subtotal, 2) }}</strong>
                </div>
                @php
                    $cgst = $tax > 0 ? $tax / 2 : 0;
                    $sgst = $tax > 0 ? $tax / 2 : 0;
                @endphp
                @if($tax > 0)
                    <div class="totals-row">
                        <span>CGST (9%)</span>
                        <span>{{ $curr }} {{ number_format($cgst, 2) }}</span>
                    </div>
                    <div class="totals-row">
                        <span>SGST (9%)</span>
                        <span>{{ $curr }} {{ number_format($sgst, 2) }}</span>
                    </div>
                @else
                    <div class="totals-row">
                        <span>Taxes &amp; GST (Included)</span>
                        <span>{{ $curr }} 0.00</span>
                    </div>
                @endif
                <div class="totals-row grand">
                    <span>Grand Total (Paid)</span>
                    <span>{{ $curr }} {{ number_format($total, 2) }}</span>
                </div>
            </div>
        </div>

        <!-- Footer / Signature -->
        <div class="sheet-footer">
            <div class="sheet-terms">
                <h6>Terms &amp; Conditions</h6>
                <p>
                    1. This is a computer-generated tax invoice and requires no physical signature.<br>
                    2. Payment has been verified and settled via authorized banking/payment gateway partner.<br>
                    3. Cloud services are activated upon receipt of successful payment confirmation.<br>
                    4. For any billing questions, please email billing@dhanode.com.
                </p>
            </div>
            <div class="sheet-sign">
                <div style="font-size:11px; font-weight:700; color:#334155;">For Dhanode Technologies Llp</div>
                <div class="sign-line">Authorized Signatory</div>
                <div style="font-size:10px; color:#94a3b8; margin-top:2px;">(Digitally Generated &amp; Verified)</div>
            </div>
        </div>

        <div style="text-align:center; font-size:10px; color:#94a3b8; margin-top:26px; border-top:1px solid #f1f5f9; padding-top:10px;">
            Dhanode SaaS Platform &bull; Invoice Ref: {{ $invoice->public_id }} &bull; Generated on {{ now()->format('d M Y, h:i A') }}
        </div>
    </div>
</div>
@endsection
