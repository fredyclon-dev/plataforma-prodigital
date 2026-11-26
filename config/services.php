<?php

return [

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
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

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'sandbox' => filter_var(env('STRIPE_SANDBOX', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'yousign' => [
        'api_key' => env('YOUSIGN_API_KEY'),
        'webhook_secret' => env('YOUSIGN_WEBHOOK_SECRET'),
        'api_url' => env('YOUSIGN_API_URL', 'https://api-sandbox.yousign.app/v3'),
        'sandbox' => filter_var(env('YOUSIGN_SANDBOX', true), FILTER_VALIDATE_BOOLEAN),
    ],

];
