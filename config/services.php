<?php

return [

    'sendgrid' => ['key' => env('SENDGRID_API_KEY')],
    'hspsms' => [
        'url' => env('HSPSMS_URL', 'https://sms.hspsms.com/sendSMS'),
        'username' => env('HSPSMS_USERNAME'),
        'api_key' => env('HSPSMS_API_KEY'),
        'sender' => env('HSPSMS_SENDER', 'DHANOD'),
        'type' => env('HSPSMS_TYPE', 'TRANS'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'whatsapp' => ['enabled' => (bool) env('WHATSAPP_ACCESS_TOKEN'), 'access_token' => env('WHATSAPP_ACCESS_TOKEN'), 'webhook_secret' => env('WHATSAPP_WEBHOOK_SECRET')],
    // Official WhatsApp Business Platform (Meta Cloud API) linked through Embedded Signup. Reuses the Meta app
    // unless WHATSAPP_CLOUD_APP_ID/SECRET point at another app. The config id is the Embedded Signup configuration.
    'whatsapp_cloud' => [
        'app_id' => env('WHATSAPP_CLOUD_APP_ID') ?: env('META_APP_ID') ?: env('FACEBOOK_APP_ID'),
        'app_secret' => env('WHATSAPP_CLOUD_APP_SECRET') ?: env('META_APP_SECRET') ?: env('FACEBOOK_APP_SECRET'),
        'config_id' => env('WHATSAPP_EMBEDDED_SIGNUP_CONFIG_ID'),
        'graph_version' => env('META_GRAPH_VERSION', 'v23.0'),
        'webhook_verify_token' => env('WHATSAPP_CLOUD_WEBHOOK_VERIFY_TOKEN'),
    ],
    'meta' => [
        'enabled' => (bool) ((env('META_APP_ID') ?: env('FACEBOOK_APP_ID')) && (env('META_APP_SECRET') ?: env('FACEBOOK_APP_SECRET'))),
        'app_id' => env('META_APP_ID') ?: env('FACEBOOK_APP_ID'),
        'app_secret' => env('META_APP_SECRET') ?: env('FACEBOOK_APP_SECRET'),
        'access_token' => env('META_ACCESS_TOKEN'),
        'graph_version' => env('META_GRAPH_VERSION', 'v23.0'),
        'redirect_uri' => env('META_REDIRECT_URI') ?: env('FACEBOOK_LEAD_ADS_REDIRECT_URI') ?: rtrim(env('APP_URL', ''), '/').'/api/v1/oauth/meta/callback',
        'webhook_secret' => env('META_WEBHOOK_SECRET'),
        // Lead Ads webhook: the verify token typed in the Meta app's Webhooks page, and the extra Page permissions for lead forms.
        'webhook_verify_token' => env('META_WEBHOOK_VERIFY_TOKEN'),
        'lead_ads_enabled' => (bool) env('META_LEAD_ADS_ENABLED', false),
    ],
    'payment' => ['enabled' => (bool) env('PAYMENT_PROVIDER_KEY'), 'key' => env('PAYMENT_PROVIDER_KEY'), 'secret' => env('PAYMENT_PROVIDER_SECRET'), 'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET')],
    'payment_gateway' => env('PAYMENT_GATEWAY', 'auto'),
    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
        'base_url' => env('RAZORPAY_BASE_URL', 'https://api.razorpay.com'),
    ],
    'instamojo' => [
        'enabled' => (bool) ((env('INSTAMOJO_CLIENT_ID') && env('INSTAMOJO_CLIENT_SECRET')) || (env('INSTAMOJO_API_KEY') && env('INSTAMOJO_AUTH_TOKEN'))),
        'api_version' => env('INSTAMOJO_API_VERSION', 'auto'),
        'client_id' => env('INSTAMOJO_CLIENT_ID'), 'client_secret' => env('INSTAMOJO_CLIENT_SECRET'),
        'api_key' => env('INSTAMOJO_API_KEY'), 'auth_token' => env('INSTAMOJO_AUTH_TOKEN'),
        'private_salt' => env('INSTAMOJO_PRIVATE_SALT'),
        'auth_url' => env('INSTAMOJO_AUTH_URL', 'https://api.instamojo.com/oauth2/token/'),
        'base_url' => env('INSTAMOJO_BASE_URL', env('INSTAMOJO_CLIENT_ID') ? 'https://api.instamojo.com/v2' : 'https://www.instamojo.com/api/1.1'),
        'legacy_base_url' => env('INSTAMOJO_LEGACY_BASE_URL', 'https://www.instamojo.com/api/1.1'),
        'redirect_url' => env('INSTAMOJO_REDIRECT_URL', rtrim(env('APP_URL', ''), '/').'/payments/instamojo/callback'),
        'webhook_url' => env('INSTAMOJO_WEBHOOK_URL', rtrim(env('APP_URL', ''), '/').'/api/v1/webhooks/payments/instamojo'),
    ],
    'ai' => ['enabled' => (bool) (env('OPENAI_API_KEY') ?: env('GEMINI_API_KEY') ?: env('OLLAMA_BASE_URL')),
        // The chat model Dhanode uses for every business (an ai_models code such as gpt-6-luna). Empty: Gemini first.
        'default_chat_model' => env('AI_DEFAULT_CHAT_MODEL')],

    'openai' => ['api_key' => preg_replace('/\\s+/', '', (string) env('OPENAI_API_KEY')), 'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'), 'image_quality' => env('OPENAI_IMAGE_QUALITY', 'high')],
    'gemini' => ['api_key' => env('GEMINI_API_KEY'), 'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta')],
    'xai' => ['api_key' => env('XAI_API_KEY'), 'base_url' => env('XAI_BASE_URL', 'https://api.x.ai/v1')],
    'minimax' => ['api_key' => env('MINIMAX_API_KEY'), 'video_credits' => env('MINIMAX_VIDEO_CREDITS')],
    'seedance' => ['api_key' => env('SEEDANCE_API_KEY'), 'base_url' => env('SEEDANCE_BASE_URL')],
    'apimart' => [
        'key' => env('APIMART_API_KEY'),
        'keys' => [
            'omni' => env('APIMART_API_KEY_OMNI'),
            'seedance25' => env('APIMART_API_KEY_SEEDANCE25'),
            'seedance20' => env('APIMART_API_KEY_SEEDANCE20'),
            'kling' => env('APIMART_API_KEY_KLING'),
            'grok' => env('APIMART_API_KEY_GROK'),
            'minimax' => env('APIMART_API_KEY_MINIMAX'),
            'seedance25flash' => env('APIMART_API_KEY_SEEDANCE25FLASH'),
            'kling4' => env('APIMART_API_KEY_KLING4'),
            'veo' => env('APIMART_API_KEY_VEO'),
            'wan' => env('APIMART_API_KEY_WAN'),
            'pixverse' => env('APIMART_API_KEY_PIXVERSE'),
            'vidu' => env('APIMART_API_KEY_VIDU'),
            'muse' => env('APIMART_API_KEY_MUSE'),
        ],
        'image_keys' => [
            'chatgpt25' => env('APIMART_IMAGE_CHATGPT25') ?: env('APIMART_API_KEY_IMAGE_CHATGPT25'),
            'chatgpt2' => env('APIMART_IMAGE_CHATGPT2') ?: env('APIMART_API_KEY_IMAGE_CHATGPT2'),
            'nano_banana_pro' => env('APIMART_IMAGE_NANOBANANAPRO') ?: env('APIMART_API_KEY_IMAGE_NANO_BANANA_PRO'),
            'nano_banana_2' => env('APIMART_IMAGE_NANOBANANA2') ?: env('APIMART_API_KEY_IMAGE_NANO_BANANA_2'),
            'seedream50pro' => env('APIMART_IMAGE_SEEDREAMPRO5') ?: env('APIMART_API_KEY_IMAGE_SEEDREAM50_PRO'),
            'chatgpt26' => env('APIMART_IMAGE_CHATGPT26'),
            'nano_banana_3' => env('APIMART_IMAGE_NANOBANANA3'),
            'muse_image_2' => env('APIMART_IMAGE_MUSEIMAGE2'),
        ],
        'base_url' => env('APIMART_BASE_URL', 'https://api.apimart.ai'),
        'video_model' => env('APIMART_VIDEO_MODEL', 'seedance-2.5'),
        'submit_timeout' => (int) env('APIMART_SUBMIT_TIMEOUT', 180),
        'image_submit_timeout' => (int) env('APIMART_IMAGE_SUBMIT_TIMEOUT', 180),
        'image_poll_timeout' => (int) env('APIMART_IMAGE_POLL_TIMEOUT', 240),
        'image_poll_interval_ms' => (int) env('APIMART_IMAGE_POLL_INTERVAL_MS', 3000),
    ],
    'video_post_processing' => [
        'enabled' => filter_var(env('VIDEO_POST_PROCESSING_ENABLED', true), FILTER_VALIDATE_BOOL),
        'ffmpeg_binary' => env('FFMPEG_BINARY', 'ffmpeg'),
        'ffprobe_binary' => env('FFPROBE_BINARY', 'ffprobe'),
        'timeout' => (int) env('VIDEO_POST_PROCESSING_TIMEOUT', 180),
    ],
    // Public ID of Dhanode's own business. Demo requests from the website become leads in its CRM.
    'website' => ['leads_business_id' => env('WEBSITE_LEADS_BUSINESS_ID')],
    'ollama' => ['base_url' => env('OLLAMA_BASE_URL', 'http://127.0.0.1:11434'), 'timeout' => (int) env('OLLAMA_TIMEOUT', 120)],
    'evolution' => ['enabled' => (bool) env('EVOLUTION_API_KEY'), 'base_url' => env('EVOLUTION_BASE_URL'), 'api_key' => env('EVOLUTION_API_KEY'), 'webhook_secret' => env('EVOLUTION_WEBHOOK_SECRET'), 'delay_ms' => (int) env('EVOLUTION_MESSAGE_DELAY_MS', 800)],
    'msgking' => [
        'enabled' => (bool) (env('MSGKING_READ_API_KEY') ?: env('MSGKING_REPLY_API_KEY') ?: env('MSGKING_API_ACCESS_KEY')),
        'base_url' => env('MSGKING_BASE_URL') ?: 'https://msgkingcloud.com/api/v1',
        'business_public_id' => trim((string) env('MSGKING_BUSINESS_PUBLIC_ID')),
        'access_key' => env('MSGKING_API_ACCESS_KEY'),
        'read_key' => env('MSGKING_READ_API_KEY') ?: env('MSGKING_API_ACCESS_KEY'),
        'reply_key' => env('MSGKING_REPLY_API_KEY'),
        'timeout' => (int) (env('MSGKING_TIMEOUT') ?: 30),
        'webhook_secret' => env('MSGKING_WEBHOOK_SECRET'),
        'webhook_tolerance' => (int) (env('MSGKING_WEBHOOK_TOLERANCE') ?: 300),
        'bulk_per_minute' => (int) (env('MSGKING_BULK_PER_MINUTE') ?: 30),
        'allowed_waba_ids' => array_values(array_filter(array_map('trim', explode(',', (string) env('MSGKING_ALLOWED_WABA_IDS', ''))))),
    ],

    // Meta Pixel on the public website. It loads only after a visitor allows ads measurement (Cookie Policy).
    'meta_pixel' => [
        'id' => env('META_PIXEL_ID', '830164313420063'),
    ],
];
