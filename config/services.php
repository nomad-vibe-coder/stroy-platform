<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Внешние сервисы (third party services)
    |--------------------------------------------------------------------------
    */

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

    /*
    |--------------------------------------------------------------------------
    | Интеграция с WordPress (этап 4)
    |--------------------------------------------------------------------------
    |
    | Источник учётных записей для SSO / синхронизации пользователей,
    | заказов и бонусов.
    |
    */

    'wordpress' => [
        'base_url' => env('WP_BASE_URL'),
        'shared_secret' => env('WP_SHARED_SECRET'),
        'timeout' => (int) env('WP_TIMEOUT', 15),
    ],

];
