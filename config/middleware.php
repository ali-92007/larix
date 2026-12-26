<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Middleware Aliases
    |--------------------------------------------------------------------------
    */

    'aliases' => [
        'cors' => Larix\\Foundation\\Http\\Middleware\\Cors::class,
        'throttle' => Larix\\Foundation\\Http\\Middleware\\ThrottleRequests::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Middleware Groups
    |--------------------------------------------------------------------------
    */

    'groups' => [
        'api' => ['cors', 'throttle:60,1'],
    ],
];
