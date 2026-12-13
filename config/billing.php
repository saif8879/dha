<?php

return [
    // Unpaid orders are closed after this time. A late payment confirmation from the gateway is still accepted.
    'gateway_order_expiry_hours' => (int) env('BILLING_GATEWAY_ORDER_EXPIRY_HOURS', 24),
    'manual_order_expiry_hours' => (int) env('BILLING_MANUAL_ORDER_EXPIRY_HOURS', 168),
    // Owners see a low balance alert when the spendable credits fall to this share of the last known top-up.
    'low_credit_percent' => (int) env('BILLING_LOW_CREDIT_PERCENT', 20),
];
