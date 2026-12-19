<?php

return [
    'secret_key' => env('XPAY_SECRET_KEY', ''),
    'publishable_key' => env('XPAY_PUBLISHABLE_KEY', ''),
    'webhook_secret' => env('XPAY_WEBHOOK_SECRET', ''),
    'webhook_signature_header' => env('XPAY_WEBHOOK_SIGNATURE_HEADER', ''),
    'webhook_tolerance' => (int) env('XPAY_WEBHOOK_TOLERANCE', 300),
    'base_url' => env('XPAY_BASE_URL', 'https://api.xpay.app/'),
    'default_currency' => env('XPAY_DEFAULT_CURRENCY', 'EGP'),
    'allowed_currencies' => env('XPAY_ALLOWED_CURRENCIES'),
];
