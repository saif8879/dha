<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Service History Statement - {{ $customer->first_name }}</title>
    <style>
        @page {
            margin: 24px 28px;
            size: a4 portrait;
        }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; }
        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            line-height: 1.5;
            color: #1e293b;
            background: #ffffff;
            margin: 0;
            padding: 0;
        }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; padding: 0; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-muted { color: #64748b; }
        .font-bold { font-weight: bold; }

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
        .receipt-title {
            font-size: 18px;
            font-weight: 800;
            color: #082b54;
            text-transform: uppercase;
        }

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
            padding: 9px 12px;
        }
        .items-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        .total-row {
            background: #f1f5f9;
            border-top: 2px solid #082b54;
            font-weight: 800;
            color: #082b54;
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
    <table class="header-table">
        <tr>
            <td style="width: 60%;">
                <div class="brand-title">{{ $business->name ?? 'Dhanode AI Customer Portal' }}</div>
                <div class="text-muted" style="margin-top: 4px; font-size: 10px;">
                    Email: {{ $business->email ?? 'support@dhanode.com' }} | Statement Generated: {{ date('d M Y') }}
                </div>
            </td>
            <td style="width: 40%;" class="text-right">
                <div class="receipt-title">Service Statement</div>
                <div class="text-muted" style="font-size: 10px;">
                    Customer: {{ $customer->first_name }} {{ $customer->last_name ?? '' }}<br>
                    ID: {{ $customer->public_id ?? 'CUST-'.$customer->id }}<br>
                    Mobile: {{ $customer->mobile }}
                </div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 25%;">Invoice / Ref</th>
                <th style="width: 40%;">Service Description</th>
                <th style="width: 15%;" class="text-center">Date</th>
                <th style="width: 10%;" class="text-center">Status</th>
                <th style="width: 10%;" class="text-right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($services as $svc)
                <tr>
                    <td class="font-monospace" style="font-size: 10px;">{{ $svc->service_reference ?? 'INV-'.$svc->id }}</td>
                    <td><strong>{{ $svc->service_name }}</strong></td>
                    <td class="text-center">{{ \Carbon\Carbon::parse($svc->started_at ?? now())->format('d M Y') }}</td>
                    <td class="text-center"><span style="color: #15803d; font-weight: 700;">{{ ucfirst($svc->status ?? 'Paid') }}</span></td>
                    <td class="text-right font-bold">₹{{ number_format(($svc->amount_minor ?: 0) / 100, 2) }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="4" class="text-right" style="padding: 10px 12px;">Total Lifetime Investment:</td>
                <td class="text-right" style="padding: 10px 12px;">₹{{ number_format($totalAmount, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div style="background: #f8fafc; border-left: 3px solid #082b54; padding: 8px 12px; margin-top: 15px;">
        <strong>Total Amount in Words:</strong> {{ $amountInWords }}
    </div>

    <div class="footer-note">
        Dhanode Multi-Tenant Business Operating Platform &copy; {{ date('Y') }} All Rights Reserved.
    </div>
</body>
</html>
