<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use RuntimeException;

final class OrderService
{
    public static function transitions(): array
    {
        return [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['preparing', 'cancelled'],
            'preparing' => ['ready_for_collection', 'out_for_delivery', 'cancelled'],
            'ready_for_collection' => ['out_for_delivery', 'delivered', 'cancelled'],
            'out_for_delivery' => ['delivered', 'cancelled'],
            'delivered' => [],
            'cancelled' => [],
        ];
    }

    public static function place(array $customer, array $lines, array $meta, ?int $userId, ?int $actorId = null): array
    {
        if ($lines === []) {
            throw new RuntimeException('Your cart is empty.');
        }
        $orderType = $meta['order_type'] ?? 'delivery';
        if (!in_array($orderType, ['delivery', 'collection'], true)) {
            throw new RuntimeException('Choose delivery or collection.');
        }
        $method = (string) ($meta['payment_method'] ?? '');
        if (!isset(PaymentService::allowedFor($orderType)[$method])) {
            throw new RuntimeException('Choose an available payment method.');
        }
        if (!ScheduleService::isAllowed((string) ($meta['preferred_time'] ?? ''))) {
            throw new RuntimeException('Choose a valid time.');
        }
        if ($orderType === 'delivery' && (trim((string) ($customer['address_line'] ?? '')) === '' || trim((string) ($customer['city'] ?? '')) === '')) {
            throw new RuntimeException('A delivery address is required.');
        }

        return Database::transaction(function () use ($customer, $lines, $meta, $userId, $actorId, $orderType, $method) {
            $ids = array_map(static fn ($line) => (int) $line['product_id'], $lines);
            sort($ids);
            $quoted = [];
            $subtotal = 0;
            foreach ($lines as $line) {
                $quote = PricingService::quote((int) $line['product_id'], $line['option_value_ids'], (int) $line['quantity'], true);
                if (!$quote['ok']) {
                    throw new RuntimeException($quote['error']);
                }
                $quoted[] = ['line' => $line, 'quote' => $quote];
                $subtotal += PricingService::cents($quote['line_total']);
            }
            $min = PricingService::cents(setting('min_order_value', '0'));
            if ($subtotal < $min) {
                throw new RuntimeException('The minimum order is ' . money(setting('min_order_value', '0')) . '.');
            }
            $delivery = CartService::deliveryCents($subtotal, $orderType);
            $couponResult = CouponService::evaluate($meta['coupon_code'] ?? null, $subtotal, $delivery, $userId, true);
            if (!$couponResult['ok']) {
                throw new RuntimeException($couponResult['error']);
            }
            $discount = (int) $couponResult['discount_cents'];
            $total = max(0, $subtotal + $delivery - $discount);
            $number = self::number();
            $token = bin2hex(random_bytes(32));
            $orderId = Database::insert('orders', [
                'user_id' => $userId,
                'order_number' => $number,
                'tracking_token' => $token,
                'status' => 'pending',
                'order_type' => $orderType,
                'first_name' => $customer['first_name'],
                'last_name' => $customer['last_name'],
                'email' => $customer['email'],
                'phone' => $customer['phone'],
                'address_line' => $customer['address_line'] ?: null,
                'city' => $customer['city'] ?: null,
                'area' => $customer['area'] ?: null,
                'delivery_instructions' => $customer['delivery_instructions'] ?: null,
                'preferred_time' => $meta['preferred_time'],
                'subtotal' => PricingService::format($subtotal),
                'delivery_fee' => PricingService::format($delivery),
                'discount' => PricingService::format($discount),
                'total' => PricingService::format($total),
                'coupon_id' => $couponResult['coupon']['id'] ?? null,
                'coupon_code' => $couponResult['coupon']['code'] ?? null,
                'payment_method' => $method,
                'notes' => $meta['notes'] ?: null,
                'placed_by' => $actorId,
            ]);
            foreach ($quoted as $entry) {
                $quote = $entry['quote'];
                $line = $entry['line'];
                $itemId = Database::insert('order_items', [
                    'order_id' => $orderId,
                    'product_id' => (int) $quote['product']['id'],
                    'product_name' => $quote['product']['name'],
                    'quantity' => (int) $quote['quantity'],
                    'unit_price' => $quote['base_price'],
                    'options_total' => $quote['options_total'],
                    'line_total' => $quote['line_total'],
                    'special_instructions' => ($line['instructions'] ?? '') !== '' ? $line['instructions'] : null,
                ]);
                foreach ($quote['options'] as $option) {
                    Database::insert('order_item_options', [
                        'order_item_id' => $itemId,
                        'option_name' => $option['option_name'],
                        'value_name' => $option['value_name'],
                        'price_delta' => $option['price_delta'],
                    ]);
                }
                if ($quote['product']['stock_qty'] !== null) {
                    $updated = Database::execute(
                        'UPDATE products SET stock_qty = stock_qty - :qty WHERE id = :id AND stock_qty >= :min_qty',
                        ['qty' => (int) $quote['quantity'], 'min_qty' => (int) $quote['quantity'], 'id' => (int) $quote['product']['id']]
                    );
                    if ($updated < 1) {
                        throw new RuntimeException($quote['product']['name'] . ' just sold out.');
                    }
                }
            }
            if ($couponResult['coupon']) {
                Database::insert('coupon_usages', [
                    'coupon_id' => (int) $couponResult['coupon']['id'],
                    'user_id' => $userId,
                    'order_id' => $orderId,
                    'discount_amount' => PricingService::format($discount),
                ]);
                Database::execute('UPDATE coupons SET used_count = used_count + 1 WHERE id = :id', ['id' => (int) $couponResult['coupon']['id']]);
            }
            $paymentId = PaymentService::create($orderId, $method, PricingService::format($total), (string) setting('currency_code', 'ZMW'));
            self::history($orderId, 'pending', 'Order placed', $actorId ?? $userId);
            return [
                'id' => $orderId,
                'order_number' => $number,
                'tracking_token' => $token,
                'payment_id' => $paymentId,
                'total' => PricingService::format($total),
                'mark_paid' => !empty($meta['mark_paid']),
            ];
        });
    }

