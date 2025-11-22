// FILE: /config/app.php
<?php

return [
    'name' => 'SplashMarketing',
    'url' => getenv('APP_URL') ?: 'http://localhost',
    'timezone' => 'UTC',
    'debug' => getenv('APP_DEBUG') === 'true',

    'upload' => [
        'max_size' => 10 * 1024 * 1024, // 10MB
        'allowed_types' => ['csv', 'jpg', 'jpeg', 'png', 'pdf'],
    ],

    'pagination' => [
        'per_page' => 20,
    ],

    'rate_limit' => [
        'tracking' => 100, // requests per minute
        'api' => 60, // requests per minute
    ],
];
