<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Services\OrderService;

final class ApiPresenter
{
    public static function absolute(string $path): string
    {
        if ($path === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $path)) {
            return self::preferHttps($path);
        }
        if (!str_starts_with($path, '/')) {
            $path = asset($path);
        }
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        return self::preferHttps(self::requestScheme() . '://' . $host . $path);
    }

    private static function requestScheme(): string
    {
        $forwarded = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        if ($forwarded === 'https' || $forwarded === 'http') {
            return $forwarded;
        }
        $scheme = strtolower((string) ($_SERVER['REQUEST_SCHEME'] ?? ''));
        if ($scheme === 'https' || $scheme === 'http') {
            return $scheme;
        }
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return 'https';
        }
        return 'http';
    }

    private static function preferHttps(string $url): string
    {
        if (self::requestScheme() === 'https' && str_starts_with($url, 'http://')) {
            return 'https://' . substr($url, 7);
        }
        return $url;
    }

    public static function user(array $user): array
    {
        return [
            'id' => (int) $user['id'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'email_verified' => !empty($user['email_verified_at']),
            'avatar_url' => !empty($user['avatar']) ? self::absolute((string) $user['avatar']) : null,
        ];
    }

    public static function business(): array
    {
        $logo = trim((string) setting('logo_path', ''));
        return [
            'name' => (string) setting('business_name', 'Foodie Lovers'),
            'tagline' => 'Good Food, Good Mood',
            'about' => (string) setting('about_text', ''),
            'phone' => (string) setting('contact_phone', ''),
            'email' => (string) setting('contact_email', ''),
            'address' => (string) setting('business_address', ''),
            'logo_url' => $logo !== '' ? self::absolute($logo) : null,
            'currency_code' => (string) setting('currency_code', 'ZMW'),
            'currency_symbol' => (string) setting('currency_symbol', 'K'),
            'delivery_fee' => (string) setting('delivery_fee', '2.50'),
            'delivery_fee_label' => money(setting('delivery_fee', '2.50')),
            'free_delivery_over' => (string) setting('free_delivery_over', '25'),
            'free_delivery_label' => money(setting('free_delivery_over', '25')),
            'min_order_value' => (string) setting('min_order_value', '0'),
            'min_order_label' => money(setting('min_order_value', '0')),
            'tax_rate' => self::taxRate(),
            'tax_label' => (string) self::firstSetting(['tax_label'], 'Tax'),
            'tax_included' => self::taxIncluded(),
        ];
    }

    public static function storeConfig(): array
    {
        $hoursRaw = setting('opening_hours', '');
        $hours = is_string($hoursRaw) ? json_decode($hoursRaw, true) : $hoursRaw;
        if (!is_array($hours)) {
            $hours = [];
        }
        return [
            'business' => self::business(),
            'opening_hours' => $hours,
            'slots' => \App\Services\ScheduleService::slots(),
            'payment_methods' => self::methods(\App\Services\PaymentService::enabled()),
            'payment_methods_by_type' => [
                'delivery' => self::methods(\App\Services\PaymentService::allowedFor('delivery')),
                'collection' => self::methods(\App\Services\PaymentService::allowedFor('collection')),
            ],
            'order_statuses' => order_statuses(),
            'order_flows' => [
                'delivery' => ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered'],
                'collection' => ['pending', 'confirmed', 'preparing', 'ready_for_collection', 'delivered'],
                'cancelled' => ['pending', 'cancelled'],
            ],
            'tax' => [
                'rate' => self::taxRate(),
                'label' => (string) self::firstSetting(['tax_label'], 'Tax'),
                'included' => self::taxIncluded(),
            ],
        ];
    }

    private static function taxRate(): string
    {
        return (string) self::firstSetting(['tax_rate', 'tax_percent', 'vat_rate'], '0');
    }

    private static function taxIncluded(): bool
    {
        $value = strtolower(trim((string) self::firstSetting(['tax_included', 'prices_include_tax'], '0')));
        return in_array($value, ['1', 'true', 'yes'], true);
    }

    private static function firstSetting(array $keys, string $default): mixed
    {
        foreach ($keys as $key) {
            $value = setting($key, null);
            if ($value !== null && $value !== '') {
                return $value;
            }
        }
        return $default;
    }

    public static function category(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'slug' => $row['slug'],
            'description' => $row['description'],
            'icon' => $row['icon'],
            'image_url' => !empty($row['image']) ? self::absolute((string) $row['image']) : null,
        ];
    }

    public static function productCard(array $row): array
    {
        $image = (string) ($row['image_url'] ?? '');
        if ($image === '' && !empty($row['image'])) {
            $image = self::absolute((string) $row['image']);
        } elseif ($image !== '') {
            $image = self::absolute($image);
        }
        return [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'slug' => $row['slug'],
            'short_description' => (string) ($row['short_description'] ?? ''),
            'price' => (string) $row['price'],
            'compare_price' => $row['compare_price'] !== null ? (string) $row['compare_price'] : null,
            'price_label' => money($row['price']),
            'compare_label' => $row['compare_price'] !== null ? money($row['compare_price']) : null,
            'discount_percent' => (int) ($row['discount_percent'] ?? discount_percent($row['price'], $row['compare_price'])),
            'image_url' => $image,
            'category_name' => (string) ($row['category_name'] ?? ''),
            'category_slug' => (string) ($row['category_slug'] ?? ''),
            'rating_avg' => $row['rating_avg'] !== null ? (string) $row['rating_avg'] : null,
            'rating_count' => (int) ($row['rating_count'] ?? 0),
            'prep_time_minutes' => (int) ($row['prep_time_minutes'] ?? 0),
            'spice_level' => (int) ($row['spice_level'] ?? 0),
            'is_available' => (int) ($row['is_available'] ?? 0) === 1,
        ];
    }

    public static function productDetail(array $product): array
    {
        $card = self::productCard($product);
        $card['description'] = (string) ($product['description'] ?? '');
        $card['currency_symbol'] = (string) setting('currency_symbol', 'K');
        $options = [];
        foreach ($product['options'] ?? [] as $option) {
            $values = [];
            foreach ($option['values'] as $value) {
                if ((int) $value['is_available'] !== 1) {
                    continue;
                }
                $values[] = [
                    'id' => (int) $value['id'],
                    'name' => $value['name'],
                    'price_delta' => (string) $value['price_delta'],
                    'price_label' => money($value['price_delta']),
                    'is_default' => (int) $value['is_default'] === 1,
                ];
            }
            $options[] = [
                'id' => (int) $option['id'],
                'name' => $option['name'],
                'type' => $option['type'],
                'is_required' => (int) $option['is_required'] === 1,
                'values' => $values,
            ];
        }
        $card['options'] = $options;
        $gallery = [];
        foreach ($product['gallery'] ?? [] as $image) {
            $gallery[] = [
                'url' => self::absolute((string) $image['path']),
                'alt' => $image['alt_text'],
            ];
        }
        $card['gallery'] = $gallery;
        $reviews = [];
        foreach ($product['reviews'] ?? [] as $review) {
            $reviews[] = [
                'id' => (int) $review['id'],
                'author' => $review['first_name'],
                'rating' => (int) $review['rating'],
                'comment' => $review['comment'],
                'created_label' => format_date((string) $review['created_at']),
            ];
        }
        $card['reviews'] = $reviews;
        return $card;
    }

    public static function cart(array $detail): array
    {
        $items = [];
        $count = 0;
        foreach ($detail['items'] as $item) {
            $count += (int) $item['quantity'];
            $options = [];
            foreach ($item['options'] ?? [] as $option) {
                $options[] = [
                    'id' => isset($option['id']) ? (int) $option['id'] : (isset($option['option_value_id']) ? (int) $option['option_value_id'] : null),
                    'name' => (string) ($option['option_name'] ?? ''),
                    'value' => (string) ($option['value_name'] ?? ''),
                    'price_delta' => isset($option['price_delta']) ? (string) $option['price_delta'] : '0.00',
                ];
            }
            $image = (string) ($item['image_url'] ?? '');
            $items[] = [
                'id' => (int) $item['id'],
                'product_id' => (int) $item['product_id'],
                'name' => (string) ($item['name'] ?? ''),
                'slug' => (string) ($item['slug'] ?? ''),
                'quantity' => (int) $item['quantity'],
                'unit_price' => isset($item['unit_price']) ? (string) $item['unit_price'] : null,
                'line_total' => isset($item['line_total']) ? (string) $item['line_total'] : null,
                'line_label' => isset($item['line_total']) ? money($item['line_total']) : null,
                'image_url' => $image !== '' ? self::absolute($image) : null,
                'included' => !empty($item['included']),
                'warning' => $item['warning'] ?? null,
                'instructions' => (string) ($item['special_instructions'] ?? ''),
                'options' => $options,
            ];
        }
        $symbol = (string) setting('currency_symbol', 'K');
        return [
            'order_type' => (string) ($detail['order_type'] ?? 'delivery'),
            'coupon_code' => $detail['cart']['coupon_code'] ?? null,
            'coupon_error' => $detail['coupon_error'] ?? null,
            'items' => $items,
            'count' => $count,
            'warnings' => array_values($detail['warnings'] ?? []),
            'subtotal' => (string) $detail['subtotal'],
            'delivery_fee' => (string) $detail['delivery_fee'],
            'discount' => (string) $detail['discount'],
            'total' => (string) $detail['total'],
            'subtotal_label' => money($detail['subtotal']),
            'delivery_label' => money($detail['delivery_fee']),
            'discount_label' => money($detail['discount']),
            'total_label' => money($detail['total']),
            'currency_symbol' => $symbol,
        ];
    }

    public static function address(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'label' => $row['label'],
            'recipient_name' => $row['recipient_name'],
            'phone' => $row['phone'],
            'address_line' => $row['address_line'],
            'city' => $row['city'],
            'area' => $row['area'],
            'is_default' => (int) $row['is_default'] === 1,
        ];
    }

    public static function methods(array $map): array
    {
        $list = [];
        foreach ($map as $key => $label) {
            $list[] = ['key' => (string) $key, 'label' => (string) $label];
        }
        return $list;
    }

    public static function orderSummary(array $order, ?int $qty = null): array
    {
        $method = (string) $order['payment_method'];
        return [
            'id' => (int) $order['id'],
            'order_number' => $order['order_number'],
            'status' => $order['status'],
            'status_label' => status_label((string) $order['status']),
            'order_type' => $order['order_type'],
            'order_type_label' => $order['order_type'] === 'collection' ? 'Collection' : 'Delivery',
            'total' => (string) $order['total'],
            'total_label' => money($order['total']),
            'payment_method' => $method,
            'payment_label' => payment_methods()[$method] ?? $method,
            'preferred_time' => $order['preferred_time'],
            'preferred_label' => self::timeLabel((string) ($order['preferred_time'] ?? '')),
            'created_at' => $order['created_at'],
            'created_label' => format_date((string) $order['created_at']),
            'item_qty' => $qty,
            'is_final' => in_array($order['status'], ['delivered', 'cancelled'], true),
        ];
    }

    public static function orderDetail(array $order): array
    {
        $items = OrderService::items((int) $order['id']);
        $history = OrderService::historyRows((int) $order['id']);
        $payment = OrderService::payment((int) $order['id']);
        $assignment = OrderService::assignment((int) $order['id']);
        $qty = 0;
        $lines = [];
        foreach ($items as $item) {
            $qty += (int) $item['quantity'];
            $options = [];
            foreach ($item['options'] as $option) {
                $options[] = [
                    'name' => $option['option_name'],
                    'value' => $option['value_name'],
                    'price_delta' => (string) $option['price_delta'],
                    'price_label' => money($option['price_delta']),
                ];
            }
            $lines[] = [
                'id' => (int) $item['id'],
                'product_id' => $item['product_id'] !== null ? (int) $item['product_id'] : null,
                'name' => $item['product_name'],
                'quantity' => (int) $item['quantity'],
                'unit_price' => (string) $item['unit_price'],
                'line_total' => (string) $item['line_total'],
                'line_label' => money($item['line_total']),
                'instructions' => $item['special_instructions'],
                'options' => $options,
            ];
        }
        $summary = self::orderSummary($order, $qty);
        $summary['first_name'] = $order['first_name'];
        $summary['last_name'] = $order['last_name'];
        $summary['email'] = $order['email'];
        $summary['phone'] = $order['phone'];
        $summary['address_line'] = $order['address_line'];
        $summary['city'] = $order['city'];
        $summary['area'] = $order['area'];
        $summary['delivery_instructions'] = $order['delivery_instructions'];
        $summary['notes'] = $order['notes'];
        $summary['cancelled_reason'] = $order['cancelled_reason'];
        $summary['subtotal'] = (string) $order['subtotal'];
        $summary['delivery_fee'] = (string) $order['delivery_fee'];
        $summary['discount'] = (string) $order['discount'];
        $summary['subtotal_label'] = money($order['subtotal']);
        $summary['delivery_label'] = money($order['delivery_fee']);
        $summary['discount_label'] = money($order['discount']);
        $summary['coupon_code'] = $order['coupon_code'];
        $summary['items'] = $lines;
        $summary['steps'] = self::steps($order, $history);
        $summary['payment'] = $payment ? [
            'method' => $payment['method'],
            'method_label' => payment_methods()[$payment['method']] ?? $payment['method'],
            'status' => $payment['status'],
            'status_label' => payment_statuses()[$payment['status']] ?? $payment['status'],
            'amount' => (string) $payment['amount'],
            'amount_label' => money($payment['amount']),
            'currency' => $payment['currency'],
        ] : null;
        $summary['driver'] = $assignment ? trim($assignment['first_name'] . ' ' . $assignment['last_name']) : null;
        return $summary;
    }

    public static function steps(array $order, array $history): array
    {
        $flow = ($order['order_type'] ?? 'delivery') === 'collection'
            ? ['pending', 'confirmed', 'preparing', 'ready_for_collection', 'delivered']
            : ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered'];
        if (($order['status'] ?? '') === 'cancelled') {
            $flow = ['pending', 'cancelled'];
        }
        $map = [];
        foreach ($history as $row) {
            $map[$row['status']] = $row;
        }
        $current = (string) $order['status'];
        $steps = [];
        foreach ($flow as $status) {
            $hit = $map[$status] ?? null;
            $done = $hit !== null || $status === $current;
            $steps[] = [
                'status' => $status,
                'label' => status_label($status),
                'state' => $status === $current ? 'current' : ($done ? 'done' : 'upcoming'),
                'at' => $hit ? format_date((string) $hit['created_at']) : null,
                'note' => $hit['note'] ?? null,
            ];
        }
        return $steps;
    }

    private static function timeLabel(string $value): string
    {
        if ($value === '' || strcasecmp($value, 'ASAP') === 0) {
            return 'As soon as possible';
        }
        $formatted = format_date($value, 'D, j M, g:i A');
        return $formatted !== '' ? $formatted : $value;
    }
}
