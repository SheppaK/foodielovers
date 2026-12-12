<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $dir = storage_path('sessions');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        session_save_path($dir);
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $path = config('base_path') ?: '/';
        session_name((string) config('app.session_name', 'fl_session'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => $path === '' ? '/' : $path,
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();

        $now = time();
        $timeout = ((int) config('app.session_lifetime', 120)) * 60;
        if (isset($_SESSION['last_activity']) && ($now - (int) $_SESSION['last_activity']) > $timeout) {
            $_SESSION = ['_flash_next' => ['error' => 'Your session expired. Please sign in again.']];
        }
        $_SESSION['last_activity'] = $now;
        if (!isset($_SESSION['regenerated_at'])) {
            $_SESSION['regenerated_at'] = $now;
        } elseif (($now - (int) $_SESSION['regenerated_at']) > 1800) {
            session_regenerate_id(true);
            $_SESSION['regenerated_at'] = $now;
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return $default;
        }
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash_next'][$key] = $value;
    }

    public static function pullFlashes(): array
    {
        $flashes = $_SESSION['_flash_next'] ?? [];
        unset($_SESSION['_flash_next']);
        return is_array($flashes) ? $flashes : [];
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
        $_SESSION['regenerated_at'] = time();
        $_SESSION['last_activity'] = time();
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    }
}