    public static function afterPlace(array $placed, bool $markPaid): array
    {
        $order = self::findByNumber($placed['order_number']);
        if (!$order) {
            throw new RuntimeException('Order could not be loaded.');
        }
        if ($markPaid && Auth::can('payments.confirm')) {
            PaymentService::markPaid((int) $placed['payment_id'], Auth::id(), 'counter-' . $placed['order_number']);
            $order = self::findByNumber($placed['order_number']);
        }
        $path = '/order/' . $order['order_number'] . '?token=' . $order['tracking_token'];
        $body = 'Order ' . $order['order_number'] . ' is in. Total ' . money($order['total']) . '.';
        if (!empty($order['user_id'])) {
            NotificationService::notify((int) $order['user_id'], 'order.placed', 'Order placed', $body, ['url' => $path]);
        } else {
            NotificationService::emailGuest((string) $order['email'], (string) $order['first_name'], 'Order placed', $body, $path);
        }
        return $order;
    }

    public static function findByNumber(string $number): ?array
    {
        return Database::fetch('SELECT * FROM orders WHERE order_number = :number', ['number' => $number]);
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM orders WHERE id = :id', ['id' => $id]);
    }

    public static function items(int $orderId): array
    {
        $items = Database::fetchAll('SELECT * FROM order_items WHERE order_id = :id', ['id' => $orderId]);
        foreach ($items as &$item) {
            $item['options'] = Database::fetchAll('SELECT * FROM order_item_options WHERE order_item_id = :id', ['id' => (int) $item['id']]);
        }
        return $items;
    }

    public static function historyRows(int $orderId): array
    {
        return Database::fetchAll(
            'SELECT h.*, u.first_name, u.last_name
             FROM order_status_history h
             LEFT JOIN users u ON u.id = h.changed_by
             WHERE h.order_id = :id ORDER BY h.created_at, h.id',
            ['id' => $orderId]
        );
    }

    public static function payment(int $orderId): ?array
    {
        return Database::fetch('SELECT * FROM payments WHERE order_id = :id ORDER BY id DESC LIMIT 1', ['id' => $orderId]);
    }

    public static function assignment(int $orderId): ?array
    {
        return Database::fetch(
            'SELECT d.*, u.first_name, u.last_name, u.phone
             FROM delivery_assignments d INNER JOIN users u ON u.id = d.driver_id
             WHERE d.order_id = :id',
            ['id' => $orderId]
        );
    }

