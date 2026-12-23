<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Firebase Cloud Messaging (FCM HTTP v1) Configuration
    |--------------------------------------------------------------------------
    | When FCM_ENABLED is omitted (null), FCM auto-enables only if the
    | credentials JSON file exists and is valid, and safely disables otherwise.
    */
    'enabled' => env('FCM_ENABLED'),

    'credentials_path' => env('FIREBASE_CREDENTIALS', 'storage/app/firebase/firebase-credentials.json'),

    // Optional inline service account array override (primarily for tests)
    'credentials' => null,

    'oauth_token_uri' => env('FCM_OAUTH_TOKEN_URI', 'https://oauth2.googleapis.com/token'),

    'oauth_scope' => 'https://www.googleapis.com/auth/firebase.messaging',

    'oauth_cache_ttl' => (int) env('FCM_OAUTH_CACHE_TTL', 3000),

    'timeout' => (int) env('FCM_TIMEOUT', 8),

    'batch_size' => (int) env('FCM_BATCH_SIZE', 100),

    'brand_color' => '#1a4d2e',

    'default_channel_id' => 'wartil_general',

    'default_sound' => 'default',

    'default_logo_path' => 'images/mainlogo.png',

    'low_balance_threshold' => (int) env('FCM_LOW_BALANCE_THRESHOLD', 10),

    'low_balance_schedule_time' => env('FCM_LOW_BALANCE_SCHEDULE_TIME', '18:00'),

    /*
    |--------------------------------------------------------------------------
    | Android Notification Channels
    |--------------------------------------------------------------------------
    */
    'channels' => [
        'wartil_general' => [
            'label' => 'إشعارات عامة',
            'sound' => 'default',
        ],
        'wartil_bookings' => [
            'label' => 'الحجوزات والجلسات',
            'sound' => 'default',
        ],
        'wartil_maqraa' => [
            'label' => 'المقرأة الجماعية',
            'sound' => 'default',
        ],
        'wartil_finance' => [
            'label' => 'المحفظة والباقات والسحوبات',
            'sound' => 'default',
        ],
        'wartil_calls' => [
            'label' => 'المكالمات الواردة',
            'sound' => 'default',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Standardized Wartil Notification Types Registry
    |--------------------------------------------------------------------------
    */
    'types' => [
        'admin_broadcast' => [
            'label' => 'إشعار إداري عام',
            'channel_id' => 'wartil_general',
            'sound' => 'default',
        ],
        'gift_received' => [
            'label' => 'هدية جديدة',
            'channel_id' => 'wartil_finance',
            'sound' => 'default',
        ],
        'daily_free_minutes' => [
            'label' => 'تجديد الدقائق المجانية اليومية',
            'channel_id' => 'wartil_finance',
            'sound' => 'default',
        ],
        'wallet_recharged' => [
            'label' => 'شحن المحفظة',
            'channel_id' => 'wartil_finance',
            'sound' => 'default',
        ],
        'low_balance' => [
            'label' => 'انخفاض رصيد الدقائق',
            'channel_id' => 'wartil_finance',
            'sound' => 'default',
        ],
        'booking_confirmed' => [
            'label' => 'تأكيد الحجز',
            'channel_id' => 'wartil_bookings',
            'sound' => 'default',
        ],
        'booking_reminder' => [
            'label' => 'تذكير بموعد الجلسة',
            'channel_id' => 'wartil_bookings',
            'sound' => 'default',
        ],
        'booking_cancelled' => [
            'label' => 'إلغاء الحجز',
            'channel_id' => 'wartil_bookings',
            'sound' => 'default',
        ],
        'maqraa_reminder' => [
            'label' => 'تذكير بالمقرأة',
            'channel_id' => 'wartil_maqraa',
            'sound' => 'default',
        ],
        'maqraa_started' => [
            'label' => 'بدء جلسة المقرأة',
            'channel_id' => 'wartil_maqraa',
            'sound' => 'default',
        ],
        'teacher_approved' => [
            'label' => 'قبول حساب المعلم',
            'channel_id' => 'wartil_general',
            'sound' => 'default',
        ],
        'teacher_rejected' => [
            'label' => 'رفض طلب المعلم',
            'channel_id' => 'wartil_general',
            'sound' => 'default',
        ],
        'withdrawal_approved' => [
            'label' => 'الموافقة على طلب السحب',
            'channel_id' => 'wartil_finance',
            'sound' => 'default',
        ],
        'withdrawal_rejected' => [
            'label' => 'رفض طلب السحب',
            'channel_id' => 'wartil_finance',
            'sound' => 'default',
        ],
        'incoming_call' => [
            'label' => 'مكالمة واردة',
            'channel_id' => 'wartil_calls',
            'sound' => 'default',
        ],
        'missed_call' => [
            'label' => 'مكالمة فائتة',
            'channel_id' => 'wartil_calls',
            'sound' => 'default',
        ],
        'new_ad' => [
            'label' => 'إعلان وعرض جديد',
            'channel_id' => 'wartil_general',
            'sound' => 'default',
        ],
        'new_rating' => [
            'label' => 'تقييم جديد للمعلم',
            'channel_id' => 'wartil_general',
            'sound' => 'default',
        ],
        'new_report' => [
            'label' => 'تقرير تقييم جلسة جديد',
            'channel_id' => 'wartil_general',
            'sound' => 'default',
        ],
    ],
];
