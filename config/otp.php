<?php

return [
    /*
    |--------------------------------------------------------------------------
    | OTP Resend & Expiration Settings
    |--------------------------------------------------------------------------
    */
    'resend_cooldown_seconds' => (int) env('OTP_RESEND_COOLDOWN_SECONDS', 60),
    'expiry_minutes' => (int) env('OTP_EXPIRY_MINUTES', 10),

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting & Brute-Force Protection
    |--------------------------------------------------------------------------
    */
    'max_hourly_requests' => (int) env('OTP_MAX_HOURLY_REQUESTS', 5),
    'max_hourly_ip_requests' => (int) env('OTP_MAX_HOURLY_IP_REQUESTS', 30),
    'max_verify_attempts' => (int) env('OTP_MAX_VERIFY_ATTEMPTS', 5),
    'max_complete_attempts' => (int) env('OTP_MAX_COMPLETE_ATTEMPTS', 10),

    /*
    |--------------------------------------------------------------------------
    | Verification Session Lifetime
    |--------------------------------------------------------------------------
    */
    'registration_session_ttl_minutes' => (int) env('OTP_REGISTRATION_SESSION_TTL_MINUTES', 45),
    'password_reset_session_ttl_minutes' => (int) env('OTP_PASSWORD_RESET_SESSION_TTL_MINUTES', 30),

    /*
    |--------------------------------------------------------------------------
    | Concurrency & Mail Delivery
    |--------------------------------------------------------------------------
    */
    'lock_seconds' => (int) env('OTP_LOCK_SECONDS', 15),
    'queue_mail' => filter_var(env('OTP_QUEUE_MAIL', false), FILTER_VALIDATE_BOOLEAN),
];
