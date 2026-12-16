<?php

// Use a separate OAuth client only when explicitly configured for that integration.
$client = static function (string $prefix, string $redirectKey, string $callback, ?string $scope = null): array {
    $id = env($prefix.'_CLIENT_ID');
    $secret = env($prefix.'_CLIENT_SECRET');
    if (! $id && ! $secret) {
        $id = env('GOOGLE_CLIENT_ID');
        $secret = env('GOOGLE_CLIENT_SECRET');
    }

    return [
        'client_id' => $id,
        'client_secret' => $secret,
        'redirect_uri' => env($redirectKey) ?: rtrim(env('APP_URL', 'http://localhost'), '/').$callback,
        'scope' => $scope,
    ];
};

return [
    'ads_enabled' => env('GOOGLE_ADS_ENABLED', false),
    'ads_version' => env('GOOGLE_ADS_API_VERSION') ?: 'v25',
    'login' => $client('GOOGLE', 'GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    'calendar' => $client('GOOGLE_CALENDAR', 'GOOGLE_CALENDAR_REDIRECT_URI', '/admin/demo-bookings/google/callback',
        'https://www.googleapis.com/auth/calendar.events.owned'),
    'visitor' => $client('GOOGLE_CALENDAR', 'GOOGLE_VISITOR_CALENDAR_REDIRECT_URI', '/website/demo/google/callback',
        'https://www.googleapis.com/auth/calendar.events.owned'),
    'ads' => $client('GOOGLE_ADS', 'GOOGLE_ADS_REDIRECT_URI', '/integrations/google-ads/callback',
        'https://www.googleapis.com/auth/adwords'),
    'sheets' => $client('GOOGLE_SHEETS', 'GOOGLE_SHEETS_REDIRECT_URI', '/integrations/google-sheets/callback',
        'https://www.googleapis.com/auth/spreadsheets.readonly'),
];
