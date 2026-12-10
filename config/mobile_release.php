<?php

return [
    'minimum_build' => (int) env('MOBILE_MINIMUM_BUILD', 7),
    'minimum_version' => env('MOBILE_MINIMUM_VERSION', '1.0.7'),
    // Google Play is the source of truth for mandatory updates. Keep the
    // server-side minimum-build gate opt-in so a stale/missing environment
    // value cannot lock every user out of the application.
    'force_update' => filter_var(env('MOBILE_FORCE_UPDATE', false), FILTER_VALIDATE_BOOL),
    'play_store_url' => env('MOBILE_PLAY_STORE_URL', 'https://play.google.com/store/apps/details?id=com.dhanode.app'),
    'update_message' => env('MOBILE_UPDATE_MESSAGE', 'A new version of Dhanode is available with important improvements. Please update now to continue using the app.'),
];