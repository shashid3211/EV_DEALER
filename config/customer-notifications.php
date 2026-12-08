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
            'provider' => 'meta_cloud_api',
            'phone_number_id' => env('META_WHATSAPP_PHONE_NUMBER_ID'),
            'access_token' => env('META_WHATSAPP_ACCESS_TOKEN'),
            'graph_version' => env('META_WHATSAPP_GRAPH_VERSION'),
            'timeout' => (int) env('META_WHATSAPP_TIMEOUT', 20),
            'webhook_verify_token' => env('META_WHATSAPP_WEBHOOK_VERIFY_TOKEN'),
            'app_secret' => env('META_WHATSAPP_APP_SECRET'),
        ],
    ],
    'retry' => [
        'max_attempts' => (int) env('CUSTOMER_NOTIFICATION_MAX_ATTEMPTS', 4),
        'delay_seconds' => (int) env('CUSTOMER_NOTIFICATION_RETRY_DELAY', 120),
    ],
];
