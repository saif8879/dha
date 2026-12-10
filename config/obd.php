<?php

return [
    'key' => env('OBD_VOICE_CALL'),
    'username' => env('OBD_VOICE_USERNAME'),
    'create_url' => env('OBD_VOICE_CREATE_URL', 'https://v.hspsms.com/api/campaign-create'),
    // The PDF repeats campaign-create for voice push. Confirm before enabling calls.
    'push_url' => env('OBD_VOICE_PUSH_URL'),
    'webhook_secret' => env('OBD_VOICE_WEBHOOK_SECRET'),
    'ffprobe' => env('FFPROBE_BINARY', 'ffprobe'),
    'timeout' => 45,
];
