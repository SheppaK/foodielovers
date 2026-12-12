<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use RuntimeException;

final class CartService
{
    public static function count(): int
    {
        $cart = self::find();
        if (!$cart) {
            return 0;
        }
        $row = Database::fetch('SELECT COALESCE(SUM(quantity),0) AS qty FROM cart_items WHERE cart_id = :id', ['id' => (int) $cart['id']]);
        return (int) ($row['qty'] ?? 0);
    }

    public static function detailed(): array
    {
        $cart = self::current();
        $rows = Database::fetchAll(
            'SELECT ci.*, p.name, p.slug, p.is_available, p.deleted_at, p.price, p.stock_qty,
                (SELECT path FROM product_images pi WHERE pi.product_id = p.id ORDER BY is_primary DESC, pi.id LIMIT 1) AS image
             FROM cart_items ci INNER JOIN products p ON p.id = ci.product_id
             WHERE ci.cart_id = :id ORDER BY ci.id',
            ['id' => (int) $cart['id']]
        );
        $items = [];
        $subtotal = 0;
        $warnings = [];
        foreach ($rows as $row) {
            $options = Database::fetchAll('SELECT * FROM cart_item_options WHERE cart_item_id = :id', ['id' => (int) $row['id']]);
            $valueIds = array_values(array_filter(array_map(static fn ($option) => (int) ($option['option_value_id'] ?? 0), $options)));
            $quote = PricingService::quote((int) $row['product_id'], $valueIds, (int) $row['quantity']);
            $item = $row;
            $item['options'] = $options;
            $item['image_url'] = !empty($row['image']) ? asset((string) $row['image']) : asset('images/food/burger-classic.jpg');
            if (!$quote['ok']) {
                $item['warning'] = $quote['error'];
                $item['included'] = false;
                $warnings[] = $quote['error'];
            } else {
                $item['included'] = true;
                $item['unit_price'] = $quote['unit_price'];
                $item['line_total'] = $quote['line_total'];
                $item['options'] = $quote['options'];
                $subtotal += PricingService::cents($quote['line_total']);
                if ($quote['unit_price'] !== $row['unit_price']) {
                    Database::update('cart_items', ['unit_price' => $quote['unit_price']], 'id = :id', ['id' => (int) $row['id']]);
                }
            }
            $items[] = $item;
        }
        $orderType = $cart['order_type'] ?? 'delivery';
        $delivery = self::deliveryCents($subtotal, $orderType);
        $coupon = CouponService::evaluate($cart['coupon_code'] ?? null, $subtotal, $delivery, Auth::id());
        $discount = $coupon['ok'] ? (int) $coupon['discount_cents'] : 0;
        if (!$coupon['ok'] && !empty($cart['coupon_code'])) {
            $warnings[] = $coupon['error'];
        }
        $total = max(0, $subtotal + $delivery - $discount);
        return [
            'cart' => $cart,
            'items' => $items,
            'subtotal' => PricingService::format($subtotal),
            'delivery_fee' => PricingService::format($delivery),
            'discount' => PricingService::format($discount),
            'total' => PricingService::format($total),
            'warnings' => $warnings,
            'coupon' => $coupon['ok'] ? $coupon['coupon'] : null,
            'coupon_error' => $coupon['ok'] ? null : ($coupon['error'] ?? null),
            'order_type' => $orderType,
            'subtotal_cents' => $subtotal,
        ];
    }

