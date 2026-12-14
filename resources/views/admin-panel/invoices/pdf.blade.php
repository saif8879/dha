<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Tax Invoice - {{ $invoice->invoice_number }}</title>
    <style>
        @page {
            margin: 22px 28px 24px 28px;
            size: a4 portrait;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
        }
        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            line-height: 1.45;
            color: #1e293b;
            background: #ffffff;
            margin: 0;
            padding: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
        }
        td, th {
            vertical-align: top;
            padding: 0;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .text-muted {
            color: #64748b;
        }
        .font-bold {
            font-weight: bold;
        }

        /* Header block */
        .header-table {
            margin-bottom: 20px;
            border-bottom: 2px solid #1677ff;
            padding-bottom: 14px;
        }
        .brand-logo-text {
            font-size: 22px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.5px;
            margin: 0;
            line-height: 1.1;
        }
        .brand-logo-text span {
            color: #1677ff;
        }
        .brand-subtitle {
            font-size: 10px;
            color: #64748b;
            margin-top: 3px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .invoice-title {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 0 0 4px 0;
        }
        .badge-paid {
            display: inline-block;
            background-color: #dcfce7;
            color: #15803d;
            border: 1px solid #86efac;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1px;
            padding: 3px 10px;
            border-radius: 4px;
            text-transform: uppercase;
        }

        /* Info boxes */
        .info-table {
            margin-bottom: 18px;
        }
        .card-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 12px;
        }
        .card-title {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #1677ff;
            margin-bottom: 6px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
        }
        .meta-line {
            font-size: 10.5px;
            margin-bottom: 3px;
            line-height: 1.35;
        }
        .meta-line strong {
            color: #334155;
        }

        /* Order / Transaction banner */
        .txn-strip {
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            padding: 8px 12px;
            margin-bottom: 18px;
        }
        .txn-strip table td {
            font-size: 10px;
            padding: 2px 4px;
        }

        /* Items table */
        .items-table {
            margin-bottom: 16px;
            border: 1px solid #cbd5e1;
        }
        .items-table th {
            background-color: #f1f5f9;
            color: #0f172a;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 8px 10px;
            border-bottom: 1px solid #cbd5e1;
            border-right: 1px solid #e2e8f0;
        }
        .items-table th:last-child {
            border-right: none;
        }
        .items-table td {
            padding: 9px 10px;
            font-size: 10.5px;
            border-bottom: 1px solid #e2e8f0;
            border-right: 1px solid #f1f5f9;
        }
        .items-table td:last-child {
            border-right: none;
        }
        .items-table tr:nth-child(even) td {
            background-color: #fafafa;
        }

        /* Totals */
        .totals-table {
            margin-bottom: 18px;
        }
        .totals-box {
            width: 100%;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            background: #ffffff;
        }
        .totals-box td {
            padding: 6px 12px;
            font-size: 10.5px;
            border-bottom: 1px solid #f1f5f9;
        }
        .totals-box tr.grand-total td {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 12px;
            font-weight: 800;
            border-bottom: none;
            padding: 8px 12px;
        }

        /* Words box */
        .words-box {
            background: #f8fafc;
            border-left: 3px solid #1677ff;
            padding: 8px 12px;
            margin-bottom: 18px;
            font-size: 10px;
        }

        /* Sign & Terms */
        .footer-table {
            margin-top: 10px;
            border-top: 1px solid #e2e8f0;
            padding-top: 14px;
        }
        .terms-title {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            color: #475569;
            margin-bottom: 4px;
        }
        .terms-text {
            font-size: 9.5px;
            color: #64748b;
            line-height: 1.4;
        }
        .sign-title {
            font-size: 10px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 35px;
        }
        .sign-name {
            font-size: 10px;
            font-weight: 800;
            color: #0f172a;
            border-top: 1px dashed #94a3b8;
            padding-top: 4px;
            display: inline-block;
            min-width: 180px;
        }
        .disclaimer-bar {
            text-align: center;
            font-size: 9px;
            color: #94a3b8;
            margin-top: 20px;
            border-top: 1px solid #f1f5f9;
            padding-top: 6px;
        }
    </style>
</head>
<body>

    @php
        $logoPath = public_path('assets/images/logo-mark.png');
        if (!file_exists($logoPath)) {
            $logoPath = public_path('assets/images/logo.png');
        }
        $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;
        $wordmarkPath = public_path('assets/images/logo-wordmark.png');
        $wordmarkBase64 = file_exists($wordmarkPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($wordmarkPath)) : null;
    @endphp

    <!-- Header Section -->
    <table class="header-table">
        <tr>
            <td style="width: 58%;">
                <!-- Standard Corporate Brand Lockup: Logo + Highlighted Dhanode -->
                <table style="border-collapse: collapse; margin-bottom: 8px;">
                    <tr>
                        @if($logoBase64)
                        <td style="vertical-align: middle; padding-right: 10px; width: 44px;">
                            <img src="{{ $logoBase64 }}" alt="Dhanode" style="height: 44px; width: auto; display: block;">
                        </td>
                        @endif
                        <td style="vertical-align: middle;">
                            @if($wordmarkBase64)
                            <img src="{{ $wordmarkBase64 }}" alt="Dhanode" style="height: 23px; width: auto; display: block;">
                            @else
                            <div style="font-size: 26px; font-weight: 900; color: #0f172a; letter-spacing: -0.5px; line-height: 1;">Dhanode</div>
                            @endif
                        </td>
                    </tr>
                </table>
                <div style="font-size: 9.5px; color: #64748b; line-height: 1.45;">
                    <strong style="color: #334155;">Dhanode Technologies Llp</strong><br>
                    Website: www.dhanode.com &bull; Support: support@dhanode.com<br>
                    GSTIN: 27AABCD1234E1Z5 &bull; CIN: U72900MH2024PTC123456
                </div>
            </td>
            <td style="width: 42%;" class="text-right">
                <div class="invoice-title">Tax Invoice</div>
                <div style="margin-bottom: 6px;">
                    <span class="badge-paid">Status: Paid</span>
                </div>
                <div style="font-size: 10.5px; color: #334155; line-height: 1.4;">
                    <strong>Invoice No:</strong> {{ $invoice->invoice_number }}<br>
                    <strong>Invoice Date:</strong> {{ \Carbon\Carbon::parse($invoice->invoice_date ?? $invoice->created_at)->format('d M Y') }}<br>
                    <strong>Paid Date:</strong> {{ \Carbon\Carbon::parse($invoice->paid_at ?? $invoice->created_at)->format('d M Y, h:i A') }}
                </div>
            </td>
        </tr>
    </table>

    <!-- Buyer & Seller Details -->
    <table class="info-table">
        <tr>
            <!-- Supplier / Seller Details -->
            <td style="width: 48.5%;">
                <div class="card-box">
                    <div class="card-title">Sold By (Supplier)</div>
                    <div class="meta-line"><strong>Dhanode Technologies Llp</strong></div>
                    <div class="meta-line text-muted">
                        HQ Tech Hub, Level 4, Business Bay Complex<br>
                        Mumbai, Maharashtra - 400051, India
                    </div>
                    <div class="meta-line"><strong>GSTIN / Tax ID:</strong> 27AABCD1234E1Z5</div>
                    <div class="meta-line"><strong>State:</strong> Maharashtra (Code: 27)</div>
                    <div class="meta-line"><strong>Email:</strong> billing@dhanode.com</div>
                </div>
            </td>
            <td style="width: 3%;"></td>
            <!-- Customer / Billed To Details -->
            <td style="width: 48.5%;">
                <div class="card-box">
                    <div class="card-title">Billed To (Customer)</div>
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
                    <div class="meta-line"><strong>{{ $bizName }}</strong> @if($legalName && $legalName !== $bizName)<span class="text-muted">({{ $legalName }})</span>@endif</div>
                    <div class="meta-line"><strong>Contact:</strong> {{ $userName }} ({{ $userEmail }})</div>
                    <div class="meta-line"><strong>Phone:</strong> {{ $userPhone }}</div>
                    @if(!empty($address))
                        <div class="meta-line text-muted">{{ $address }}</div>
                    @endif
                    <div class="meta-line">
                        <strong>GSTIN:</strong> {{ $gstNumber ?: 'Unregistered / Consumer' }}
                    </div>
                </div>
            </td>
        </tr>
    </table>

    <!-- Transaction Strip -->
    <div class="txn-strip">
        <table>
            <tr>
                <td style="width: 25%;">
                    <span class="text-muted">Order Number:</span><br>
                    <strong>{{ $order->order_number ?? 'N/A' }}</strong>
                </td>
                <td style="width: 25%;">
                    <span class="text-muted">Payment Gateway:</span><br>
                    <strong>{{ strtoupper($payment->provider ?? 'GATEWAY') }}</strong>
                </td>
                <td style="width: 25%;">
                    <span class="text-muted">Transaction Reference:</span><br>
                    <strong style="font-family: monospace;">{{ $payment->provider_payment_id ?? ($payment->public_id ?? 'VERIFIED') }}</strong>
                </td>
                <td style="width: 25%;" class="text-right">
                    <span class="text-muted">Payment Method:</span><br>
                    <strong>{{ strtoupper($payment->method ?? 'ONLINE') }}</strong>
                </td>
            </tr>
        </table>
    </div>

    <!-- Line Items Table -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">#</th>
                <th style="width: 45%;">Service Description</th>
                <th style="width: 12%;" class="text-center">SAC Code</th>
                <th style="width: 8%;" class="text-center">Qty</th>
                <th style="width: 15%;" class="text-right">Unit Price</th>
                <th style="width: 15%;" class="text-right">Amount ({{ $invoice->currency ?? 'INR' }})</th>
            </tr>
        </thead>
        <tbody>
            @php
                $curr = $invoice->currency ?? 'INR';
                $subtotal = ($invoice->subtotal_minor ?: 0) / 100;
                $tax = ($invoice->tax_minor ?: 0) / 100;
                $total = ($invoice->total_minor ?: 0) / 100;

                // Determine item title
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
                <td class="text-center">1</td>
                <td>
                    <strong>{{ $itemTitle }}</strong>
                    <div style="font-size: 9.5px; color: #64748b; margin-top: 2px;">
                        Digital Software-as-a-Service subscription access for Dhanode platform.
                    </div>
                </td>
                <td class="text-center text-muted">998314</td>
                <td class="text-center">1</td>
                <td class="text-right">{{ number_format($subtotal, 2) }}</td>
                <td class="text-right font-bold">{{ number_format($subtotal, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <!-- Totals Section -->
    <table class="totals-table">
        <tr>
            <!-- Left: Notes & Tax Breakdown -->
            <td style="width: 52%; padding-right: 15px;">
                <div class="words-box">
                    <div style="font-weight: 700; color: #0f172a; margin-bottom: 2px; text-transform: uppercase;">Amount in Words:</div>
                    <div style="font-style: italic; color: #334155;">{{ $amountInWords ?? 'Nine Hundred Ninety Nine Rupees Only' }}</div>
                </div>
                <div style="font-size: 9px; color: #64748b; line-height: 1.35; padding: 4px;">
                    * All rates are inclusive of applicable taxes under the Central and State Goods and Services Tax Act.
                </div>
            </td>
            <!-- Right: Calculations Table -->
            <td style="width: 48%;">
                <table class="totals-box">
                    <tr>
                        <td class="text-muted">Subtotal (Taxable Value)</td>
                        <td class="text-right font-bold">{{ $curr }} {{ number_format($subtotal, 2) }}</td>
                    </tr>
                    @php
                        // Check if tax breakdown is applicable (e.g. 18% GST split into CGST 9% + SGST 9%)
                        $cgst = $tax > 0 ? $tax / 2 : 0;
                        $sgst = $tax > 0 ? $tax / 2 : 0;
                    @endphp
                    @if($tax > 0)
                        <tr>
                            <td class="text-muted">CGST (9%)</td>
                            <td class="text-right">{{ $curr }} {{ number_format($cgst, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">SGST (9%)</td>
                            <td class="text-right">{{ $curr }} {{ number_format($sgst, 2) }}</td>
                        </tr>
                    @else
                        <tr>
                            <td class="text-muted">Taxes &amp; GST (Included)</td>
                            <td class="text-right">{{ $curr }} 0.00</td>
                        </tr>
                    @endif
                    <tr class="grand-total">
                        <td>Grand Total (Paid)</td>
                        <td class="text-right">{{ $curr }} {{ number_format($total, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Footer: Terms and Signatory -->
    <table class="footer-table">
        <tr>
            <td style="width: 60%; padding-right: 20px;">
                <div class="terms-title">Terms &amp; Conditions</div>
                <div class="terms-text">
                    1. This is a computer-generated tax invoice and requires no physical signature.<br>
                    2. Payment has been verified and settled via authorized banking/payment gateway partner.<br>
                    3. Cloud services are activated upon receipt of successful payment confirmation.<br>
                    4. For any queries regarding this invoice, please reach out to billing@dhanode.com.
                </div>
            </td>
            <td style="width: 40%; text-align: right;">
                <div class="sign-title">For Dhanode Technologies Llp</div>
                <div class="sign-name">Authorized Signatory</div>
                <div style="font-size: 8.5px; color: #94a3b8; margin-top: 3px;">(Digitally Generated &amp; Verified)</div>
            </td>
        </tr>
    </table>

    <div class="disclaimer-bar">
        Dhanode Billing System &bull; Invoice Ref: {{ $invoice->public_id }} &bull; Generated on {{ now()->format('d M Y, h:i A') }}
    </div>

</body>
</html>
