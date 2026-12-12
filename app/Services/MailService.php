<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class MailService
{
    public static function probe(string $to): array
    {
        $driver = (string) config('mail.driver', 'log');
        $name = (string) setting('business_name', 'Foodie Lovers');
        $subject = $name . ' mail test';
        $text = "This is a test message from {$name}.\nDriver: {$driver}\nSent: " . date('c') . "\n";
        $html = self::render(
            'Mail test',
            '<p>This is a test message from <strong>' . e($name) . '</strong>.</p><p>Mail driver: ' . e($driver) . '</p><p>If you can read this in your inbox, outgoing email is working.</p>'
        );
        if ($driver === 'smtp') {
            try {
                self::smtp($to, $subject, $html, $text);
                return [
                    'ok' => true,
                    'driver' => 'smtp',
                    'message' => 'Test email sent to ' . $to . ' from ' . (string) config('mail.from_address', '') . '.',
                ];
            } catch (\Throwable $e) {
                self::log($to, $subject, $text, 'SMTP failed: ' . $e->getMessage());
                return [
                    'ok' => false,
                    'driver' => 'smtp',
                    'message' => 'SMTP could not send the test. ' . $e->getMessage(),
                ];
            }
        }
        self::log($to, $subject, $text, 'Logged because MAIL_DRIVER is not smtp.');
        return [
            'ok' => true,
            'driver' => 'log',
            'message' => 'The test was written to storage/logs/mail.log. The driver is still Log, so nothing was delivered to an inbox. Save SMTP settings, then send the test again.',
        ];
    }

    public static function send(string $to, string $subject, string $html, string $text): bool
    {
        $driver = (string) config('mail.driver', 'log');
        if ($driver === 'smtp') {
            try {
                self::smtp($to, $subject, $html, $text);
                return true;
            } catch (\Throwable $e) {
                log_error('SMTP send failed: ' . $e->getMessage());
                self::log($to, $subject, $text, 'SMTP failed: ' . $e->getMessage());
                return false;
            }
        }
        self::log($to, $subject, $text);
        return true;
    }

    public static function render(string $headline, string $bodyHtml, ?string $buttonLabel = null, ?string $buttonUrl = null): string
    {
        $button = '';
        if ($buttonLabel && $buttonUrl) {
            $button = '<p style="margin:28px 0"><a href="' . e($buttonUrl) . '" style="background:#F28C28;color:#1a1208;text-decoration:none;padding:12px 22px;border-radius:999px;font-weight:700;display:inline-block">' . e($buttonLabel) . '</a></p>';
        }
        return '<div style="background:#141414;padding:28px;font-family:Arial,sans-serif;color:#ffffff">'
            . '<div style="max-width:520px;margin:0 auto;background:#292929;border-radius:18px;padding:28px">'
            . '<p style="margin:0 0 12px;color:#F28C28;font-weight:700;letter-spacing:.04em">FOODIE LOVERS</p>'
            . '<h1 style="margin:0 0 12px;font-size:24px">' . e($headline) . '</h1>'
            . '<div style="color:#d7d7d7;line-height:1.6;font-size:15px">' . $bodyHtml . '</div>'
            . $button
            . '<p style="color:#8d8d8d;font-size:12px;margin-top:28px">If you did not expect this email, you can ignore it.</p>'
            . '</div></div>';
    }

    private static function log(string $to, string $subject, string $text, string $note = ''): void
    {
        $dir = storage_path('logs');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $entry = "========== " . date('c') . " ==========\nTo: {$to}\nSubject: {$subject}\n"
            . ($note !== '' ? "Note: {$note}\n" : '')
            . $text . "\n\n";
        file_put_contents($dir . '/mail.log', $entry, FILE_APPEND);
    }

    private static function smtp(string $to, string $subject, string $html, string $text): void
    {
        $host = (string) config('mail.host');
        $port = (int) config('mail.port', 587);
        $encryption = (string) config('mail.encryption', 'tls');
        if ($host === '') {
            throw new RuntimeException('SMTP host is not configured.');
        }
        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $socket = stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT);
        if (!$socket) {
            throw new RuntimeException($errstr ?: 'Could not connect to SMTP.');
        }
        stream_set_timeout($socket, 20);
        self::expect($socket, [220]);
        self::command($socket, 'EHLO foodielovers.local', [250]);
        if ($encryption === 'tls') {
            self::command($socket, 'STARTTLS', [220]);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Could not start TLS.');
            }
            self::command($socket, 'EHLO foodielovers.local', [250]);
        }
        $username = (string) config('mail.username');
        if ($username !== '') {
            self::command($socket, 'AUTH LOGIN', [334]);
            self::command($socket, base64_encode($username), [334]);
            self::command($socket, base64_encode((string) config('mail.password')), [235]);
        }
        $from = (string) config('mail.from_address', 'hello@foodielovers.test');
        self::command($socket, 'MAIL FROM:<' . $from . '>', [250]);
        self::command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
        self::command($socket, 'DATA', [354]);
        $boundary = 'fl_' . bin2hex(random_bytes(8));
        $headers = [
            'From: ' . self::encodeHeader((string) config('mail.from_name', 'Foodie Lovers')) . ' <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: ' . self::encodeHeader($subject),
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];
        $body = "--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n{$text}\r\n"
            . "--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n{$html}\r\n"
            . "--{$boundary}--\r\n";
        $payload = implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.";
        fwrite($socket, $payload . "\r\n");
        self::expect($socket, [250]);
        self::command($socket, 'QUIT', [221]);
        fclose($socket);
    }

    private static function command($socket, string $command, array $ok): void
    {
        fwrite($socket, $command . "\r\n");
        self::expect($socket, $ok);
    }

    private static function expect($socket, array $ok): void
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $ok, true)) {
            throw new RuntimeException('SMTP error: ' . trim($response));
        }
    }

    private static function encodeHeader(string $value): string
    {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
}
