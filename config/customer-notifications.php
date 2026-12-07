<?php

return [
    'email' => [
        'from_address' => env('CUSTOMER_NOTIFICATION_FROM_ADDRESS', env('MAIL_FROM_ADDRESS')),
        'from_name' => env('CUSTOMER_NOTIFICATION_FROM_NAME', env('MAIL_FROM_NAME', env('APP_NAME'))),
    ],
    'channels' => [
        'sms' => [
            'endpoint' => env('CUSTOMER_SMS_ENDPOINT'),
            'token' => env('CUSTOMER_SMS_TOKEN'),
            'timeout' => (int) env('CUSTOMER_SMS_TIMEOUT', 15),
            'reference_json_path' => env('CUSTOMER_SMS_REFERENCE_PATH', 'id'),
        ],
        'whatsapp' => [
            'endpoint' => env('CUSTOMER_WHATSAPP_ENDPOINT'),
            'token' => env('CUSTOMER_WHATSAPP_TOKEN'),
            'timeout' => (int) env('CUSTOMER_WHATSAPP_TIMEOUT', 15),
            'reference_json_path' => env('CUSTOMER_WHATSAPP_REFERENCE_PATH', 'id'),
        ],
    ],
    'retry' => [
        'max_attempts' => (int) env('CUSTOMER_NOTIFICATION_MAX_ATTEMPTS', 4),
        'delay_seconds' => (int) env('CUSTOMER_NOTIFICATION_RETRY_DELAY', 120),
    ],
];
