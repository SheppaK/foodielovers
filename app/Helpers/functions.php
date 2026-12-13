<?php

declare(strict_types=1);

function env(string $key, ?string $default = null): ?string
{
    if (array_key_exists($key, $_ENV)) {
        return $_ENV[$key] === '' ? $default : (string) $_ENV[$key];
    }
    $value = getenv($key);
    if ($value === false || $value === '') {
        return $default;
    }
    return (string) $value;
}

function base_path(string $path = ''): string
{
    $base = rtrim(BASE_PATH, '/\\');
    $path = ltrim(str_replace('\\', '/', $path), '/');
    return $path === '' ? $base : $base . '/' . $path;
}

function storage_path(string $path = ''): string
{
    return base_path('storage' . ($path !== '' ? '/' . ltrim($path, '/') : ''));
}

function config(string $key, mixed $default = null): mixed
{
    return App\Core\Config::get($key, $default);
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    return strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function absolute_url(string $path = ''): string
{
    $relative = url($path);
    $configured = rtrim((string) config('app.url', ''), '/');
    $scheme = is_https() ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if ($configured !== '') {
        $parts = parse_url($configured);
        if (!empty($parts['host'])) {
            $origin = ($parts['scheme'] ?? 'http') . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
            return $origin . $relative;
        }
    }
    return $scheme . '://' . $host . $relative;
}

function url(string $path = ''): string
{
    $base = rtrim((string) config('base_path', ''), '/');
    $path = '/' . ltrim($path, '/');
    if ($path === '/') {
        return ($base === '' ? '' : $base) . '/';
    }
    return $base . $path;
}

function asset(string $path): string
{
    $relative = ltrim($path, '/');
    $full = base_path('public/assets/' . $relative);
    $version = is_file($full) ? (string) filemtime($full) : '1';
    return url('assets/' . $relative) . '?v=' . $version;
}

function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function back(): never
{
    $target = $_SERVER['HTTP_REFERER'] ?? url('/');
    header('Location: ' . $target);
    exit;
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function abort(int $code, string $message = ''): never
{
    if (str_starts_with(current_path(), '/api/')) {
        $fallback = match ($code) {
            401 => 'Sign in required.',
            403 => 'You do not have access to that.',
            404 => 'That could not be found.',
            419 => 'Your session expired. Refresh and try again.',
            default => 'Request could not be completed.',
        };
        json_response([
            'ok' => false,
            'message' => $message !== '' ? $message : $fallback,
        ], $code);
    }
    http_response_code($code);
    $view = in_array($code, [403, 404, 500], true) ? 'errors/' . $code : 'errors/500';
    try {
        App\Core\View::render($view, ['message' => $message, 'code' => $code], 'layouts/minimal');
    } catch (Throwable) {
        echo e($message !== '' ? $message : 'Request could not be completed.');
    }
    exit;
}

function current_path(): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = rtrim((string) config('base_path', ''), '/');
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base)) ?: '/';
    }
    $uri = '/' . trim($uri, '/');
    return $uri === '/' ? '/' : rtrim($uri, '/');
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function client_ua(): string
{
    return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
}

function log_error(string $message, array $context = []): void
{
    $dir = storage_path('logs');
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $line = date('c') . ' ' . $message;
    if ($context) {
        $line .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE);
    }
    file_put_contents($dir . '/app.log', $line . PHP_EOL, FILE_APPEND);
}

function money(float|int|string|null $amount): string
{
    $symbol = (string) setting('currency_symbol', 'K');
    $formatted = number_format((float) $amount, 2);
    $gap = preg_match('/[A-Za-z]$/', $symbol) ? ' ' : '';
    return $symbol . $gap . $formatted;
}

function theme_style(): string
{
    $rules = [];
    foreach (App\Services\SettingService::themeMap() as $key => $variable) {
        $fallback = (string) (App\Services\SettingService::defaults()[$key] ?? '#000000');
        $rules[] = $variable . ':' . App\Services\SettingService::color($key, $fallback);
    }
    $background = App\Services\SettingService::color('theme_background', '#171717');
    $rules[] = '--bg-2:' . $background;
    return '<style id="site-theme">:root{' . implode(';', $rules) . '}</style>';
}

function setting(string $key, mixed $default = null): mixed
{
    try {
        return App\Services\SettingService::get($key, $default);
    } catch (Throwable) {
        return $default;
    }
}

function format_date(?string $value, string $format = 'd M Y, H:i'): string
{
    if ($value === null || $value === '') {
        return '';
    }
    try {
        $tz = new DateTimeZone((string) config('app.timezone', 'Africa/Johannesburg'));
        return (new DateTime($value))->setTimezone($tz)->format($format);
    } catch (Throwable) {
        return $value;
    }
}

function order_statuses(): array
{
    return [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'preparing' => 'Preparing',
        'ready_for_collection' => 'Ready for Collection',
        'out_for_delivery' => 'Out for Delivery',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];
}

