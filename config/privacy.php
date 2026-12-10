<?php

return [
    // Days between an account deletion request and the actual erasing (owner decision: 30).
    'deletion_grace_days' => (int) env('PRIVACY_DELETION_GRACE_DAYS', 30),

    // The daily job that erases accounts after the grace period. Set to false to pause all
    // erasing (for example while a problem is being looked at); requests stay queued.
    'deletion_processing_enabled' => (bool) env('PRIVACY_DELETION_PROCESSING_ENABLED', true),

    // For this many days after an account was erased, the daily job checks again for rows
    // that a still-running request (for example an incoming WhatsApp message) wrote late.
    'deletion_sweep_days' => (int) env('PRIVACY_DELETION_SWEEP_DAYS', 3),

    // Days a finished data export stays downloadable (owner decision: 7).
    'export_link_days' => (int) env('PRIVACY_EXPORT_LINK_DAYS', 7),
];
