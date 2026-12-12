<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use RuntimeException;

final class UserService
{
    public static function register(array $data): array
    {
        $email = strtolower(trim($data['email']));
        $phone = trim($data['phone']);
        if (Database::fetch('SELECT id FROM users WHERE email = :email', ['email' => $email])) {
            throw new RuntimeException('An account with that email already exists.');
        }
        if (Database::fetch('SELECT id FROM users WHERE phone = :phone', ['phone' => $phone])) {
            throw new RuntimeException('An account with that phone number already exists.');
        }
        $recent = Database::fetch(
            'SELECT COUNT(*) AS total FROM users WHERE last_login_ip = :ip AND created_at > (NOW() - INTERVAL 1 HOUR)',
            ['ip' => client_ip()]
        );
        if ((int) ($recent['total'] ?? 0) >= 5) {
            throw new RuntimeException('Too many new accounts from this network. Try again later.');
        }
        $id = Database::insert('users', [
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $email,
            'phone' => $phone,
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'status' => 'active',
            'last_login_ip' => client_ip(),
        ]);
        self::attachRole($id, 'customer', null);
        $url = self::issueVerification($id);
        return ['id' => $id, 'verify_url' => $url];
    }

    public static function issueVerification(int $userId): string
    {
        $recent = Database::fetch(
            'SELECT id FROM email_verifications WHERE user_id = :id AND created_at > (NOW() - INTERVAL 1 MINUTE) ORDER BY id DESC LIMIT 1',
            ['id' => $userId]
        );
        if ($recent) {
            throw new RuntimeException('Please wait a minute before requesting another verification email.');
        }
        $raw = bin2hex(random_bytes(32));
        Database::insert('email_verifications', [
            'user_id' => $userId,
            'token_hash' => hash('sha256', $raw),
            'expires_at' => date('Y-m-d H:i:s', time() + 86400),
        ]);
        $user = Database::fetch('SELECT * FROM users WHERE id = :id', ['id' => $userId]);
        $url = absolute_url('/verify-email?token=' . $raw);
        $html = MailService::render(
            'Confirm your email',
            '<p>Hi ' . e((string) $user['first_name']) . ',</p><p>Confirm your email so you can place orders and manage your account.</p>',
            'Verify email',
            $url
        );
        MailService::send((string) $user['email'], 'Verify your Foodie Lovers email', $html, "Verify your email:\n" . $url);
        return $url;
    }

    public static function verify(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return false;
        }
        $row = Database::fetch(
            'SELECT * FROM email_verifications WHERE token_hash = :hash AND used_at IS NULL AND expires_at > NOW() LIMIT 1',
            ['hash' => hash('sha256', $token)]
        );
        if (!$row) {
            return false;
        }
        Database::update('email_verifications', ['used_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => (int) $row['id']]);
        Database::update('users', ['email_verified_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => (int) $row['user_id']]);
        NotificationService::notify((int) $row['user_id'], 'auth.verified', 'Email verified', 'Your email is verified. You can place orders whenever you are hungry.', ['url' => '/menu'], false);
        return true;
    }

    public static function requestReset(string $email): void
    {
        $email = strtolower(trim($email));
        $user = Database::fetch('SELECT * FROM users WHERE email = :email AND status = \'active\'', ['email' => $email]);
        if (!$user) {
            return;
        }
        $recent = Database::fetch(
            'SELECT COUNT(*) AS total FROM password_resets WHERE email = :email AND created_at > (NOW() - INTERVAL 1 HOUR)',
            ['email' => $email]
        );
        if ((int) ($recent['total'] ?? 0) >= 3) {
            return;
        }
        Database::execute('UPDATE password_resets SET used_at = NOW() WHERE email = :email AND used_at IS NULL', ['email' => $email]);
        $raw = bin2hex(random_bytes(32));
        Database::insert('password_resets', [
            'email' => $email,
            'token_hash' => hash('sha256', $raw),
            'expires_at' => date('Y-m-d H:i:s', time() + 3600),
        ]);
        $url = absolute_url('/reset-password?token=' . $raw);
        $html = MailService::render(
            'Reset your password',
            '<p>Hi ' . e((string) $user['first_name']) . ',</p><p>This link expires in one hour. After you choose a new password, this link stops working.</p>',
            'Choose a new password',
            $url
        );
        MailService::send($email, 'Reset your Foodie Lovers password', $html, "Reset your password:\n" . $url);
        if ((string) config('mail.driver') === 'log') {
            $_SESSION['_dev_reset_url'] = $url;
        }
    }

    public static function resetPassword(string $token, string $password): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return false;
        }
        $row = Database::fetch(
            'SELECT * FROM password_resets WHERE token_hash = :hash AND used_at IS NULL AND expires_at > NOW() LIMIT 1',
            ['hash' => hash('sha256', $token)]
        );
        if (!$row) {
            return false;
        }
        $user = Database::fetch('SELECT * FROM users WHERE email = :email', ['email' => $row['email']]);
        if (!$user) {
            return false;
        }
        Database::update('users', ['password' => password_hash($password, PASSWORD_DEFAULT)], 'id = :id', ['id' => (int) $user['id']]);
        Database::update('password_resets', ['used_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => (int) $row['id']]);
        Database::execute('UPDATE password_resets SET used_at = NOW() WHERE email = :email AND used_at IS NULL', ['email' => $row['email']]);
        Database::delete('remember_tokens', 'user_id = :id', ['id' => (int) $user['id']]);
        NotificationService::notify((int) $user['id'], 'auth.password', 'Password updated', 'Your password was just changed. If this was not you, contact the store.', [], true);
        AuditService::log('auth.password_reset', 'user', (int) $user['id']);
        return true;
    }

    public static function attachRole(int $userId, string $slug, ?int $actorId): void
    {
        $role = Database::fetch('SELECT id FROM roles WHERE slug = :slug', ['slug' => $slug]);
        if (!$role) {
            throw new RuntimeException('Role not found.');
        }
        Database::execute(
            'INSERT IGNORE INTO user_roles (user_id, role_id, assigned_by) VALUES (:user, :role, :actor)',
            ['user' => $userId, 'role' => (int) $role['id'], 'actor' => $actorId]
        );
    }

    public static function devResetUrl(): ?string
    {
        $url = $_SESSION['_dev_reset_url'] ?? null;
        unset($_SESSION['_dev_reset_url']);
        return is_string($url) ? $url : null;
    }
}
