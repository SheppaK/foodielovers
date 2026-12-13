<?php

declare(strict_types=1);

use App\Controllers\Api\AuthApiController;
use App\Controllers\Api\CartApiController;
use App\Controllers\Api\CatalogApiController;
use App\Controllers\Api\CheckoutApiController;
use App\Controllers\Api\OrderApiController;
use App\Core\Database;

$router->get('/api/v1/health', static function ($request, array $params = []): void {
    unset($request, $params);
    Database::fetch('SELECT 1 AS ok');
    json_response([
        'ok' => true,
        'message' => '',
        'data' => ['service' => 'foodie-lovers', 'api' => 'v1'],
    ]);
});

$router->post('/api/v1/auth/register', [AuthApiController::class, 'register']);
$router->post('/api/v1/auth/login', [AuthApiController::class, 'login']);
$router->post('/api/v1/auth/logout', [AuthApiController::class, 'logout']);
$router->get('/api/v1/auth/me', [AuthApiController::class, 'me']);
$router->post('/api/v1/auth/verify', [AuthApiController::class, 'verify']);
$router->post('/api/v1/auth/resend-verification', [AuthApiController::class, 'resend']);

$router->get('/api/v1/config', [CatalogApiController::class, 'config']);
$router->get('/api/v1/bootstrap', [CatalogApiController::class, 'bootstrap']);
$router->get('/api/v1/categories', [CatalogApiController::class, 'categories']);
$router->get('/api/v1/menu', [CatalogApiController::class, 'menu']);
$router->get('/api/v1/products/{slug}', [CatalogApiController::class, 'show']);

$router->get('/api/v1/cart', [CartApiController::class, 'show']);
$router->post('/api/v1/cart/items', [CartApiController::class, 'add']);
$router->post('/api/v1/cart/items/{id}', [CartApiController::class, 'update']);
$router->post('/api/v1/cart/items/{id}/delete', [CartApiController::class, 'remove']);
$router->post('/api/v1/cart/coupon', [CartApiController::class, 'coupon']);
$router->post('/api/v1/cart/coupon/remove', [CartApiController::class, 'removeCoupon']);
$router->post('/api/v1/cart/order-type', [CartApiController::class, 'orderType']);

$router->get('/api/v1/checkout', [CheckoutApiController::class, 'show']);
$router->post('/api/v1/checkout', [CheckoutApiController::class, 'store']);

$router->get('/api/v1/orders', [OrderApiController::class, 'index']);
$router->get('/api/v1/orders/{number}', [OrderApiController::class, 'show']);
