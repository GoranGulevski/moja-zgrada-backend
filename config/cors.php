<?php

return [

    /*
    |--------------------------------------------------------------------------
    | CORS Конфигурација
    |--------------------------------------------------------------------------
    |
    | Овде дефинираме кој frontend има право да прави барања до backend-от.
    | За девелопмент користиме localhost:5173, а за production ќе ставиш
    | реален домен преку FRONTEND_URL .env променливата.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        env('FRONTEND_URL', 'http://localhost:5173'),
        env('ANDROID_APP_URL', '*'),
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];
