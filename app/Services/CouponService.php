<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class CouponService
{
    public static function evaluate(?string $code, int $subtotalCents, int $deliveryCents, ?int $userId, bool $lock = false): array
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return ['ok' => true, 'discount_cents' => 0, 'coupon' => null];
        }
        $sql = 'SELECT * FROM coupons WHERE code = :code';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }
        $coupon = Database::fetch($sql, ['code' => $code]);
        if (!$coupon || (int) $coupon['is_active'] !== 1) {
            return ['ok' => false, 'error' => 'That coupon is not active.', 'discount_cents' => 0, 'coupon' => null];
        }
        $now = date('Y-m-d H:i:s');
        if (!empty($coupon['starts_at']) && $coupon['starts_at'] > $now) {
            return ['ok' => false, 'error' => 'That coupon is not available yet.', 'discount_cents' => 0, 'coupon' => null];
        }
        if (!empty($coupon['expires_at']) && $coupon['expires_at'] < $now) {
            return ['ok' => false, 'error' => 'That coupon has expired.', 'discount_cents' => 0, 'coupon' => null];
        }
        if (PricingService::cents($coupon['min_order']) > $subtotalCents) {
            return ['ok' => false, 'error' => 'Add a little more to use this coupon. Minimum order is ' . money($coupon['min_order']) . '.', 'discount_cents' => 0, 'coupon' => null];
        }
        if ($coupon['usage_limit'] !== null && (int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
            return ['ok' => false, 'error' => 'That coupon has reached its usage limit.', 'discount_cents' => 0, 'coupon' => null];
        }
        if ($userId) {
            $used = Database::fetch(
                'SELECT COUNT(*) AS total FROM coupon_usages WHERE coupon_id = :coupon AND user_id = :user',
                ['coupon' => (int) $coupon['id'], 'user' => $userId]
            );
            if ((int) ($used['total'] ?? 0) >= (int) $coupon['per_user_limit']) {
                return ['ok' => false, 'error' => 'You have already used this coupon.', 'discount_cents' => 0, 'coupon' => null];
            }
        }
        $valueCents = PricingService::cents($coupon['value']);
        if ($coupon['applies_to'] === 'delivery') {
            $base = $deliveryCents;
        } else {
            $base = $subtotalCents;
        }
        if ($coupon['type'] === 'percent') {
            $discount = (int) round($base * ((float) $coupon['value']) / 100);
        } else {
            $discount = $valueCents;
        }
        $discount = max(0, min($base, $discount));
        return ['ok' => true, 'discount_cents' => $discount, 'coupon' => $coupon];
    }
}
