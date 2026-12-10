<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Service Receipt - {{ $service->service_reference ?? 'INV-'.$service->id }}</title>
    <style>
        @page {
            margin: 24px 28px;
            size: a4 portrait;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
        }
        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            line-height: 1.5;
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
            margin-bottom: 24px;
            border-bottom: 2px solid #082b54;
            padding-bottom: 16px;
        }
        .brand-title {
            font-size: 22px;
            font-weight: 800;
            color: #082b54;
            margin: 0;
            line-height: 1.1;
        }
        .brand-subtitle {
            font-size: 10px;
            color: #64748b;
            margin-top: 3px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .receipt-title {
            font-size: 18px;
            font-weight: 800;
            color: #082b54;
            text-transform: uppercase;
            letter-spacing: 0.5px;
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

        /* Party Details */
        .info-table {
            margin-bottom: 20px;
        }
        .card-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 12px 14px;
        }
        .box-title {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #082b54;
            margin-bottom: 8px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
        }

        /* Items Table */
        .items-table {
            margin-top: 15px;
            margin-bottom: 20px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            overflow: hidden;
        }
        .items-table th {
            background: #082b54;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 9px 12px;
        }
        .items-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
            background: #ffffff;
        }

        /* Summary */
        .summary-table td {
            padding: 4px 8px;
        }
        .total-row {
            background: #f1f5f9;
            border-top: 2px solid #082b54;
            font-size: 13px;
            font-weight: 800;
            color: #082b54;
        }

        /* Words & Footer */
        .amount-words-box {
            background: #f8fafc;
            border-left: 3px solid #082b54;
            padding: 8px 12px;
            margin-bottom: 20px;
            font-size: 10.5px;
        }
        .footer-note {
            margin-top: 30px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 12px;
            text-align: center;
            font-size: 9.5px;
            color: #64748b;
        }
    </style>
