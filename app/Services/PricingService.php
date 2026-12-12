<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class PricingService
{
    public static function cents(float|int|string|null $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public static function format(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /**
     * Server-side price for a product and a set of option values.
     * Call inside a transaction with $lock when taking an order.
     */
    public static function quote(int $productId, array $valueIds, int $quantity, bool $lock = false): array
    {
        $quantity = max(0, $quantity);
        if ($quantity < 1 || $quantity > 20) {
            return ['ok' => false, 'error' => 'Choose a quantity between 1 and 20.'];
        }
        $sql = 'SELECT * FROM products WHERE id = :id AND deleted_at IS NULL';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }
        $product = Database::fetch($sql, ['id' => $productId]);
        if (!$product || (int) $product['is_available'] !== 1) {
            return ['ok' => false, 'error' => 'That item is not available right now.'];
        }
        if ($product['stock_qty'] !== null && (int) $product['stock_qty'] < $quantity) {
            return ['ok' => false, 'error' => $product['name'] . ' does not have enough stock.'];
        }

        $options = CatalogService::options($productId);
        $wanted = [];
        foreach ($valueIds as $id) {
            $wanted[(int) $id] = true;
        }
        $chosen = [];
        foreach ($options as $option) {
            $matches = [];
            foreach ($option['values'] as $value) {
                if (isset($wanted[(int) $value['id']])) {
                    if ((int) $value['is_available'] !== 1) {
                        return ['ok' => false, 'error' => $value['name'] . ' is no longer available.'];
                    }
                    $matches[] = $value;
                    unset($wanted[(int) $value['id']]);
                }
            }
            if ($option['type'] === 'select' && count($matches) > 1) {
                return ['ok' => false, 'error' => 'Choose only one ' . $option['name'] . '.'];
            }
            if ((int) $option['is_required'] === 1 && $matches === [] && $option['type'] !== 'toggle') {
                return ['ok' => false, 'error' => 'Choose a ' . $option['name'] . '.'];
            }
            foreach ($matches as $value) {
                $chosen[] = [
                    'id' => (int) $value['id'],
                    'option_name' => $option['name'],
                    'value_name' => $value['name'],
                    'price_delta' => self::format(self::cents($value['price_delta'])),
                ];
            }
        }
        if ($wanted !== []) {
            return ['ok' => false, 'error' => 'A selected option does not belong to this item.'];
        }

        $base = self::cents($product['price']);
        $delta = 0;
        foreach ($chosen as $option) {
            $delta += self::cents($option['price_delta']);
        }
        $unit = $base + $delta;
        return [
            'ok' => true,
            'product' => $product,
            'options' => $chosen,
            'base_price' => self::format($base),
            'options_total' => self::format($delta),
            'unit_price' => self::format($unit),
            'line_total' => self::format($unit * $quantity),
            'quantity' => $quantity,
        ];
    }

    public static function defaultValueIds(int $productId): array
    {
        $ids = [];
        foreach (CatalogService::options($productId) as $option) {
            if ($option['type'] === 'toggle') {
                continue;
            }
            $picked = false;
            foreach ($option['values'] as $value) {
                if ((int) $value['is_default'] === 1 && (int) $value['is_available'] === 1) {
                    $ids[] = (int) $value['id'];
                    $picked = true;
                    if ($option['type'] === 'select') {
                        break;
                    }
                }
            }
            if (!$picked && $option['type'] === 'select' && (int) $option['is_required'] === 1) {
                foreach ($option['values'] as $value) {
                    if ((int) $value['is_available'] === 1) {
                        $ids[] = (int) $value['id'];
                        break;
                    }
                }
            }
        }
        return $ids;
    }

    public static function hash(array $valueIds, string $instructions): string
    {
        $valueIds = array_map('intval', $valueIds);
        sort($valueIds);
        return sha1(implode(',', $valueIds) . '|' . strtolower(trim($instructions)));
    }
}