function status_label(string $status): string
{
    return order_statuses()[$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function payment_methods(): array
{
    return [
        'cod' => 'Cash on Delivery',
        'coc' => 'Cash on Collection',
        'manual' => 'Manual payment',
        'mobile_money' => 'Mobile Money',
        'flutterwave' => 'Card / Flutterwave',
        'card' => 'Card payment',
    ];
}

function payment_statuses(): array
{
    return [
        'pending' => 'Pending',
        'paid' => 'Paid',
        'failed' => 'Failed',
        'refunded' => 'Refunded',
        'partially_refunded' => 'Partially Refunded',
    ];
}

function discount_percent(float|string|null $price, float|string|null $compare): int
{
    $price = (float) $price;
    $compare = (float) $compare;
    if ($compare <= $price || $compare <= 0) {
        return 0;
    }
    return (int) round((1 - ($price / $compare)) * 100);
}

function initials(string $first, string $last = ''): string
{
    $a = mb_substr(trim($first), 0, 1);
    $b = mb_substr(trim($last), 0, 1);
    return mb_strtoupper($a . $b);
}

function old(string $key, mixed $default = ''): mixed
{
    $old = App\Core\View::shared('_old', []);
    return $old[$key] ?? $default;
}

function field_error(string $key): string
{
    $errors = App\Core\View::shared('_errors', []);
    if (!isset($errors[$key])) {
        return '';
    }
    $message = is_array($errors[$key]) ? ($errors[$key][0] ?? '') : $errors[$key];
    return '<p class="field-error">' . e((string) $message) . '</p>';
}

function has_error(string $key): bool
{
    $errors = App\Core\View::shared('_errors', []);
    return isset($errors[$key]);
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(App\Core\Csrf::token()) . '">';
}

function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
}

function flash(string $key, mixed $value): void
{
    App\Core\Session::flash($key, $value);
}

function slugify(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
    return trim($value, '-') ?: 'item';
}

function unique_slug(string $table, string $slug, ?int $ignoreId = null): string
{
    $base = $slug;
    $i = 1;
    while (true) {
        $sql = "SELECT id FROM {$table} WHERE slug = :slug";
        $params = ['slug' => $slug];
        if ($ignoreId) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreId;
        }
        $row = App\Core\Database::fetch($sql . ' LIMIT 1', $params);
        if (!$row) {
            return $slug;
        }
        $i++;
        $slug = $base . '-' . $i;
    }
}

function json_attr(mixed $data): string
{
    return e(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP));
}

function query_with(array $overrides): string
{
    $query = array_merge($_GET, $overrides);
    unset($query['_token']);
    foreach ($query as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        }
    }
    $built = http_build_query($query);
    return $built === '' ? '?' : '?' . $built;
}

function app_context(): array
{
    static $loaded = false;
    static $ctx = [];
    if ($loaded) {
        return $ctx;
    }
    $loaded = true;
    $ctx = [
        'user' => null,
        'categories' => [],
        'cartCount' => 0,
        'unreadCount' => 0,
        'notifications' => [],
        'businessName' => 'Foodie Lovers',
    ];
    if (!App\Services\InstallService::isInstalled()) {
        return $ctx;
    }
    try {
        $ctx['businessName'] = (string) setting('business_name', 'Foodie Lovers');
        $ctx['categories'] = App\Services\CatalogService::categories();
        $ctx['user'] = App\Core\Auth::user();
        $ctx['cartCount'] = App\Services\CartService::count();
        if ($ctx['user']) {
            $ctx['unreadCount'] = App\Services\NotificationService::unreadCount((int) $ctx['user']['id']);
            $ctx['notifications'] = App\Services\NotificationService::recent((int) $ctx['user']['id'], 5);
        }
    } catch (Throwable $e) {
        log_error('Context failed: ' . $e->getMessage());
    }
    return $ctx;
}

function requireAuth(): void
{
    App\Core\Auth::requireAuth();
}

function requireGuest(): void
{
    App\Core\Auth::requireGuest();
}

function requireRole(string|array $roles): void
{
    App\Core\Auth::requireRole($roles);
}

function hasPermission(string $permission): bool
{
    return App\Core\Auth::can($permission);
}

function authorize(string $permission): void
{
    App\Core\Auth::authorize($permission);
}

function is_staff(?array $user = null): bool
{
    $user = $user ?? App\Core\Auth::user();
    if (!$user) {
        return false;
    }
    foreach ($user['roles'] as $role) {
        if ($role !== 'customer') {
            return true;
        }
    }
    return false;
}

function active_nav(string $path): string
{
    $current = current_path();
    if ($path === '/' || $path === '/admin' || $path === '/account') {
        return $current === $path ? 'is-active' : '';
    }
    return $current === $path || str_starts_with($current, rtrim($path, '/') . '/') ? 'is-active' : '';
}
