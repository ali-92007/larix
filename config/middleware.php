<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Middleware Aliases
    |--------------------------------------------------------------------------
    |
    | Register short names for middleware classes. Routes can then reference
    | these aliases instead of using fully-qualified class names.
    |
    */

    'aliases' => [
        // 'auth' => App\\Http\\Middleware\\Authenticate::class,
        // 'cors' => Larix\\Http\\Middleware\\Cors::class,
        // 'throttle' => App\\Http\\Middleware\\RateLimit::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Middleware Groups
    |--------------------------------------------------------------------------
    |
    | Groups let routes share a small, reusable middleware stack.
    |
    */

    'groups' => [
        // 'api' => ['cors', 'throttle:60,1'],
    ],
];