</head>
<body>

    <!-- Header -->
    <table class="header-table">
        <tr>
            <td style="width: 55%;">
                <div class="brand-title">{{ $business->name ?? 'Dhanode AI Customer Portal' }}</div>
                <div class="brand-subtitle">Automated Business Operations & CRM</div>
                <div class="text-muted" style="margin-top: 5px; font-size: 10px;">
                    @if(!empty($businessAddress))
                        {{ $businessAddress->line1 ?? '' }}{{ !empty($businessAddress->city_name) ? ', ' . $businessAddress->city_name : '' }}
                        {{ !empty($businessAddress->postal_code) ? ' - ' . $businessAddress->postal_code : '' }}<br>
                    @endif
                    Email: {{ $business->email ?? 'support@dhanode.com' }} | Phone: {{ $business->phone ?? '+91 98765 43210' }}
                </div>
            </td>
            <td style="width: 45%;" class="text-right">
                <div class="receipt-title">Service Receipt</div>
                <div style="margin-bottom: 6px;">
                    <span class="badge-paid">{{ $service->status ?? 'PAID' }}</span>
                </div>
                <div style="font-size: 10.5px;">
                    <strong>Receipt Ref:</strong> {{ $service->service_reference ?? 'INV-'.date('Y').'-'.$service->id }}<br>
                    <strong>Date:</strong> {{ \Carbon\Carbon::parse($service->started_at ?? now())->format('d M Y, h:i A') }}<br>
                    <strong>Currency:</strong> {{ $service->currency ?? 'INR' }}
                </div>
            </td>
        </tr>
    </table>

    <!-- Customer & Service Overview -->
    <table class="info-table">
        <tr>
            <td style="width: 48%;">
                <div class="card-box">
                    <div class="box-title">Billed To (Customer)</div>
                    <div style="font-size: 12px; font-weight: 700; color: #082b54; margin-bottom: 2px;">
                        {{ $customer->first_name }} {{ $customer->last_name ?? '' }}
                    </div>
                    <div class="text-muted" style="font-size: 10px;">
                        <strong>Customer ID:</strong> {{ $customer->public_id ?? 'CUST-'.$customer->id }}<br>
                        <strong>Phone:</strong> {{ $customer->mobile_country_code ?? '+91' }} {{ $customer->mobile }}<br>
                        <strong>Email:</strong> {{ $customer->email ?: 'N/A' }}<br>
                        <strong>Address:</strong> {{ $customer->address ?: 'On file' }}
                    </div>
                </div>
            </td>
            <td style="width: 4%;"></td>
            <td style="width: 48%;">
                <div class="card-box">
                    <div class="box-title">Payment & Fulfillment Details</div>
                    <div class="text-muted" style="font-size: 10px;">
                        <strong>Payment Status:</strong> {{ ucfirst($service->status ?? 'Paid') }}<br>
                        <strong>Payment Channel:</strong> Online Razorpay / UPI Gateway<br>
                        <strong>Fulfillment:</strong> Instant Platform Provisioning<br>
                        <strong>Service Window:</strong> {{ \Carbon\Carbon::parse($service->started_at ?? now())->format('d M Y') }} - {{ \Carbon\Carbon::parse($service->completed_at ?? now()->addYear())->format('d M Y') }}
                    </div>
                </div>
            </td>
        </tr>
    </table>

    <!-- Purchased Services Itemized Table -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 8%;" class="text-center">#</th>
                <th style="width: 52%;">Service Description</th>
                <th style="width: 15%;" class="text-center">Reference</th>
                <th style="width: 10%;" class="text-center">Qty</th>
                <th style="width: 15%;" class="text-right">Amount (₹)</th>
            </tr>
        </thead>
        <tbody>
            @php
                $amountFloat = ($service->amount_minor ?: 0) / 100;
                $subtotal = round($amountFloat / 1.18, 2);
                $gst = round($amountFloat - $subtotal, 2);
            @endphp
            <tr>
                <td class="text-center text-muted">1</td>
                <td>
                    <strong style="color: #082b54; font-size: 11.5px;">{{ $service->service_name }}</strong>
                    <div class="text-muted" style="font-size: 9.5px; margin-top: 3px;">
                        Activated enterprise service package with WhatsApp API access, CRM capabilities, and business analytics.
                    </div>
                </td>
                <td class="text-center font-monospace" style="font-size: 10px;">
                    {{ $service->service_reference ?? 'REF-'.$service->id }}
                </td>
                <td class="text-center">1</td>
                <td class="text-right font-bold">
                    ₹{{ number_format($subtotal, 2) }}
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Calculations Summary -->
    <table style="width: 100%; margin-bottom: 20px;">
        <tr>
            <td style="width: 55%; vertical-align: top;">
                <div class="amount-words-box">
                    <strong style="color: #082b54;">Amount in Words:</strong><br>
                    <em>{{ $amountInWords ?? 'Rupees Only' }}</em>
                </div>
                <div style="font-size: 10px; color: #64748b; padding-right: 20px;">
                    * This is a system-generated electronic receipt issued under the Information Technology Act. No physical signature is required.
                </div>
            </td>
            <td style="width: 45%; vertical-align: top;">
                <table class="summary-table" style="border: 1px solid #e2e8f0; border-radius: 6px; background: #ffffff;">
                    <tr>
                        <td class="text-muted" style="padding: 6px 10px;">Taxable Subtotal:</td>
                        <td class="text-right" style="padding: 6px 10px;">₹{{ number_format($subtotal, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted" style="padding: 6px 10px;">Integrated GST (18%):</td>
                        <td class="text-right" style="padding: 6px 10px;">₹{{ number_format($gst, 2) }}</td>
                    </tr>
                    <tr class="total-row">
                        <td style="padding: 8px 10px;">Total Amount Paid:</td>
                        <td class="text-right" style="padding: 8px 10px;">₹{{ number_format($amountFloat, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Footer -->
    <div class="footer-note">
        Thank you for choosing {{ $business->name ?? 'Dhanode AI' }}. For billing inquiries, contact us at {{ $business->email ?? 'billing@dhanode.com' }}.<br>
        Dhanode Multi-Tenant Business Operating Platform &copy; {{ date('Y') }} All Rights Reserved.
    </div>

</body>
</html>
