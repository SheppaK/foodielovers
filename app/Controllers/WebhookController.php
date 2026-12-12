<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Services\KcPayService;
use App\Services\PaymentService;
use Throwable;

final class WebhookController extends Controller
{
    public function flutterwave(Request $request, array $params = []): void
    {
        try {
            $raw = file_get_contents('php://input') ?: '';
            PaymentService::handleFlutterwaveWebhook($raw, (string) ($_SERVER['HTTP_VERIF_HASH'] ?? ''));
            json_response(['ok' => true]);
        } catch (Throwable $e) {
            log_error('Webhook rejected: ' . $e->getMessage());
            json_response(['ok' => false], 400);
        }
    }

    public function kcpay(Request $request, array $params = []): void
    {
        try {
            $body = json_decode(file_get_contents('php://input') ?: '', true);
            if (!is_array($body)) {
                json_response(['success' => false, 'message' => 'Invalid payload'], 400);
            }
            KcPayService::handleCallback($body);
            json_response(['success' => true]);
        } catch (Throwable $e) {
            log_error('KC Pay callback rejected: ' . $e->getMessage());
            $code = $e->getMessage() === 'Order not found.' ? 404 : 400;
            json_response(['success' => false, 'message' => 'Callback was not applied'], $code);
        }
    }
}
