<?php

declare(strict_types=1);

namespace App\Core;

final class Config
{
    private static array $items = [];

    public static function load(): void
    {
        self::$items['app'] = require base_path('config/app.php');
        self::$items['database'] = require base_path('config/database.php');
        self::$items['mail'] = require base_path('config/mail.php');
        self::$items['base_path'] = self::detectBasePath();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, self::$items)) {
            return self::$items[$key];
        }
        $parts = explode('.', $key);
        $value = self::$items;
        foreach ($parts as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }

    public static function detectBasePath(): string
    {
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
        if (str_ends_with($dir, '/public')) {
            $dir = substr($dir, 0, -7);
        }
        if ($dir === '/' || $dir === '.' || $dir === '\\') {
            return '';
        }
        return $dir;
    }
}