    public static function canView(array $order, ?string $token = null): bool
    {
        $user = Auth::user();
        if ($user && (int) ($order['user_id'] ?? 0) === (int) $user['id']) {
            return true;
        }
        if ($user && (Auth::can('orders.view') || Auth::can('delivery.view_assigned'))) {
            if (Auth::can('orders.view')) {
                return true;
            }
            $assignment = self::assignment((int) $order['id']);
            return $assignment && (int) $assignment['driver_id'] === (int) $user['id'];
        }
        return $token !== null && $token !== '' && hash_equals((string) $order['tracking_token'], $token);
    }

    public static function changeStatus(int $orderId, string $status, ?string $note = null): void
    {
        $actor = Auth::user();
        if (!$actor) {
            throw new RuntimeException('Sign in required.');
        }
        $order = self::find($orderId);
        if (!$order) {
            throw new RuntimeException('Order not found.');
        }
        if (!in_array($status, self::transitions()[$order['status']] ?? [], true)) {
            throw new RuntimeException('That status change is not available.');
        }
        if (!$self = self::actorMay($actor, $order, $status)) {
            throw new RuntimeException('You cannot move this order to that status.');
        }
        unset($self);
        Database::transaction(function () use ($order, $status, $note, $actor) {
            Database::update('orders', [
                'status' => $status,
                'cancelled_reason' => $status === 'cancelled' ? mb_substr(trim((string) $note), 0, 255) : $order['cancelled_reason'],
            ], 'id = :id', ['id' => (int) $order['id']]);
            self::history((int) $order['id'], $status, $note, (int) $actor['id']);
            if ($status === 'cancelled') {
                self::restoreStock((int) $order['id']);
                self::reverseCoupon((int) $order['id']);
                $payment = self::payment((int) $order['id']);
                if ($payment && $payment['status'] === 'pending') {
                    Database::update('payments', ['status' => 'failed'], 'id = :id', ['id' => (int) $payment['id']]);
                }
            }
            if ($status === 'out_for_delivery') {
                Database::execute(
                    'UPDATE delivery_assignments SET status = \'picked_up\', picked_up_at = NOW() WHERE order_id = :id AND picked_up_at IS NULL',
                    ['id' => (int) $order['id']]
                );
            }
            if ($status === 'delivered') {
                Database::execute(
                    'UPDATE delivery_assignments SET status = \'delivered\', delivered_at = NOW() WHERE order_id = :id',
                    ['id' => (int) $order['id']]
                );
            }
        });
        $fresh = self::find($orderId);
        if ($fresh) {
            $path = '/order/' . $fresh['order_number'] . '?token=' . $fresh['tracking_token'];
            $body = 'Order ' . $fresh['order_number'] . ' is now ' . status_label($status) . '.';
            if (!empty($fresh['user_id'])) {
                NotificationService::notify((int) $fresh['user_id'], 'order.' . $status, 'Order update', $body, ['url' => $path]);
            } else {
                NotificationService::emailGuest((string) $fresh['email'], (string) $fresh['first_name'], 'Order update', $body, $path);
            }
        }
        AuditService::log('order.status', 'order', $orderId, ['status' => $status]);
    }

    public static function assignDriver(int $orderId, int $driverId): void
    {
        authorize('orders.assign');
        $order = self::find($orderId);
        if (!$order || $order['order_type'] !== 'delivery') {
            throw new RuntimeException('Only delivery orders can be assigned.');
        }
        if (in_array($order['status'], ['delivered', 'cancelled'], true)) {
            throw new RuntimeException('This order can no longer be assigned.');
        }
        $driver = Database::fetch(
            'SELECT u.id FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE u.id = :id AND r.slug = \'delivery\' AND u.status = \'active\'',
            ['id' => $driverId]
        );
        if (!$driver) {
            throw new RuntimeException('Choose an active delivery person.');
        }
        $existing = self::assignment($orderId);
        if ($existing) {
            Database::update('delivery_assignments', [
                'driver_id' => $driverId,
                'status' => 'assigned',
                'assigned_at' => date('Y-m-d H:i:s'),
                'assigned_by' => Auth::id(),
            ], 'id = :id', ['id' => (int) $existing['id']]);
        } else {
            Database::insert('delivery_assignments', [
                'order_id' => $orderId,
                'driver_id' => $driverId,
                'status' => 'assigned',
                'assigned_at' => date('Y-m-d H:i:s'),
                'assigned_by' => Auth::id(),
            ]);
        }
        AuditService::log('order.assign', 'order', $orderId, ['driver_id' => $driverId]);
    }

