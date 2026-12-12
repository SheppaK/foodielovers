<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class NotificationService
{
    public static function notify(int $userId, string $type, string $title, string $body, array $data = [], bool $email = true): void
    {
        Database::insert('notifications', [
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data_json' => $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null,
        ]);
        if (!$email) {
            return;
        }
        $user = Database::fetch('SELECT email, first_name, notify_email FROM users WHERE id = :id', ['id' => $userId]);
        if (!$user || (int) $user['notify_email'] !== 1) {
            return;
        }
        $link = isset($data['url']) ? absolute_url((string) $data['url']) : null;
        $html = MailService::render($title, '<p>Hi ' . e((string) $user['first_name']) . ',</p><p>' . e($body) . '</p>', $link ? 'Open Foodie Lovers' : null, $link);
        MailService::send((string) $user['email'], $title, $html, $body . ($link ? "\n" . $link : ''));
    }

    public static function emailGuest(string $email, string $name, string $title, string $body, ?string $path = null): void
    {
        $link = $path ? absolute_url($path) : null;
        $html = MailService::render($title, '<p>Hi ' . e($name) . ',</p><p>' . e($body) . '</p>', $link ? 'View order' : null, $link);
        MailService::send($email, $title, $html, $body . ($link ? "\n" . $link : ''));
    }

    public static function unreadCount(int $userId): int
    {
        $row = Database::fetch('SELECT COUNT(*) AS total FROM notifications WHERE user_id = :id AND read_at IS NULL', ['id' => $userId]);
        return (int) ($row['total'] ?? 0);
    }

    public static function recent(int $userId, int $limit = 5): array
    {
        $limit = max(1, min(20, $limit));
        return Database::fetchAll(
            "SELECT * FROM notifications WHERE user_id = :id ORDER BY created_at DESC LIMIT {$limit}",
            ['id' => $userId]
        );
    }

    public static function markRead(int $userId, int $notificationId): void
    {
        Database::execute(
            'UPDATE notifications SET read_at = NOW() WHERE id = :id AND user_id = :user AND read_at IS NULL',
            ['id' => $notificationId, 'user' => $userId]
        );
    }

    public static function markAllRead(int $userId): void
    {
        Database::execute(
            'UPDATE notifications SET read_at = NOW() WHERE user_id = :user AND read_at IS NULL',
            ['user' => $userId]
        );
    }
}
