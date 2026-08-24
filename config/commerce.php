<?php

return [
    'default_provider' => env('PAYMENT_PROVIDER', 'sandbox'),
    'order_ttl_minutes' => (int) env('ORDER_TTL_MINUTES', 60),
    'entitlement_cache_store' => env('ENTITLEMENT_CACHE_STORE', 'redis'),
    'entitlement_cache_ttl_seconds' => (int) env('ENTITLEMENT_CACHE_TTL_SECONDS', 120),
    'providers' => [
        'sandbox' => ['webhook_secret' => env('PAYMENT_SANDBOX_WEBHOOK_SECRET')],
        'duitku' => [
            'merchant_code' => env('DUITKU_MERCHANT_CODE'),
            'api_key' => env('DUITKU_API_KEY'),
            'environment' => env('DUITKU_ENVIRONMENT', 'sandbox'),
            'payment_method' => env('DUITKU_PAYMENT_METHOD', 'VC'),
            'callback_url' => env('DUITKU_CALLBACK_URL', env('APP_URL').'/api/v1/builder/webhooks/payments'),
            'return_url' => env('DUITKU_RETURN_URL', env('APP_URL').'/member/transactions'),
            'timeout_seconds' => (int) env('DUITKU_TIMEOUT_SECONDS', 15),
        ],
    ],
];
