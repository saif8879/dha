<?php

return [
    // Unpaid orders are closed after this time. A late payment confirmation from the gateway is still accepted.
    'gateway_order_expiry_hours' => (int) env('BILLING_GATEWAY_ORDER_EXPIRY_HOURS', 24),
    'manual_order_expiry_hours' => (int) env('BILLING_MANUAL_ORDER_EXPIRY_HOURS', 168),
    // Owners see a low balance alert when the spendable credits fall to this share of the last known top-up.
    'low_credit_percent' => (int) env('BILLING_LOW_CREDIT_PERCENT', 20),
    'package_gst' => [
        // GST state code of the supplier's registration. Dhanode's office is in Maharashtra (27).
        'supplier_state' => env('BILLING_GST_SUPPLIER_STATE', '27'),
    ],
    // Monthly Bundle: the smallest online top-up per currency, in paise or cents. A shortfall is rounded up only to the
    // paisa or cent; the payment gateway cannot take less than this, so any extra stays in the wallet as bought credits.
    'minimum_top_up_minor' => [
        'INR' => (int) env('BILLING_MIN_TOP_UP_INR_PAISE', 100),
        'USD' => (int) env('BILLING_MIN_TOP_UP_USD_CENTS', 100),
    ],
    // The largest single top-up per currency, in paise or cents (₹5,00,000 and $5,000 unless set). Bigger amounts: contact sales.
    'maximum_top_up_minor' => [
        'INR' => (int) env('BILLING_MAX_TOP_UP_INR_PAISE', 50000000),
        'USD' => (int) env('BILLING_MAX_TOP_UP_USD_CENTS', 500000),
    ],
    // USD checkout needs international payments switched on in the Razorpay dashboard.
    'usd_checkout' => (bool) env('BILLING_USD_CHECKOUT', true),
];
