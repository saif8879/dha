<?php

/*
 * Meta Threads API (graph.threads.net). A separate Meta app use case with its own app ID and secret:
 * an Instagram token never authorises Threads. Setup steps: docs/threads-integration.md
 */

$flag = fn (string $key, bool $default = false): bool => filter_var(env($key, $default), FILTER_VALIDATE_BOOLEAN);
$appUrl = rtrim((string) env('APP_URL', ''), '/');

return [
    'enabled' => $flag('THREADS_ENABLED'),
    // The Threads app ID and secret from the Meta app's "Access the Threads API" use case.
    'app_id' => env('THREADS_APP_ID', ''),
    'app_secret' => env('THREADS_APP_SECRET', ''),
    'redirect_uri' => env('THREADS_REDIRECT_URI') ?: $appUrl.'/api/v1/threads/callback',
    'webhook_url' => $appUrl.'/api/v1/webhooks/threads',
    'webhook_verify_token' => env('THREADS_WEBHOOK_VERIFY_TOKEN', ''),
    'api_version' => env('THREADS_API_VERSION') ?: 'v1.0',

    // Permissions that need Meta App Review before they work for customers' accounts.
    'replies_enabled' => $flag('THREADS_REPLIES_ENABLED'),
    'insights_enabled' => $flag('THREADS_INSIGHTS_ENABLED'),
    'mentions_enabled' => $flag('THREADS_MENTIONS_ENABLED'),

    'oauth_authorize_url' => 'https://threads.net/oauth/authorize',
    'graph_base' => 'https://graph.threads.net',

    'scopes' => [
        'basic' => ['threads_basic', 'threads_content_publish'],
        'replies' => ['threads_read_replies', 'threads_manage_replies'],
        'insights' => ['threads_manage_insights'],
        'mentions' => ['threads_manage_mentions'],
    ],

    'defaults' => [
        'accounts' => (int) env('THREADS_DEFAULT_ACCOUNT_LIMIT', 5),
        'monthly_posts' => (int) env('THREADS_DEFAULT_MONTHLY_POSTS', 300),
        'scheduled_posts' => (int) env('THREADS_DEFAULT_SCHEDULED_POSTS', 100),
    ],

    // Documented Threads limits (read 2026-12-16).
    'text_max' => 500,
    'carousel_min' => 2,
    'carousel_max' => 20,
    'daily_publish_limit' => 250,
    'daily_reply_limit' => 1000,
    'thread_max_parts' => 10,
    'media' => [
        'image' => ['mimes' => ['jpg', 'jpeg', 'png'], 'max_kb' => 8 * 1024, 'min_width' => 320],
        'video' => ['mimes' => ['mp4', 'mov'], 'max_kb' => 1024 * 1024, 'max_seconds' => 300],
    ],
    'processing_timeout_minutes' => 30,
];
