<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\AuditService;
use App\Services\CartService;

final class Auth
{
    private static ?array $user = null;
    private static bool $resolved = false;

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$user;
        }
        self::$resolved = true;
        $id = Session::get('user_id');
        if (!$id) {
            $id = self::userIdFromRememberCookie();
        }
        if (!$id) {
            return null;
        }
        $user = self::load((int) $id);
        if (!$user || $user['status'] !== 'active') {
            self::logout(false);
            return null;
        }
        self::$user = $user;
        return $user;
    }

    /**
     * Bind a user for this request only. The mobile API uses this so bearer
     * tokens do not create a browser session or touch remember-me cookies.
     */
    public static function setUser(?array $user): void
    {
        self::$user = $user;
        self::$resolved = true;
    }

    public static function load(int $id): ?array
    {
        $user = Database::fetch('SELECT * FROM users WHERE id = :id LIMIT 1', ['id' => $id]);
        if (!$user) {
            return null;
        }
        $roles = Database::fetchAll(
            'SELECT r.slug FROM roles r INNER JOIN user_roles ur ON ur.role_id = r.id WHERE ur.user_id = :id',
            ['id' => $id]
        );
        $permissions = Database::fetchAll(
            'SELECT DISTINCT p.slug
             FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             INNER JOIN user_roles ur ON ur.role_id = rp.role_id
             WHERE ur.user_id = :id',
            ['id' => $id]
        );
        $user['roles'] = array_column($roles, 'slug');
        $user['permissions'] = array_column($permissions, 'slug');
        return $user;
    }

    public static function attempt(string $email, string $password, bool $remember = false): bool
    {
        $email = strtolower(trim($email));
        if (self::tooManyAttempts($email)) {
            return false;
        }
        $user = Database::fetch('SELECT * FROM users WHERE email = :email LIMIT 1', ['email' => $email]);
        $valid = $user && password_verify($password, (string) $user['password']);
        self::recordAttempt($email, $valid);
        if (!$valid) {
            return false;
        }
        if ($user['status'] !== 'active') {
            Session::flash('error', 'This account is suspended. Contact the store if you think this is a mistake.');
            return false;
        }
        if (password_needs_rehash((string) $user['password'], PASSWORD_DEFAULT)) {
            Database::update('users', ['password' => password_hash($password, PASSWORD_DEFAULT)], 'id = :id', ['id' => (int) $user['id']]);
        }
        self::login($user, $remember);
        return true;
    }

    public static function login(array $user, bool $remember = false): void
    {
        Session::regenerate();
        Session::set('user_id', (int) $user['id']);
        Database::update('users', [
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => client_ip(),
        ], 'id = :id', ['id' => (int) $user['id']]);
        if ($remember) {
            self::remember((int) $user['id']);
        }
        self::$resolved = false;
        self::$user = null;
        try {
            CartService::mergeOnLogin((int) $user['id']);
        } catch (\Throwable $e) {
            log_error('Cart merge failed: ' . $e->getMessage());
        }
        if (self::userHasRoleSlug((int) $user['id'], ['super_admin', 'administrator'])) {
            AuditService::log('auth.login', 'user', (int) $user['id']);
        }
    }

    public static function logout(bool $audit = true): void
    {
        $id = Session::get('user_id');
        if ($audit && $id) {
            $user = self::$user;
            if ($user && array_intersect($user['roles'] ?? [], ['super_admin', 'administrator'])) {
                AuditService::log('auth.logout', 'user', (int) $id);
            }
        }
        if ($id) {
            Database::delete('remember_tokens', 'user_id = :id', ['id' => (int) $id]);
        }
        self::forgetRememberCookie();
        self::$user = null;
        self::$resolved = true;
        Session::destroy();
        Session::start();
    }

    public static function roles(): array
    {
        return self::user()['roles'] ?? [];
    }

    public static function can(string $permission): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }
        if (in_array('super_admin', $user['roles'], true)) {
            return true;
        }
        return in_array($permission, $user['permissions'], true);
    }

    public static function hasRole(string|array $roles): bool
    {
        $roles = (array) $roles;
        return (bool) array_intersect($roles, self::roles());
    }

    public static function requireAuth(): void
    {
        if (!self::check()) {
            $target = current_path();
            if (!empty($_SERVER['QUERY_STRING'])) {
                $target .= '?' . $_SERVER['QUERY_STRING'];
            }
            Session::set('intended', $target);
            Session::flash('error', 'Please sign in to continue.');
            redirect('/login');
        }
    }

    public static function requireGuest(): void
    {
        if (self::check()) {
            redirect(is_staff() ? '/admin' : '/account');
        }
    }

    public static function requireRole(string|array $roles): void
    {
        self::requireAuth();
        if (!self::hasRole($roles)) {
            abort(403, 'You do not have access to that area.');
        }
    }

    public static function authorize(string $permission): void
    {
        self::requireAuth();
        if (!self::can($permission)) {
            abort(403, 'You do not have permission to do that.');
        }
    }

    public static function intended(string $fallback): string
    {
        $target = (string) Session::get('intended', '');
        Session::forget('intended');
        if ($target === '' || str_contains($target, '/login') || str_contains($target, '/install')) {
            return $fallback;
        }
        return $target;
    }

    public static function tooManyAttempts(string $email): bool
    {
        $row = Database::fetch(
            'SELECT COUNT(*) AS total FROM login_attempts
             WHERE successful = 0 AND attempted_at > (NOW() - INTERVAL 15 MINUTE)
             AND (email = :email OR ip_address = :ip)',
            ['email' => strtolower($email), 'ip' => client_ip()]
        );
        return ((int) ($row['total'] ?? 0)) >= 5;
    }

    private static function recordAttempt(string $email, bool $success): void
    {
        Database::insert('login_attempts', [
            'email' => strtolower($email),
            'ip_address' => client_ip(),
            'successful' => $success ? 1 : 0,
        ]);
        if (random_int(1, 20) === 1) {
            Database::execute('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 2 DAY)');
        }
    }

    private static function remember(int $userId): void
    {
        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        Database::insert('remember_tokens', [
            'user_id' => $userId,
            'selector' => $selector,
            'token_hash' => hash('sha256', $validator),
            'expires_at' => date('Y-m-d H:i:s', time() + ((int) config('app.remember_days', 30) * 86400)),
        ]);
        $path = config('base_path') ?: '/';
        setcookie('fl_remember', $selector . ':' . $validator, [
            'expires' => time() + ((int) config('app.remember_days', 30) * 86400),
            'path' => $path === '' ? '/' : $path,
            'secure' => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function userIdFromRememberCookie(): ?int
    {
        $cookie = (string) ($_COOKIE['fl_remember'] ?? '');
        if (!str_contains($cookie, ':')) {
            return null;
        }
        [$selector, $validator] = explode(':', $cookie, 2);
        if (!preg_match('/^[a-f0-9]{24}$/', $selector) || !preg_match('/^[a-f0-9]{64}$/', $validator)) {
            self::forgetRememberCookie();
            return null;
        }
        $row = Database::fetch(
            'SELECT * FROM remember_tokens WHERE selector = :selector AND expires_at > NOW() LIMIT 1',
            ['selector' => $selector]
        );
        if (!$row || !hash_equals((string) $row['token_hash'], hash('sha256', $validator))) {
            self::forgetRememberCookie();
            return null;
        }
        Session::regenerate();
        Session::set('user_id', (int) $row['user_id']);
        $newValidator = bin2hex(random_bytes(32));
        Database::update('remember_tokens', [
            'token_hash' => hash('sha256', $newValidator),
            'expires_at' => date('Y-m-d H:i:s', time() + ((int) config('app.remember_days', 30) * 86400)),
        ], 'id = :id', ['id' => (int) $row['id']]);
        $path = config('base_path') ?: '/';
        setcookie('fl_remember', $selector . ':' . $newValidator, [
            'expires' => time() + ((int) config('app.remember_days', 30) * 86400),
            'path' => $path === '' ? '/' : $path,
            'secure' => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        return (int) $row['user_id'];
    }

    private static function forgetRememberCookie(): void
    {
        $path = config('base_path') ?: '/';
        setcookie('fl_remember', '', [
            'expires' => time() - 3600,
            'path' => $path === '' ? '/' : $path,
            'secure' => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function userHasRoleSlug(int $userId, array $slugs): bool
    {
        $user = self::load($userId);
        return $user ? (bool) array_intersect($slugs, $user['roles']) : false;
    }
}
