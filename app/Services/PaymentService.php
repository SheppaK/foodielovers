<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use RuntimeException;

/**
 * Payment records are only marked paid by a staff confirmation
 * or by a verified gateway response. The browser never decides.
 */
final class PaymentService
{
    public static function enabled(): array
    {
        $methods = [];
        if (self::flag('PAYMENT_COD_ENABLED', true)) {
            $methods['cod'] = 'Cash on Delivery';
        }
        if (self::flag('PAYMENT_COC_ENABLED', true)) {
            $methods['coc'] = 'Cash on Collection';
        }
        if (self::flag('PAYMENT_MANUAL_ENABLED', true)) {
            $methods['manual'] = 'Manual payment';
        }
        if (self::flag('FLUTTERWAVE_ENABLED', false) && env('FLUTTERWAVE_SECRET_KEY')) {
            $methods['flutterwave'] = 'Card or mobile money';
        }
        if (KcPayService::ready()) {
            $methods['mobile_money'] = 'Mobile money (MTN, Airtel, Zamtel)';
        }
        return $methods;
    }

    public static function allowedFor(string $orderType): array
    {
        $methods = self::enabled();
        if ($orderType !== 'delivery') {
            unset($methods['cod']);
        }
        if ($orderType !== 'collection') {
            unset($methods['coc']);
        }
        return $methods;
    }

    public static function create(int $orderId, string $method, string $amount, string $currency): int
    {
        return Database::insert('payments', [
            'order_id' => $orderId,
            'method' => $method,
            'status' => 'pending',
            'amount' => $amount,
            'currency' => $currency,
            'gateway' => match ($method) {
                'flutterwave' => 'flutterwave',
                'mobile_money' => 'kcpay',
                default => null,
            },
            'transaction_ref' => null,
        ]);
    }

    public static function markPaid(int $paymentId, ?int $actorId, ?string $reference = null, ?array $payload = null): void
    {
        $payment = Database::fetch('SELECT * FROM payments WHERE id = :id', ['id' => $paymentId]);
        if (!$payment) {
            throw new RuntimeException('Payment not found.');
        }
        if ($payment['status'] === 'paid') {
            return;
        }
        Database::update('payments', [
            'status' => 'paid',
            'transaction_ref' => $reference,
            'gateway_payload' => $payload ? json_encode($payload) : $payment['gateway_payload'],
            'confirmed_by' => $actorId,
            'paid_at' => date('Y-m-d H:i:s'),
        ], 'id = :id', ['id' => $paymentId]);
        $order = Database::fetch('SELECT * FROM orders WHERE id = :id', ['id' => (int) $payment['order_id']]);
        if ($order) {
            self::tellCustomer($order, 'Payment confirmed', 'We received payment for order ' . $order['order_number'] . '.');
            AuditService::log('payment.confirm', 'payment', $paymentId, ['order' => $order['order_number']]);
        }
    }

    public static function markStatus(int $paymentId, string $status, ?int $actorId): void
    {
        if (!in_array($status, ['failed', 'refunded', 'partially_refunded'], true)) {
            throw new RuntimeException('That payment status is not allowed.');
        }
        $payment = Database::fetch('SELECT * FROM payments WHERE id = :id', ['id' => $paymentId]);
        if (!$payment) {
            throw new RuntimeException('Payment not found.');
        }
        Database::update('payments', [
            'status' => $status,
            'confirmed_by' => $actorId,
        ], 'id = :id', ['id' => $paymentId]);
        AuditService::log('payment.' . $status, 'payment', $paymentId);
    }

