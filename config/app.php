<?php

declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'Foodie Lovers'),
    'env' => env('APP_ENV', 'local'),
    'debug' => filter_var(env('APP_DEBUG', 'true'), FILTER_VALIDATE_BOOLEAN),
    'url' => rtrim((string) env('APP_URL', ''), '/'),
    'key' => env('APP_KEY', ''),
    'timezone' => env('APP_TIMEZONE', 'Africa/Johannesburg'),
    'session_name' => 'fl_session',
    'session_lifetime' => 120,
    'remember_days' => 30,
    'upload_max_kb' => 2048,
    'upload_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
];
