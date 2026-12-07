<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Настройки CORS (Cross-Origin Resource Sharing)
    |--------------------------------------------------------------------------
    |
    | Платформа раздаёт API для фронтенда (Vue 3 + Inertia) и будущих
    | интеграций (WordPress, PWA-сканер QR).
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => explode(',', env('CORS_ALLOWED_ORIGINS', '*')),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
