<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use Throwable;

final class AuditService
{
    public static function log(string $action, ?string $entityType = null, int|string|null $entityId = null, array $meta = []): void
    {
        try {
            Database::insert('audit_logs', [
                'user_id' => Auth::id(),
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId === null ? null : (string) $entityId,
                'ip_address' => client_ip(),
                'user_agent' => client_ua() !== '' ? client_ua() : null,
                'metadata_json' => $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
            ]);
        } catch (Throwable $e) {
            log_error('Audit log failed: ' . $e->getMessage());
        }
    }
}
