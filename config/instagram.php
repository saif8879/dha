<?php

/*
 * Instagram API with Instagram Login (graph.instagram.com). Every value comes from the server
 * environment; nothing secret lives here. Setup steps: docs/instagram-integration.md
 */

$flag = fn (string $key, bool $default = false): bool => filter_var(env($key, $default), FILTER_VALIDATE_BOOLEAN);
$appUrl = rtrim((string) env('APP_URL', ''), '/');

return [
    // Master switch. With false the module shows "Setup required" and no Instagram call is made.
    'enabled' => $flag('INSTAGRAM_ENABLED'),
    // The Instagram app ID and secret from the Meta app's "Instagram API setup with Instagram login" page
    // (not the Facebook app ID).
    'app_id' => env('INSTAGRAM_APP_ID', ''),
    'app_secret' => env('INSTAGRAM_APP_SECRET', ''),
    // Must match, character for character, a redirect URL saved in the Meta app's Business login settings.
    'redirect_uri' => env('INSTAGRAM_REDIRECT_URI') ?: $appUrl.'/api/v1/instagram/callback',
    // Webhooks: callback URL to save in the Meta app, and the verify token typed there.
    'webhook_url' => $appUrl.'/api/v1/webhooks/instagram',
    'webhook_verify_token' => env('INSTAGRAM_WEBHOOK_VERIFY_TOKEN', ''),
    'graph_version' => env('INSTAGRAM_GRAPH_VERSION') ?: 'v27.0',

    // Features that need Meta App Review (Advanced Access) before they work for customers' accounts.
    // Switch each on only after Meta approved its permission for this app.
    'messaging_enabled' => $flag('INSTAGRAM_MESSAGING_ENABLED'),
    'comments_enabled' => $flag('INSTAGRAM_COMMENTS_ENABLED'),
    'insights_enabled' => $flag('INSTAGRAM_INSIGHTS_ENABLED'),

    'oauth_authorize_url' => 'https://www.instagram.com/oauth/authorize',
    'oauth_token_url' => 'https://api.instagram.com/oauth/access_token',
    'graph_base' => 'https://graph.instagram.com',

    'scopes' => [
        'basic' => ['instagram_business_basic', 'instagram_business_content_publish'],
        'messaging' => ['instagram_business_manage_messages'],
        'comments' => ['instagram_business_manage_comments'],
        'insights' => ['instagram_business_manage_insights'],
    ],

    // Limits used when the business plan has no Instagram rule of its own (Super Admin > Plans can set one).
    'defaults' => [
        'accounts' => (int) env('INSTAGRAM_DEFAULT_ACCOUNT_LIMIT', 5),
        'monthly_posts' => (int) env('INSTAGRAM_DEFAULT_MONTHLY_POSTS', 300),
        'scheduled_posts' => (int) env('INSTAGRAM_DEFAULT_SCHEDULED_POSTS', 100),
        'monthly_ai_replies' => (int) env('INSTAGRAM_DEFAULT_MONTHLY_AI_REPLIES', 1000),
    ],

    // Documented Instagram limits (content publishing reference, read 2026-12-16).
    'caption_max' => 2200,
    'hashtags_max' => 30,
    'mentions_max' => 20,
    'carousel_max' => 20,
    'daily_publish_limit' => 100,
    'message_max_bytes' => 1000,
    'messaging_window_hours' => 24,
    'private_reply_days' => 7,
    'media' => [
        // Instagram accepts JPEG only for feed images, carousel images and story images.
        'image' => ['mimes' => ['jpg', 'jpeg'], 'max_kb' => 8 * 1024, 'min_width' => 320, 'max_width' => 1440, 'min_ratio' => 0.8, 'max_ratio' => 1.91],
        'reel' => ['mimes' => ['mp4', 'mov'], 'max_kb' => 300 * 1024, 'min_seconds' => 3, 'max_seconds' => 900],
        'story_video' => ['mimes' => ['mp4', 'mov'], 'max_kb' => 100 * 1024, 'min_seconds' => 3, 'max_seconds' => 60],
        'cover' => ['mimes' => ['jpg', 'jpeg'], 'max_kb' => 8 * 1024],
    ],
    // How long Meta may fetch a media file from Dhanode (signed link).
    'media_link_minutes' => 120,
    'ai_credits_per_caption' => (int) env('SOCIAL_AI_CREDITS_PER_CAPTION', 1),
    // Container processing: Meta asks to check once a minute for no more than five minutes; Reels can take longer.
    'processing_timeout_minutes' => 30,
];
