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

    // Most data exports one user may ask for in 24 hours.
    'export_daily_limit' => (int) env('PRIVACY_EXPORT_DAILY_LIMIT', 3),

    // Each time the app asks for an export it gets a fresh download link that works this many minutes.
    'export_download_link_minutes' => (int) env('PRIVACY_EXPORT_DOWNLOAD_LINK_MINUTES', 15),

    // Safety ceiling for one file inside the ZIP. Above it only the newest rows are written
    // and the README says so. Keeps one export from filling the disk.
    'export_max_rows_per_file' => (int) env('PRIVACY_EXPORT_MAX_ROWS_PER_FILE', 500000),

    // An export still waiting or running after this many hours is marked failed by the daily
    // clean-up, so the user can ask again.
    'export_stale_hours' => (int) env('PRIVACY_EXPORT_STALE_HOURS', 6),

    // Folder on the server where an export is put together before it is moved to private storage.
    'export_work_path' => env('PRIVACY_EXPORT_WORK_PATH') ?: storage_path('framework/cache/privacy-exports'),
];
