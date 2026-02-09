<?php

return [
    'api_key' => env('ODERO_API_KEY', ''),
    'secret_key' => env('ODERO_SECRET_KEY', ''),
    'sandbox' => env('ODERO_SANDBOX', true),
    'region' => env('ODERO_REGION', 'az'),

    'base_urls' => [
        'tr' => [
            'sandbox' => 'https://sandbox-api-gateway.oderopay.com.tr',
            'live' => 'https://api-gateway.oderopay.com.tr',
        ],
        'az' => [
            'sandbox' => 'https://sbx-api-gateway.odero.az',
            'live' => 'https://api-gateway.odero.az',
        ],
    ],

    'auth_version' => 'V1',
    'timeout' => 30,

    'retry' => [
        'times' => 3,
        'sleep' => 100,
    ],

    'logging' => [
        'enabled' => env('ODERO_LOG_ENABLED', false),
        'channel' => env('ODERO_LOG_CHANNEL', 'stack'),
    ],
];
