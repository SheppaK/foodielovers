<?php

declare(strict_types=1);

use App\Core\ApiAuth;
use App\Core\Request;
use App\Core\Router;
use App\Services\InstallService;

/**
 * JSON API for the Foodie Lovers Android app.
 * The website keeps using public/index.php, sessions, and CSRF.
 */

$script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$rewritten = preg_replace('#/api/index\.php$#', '/index.php', $script);
if (is_string($rewritten) && $rewritten !== '') {
    $_SERVER['SCRIPT_NAME'] = $rewritten;
}

require dirname(__DIR__, 2) . '/bootstrap.php';

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

if (!InstallService::isInstalled()) {
    json_response(['ok' => false, 'message' => 'Foodie Lovers is not installed yet.'], 503);
}

$type = (string) ($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '');
if (str_contains($type, 'application/json')) {
    $raw = file_get_contents('php://input');
    if (is_string($raw) && $raw !== '') {
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            json_response(['ok' => false, 'message' => 'Send a JSON object.'], 400);
        }
        $_POST = $decoded;
    }
}

try {
    ApiAuth::ensureSchema();
    ApiAuth::authenticate();
    $request = Request::capture();
    $router = new Router();
    require base_path('routes/api.php');
    $router->dispatch($request);
} catch (Throwable $e) {
    log_error($e->getMessage(), ['file' => $e->getFile(), 'line' => $e->getLine()]);
    $message = config('app.debug') ? $e->getMessage() : 'Something went wrong.';
    if (!headers_sent()) {
        json_response(['ok' => false, 'message' => $message], 500);
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
}
