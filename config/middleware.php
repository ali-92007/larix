<?php

return [
    'aliases' => [
        'cors' => Larix\Foundation\Http\Middleware\Cors::class,
        'throttle' => Larix\Foundation\Http\Middleware\ThrottleRequests::class,
    ],

    'groups' => [
        'api' => ['cors', 'throttle:60,1'],
    ],
];