    public static function startFlutterwave(array $order): ?string
    {
        $secret = (string) env('FLUTTERWAVE_SECRET_KEY', '');
        if ($secret === '' || !self::flag('FLUTTERWAVE_ENABLED', false)) {
            return null;
        }
        $payload = [
            'tx_ref' => $order['order_number'],
            'amount' => $order['total'],
            'currency' => setting('currency_code', 'ZMW'),
            'redirect_url' => absolute_url('/order/' . $order['order_number'] . '?token=' . $order['tracking_token']),
            'customer' => [
                'email' => $order['email'],
                'name' => trim($order['first_name'] . ' ' . $order['last_name']),
                'phonenumber' => $order['phone'],
            ],
            'customizations' => [
                'title' => setting('business_name', 'Foodie Lovers'),
                'description' => 'Order ' . $order['order_number'],
            ],
        ];
        $response = self::request('POST', 'https://api.flutterwave.com/v3/payments', $secret, $payload);
        $link = $response['data']['link'] ?? null;
        if (!$link) {
            log_error('Flutterwave did not return a payment link', ['response' => $response]);
            return null;
        }
        Database::execute(
            'UPDATE payments SET transaction_ref = :ref, gateway_payload = :payload WHERE order_id = :order',
            [
                'ref' => $order['order_number'],
                'payload' => json_encode(['init' => $payload['tx_ref']]),
                'order' => (int) $order['id'],
            ]
        );
        return (string) $link;
    }

    public static function handleFlutterwaveWebhook(string $raw, string $signature): void
    {
        $expected = (string) env('FLUTTERWAVE_WEBHOOK_HASH', '');
        if ($expected === '' || $signature === '' || !hash_equals($expected, $signature)) {
            throw new RuntimeException('Invalid webhook signature.');
        }
        $payload = json_decode($raw, true);
        $transactionId = $payload['data']['id'] ?? null;
        if (!$transactionId) {
            throw new RuntimeException('Webhook payload is incomplete.');
        }
        $verified = self::request('GET', 'https://api.flutterwave.com/v3/transactions/' . urlencode((string) $transactionId) . '/verify', (string) env('FLUTTERWAVE_SECRET_KEY'));
        $data = $verified['data'] ?? [];
        if (($data['status'] ?? '') !== 'successful') {
            return;
        }
        $order = Database::fetch('SELECT * FROM orders WHERE order_number = :ref', ['ref' => (string) ($data['tx_ref'] ?? '')]);
        if (!$order) {
            throw new RuntimeException('Order for this transaction was not found.');
        }
        $expectedAmount = PricingService::cents($order['total']);
        $paidAmount = PricingService::cents($data['amount'] ?? 0);
        $currency = strtoupper((string) ($data['currency'] ?? ''));
        if ($paidAmount !== $expectedAmount || $currency !== strtoupper((string) setting('currency_code', 'ZMW'))) {
            log_error('Flutterwave amount mismatch', ['order' => $order['order_number'], 'paid' => $paidAmount]);
            throw new RuntimeException('Payment amount did not match the order.');
        }
        $payment = Database::fetch('SELECT * FROM payments WHERE order_id = :id ORDER BY id DESC LIMIT 1', ['id' => (int) $order['id']]);
        if ($payment) {
            self::markPaid((int) $payment['id'], null, (string) $transactionId, $data);
        }
    }

    private static function tellCustomer(array $order, string $title, string $body): void
    {
        $path = '/order/' . $order['order_number'] . '?token=' . $order['tracking_token'];
        if (!empty($order['user_id'])) {
            NotificationService::notify((int) $order['user_id'], 'payment', $title, $body, ['url' => $path]);
            return;
        }
        NotificationService::emailGuest((string) $order['email'], (string) $order['first_name'], $title, $body, $path);
    }

    private static function request(string $method, string $url, string $secret, ?array $body = null): array
    {
        $ch = curl_init($url);
        $headers = ['Authorization: Bearer ' . $secret, 'Content-Type: application/json'];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 20,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
        $raw = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        if ($raw === false) {
            throw new RuntimeException($error ?: 'Payment gateway request failed.');
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    private static function flag(string $key, bool $default): bool
    {
        $value = env($key, $default ? 'true' : 'false');
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