    public static function add(int $productId, int $quantity, array $valueIds, string $instructions): void
    {
        $instructions = mb_substr(trim(strip_tags($instructions)), 0, 300);
        $quote = PricingService::quote($productId, $valueIds, $quantity);
        if (!$quote['ok']) {
            throw new RuntimeException($quote['error']);
        }
        $cart = self::current();
        $hash = PricingService::hash($valueIds, $instructions);
        $existing = Database::fetch(
            'SELECT * FROM cart_items WHERE cart_id = :cart AND product_id = :product AND options_hash = :hash',
            ['cart' => (int) $cart['id'], 'product' => $productId, 'hash' => $hash]
        );
        if ($existing) {
            $qty = min(20, (int) $existing['quantity'] + $quantity);
            $requote = PricingService::quote($productId, $valueIds, $qty);
            if (!$requote['ok']) {
                throw new RuntimeException($requote['error']);
            }
            Database::update('cart_items', [
                'quantity' => $qty,
                'unit_price' => $requote['unit_price'],
            ], 'id = :id', ['id' => (int) $existing['id']]);
            return;
        }
        $itemId = Database::insert('cart_items', [
            'cart_id' => (int) $cart['id'],
            'product_id' => $productId,
            'quantity' => $quantity,
            'unit_price' => $quote['unit_price'],
            'options_hash' => $hash,
            'special_instructions' => $instructions !== '' ? $instructions : null,
        ]);
        foreach ($quote['options'] as $option) {
            Database::insert('cart_item_options', [
                'cart_item_id' => $itemId,
                'option_value_id' => $option['id'],
                'option_name' => $option['option_name'],
                'value_name' => $option['value_name'],
                'price_delta' => $option['price_delta'],
            ]);
        }
    }

    public static function update(int $itemId, int $quantity, ?array $valueIds = null, ?string $instructions = null): void
    {
        $cart = self::current();
        $item = self::ownedItem($cart, $itemId);
        $options = Database::fetchAll('SELECT * FROM cart_item_options WHERE cart_item_id = :id', ['id' => $itemId]);
        $ids = $valueIds ?? array_values(array_filter(array_map(static fn ($option) => (int) ($option['option_value_id'] ?? 0), $options)));
        $notes = $instructions === null ? (string) ($item['special_instructions'] ?? '') : mb_substr(trim(strip_tags($instructions)), 0, 300);
        if ($quantity < 1) {
            self::remove($itemId);
            return;
        }
        $quote = PricingService::quote((int) $item['product_id'], $ids, $quantity);
        if (!$quote['ok']) {
            throw new RuntimeException($quote['error']);
        }
        Database::update('cart_items', [
            'quantity' => $quantity,
            'unit_price' => $quote['unit_price'],
            'options_hash' => PricingService::hash($ids, $notes),
            'special_instructions' => $notes !== '' ? $notes : null,
        ], 'id = :id', ['id' => $itemId]);
        if ($valueIds !== null) {
            Database::delete('cart_item_options', 'cart_item_id = :id', ['id' => $itemId]);
            foreach ($quote['options'] as $option) {
                Database::insert('cart_item_options', [
                    'cart_item_id' => $itemId,
                    'option_value_id' => $option['id'],
                    'option_name' => $option['option_name'],
                    'value_name' => $option['value_name'],
                    'price_delta' => $option['price_delta'],
                ]);
            }
        }
    }

    public static function remove(int $itemId): void
    {
        $cart = self::current();
        self::ownedItem($cart, $itemId);
        Database::delete('cart_items', 'id = :id AND cart_id = :cart', ['id' => $itemId, 'cart' => (int) $cart['id']]);
    }

    public static function applyCoupon(string $code): void
    {
        $cart = self::current();
        $detail = self::detailed();
        $delivery = PricingService::cents($detail['delivery_fee']);
        $result = CouponService::evaluate($code, (int) $detail['subtotal_cents'], $delivery, Auth::id());
        if (!$result['ok']) {
            throw new RuntimeException($result['error']);
        }
        Database::update('carts', ['coupon_code' => strtoupper(trim($code))], 'id = :id', ['id' => (int) $cart['id']]);
    }

    public static function removeCoupon(): void
    {
        $cart = self::find();
        if ($cart) {
            Database::update('carts', ['coupon_code' => null], 'id = :id', ['id' => (int) $cart['id']]);
        }
    }

    public static function setOrderType(string $type): void
    {
        if (!in_array($type, ['delivery', 'collection'], true)) {
            throw new RuntimeException('Choose delivery or collection.');
        }
        $cart = self::current();
        Database::update('carts', ['order_type' => $type], 'id = :id', ['id' => (int) $cart['id']]);
    }

    public static function clear(): void
    {
        $cart = self::find();
        if ($cart) {
            Database::delete('cart_items', 'cart_id = :id', ['id' => (int) $cart['id']]);
            Database::update('carts', ['coupon_code' => null], 'id = :id', ['id' => (int) $cart['id']]);
        }
    }

