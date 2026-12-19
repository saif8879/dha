<?php

return [
    /*
    | Android App Links: the apps allowed to open this site's "open in app" links
    | (https://<APP_URL host>/open/...). Served at /.well-known/assetlinks.json.
    |
    | Format: "package=SHA256" — several certificates for one app are separated
    | by ",", several apps by ";". Example:
    |   ANDROID_APP_LINKS="com.dhanode.app=AB:CD:...:EF"
    |
    | Use the SHA-256 of the "App signing key certificate" from Play Console →
    | App integrity → App signing (not the upload key, not a debug key).
    | Fingerprints are public: they are not secrets.
    */
    'android' => env('ANDROID_APP_LINKS', ''),

    // The single host the mobile app claims in its manifest. Links are always built on it.
    'host' => env('APP_LINKS_HOST', parse_url((string) env('APP_URL', 'https://dhanode.com'), PHP_URL_HOST) ?: 'dhanode.com'),
];
