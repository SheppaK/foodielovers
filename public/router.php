<?php

declare(strict_types=1);

/**
 * Router for PHP's built-in server: php -S localhost:8080 -t public public/router.php
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if (str_starts_with($uri, '/api')) {
    require __DIR__ . '/api/index.php';
    return true;
}
$file = __DIR__ . $uri;
if ($uri !== '/' && is_file($file)) {
    return false;
}
require __DIR__ . '/index.php';