    public static function mergeOnLogin(int $userId): void
    {
        $guest = Database::fetch('SELECT * FROM carts WHERE session_id = :sid AND user_id IS NULL', ['sid' => session_id()]);
        if (!$guest) {
            return;
        }
        $userCart = Database::fetch('SELECT * FROM carts WHERE user_id = :id', ['id' => $userId]);
        if (!$userCart) {
            Database::update('carts', ['user_id' => $userId, 'session_id' => null], 'id = :id', ['id' => (int) $guest['id']]);
            return;
        }
        $items = Database::fetchAll('SELECT * FROM cart_items WHERE cart_id = :id', ['id' => (int) $guest['id']]);
        foreach ($items as $item) {
            $existing = Database::fetch(
                'SELECT * FROM cart_items WHERE cart_id = :cart AND product_id = :product AND options_hash = :hash',
                ['cart' => (int) $userCart['id'], 'product' => (int) $item['product_id'], 'hash' => $item['options_hash']]
            );
            if ($existing) {
                Database::update('cart_items', [
                    'quantity' => min(20, (int) $existing['quantity'] + (int) $item['quantity']),
                ], 'id = :id', ['id' => (int) $existing['id']]);
                continue;
            }
            $newId = Database::insert('cart_items', [
                'cart_id' => (int) $userCart['id'],
                'product_id' => (int) $item['product_id'],
                'quantity' => (int) $item['quantity'],
                'unit_price' => $item['unit_price'],
                'options_hash' => $item['options_hash'],
                'special_instructions' => $item['special_instructions'],
            ]);
            $options = Database::fetchAll('SELECT * FROM cart_item_options WHERE cart_item_id = :id', ['id' => (int) $item['id']]);
            foreach ($options as $option) {
                Database::insert('cart_item_options', [
                    'cart_item_id' => $newId,
                    'option_value_id' => $option['option_value_id'],
                    'option_name' => $option['option_name'],
                    'value_name' => $option['value_name'],
                    'price_delta' => $option['price_delta'],
                ]);
            }
        }
        if (!empty($guest['coupon_code']) && empty($userCart['coupon_code'])) {
            Database::update('carts', ['coupon_code' => $guest['coupon_code'], 'order_type' => $guest['order_type']], 'id = :id', ['id' => (int) $userCart['id']]);
        }
        Database::delete('carts', 'id = :id', ['id' => (int) $guest['id']]);
    }

    public static function deliveryCents(int $subtotalCents, string $orderType): int
    {
        if ($orderType === 'collection') {
            return 0;
        }
        $fee = PricingService::cents(setting('delivery_fee', '2.50'));
        $freeOver = PricingService::cents(setting('free_delivery_over', '25'));
        if ($freeOver > 0 && $subtotalCents >= $freeOver) {
            return 0;
        }
        return $fee;
    }

    private static function find(): ?array
    {
        $userId = Auth::id();
        if ($userId) {
            return Database::fetch('SELECT * FROM carts WHERE user_id = :id', ['id' => $userId]);
        }
        if (session_status() !== PHP_SESSION_ACTIVE || session_id() === '') {
            return null;
        }
        return Database::fetch('SELECT * FROM carts WHERE session_id = :sid AND user_id IS NULL', ['sid' => session_id()]);
    }

    private static function current(): array
    {
        $existing = self::find();
        if ($existing) {
            return $existing;
        }
        $userId = Auth::id();
        $id = Database::insert('carts', [
            'user_id' => $userId,
            'session_id' => $userId ? null : session_id(),
            'order_type' => 'delivery',
        ]);
        $cart = Database::fetch('SELECT * FROM carts WHERE id = :id', ['id' => $id]);
        if (!$cart) {
            throw new RuntimeException('Could not start a cart.');
        }
        return $cart;
    }

    private static function ownedItem(array $cart, int $itemId): array
    {
        $item = Database::fetch('SELECT * FROM cart_items WHERE id = :id AND cart_id = :cart', ['id' => $itemId, 'cart' => (int) $cart['id']]);
        if (!$item) {
            throw new RuntimeException('That cart item could not be found.');
        }
        return $item;
    }
}
