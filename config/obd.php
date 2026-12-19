<?php

return [
    'key' => env('OBD_VOICE_CALL'),
    'username' => env('OBD_VOICE_USERNAME'),
    'create_url' => env('OBD_VOICE_CREATE_URL', 'https://v.hspsms.com/api/campaign-create'),
    // "API Document - OBD Service" (HSP Media Network): campaign-create registers the recording and schedule,
    // campaign-push sends the numbers (up to 500 per request). Both carry the api-key header and the username.
    'push_url' => env('OBD_VOICE_PUSH_URL', 'https://v.hspsms.com/api/campaign-push'),
    // Delivery reports arrive as a GET with query parameters. HSPSMS registers the full callback URL, so the
    // secret travels as ?token=... (an X-OBD-Secret header is accepted too when the provider can send one).
    'webhook_secret' => env('OBD_VOICE_WEBHOOK_SECRET'),
    'ffprobe' => env('FFPROBE_BINARY', 'ffprobe'),
    'timeout' => 45,
    // The provider plays one pre-recorded clip per call; keep it short so people hear the whole message.
    'max_audio_seconds' => (int) env('OBD_VOICE_MAX_AUDIO_SECONDS', 30),

    // AI voice: the script written in the studio is turned into the recording by a text-to-speech model.
    // "auto" uses OpenAI when its key is set, otherwise Gemini. Nothing is generated without a configured key.
    'speech' => [
        'provider' => env('OBD_VOICE_TTS_PROVIDER', 'auto'),
        'openai_model' => env('OBD_VOICE_TTS_OPENAI_MODEL', 'gpt-4o-mini-tts'),
        'gemini_model' => env('OBD_VOICE_TTS_GEMINI_MODEL', 'gemini-2.5-flash-preview-tts'),
        'timeout' => (int) env('OBD_VOICE_TTS_TIMEOUT', 90),
    ],

    // Automatic retries: a call that was not answered is tried again after this many minutes, at most
    // `max_attempts` times in all, and never after the campaign's end date. Campaigns can lower these values.
    'retry' => [
        'max_attempts' => (int) env('OBD_VOICE_RETRY_MAX_ATTEMPTS', 3),
        'min_minutes' => 15,
    ],
];
