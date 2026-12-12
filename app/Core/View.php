<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    private static array $shared = [];

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function shared(string $key, mixed $default = null): mixed
    {
        return self::$shared[$key] ?? $default;
    }

    public static function render(string $view, array $data = [], ?string $layout = 'layouts/app'): void
    {
        $content = self::capture($view, $data);
        if ($layout === null) {
            echo $content;
            return;
        }
        extract(self::$shared, EXTR_SKIP);
        extract($data, EXTR_SKIP);
        require self::file($layout);
    }

    public static function partial(string $view, array $data = []): void
    {
        echo self::capture($view, $data);
    }

    private static function capture(string $view, array $data): string
    {
        $file = self::file($view);
        $shared = self::$shared;
        extract($shared, EXTR_SKIP);
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    private static function file(string $view): string
    {
        $path = base_path('resources/views/' . $view . '.php');
        if (!is_file($path)) {
            throw new \RuntimeException('View not found: ' . $view);
        }
        return $path;
    }
}
