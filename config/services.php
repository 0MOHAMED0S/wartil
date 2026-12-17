<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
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
    'paymob' => [
        'base_url' => env('PAYMOB_BASE_URL', 'https://accept.paymob.com/api'),
        'api_key' => env('PAYMOB_API_KEY'),
    ],
    'agora' => [
        'app_id' => env('AGORA_APP_ID'),
        'app_certificate' => env('AGORA_APP_CERTIFICATE'),
        'customer_id' => env('AGORA_CUSTOMER_ID'),
        'customer_certificate' => env('AGORA_CUSTOMER_CERTIFICATE', env('AGORA_CUSTOMER_SECRET')),
        'recorder_uid' => (int) env('AGORA_RECORDER_UID', 2000000999),
        'timeout' => (int) env('AGORA_HTTP_TIMEOUT', 15),
        'storage_vendor' => (int) env('AGORA_STORAGE_VENDOR', 11),
        'storage_region' => (int) env('AGORA_STORAGE_REGION', 0),
        'storage_bucket' => env('AGORA_STORAGE_BUCKET'),
        'storage_access_key' => env('AGORA_STORAGE_ACCESS_KEY'),
        'storage_secret_key' => env('AGORA_STORAGE_SECRET_KEY'),
        'storage_endpoint' => env('AGORA_STORAGE_ENDPOINT'),
        'public_url' => env('CLOUDFLARE_R2_PUBLIC_URL'),
    ],
    'pusher' => [
        'driver' => 'pusher',
        'key' => env('PUSHER_APP_KEY'),
        'secret' => env('PUSHER_APP_SECRET'),
        'app_id' => env('PUSHER_APP_ID'),
        'options' => [
            'cluster' => env('PUSHER_APP_CLUSTER'),
            'use_tls' => true, // ✅ تأكد من أن هذه true
        ],
    ],
    'onesignal' => [
        'app_id' => env('ONESIGNAL_APP_ID'),
        'rest_api_key' => env('ONESIGNAL_REST_API_KEY'),
    ],
    'apns_voip' => [
        'enabled' => env('APNS_VOIP_ENABLED', false),
        'team_id' => env('APNS_VOIP_TEAM_ID'),
        'key_id' => env('APNS_VOIP_KEY_ID'),
        'bundle_id' => env('APNS_VOIP_BUNDLE_ID'),
        'key_path' => env('APNS_VOIP_KEY_PATH'),
        'private_key' => env('APNS_VOIP_PRIVATE_KEY'),
        'production' => env('APNS_VOIP_PRODUCTION', true),
        'uuid_namespace' => env('APNS_VOIP_UUID_NAMESPACE', '6ba7b811-9dad-11d1-80b4-00c04fd430c8'),
        'timeout' => (int) env('APNS_VOIP_TIMEOUT', 5),
    ],
];
