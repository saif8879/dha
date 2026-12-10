<?php

return [
    'retention_enabled' => (bool) env('RETENTION_ENABLED', false),
    'retention' => [
        'ai_payload_days' => (int) env('RETENTION_AI_PAYLOAD_DAYS', 90),
        'whatsapp_media_days' => (int) env('RETENTION_WHATSAPP_MEDIA_DAYS', 180),
        'audit_log_days' => (int) env('RETENTION_AUDIT_LOG_DAYS', 0),
        'export_days' => (int) env('RETENTION_EXPORT_DAYS', 7),
    ],
    // SECURITY (second pass)
    // Real visitor IP behind Cloudflare (see App\Http\Middleware\ResolveClientIp). Safe to leave on.
    'trust_cloudflare_proxy' => (bool) env('TRUST_CLOUDFLARE_PROXY', true),
    // Optional: comma separated host names this app may answer for, e.g. "replica.dhanode.com,dhanode.com".
    // When set, requests with any other Host header are refused (stops poisoned links in emails).
    // Empty = no restriction (old behaviour).
    'trusted_hosts' => array_values(array_filter(array_map(
        fn (string $host): string => ($host = trim($host)) === '' ? '' : '^'.preg_quote(strtolower($host), '/').'$',
        explode(',', (string) env('TRUSTED_HOSTS', ''))
    ))),
    // Super admins must set up an authenticator app before using the control center.
    // Emergency switch only: SUPER_ADMIN_REQUIRE_2FA=false.
    'super_admin_require_2fa' => (bool) env('SUPER_ADMIN_REQUIRE_2FA', true),
    // Ceiling on API calls per signed-in user per minute (0 = no ceiling).
    'api_requests_per_user_per_minute' => (int) env('API_REQUESTS_PER_USER_PER_MINUTE', 600),
    'security_headers' => [
        'csp' => env('WEB_CSP', "default-src 'self'; img-src 'self' data: https:; media-src 'self' https:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; connect-src 'self' https: wss:; object-src 'none'; base-uri 'self'; frame-ancestors 'self'; form-action 'self' https:"),
        'hsts' => (bool) env('WEB_HSTS', true),
    ],
];
