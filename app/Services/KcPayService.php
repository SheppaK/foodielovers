<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use RuntimeException;
use Throwable;

final class KcPayService
{
    public static function ready(): bool
    {
        try {
            $config = self::config();
        } catch (Throwable) {
            return false;
        }
        return $config['enabled']
            && $config['username'] !== ''
            && $config['password'] !== ''
            && $config['product'] !== '';
    }

    public static function publicConfig(): array
    {
        return [
            'enabled' => setting('kcpay_enabled', '0') === '1',
            'mode' => setting('kcpay_mode', 'test') === 'production' ? 'production' : 'test',
            'base_url' => (string) setting('kcpay_base_url', 'https://productcheckout.kundananjicreations.com/'),
            'username' => (string) setting('kcpay_username', ''),
            'product' => (string) setting('kcpay_product_reference', ''),
            'public_key' => (string) setting('kcpay_public_key', ''),
            'password_fp' => (string) setting('kcpay_password_fp', ''),
            'private_key_fp' => (string) setting('kcpay_private_key_fp', ''),
            'callback' => absolute_url('/webhooks/kcpay'),
        ];
    }

    public static function localPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '260')) {
            $digits = substr($digits, 3);
        }
        $digits = ltrim($digits, '0');
        if (!preg_match('/^[79]\d{8}$/', $digits)) {
            throw new RuntimeException('Enter a Zambian mobile number, for example 0971234567.');
        }
        return $digits;
    }

    public static function initiate(array $order, string $phone, string $network): array
    {
        $config = self::config();
        if (!$config['enabled'] || $config['username'] === '' || $config['password'] === '' || $config['product'] === '') {
            throw new RuntimeException('Mobile money is not configured yet.');
        }
        $network = strtolower($network);
        if (!in_array($network, ['mtn', 'airtel', 'zamtel'], true)) {
            throw new RuntimeException('Choose MTN, Airtel, or Zamtel.');
        }
        $msisdn = self::localPhone($phone);
        $amount = (float) number_format((float) $order['total'], 2, '.', '');
        $payload = [
            'apiUserName' => $config['username'],
            'apiPassword' => $config['password'],
            'amount' => $amount,
            'paymentMethod' => 'mobilemoney',
            'source' => $config['product'],
            'country' => 'zm',
            'currency' => 'ZMW',
            'sellerReference' => (string) $order['order_number'],
            'products' => [[
                'productReference' => $config['product'],
                'quantity' => 1,
                'amount' => $amount,
            ]],
            'customerName' => trim($order['first_name'] . ' ' . $order['last_name']),
            'customerEmail' => (string) $order['email'],
            'customerPhoneNumber' => $msisdn,
            'network' => $network,
            'accountNo' => $msisdn,
            'mode' => $config['mode'],
        ];
        if (!empty($order['user_id'])) {
            $payload['userId'] = (string) $order['user_id'];
        }
        $response = self::post($config['base_url'], $payload);
        $status = strtolower((string) ($response['status'] ?? ''));
        $token = (string) ($response['token'] ?? '');
        $gateway = [
            'token' => $token,
            'transactionId' => $response['transactionId'] ?? null,
            'network' => $network,
            'phone' => $msisdn,
            'message' => (string) ($response['message'] ?? ''),
            'title' => (string) ($response['title'] ?? ''),
            'remote_status' => $status,
        ];
        Database::execute(
            'UPDATE payments SET gateway = :gateway, transaction_ref = :ref, gateway_payload = :payload WHERE order_id = :order',
            [
                'gateway' => 'kcpay',
                'ref' => (string) ($response['transactionId'] ?? $order['order_number']),
                'payload' => json_encode($gateway),
                'order' => (int) $order['id'],
            ]
        );
        if ($status !== 'success' || self::isGatewayFailure($response)) {
            $payment = Database::fetch('SELECT id FROM payments WHERE order_id = :id ORDER BY id DESC LIMIT 1', ['id' => (int) $order['id']]);
            if ($payment) {
                PaymentService::markStatus((int) $payment['id'], 'failed', null);
            }
            throw new RuntimeException(self::failureText($response, 'KC Pay did not start the payment.') . ' Product reference sent: ' . $config['product'] . '.');
        }
        if ($token === '') {
            $remote = self::lookup('', (string) $order['order_number']);
            $payment = Database::fetch('SELECT * FROM payments WHERE order_id = :id ORDER BY id DESC LIMIT 1', ['id' => (int) $order['id']]);
            $followUp = self::applyRemote($order, $payment ?: ['id' => 0, 'gateway_payload' => json_encode($gateway), 'transaction_ref' => $gateway['transactionId']], $remote);
            if (str_starts_with($followUp, 'KC Pay:')) {
                throw new RuntimeException($followUp);
            }
        }
        return ['token' => $token, 'message' => 'Approve the prompt on ' . $msisdn . ' to pay ' . money($order['total']) . '.'];
    }

    public static function refresh(array $order): string
    {
        $payment = Database::fetch('SELECT * FROM payments WHERE order_id = :id ORDER BY id DESC LIMIT 1', ['id' => (int) $order['id']]);
        if (!$payment) {
            throw new RuntimeException('This order has no payment.');
        }
        if ($payment['status'] === 'paid') {
            return 'This payment is already confirmed.';
        }
        $stored = json_decode((string) ($payment['gateway_payload'] ?? ''), true) ?: [];
        $remote = self::lookup((string) ($stored['token'] ?? ''), (string) $order['order_number']);
        return self::applyRemote($order, $payment, $remote);
    }

    public static function handleCallback(array $body): void
    {
        $reference = (string) ($body['sellerReference'] ?? '');
        if ($reference === '') {
            throw new RuntimeException('Callback is missing the seller reference.');
        }
        $order = Database::fetch('SELECT * FROM orders WHERE order_number = :ref', ['ref' => $reference]);
        if (!$order) {
            throw new RuntimeException('Order not found.');
        }
        $payment = Database::fetch('SELECT * FROM payments WHERE order_id = :id ORDER BY id DESC LIMIT 1', ['id' => (int) $order['id']]);
        if (!$payment || $payment['method'] !== 'mobile_money') {
            throw new RuntimeException('Payment not found.');
        }
        $stored = json_decode((string) ($payment['gateway_payload'] ?? ''), true) ?: [];
        $token = (string) ($body['token'] ?? $stored['token'] ?? '');
        $remote = self::lookup($token, $reference);
        self::applyRemote($order, $payment, $remote);
    }

    private static function lookup(string $token, string $reference): array
    {
        $config = self::config();
        $query = [
            'apiUserName' => $config['username'],
            'apiPassword' => $config['password'],
        ];
        if ($token !== '') {
            $query['token'] = $token;
        } else {
            $query['sellerReference'] = $reference;
        }
        return self::post(rtrim($config['base_url'], '/') . '/request-status', $query);
    }

    private static function applyRemote(array $order, array $payment, array $remote): string
    {
        unset($remote['apiPassword'], $remote['apiUserName'], $remote['password']);
        $status = strtolower((string) ($remote['status'] ?? ''));
        $message = strtolower((string) ($remote['message'] ?? ''));
        $title = strtolower((string) ($remote['title'] ?? ''));
        $stillWaiting = str_contains($message, 'pending')
            || str_contains($title, 'pending')
            || str_contains($message, 'transaction not found');
        if ($stillWaiting) {
            self::remember($payment, $remote, 'pending');
            return 'Still waiting for the phone prompt to be approved.';
        }
        if (in_array($status, ['success', 'successful'], true)) {
            $expected = PricingService::cents($order['total']);
            $paid = PricingService::cents($remote['amount'] ?? 0);
            $currency = strtoupper((string) ($remote['currency'] ?? $order['currency'] ?? 'ZMW'));
            if ($paid !== $expected || $currency !== strtoupper((string) ($order['currency'] ?? 'ZMW'))) {
                log_error('KC Pay amount mismatch', ['order' => $order['order_number'], 'paid' => $paid, 'expected' => $expected]);
                throw new RuntimeException('The paid amount did not match the order.');
            }
            $reference = (string) ($remote['transactionId'] ?? $payment['transaction_ref'] ?? '');
            PaymentService::markPaid((int) $payment['id'], null, $reference !== '' ? $reference : null, $remote);
            return 'Payment confirmed.';
        }
        self::remember($payment, $remote, $status);
        if ($status === 'failed') {
            if ((int) ($payment['id'] ?? 0) > 0) {
                PaymentService::markStatus((int) $payment['id'], 'failed', null);
            }
            return 'KC Pay: ' . self::failureText($remote, 'The mobile money payment was declined.');
        }
        return 'Still waiting for the phone prompt to be approved.';
    }

    private static function isGatewayFailure(array $remote): bool
    {
        $text = strtolower(trim((string) ($remote['message'] ?? '') . ' ' . (string) ($remote['title'] ?? '')));
        foreach (['no payment providers', 'collection details', 'failed to process', 'invalid credentials'] as $needle) {
            if (str_contains($text, $needle)) {
                return true;
            }
        }
        return false;
    }

    private static function failureText(array $remote, string $fallback): string
    {
        $message = trim((string) ($remote['message'] ?? ''));
        $title = trim((string) ($remote['title'] ?? ''));
        if ($message !== '' && $title !== '' && !str_contains(strtolower($message), strtolower($title))) {
            return $title . '. ' . $message;
        }
        return $message !== '' ? $message : ($title !== '' ? $title : $fallback);
    }

    private static function remember(array $payment, array $remote, string $status): void
    {
        if ((int) ($payment['id'] ?? 0) < 1) {
            return;
        }
        $stored = json_decode((string) ($payment['gateway_payload'] ?? ''), true) ?: [];
        $stored['message'] = (string) ($remote['message'] ?? ($stored['message'] ?? ''));
        $stored['title'] = (string) ($remote['title'] ?? ($stored['title'] ?? ''));
        $stored['remote_status'] = $status;
        Database::execute(
            'UPDATE payments SET gateway_payload = :payload WHERE id = :id',
            ['payload' => json_encode($stored), 'id' => (int) $payment['id']]
        );
    }

    private static function config(): array
    {
        $password = '';
        $storedPassword = (string) setting('kcpay_password_enc', '');
        if ($storedPassword !== '') {
            $password = SecretBox::decrypt($storedPassword);
        }
        return [
            'enabled' => setting('kcpay_enabled', '0') === '1',
            'mode' => setting('kcpay_mode', 'test') === 'production' ? 'production' : 'test',
            'base_url' => self::baseUrl((string) setting('kcpay_base_url', 'https://productcheckout.kundananjicreations.com/')),
            'username' => (string) setting('kcpay_username', ''),
            'password' => $password,
            'product' => (string) setting('kcpay_product_reference', ''),
        ];
    }

    public static function baseUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            $url = 'https://productcheckout.kundananjicreations.com/';
        }
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (($parts['scheme'] ?? '') !== 'https' || $host === '' || filter_var($host, FILTER_VALIDATE_IP)) {
            throw new RuntimeException('The KC Pay address must be an https hostname.');
        }
        return 'https://' . $host . '/';
    }

    private static function post(string $url, array $payload): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The server cannot call KC Pay because curl is missing.');
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ]);
        $raw = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        if ($raw === false) {
            throw new RuntimeException($error ?: 'KC Pay did not respond.');
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('KC Pay returned an unexpected response.');
        }
        return $decoded;
    }
}
