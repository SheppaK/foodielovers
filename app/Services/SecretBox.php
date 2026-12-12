<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Encrypts API secrets so they can be used later.
 * A SHA-256 fingerprint is stored separately for the admin screen.
 * The original value is never written to logs or shown again.
 */
final class SecretBox
{
    public static function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false || $tag === '') {
            throw new RuntimeException('Could not encrypt the credential.');
        }
        return 'v1:' . base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(string $stored): string
    {
        if (!str_starts_with($stored, 'v1:')) {
            throw new RuntimeException('Stored credential is not readable.');
        }
        $raw = base64_decode(substr($stored, 3), true);
        if ($raw === false || strlen($raw) < 29) {
            throw new RuntimeException('Stored credential is damaged.');
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($plain === false) {
            throw new RuntimeException('Stored credential could not be unlocked.');
        }
        return $plain;
    }

    public static function fingerprint(string $plain): string
    {
        return substr(hash('sha256', $plain), 0, 16);
    }

    private static function key(): string
    {
        $appKey = (string) config('app.key', '');
        if (strlen($appKey) < 16) {
            throw new RuntimeException('The application key is missing, so credentials cannot be stored.');
        }
        return hash('sha256', 'foodie-lovers-secret:' . $appKey, true);
    }
}