    public static function drivers(): array
    {
        return Database::fetchAll(
            'SELECT u.id, u.first_name, u.last_name, u.phone
             FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE r.slug = \'delivery\' AND u.status = \'active\'
             ORDER BY u.first_name'
        );
    }

    public static function search(array $filters, ?int $driverId = null): array
    {
        $where = ['1=1'];
        $params = [];
        if ($driverId) {
            $where[] = 'd.driver_id = :driver';
            $params['driver'] = $driverId;
        }
        if (!empty($filters['status'])) {
            $where[] = 'o.status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(o.order_number LIKE :q1 ESCAPE \'\\\\\' OR o.email LIKE :q2 ESCAPE \'\\\\\' OR o.phone LIKE :q3 ESCAPE \'\\\\\')';
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filters['q']) . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        if (!empty($filters['from'])) {
            $where[] = 'o.created_at >= :from_date';
            $params['from_date'] = $filters['from'] . ' 00:00:00';
        }
        if (!empty($filters['to'])) {
            $where[] = 'o.created_at <= :to_date';
            $params['to_date'] = $filters['to'] . ' 23:59:59';
        }
        $sql = 'SELECT o.*, p.status AS payment_status, d.driver_id
                FROM orders o
                LEFT JOIN payments p ON p.id = (SELECT MAX(id) FROM payments WHERE order_id = o.id)
                LEFT JOIN delivery_assignments d ON d.order_id = o.id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY o.created_at DESC LIMIT 100';
        return Database::fetchAll($sql, $params);
    }

    private static function actorMay(array $actor, array $order, string $status): bool
    {
        if ($status === 'cancelled') {
            return Auth::can('orders.cancel');
        }
        if (Auth::can('orders.update')) {
            return true;
        }
        if (Auth::can('kitchen.update') && in_array($status, ['confirmed', 'preparing', 'ready_for_collection'], true)) {
            return true;
        }
        if (Auth::can('delivery.update') && in_array($status, ['out_for_delivery', 'delivered'], true)) {
            $assignment = self::assignment((int) $order['id']);
            return $assignment && (int) $assignment['driver_id'] === (int) $actor['id'];
        }
        return false;
    }

    private static function restoreStock(int $orderId): void
    {
        $items = Database::fetchAll('SELECT product_id, quantity FROM order_items WHERE order_id = :id', ['id' => $orderId]);
        foreach ($items as $item) {
            if (!$item['product_id']) {
                continue;
            }
            Database::execute(
                'UPDATE products SET stock_qty = stock_qty + :qty WHERE id = :id AND stock_qty IS NOT NULL',
                ['qty' => (int) $item['quantity'], 'id' => (int) $item['product_id']]
            );
        }
    }

    private static function reverseCoupon(int $orderId): void
    {
        $usage = Database::fetch('SELECT * FROM coupon_usages WHERE order_id = :id', ['id' => $orderId]);
        if (!$usage) {
            return;
        }
        Database::execute('UPDATE coupons SET used_count = IF(used_count > 0, used_count - 1, 0) WHERE id = :id', ['id' => (int) $usage['coupon_id']]);
        Database::delete('coupon_usages', 'id = :id', ['id' => (int) $usage['id']]);
    }

    private static function history(int $orderId, string $status, ?string $note, ?int $userId): void
    {
        Database::insert('order_status_history', [
            'order_id' => $orderId,
            'status' => $status,
            'note' => $note ? mb_substr(trim($note), 0, 255) : null,
            'changed_by' => $userId,
        ]);
    }

    private static function number(): string
    {
        do {
            $number = 'FL' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
            $exists = Database::fetch('SELECT id FROM orders WHERE order_number = :number', ['number' => $number]);
        } while ($exists);
        return $number;
    }
}
