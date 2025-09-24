<?php

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie', 'download', 'csrf-token', 'test-cors'],

    'allowed_methods' => ['*'],

    'allowed_origins' => ['http://localhost:3000'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true, // This is important for CSRF cookies

];