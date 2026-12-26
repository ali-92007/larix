<?php

return [
    // Restrict this list in production. Wildcard origins cannot use credentials.
    'allowed_origins' => ['*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With'],

    'supports_credentials' => false,

    'max_age' => 0,
];
