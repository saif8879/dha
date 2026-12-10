<?php

return [
    'client_id' => env('YOUTUBE_CLIENT_ID', ''),
    'client_secret' => env('YOUTUBE_CLIENT_SECRET', ''),
    'redirect_uri' => env('YOUTUBE_REDIRECT_URI') ?: rtrim(env('APP_URL', ''), '/').'/api/v1/youtube/callback',
];
