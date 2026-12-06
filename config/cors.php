<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_unique(array_merge(
        [
            env('FRONTEND_URL', 'https://motafawweq.vercel.app'),
            'https://motafawweq.vercel.app',
        ],
        env('APP_ENV', 'production') === 'production'
            ? []
            : [
                'http://localhost:5173',
                'http://localhost:3000',
                'http://127.0.0.1:5173',
                'http://127.0.0.1:3000',
            ]
    )))),

    // SECURITY (M-5): Never expose wildcard tunnel/preview subdomains in production
    'allowed_origins_patterns' => env('APP_ENV', 'production') === 'production'
        ? array_filter(array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGIN_PATTERNS', ''))))
        : [
            '#^https://motafawweq(-[a-z0-9-]+)?\.vercel\.app$#',
            '#^https://[a-z0-9-]+\.ngrok-free\.(app|dev)$#',
        ],

    'allowed_headers' => [
        'Content-Type',
        'X-Requested-With',
        'Authorization',
        'Accept',
        'Accept-Language',
        'X-Locale',
        'X-XSRF-TOKEN',
        'Idempotency-Key',
        'ngrok-skip-browser-warning',
    ],

    'exposed_headers' => [
        'Authorization',
        'X-Idempotent-Replayed',
        'Content-Disposition',
    ],

    'max_age' => 86400,

    'supports_credentials' => true,

];
