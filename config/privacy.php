<?php

return [
    // Days between an account deletion request and the actual erasing (owner decision: 30).
    'deletion_grace_days' => (int) env('PRIVACY_DELETION_GRACE_DAYS', 30),

    // Days a finished data export stays downloadable (owner decision: 7).
    'export_link_days' => (int) env('PRIVACY_EXPORT_LINK_DAYS', 7),
];
