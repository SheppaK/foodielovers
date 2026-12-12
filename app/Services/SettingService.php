<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class SettingService
{
    private static ?array $cache = null;

    public static function defaults(): array
    {
        $hours = [];
        foreach (['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'] as $day) {
            $hours[$day] = ['10:00', '22:00'];
        }
        return [
            'business_name' => 'Foodie Lovers',
            'contact_email' => 'hello@foodielovers.test',
            'contact_phone' => '+1 (555) 014-2098',
            'business_address' => '18 Ember Lane, Flavour District',
            'currency_code' => 'ZMW',
            'currency_symbol' => 'K',
            'delivery_fee' => '2.50',
            'free_delivery_over' => '25.00',
            'min_order_value' => '5.00',
            'opening_hours' => json_encode($hours),
            'logo_path' => '',
            'social_instagram' => 'https://instagram.com',
            'social_facebook' => 'https://facebook.com',
            'social_tiktok' => 'https://www.tiktok.com',
            'social_x' => 'https://x.com',
            'about_text' => 'Good food, made to order and delivered with care. Foodie Lovers is your late-night kitchen for burgers, pizza, chicken, and something sweet.',
            'footer_visit_heading' => 'Visit',
            'footer_explore_heading' => 'Explore',
            'footer_social_heading' => 'Social',
            'footer_copyright' => 'All rights reserved.',
            'theme_primary' => '#F28C28',
            'theme_secondary' => '#FF9F32',
            'theme_background' => '#171717',
            'theme_card' => '#292929',
            'theme_card_secondary' => '#353535',
            'theme_text' => '#FFFFFF',
            'theme_muted' => '#B8B8B8',
            'theme_success' => '#27AE60',
            'theme_danger' => '#E74C3C',
        ];
    }

    public static function themeMap(): array
    {
        return [
            'theme_primary' => '--orange',
            'theme_secondary' => '--orange-2',
            'theme_background' => '--bg',
            'theme_card' => '--card',
            'theme_card_secondary' => '--card-2',
            'theme_text' => '--text',
            'theme_muted' => '--muted',
            'theme_success' => '--success',
            'theme_danger' => '--danger',
        ];
    }

    public static function color(string $key, string $fallback): string
    {
        $value = strtoupper(trim((string) self::get($key, $fallback)));
        return preg_match('/^#[0-9A-F]{6}$/', $value) ? $value : strtoupper($fallback);
    }

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $rows = Database::fetchAll('SELECT setting_key, setting_value FROM system_settings');
        $settings = self::defaults();
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        self::$cache = $settings;
        return $settings;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        return $all[$key] ?? $default;
    }

    public static function setMany(array $pairs): void
    {
        foreach ($pairs as $key => $value) {
            Database::execute(
                'INSERT INTO system_settings (setting_key, setting_value) VALUES (:key, :value)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
                ['key' => $key, 'value' => $value]
            );
        }
        self::$cache = null;
    }

    public static function hours(): array
    {
        $decoded = json_decode((string) self::get('opening_hours', ''), true);
        return is_array($decoded) ? $decoded : [];
    }
}
