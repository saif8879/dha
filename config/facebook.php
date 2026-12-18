<?php

$graphVersion = env('META_GRAPH_VERSION') ?: 'v23.0';

return [
    'enabled' => (bool) env('FACEBOOK_PUBLISHING_ENABLED', false),
    'app_id' => env('META_APP_ID') ?: env('FACEBOOK_APP_ID'),
    'app_secret' => env('META_APP_SECRET') ?: env('FACEBOOK_APP_SECRET'),
    'redirect_uri' => env('FACEBOOK_PUBLISHING_REDIRECT_URI') ?: rtrim(env('APP_URL', ''), '/').'/api/v1/facebook/callback',
    'graph_base' => 'https://graph.facebook.com',
    'graph_version' => $graphVersion,
    'oauth_authorize_url' => 'https://www.facebook.com/'.$graphVersion.'/dialog/oauth',
    'login_config_id' => env('FACEBOOK_PUBLISHING_LOGIN_CONFIG_ID'),
    'scopes' => ['basic' => ['pages_show_list', 'pages_read_engagement', 'pages_manage_posts']],
    'defaults' => ['accounts' => 5, 'monthly_posts' => 300, 'scheduled_posts' => 100],
    'caption_max' => 5000,
    'photo_max' => 10,
    'processing_timeout_minutes' => 30,
];
