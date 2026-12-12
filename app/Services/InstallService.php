<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use PDO;
use PDOException;
use RuntimeException;

final class InstallService
{
    public static function isInstalled(): bool
    {
        return is_file(storage_path('installed.lock')) && env('APP_INSTALLED') === 'true';
    }

    public static function run(array $input): array
    {
        if (self::isInstalled()) {
            throw new RuntimeException('Foodie Lovers is already installed.');
        }
        $dbName = (string) ($input['db_name'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_]+$/', $dbName)) {
            throw new RuntimeException('Use only letters, numbers, and underscores in the database name.');
        }
        $adminEmail = strtolower(trim((string) $input['admin_email']));
        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Enter a valid administrator email.');
        }
        if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', (string) $input['admin_password'])) {
            throw new RuntimeException('The administrator password needs 8 characters, including a letter and a number.');
        }
        if ($input['admin_password'] !== ($input['admin_password_confirmation'] ?? '')) {
            throw new RuntimeException('The administrator passwords do not match.');
        }
        if (empty($input['app_key'])) {
            $input['app_key'] = base64_encode(random_bytes(32));
        }

        $host = trim((string) ($input['db_host'] ?? 'localhost'));
        $port = trim((string) ($input['db_port'] ?? '3306'));
        $user = (string) ($input['db_user'] ?? 'root');
        $pass = (string) ($input['db_pass'] ?? '');
        self::prepareDatabase($host, $port, $dbName, $user, $pass);
        self::prepareStorage();

        self::writeEnv(self::environment($input, false));
        self::reloadEnv();
        Config::load();
        Database::disconnect();
        self::importSchema();
        require_once base_path('database/seeders/DatabaseSeeder.php');
        \Database\Seeders\DatabaseSeeder::run(!empty($input['seed_demo']));

        $adminId = Database::insert('users', [
            'first_name' => trim((string) $input['admin_first']),
            'last_name' => trim((string) $input['admin_last']),
            'email' => $adminEmail,
            'phone' => trim((string) $input['admin_phone']),
            'password' => password_hash((string) $input['admin_password'], PASSWORD_DEFAULT),
            'status' => 'active',
            'email_verified_at' => date('Y-m-d H:i:s'),
        ]);
        UserService::attachRole($adminId, 'super_admin', null);

        SettingService::setMany([
            'business_name' => trim((string) ($input['business_name'] ?? 'Foodie Lovers')) ?: 'Foodie Lovers',
            'contact_email' => trim((string) ($input['contact_email'] ?? 'hello@foodielovers.test')) ?: 'hello@foodielovers.test',
            'contact_phone' => trim((string) ($input['contact_phone'] ?? '+1 (555) 014-2098')) ?: '+1 (555) 014-2098',
            'business_address' => trim((string) ($input['business_address'] ?? '18 Ember Lane, Flavour District')),
        ]);

        self::writeEnv(self::environment($input, true));
        self::reloadEnv();
        file_put_contents(storage_path('installed.lock'), date('c') . PHP_EOL);
        AuditService::log('system.install', 'user', $adminId, ['email' => $adminEmail]);

        return [
            'admin_email' => $adminEmail,
            'demo' => !empty($input['seed_demo']),
            'demo_password' => \Database\Seeders\DatabaseSeeder::DEMO_PASSWORD,
        ];
    }

    private static function prepareDatabase(string $host, string $port, string $dbName, string $user, string $pass): void
    {
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
        try {
            $server = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, $options);
            try {
                $server->exec('CREATE DATABASE IF NOT EXISTS `' . $dbName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            } catch (PDOException) {
                // Shared hosting, including Hostinger, creates the database in the panel.
            }
        } catch (PDOException) {
            // Some hosts refuse a connection until the database name is included.
        }
        try {
            new PDO("mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4", $user, $pass, $options);
        } catch (PDOException) {
            throw new RuntimeException('Could not open that database. On Hostinger, create the database and user in hPanel first, then use host localhost with the exact name, username, and password shown there.');
        }
    }

    private static function prepareStorage(): void
    {
        foreach (['storage', 'storage/sessions', 'storage/logs', 'storage/backups', 'public/assets/uploads', 'public/assets/uploads/products', 'public/assets/uploads/categories', 'public/assets/uploads/branding'] as $dir) {
            $path = base_path($dir);
            if (!is_dir($path) && !mkdir($path, 0775, true) && !is_dir($path)) {
                throw new RuntimeException('Could not create ' . $dir . '. In Hostinger File Manager, set that folder to writable.');
            }
            if (!is_writable($path)) {
                throw new RuntimeException($dir . ' is not writable. In Hostinger File Manager, set permissions to 755 or 775.');
            }
        }
    }

    public static function importSchema(): void
    {
        $sql = (string) file_get_contents(base_path('database/database.sql'));
        $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
        $buffer = '';
        $statements = [];
        $inString = false;
        $quote = '';
        $length = strlen($sql);
        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            if ($inString) {
                $buffer .= $char;
                if ($char === '\\' && $i + 1 < $length) {
                    $buffer .= $sql[++$i];
                    continue;
                }
                if ($char === $quote) {
                    $inString = false;
                }
                continue;
            }
            if ($char === "'" || $char === '"') {
                $inString = true;
                $quote = $char;
                $buffer .= $char;
                continue;
            }
            if ($char === ';') {
                $statement = trim($buffer);
                if ($statement !== '') {
                    $statements[] = $statement;
                }
                $buffer = '';
                continue;
            }
            $buffer .= $char;
        }
        $tail = trim($buffer);
        if ($tail !== '') {
            $statements[] = $tail;
        }
        foreach ($statements as $statement) {
            Database::pdo()->exec($statement);
        }
    }

    private static function environment(array $input, bool $installed): array
    {
        $scheme = is_https() ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $detected = $scheme . '://' . $host . (config('base_path') ?: '');
        $appUrl = trim((string) ($input['app_url'] ?? '')) ?: $detected;
        $local = str_contains($appUrl, 'localhost') || str_contains($appUrl, '127.0.0.1');
        return [
            'APP_NAME' => trim((string) ($input['business_name'] ?? 'Foodie Lovers')) ?: 'Foodie Lovers',
            'APP_ENV' => $local ? 'local' : 'production',
            'APP_KEY' => trim((string) ($input['app_key'] ?? '')) ?: base64_encode(random_bytes(32)),
            'APP_URL' => $appUrl,
            'APP_INSTALLED' => $installed ? 'true' : 'false',
            'APP_TIMEZONE' => 'Africa/Johannesburg',
            'APP_DEBUG' => $local ? 'true' : 'false',
            'DB_HOST' => trim((string) ($input['db_host'] ?? '127.0.0.1')),
            'DB_PORT' => trim((string) ($input['db_port'] ?? '3306')),
            'DB_DATABASE' => trim((string) $input['db_name']),
            'DB_USERNAME' => (string) ($input['db_user'] ?? 'root'),
            'DB_PASSWORD' => (string) ($input['db_pass'] ?? ''),
            'MAIL_DRIVER' => (string) ($input['mail_driver'] ?? 'log'),
            'MAIL_HOST' => (string) ($input['mail_host'] ?? ''),
            'MAIL_PORT' => (string) ($input['mail_port'] ?? '587'),
            'MAIL_USERNAME' => (string) ($input['mail_username'] ?? ''),
            'MAIL_PASSWORD' => (string) ($input['mail_password'] ?? ''),
            'MAIL_ENCRYPTION' => (string) ($input['mail_encryption'] ?? 'tls'),
            'MAIL_FROM_ADDRESS' => (string) ($input['mail_from'] ?? 'hello@foodielovers.test'),
            'MAIL_FROM_NAME' => trim((string) ($input['business_name'] ?? 'Foodie Lovers')) ?: 'Foodie Lovers',
            'PAYMENT_COD_ENABLED' => 'true',
            'PAYMENT_COC_ENABLED' => 'true',
            'PAYMENT_MANUAL_ENABLED' => 'true',
            'FLUTTERWAVE_ENABLED' => 'false',
            'FLUTTERWAVE_PUBLIC_KEY' => '',
            'FLUTTERWAVE_SECRET_KEY' => '',
            'FLUTTERWAVE_WEBHOOK_HASH' => '',
        ];
    }

    public static function writeEnv(array $values): void
    {
        $lines = [];
        foreach ($values as $key => $value) {
            $lines[] = $key . '=' . self::escape((string) $value);
        }
        file_put_contents(base_path('.env'), implode(PHP_EOL, $lines) . PHP_EOL);
    }

    public static function updateEnv(array $pairs): void
    {
        $path = base_path('.env');
        $content = is_file($path) ? (string) file_get_contents($path) : '';
        foreach ($pairs as $key => $value) {
            $line = $key . '=' . self::escape((string) $value);
            if (preg_match('/^' . preg_quote((string) $key, '/') . '=.*/m', $content)) {
                $content = preg_replace_callback(
                    '/^' . preg_quote((string) $key, '/') . '=.*/m',
                    static fn () => $line,
                    $content
                ) ?? $content;
            } else {
                $content = rtrim($content) . PHP_EOL . $line . PHP_EOL;
            }
            $_ENV[$key] = (string) $value;
            putenv($key . '=' . $value);
        }
        file_put_contents($path, $content);
    }

    public static function reloadEnv(): void
    {
        $path = base_path('.env');
        if (!is_file($path)) {
            return;
        }
        foreach (file($path, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $parts = explode('=', $line, 2);
            if (count($parts) !== 2) {
                continue;
            }
            $value = trim($parts[1]);
            if ((str_starts_with($value, '"') && str_ends_with($value, '"')) || (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
                $value = stripcslashes(substr($value, 1, -1));
            }
            $_ENV[trim($parts[0])] = $value;
            putenv(trim($parts[0]) . '=' . $value);
        }
    }

    private static function escape(string $value): string
    {
        if ($value === '' || preg_match('/[\s#="\']/', $value)) {
            return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $value) . '"';
        }
        return $value;
    }
}
