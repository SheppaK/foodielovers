<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\UserService;
use RuntimeException;

/**
 * Bearer tokens for the Android app. The plaintext token is returned once.
 * Only its SHA-256 hash is stored, same approach as remember_tokens.
 */
final class ApiAuth
{
    public static function ensureSchema(): void
    {
        Database::execute(
            'CREATE TABLE IF NOT EXISTS api_tokens (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                name VARCHAR(80) NOT NULL DEFAULT \'android\',
                token_hash CHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                last_used_at DATETIME NULL,
                revoked_at DATETIME NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_api_tokens_hash (token_hash),
                KEY idx_api_tokens_user (user_id, revoked_at),
                CONSTRAINT fk_api_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public static function authenticate(): void
    {
        $plain = self::bearer();
        if ($plain === null) {
            return;
        }
        if (!preg_match('/^[a-f0-9]{64}$/', $plain)) {
            self::reject();
        }
        $row = Database::fetch(
            'SELECT * FROM api_tokens WHERE token_hash = :hash AND revoked_at IS NULL AND expires_at > NOW() LIMIT 1',
            ['hash' => hash('sha256', $plain)]
        );
        if (!$row) {
            self::reject();
        }
        $user = Auth::load((int) $row['user_id']);
        if (!$user || $user['status'] !== 'active') {
            self::reject();
        }
        Auth::setUser($user);
        Database::update('api_tokens', [
            'last_used_at' => date('Y-m-d H:i:s'),
        ], 'id = :id', ['id' => (int) $row['id']]);
    }

    public static function issue(int $userId, string $name = 'android'): string
    {
        $plain = bin2hex(random_bytes(32));
        Database::execute(
            'UPDATE api_tokens SET revoked_at = NOW() WHERE user_id = :id AND name = :name AND revoked_at IS NULL',
            ['id' => $userId, 'name' => $name]
        );
        Database::insert('api_tokens', [
            'user_id' => $userId,
            'name' => $name,
            'token_hash' => hash('sha256', $plain),
            'expires_at' => date('Y-m-d H:i:s', time() + ((int) config('app.remember_days', 30) * 86400)),
        ]);
        return $plain;
    }

    public static function revokeCurrent(): void
    {
        $plain = self::bearer();
        if ($plain === null || !preg_match('/^[a-f0-9]{64}$/', $plain)) {
            return;
        }
        Database::execute(
            'UPDATE api_tokens SET revoked_at = NOW() WHERE token_hash = :hash AND revoked_at IS NULL',
            ['hash' => hash('sha256', $plain)]
        );
    }

    /**
     * @return array{ok:bool,status?:int,message?:string,token?:string,user?:array}
     */
    public static function login(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        if (Auth::tooManyAttempts($email)) {
            return ['ok' => false, 'status' => 429, 'message' => 'Too many sign-in attempts. Wait 15 minutes and try again.'];
        }
        $user = Database::fetch('SELECT * FROM users WHERE email = :email LIMIT 1', ['email' => $email]);
        $valid = $user && password_verify($password, (string) $user['password']);
        Database::insert('login_attempts', [
            'email' => $email,
            'ip_address' => client_ip(),
            'successful' => $valid ? 1 : 0,
        ]);
        if (!$valid || !$user) {
            return ['ok' => false, 'status' => 401, 'message' => 'Those details do not match an account.'];
        }
        if ($user['status'] !== 'active') {
            return ['ok' => false, 'status' => 403, 'message' => 'This account is suspended. Contact the store if you think this is a mistake.'];
        }
        if (password_needs_rehash((string) $user['password'], PASSWORD_DEFAULT)) {
            Database::update('users', [
                'password' => password_hash($password, PASSWORD_DEFAULT),
            ], 'id = :id', ['id' => (int) $user['id']]);
        }
        Database::update('users', [
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => client_ip(),
        ], 'id = :id', ['id' => (int) $user['id']]);
        $loaded = Auth::load((int) $user['id']);
        if (!$loaded) {
            return ['ok' => false, 'status' => 401, 'message' => 'Those details do not match an account.'];
        }
        Auth::setUser($loaded);
        return ['ok' => true, 'token' => self::issue((int) $user['id']), 'user' => $loaded];
    }

    /**
     * @param array{first_name:string,last_name:string,email:string,phone:string,password:string} $data
     * @return array{id:int,token:string,user:array,verify_url:?string}
     */
    public static function register(array $data): array
    {
        $created = UserService::register($data);
        $loaded = Auth::load((int) $created['id']);
        if (!$loaded) {
            throw new RuntimeException('Account could not be created.');
        }
        Auth::setUser($loaded);
        $verify = (string) config('mail.driver') === 'log' ? (string) $created['verify_url'] : null;
        return [
            'id' => (int) $created['id'],
            'token' => self::issue((int) $created['id']),
            'user' => $loaded,
            'verify_url' => $verify,
        ];
    }

    private static function bearer(): ?string
    {
        $header = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if ($header === '' && function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                foreach ($headers as $name => $value) {
                    if (strcasecmp((string) $name, 'Authorization') === 0) {
                        $header = (string) $value;
                        break;
                    }
                }
            }
        }
        if (!preg_match('/^Bearer\s+(\S+)$/i', trim($header), $match)) {
            return null;
        }
        return $match[1];
    }

    private static function reject(): never
    {
        json_response([
            'ok' => false,
            'message' => 'Your session has expired. Sign in again.',
        ], 401);
    }
}
