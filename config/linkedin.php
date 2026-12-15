<?php

/*
 * LinkedIn publishing. Every value comes from the server environment; nothing secret lives here.
 * Setup steps: docs/linkedin-integration.md
 */

$flag = fn (string $key, bool $default = false): bool => filter_var(env($key, $default), FILTER_VALIDATE_BOOLEAN);

return [
    // Master switch. With false the module shows "Setup required" and no LinkedIn call is made.
    'enabled' => $flag('LINKEDIN_ENABLED'),
    'client_id' => env('LINKEDIN_CLIENT_ID', ''),
    'client_secret' => env('LINKEDIN_CLIENT_SECRET', ''),
    // Must match, character for character, the redirect URL saved in the LinkedIn Developer Portal.
    'redirect_uri' => env('LINKEDIN_REDIRECT_URI') ?: rtrim((string) env('APP_URL', ''), '/').'/api/v1/linkedin/callback',
    // LinkedIn-Version header (YYYYMM). Each version is supported for at least one year; move it forward before it is sunset.
    'api_version' => env('LINKEDIN_API_VERSION') ?: '202611',

    // Restricted LinkedIn products. Switch on only after LinkedIn approved them for this app.
    'organization_enabled' => $flag('LINKEDIN_ORGANIZATION_ENABLED'),
    'analytics_enabled' => $flag('LINKEDIN_ANALYTICS_ENABLED'),
    'lead_forms_enabled' => $flag('LINKEDIN_LEAD_FORMS_ENABLED'),

    'oauth_base' => 'https://www.linkedin.com/oauth/v2',
    'api_base' => 'https://api.linkedin.com',

    // Scopes asked for. "Sign In with LinkedIn using OpenID Connect" + "Share on LinkedIn" are self-serve.
    'scopes' => [
        'member' => ['openid', 'profile', 'w_member_social'],
        'organization' => ['w_organization_social', 'r_organization_social', 'rw_organization_admin'],
        'analytics' => ['r_member_postAnalytics'],
    ],

    // Limits used when the business plan has no LinkedIn rule of its own (Super Admin > Plans can set one).
    'defaults' => [
        'accounts' => (int) env('LINKEDIN_DEFAULT_ACCOUNT_LIMIT', 5),
        'monthly_posts' => (int) env('LINKEDIN_DEFAULT_MONTHLY_POSTS', 300),
        'scheduled_posts' => (int) env('LINKEDIN_DEFAULT_SCHEDULED_POSTS', 100),
    ],

    'schedule_max_days' => 30,
    'ai_credits_per_post' => (int) env('LINKEDIN_AI_CREDITS_PER_POST', 1),

    // Documented LinkedIn limits (Images, Videos, Documents APIs) and a safe local cap for uploads through this server.
    'media' => [
        'image' => ['mimes' => ['jpg', 'jpeg', 'png', 'gif'], 'max_kb' => 10 * 1024],
        'video' => ['mimes' => ['mp4'], 'max_kb' => 500 * 1024, 'min_kb' => 75],
        'document' => ['mimes' => ['pdf', 'doc', 'docx', 'ppt', 'pptx'], 'max_kb' => 100 * 1024],
        'max_images' => 20,
        'processing_timeout_minutes' => 30,
        'video_chunk_bytes' => 4 * 1024 * 1024,
    ],

    'commentary_max' => 3000,
];
