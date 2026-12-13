<?php

return [
    'delivery_mode' => env('OTP_DELIVERY_MODE', 'provider'),
    'expires_seconds' => (int) env('OTP_EXPIRES_SECONDS', 300),
    // OTP validity and resend throttling are separate security controls.
    'expires_minutes' => (int) env('OTP_EXPIRES_MINUTES', 5),
    'resend_after_seconds' => (int) env('OTP_RESEND_AFTER_SECONDS', 60),
    'max_requests' => (int) env('OTP_MAX_REQUESTS', 5),
    // SECURITY (second pass): cap on OTP messages one network (IP address) can trigger per hour, so a script
    // cannot drain the SMS balance or mail-bomb strangers through the sign-up/login forms. 0 switches a cap off.
    // Raise these for an in-person event where many people sign up on the same Wi-Fi.
    'max_sms_sends_per_ip_per_hour' => (int) env('OTP_MAX_SMS_PER_IP_PER_HOUR', 60),
    'max_email_sends_per_ip_per_hour' => (int) env('OTP_MAX_EMAIL_PER_IP_PER_HOUR', 120),
    'temporary_enabled' => (bool) env('TEMPORARY_LOGIN_OTP_ENABLED', false),
    'temporary_code' => env('TEMPORARY_LOGIN_OTP_CODE'),
    'business_login_code' => env('LOCAL_BUSINESS_LOGIN_OTP'),
];
