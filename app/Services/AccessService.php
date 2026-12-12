<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use RuntimeException;

final class AccessService
{
    public static function isSuper(array $user): bool
    {
        return in_array('super_admin', $user['roles'] ?? [], true);
    }

    public static function loadRoles(int $userId): array
    {
        return array_column(Database::fetchAll(
            'SELECT r.slug FROM roles r INNER JOIN user_roles ur ON ur.role_id = r.id WHERE ur.user_id = :id',
            ['id' => $userId]
        ), 'slug');
    }

    public static function assertCanEdit(int $targetId): array
    {
        $actor = Auth::user();
        $target = Database::fetch('SELECT * FROM users WHERE id = :id', ['id' => $targetId]);
        if (!$actor || !$target) {
            throw new RuntimeException('Account not found.');
        }
        $target['roles'] = self::loadRoles($targetId);
        if (self::isSuper($target) && !self::isSuper($actor)) {
            throw new RuntimeException('Super administrators can only be managed by another super administrator.');
        }
        return $target;
    }

    public static function syncRoles(int $targetId, array $roleIds): void
    {
        $actor = Auth::user();
        $target = self::assertCanEdit($targetId);
        $roles = Database::fetchAll('SELECT * FROM roles');
        $byId = [];
        foreach ($roles as $role) {
            $byId[(int) $role['id']] = $role;
        }
        $clean = [];
        foreach ($roleIds as $roleId) {
            $roleId = (int) $roleId;
            if (!isset($byId[$roleId])) {
                continue;
            }
            if ($byId[$roleId]['slug'] === 'super_admin' && !self::isSuper($actor)) {
                throw new RuntimeException('You cannot assign the super administrator role.');
            }
            $clean[] = $roleId;
        }
        if ($clean === []) {
            throw new RuntimeException('Choose at least one role.');
        }
        $hadSuper = in_array('super_admin', $target['roles'], true);
        $superRole = Database::fetch('SELECT id FROM roles WHERE slug = \'super_admin\'');
        $keepsSuper = $superRole && in_array((int) $superRole['id'], $clean, true);
        if ($hadSuper && !$keepsSuper) {
            $others = Database::fetch(
                'SELECT COUNT(*) AS total FROM user_roles ur INNER JOIN roles r ON r.id = ur.role_id WHERE r.slug = \'super_admin\' AND ur.user_id <> :id',
                ['id' => $targetId]
            );
            if ((int) ($others['total'] ?? 0) < 1) {
                throw new RuntimeException('The last super administrator cannot be removed.');
            }
        }
        Database::delete('user_roles', 'user_id = :id', ['id' => $targetId]);
        foreach ($clean as $roleId) {
            Database::insert('user_roles', [
                'user_id' => $targetId,
                'role_id' => $roleId,
                'assigned_by' => Auth::id(),
            ]);
        }
        AuditService::log('user.roles', 'user', $targetId, ['roles' => $clean]);
    }

    public static function setStatus(int $targetId, string $status): void
    {
        if (!in_array($status, ['active', 'suspended'], true)) {
            throw new RuntimeException('Unknown account status.');
        }
        if ($targetId === Auth::id()) {
            throw new RuntimeException('You cannot change your own account status.');
        }
        $target = self::assertCanEdit($targetId);
        if ($status === 'suspended' && in_array('super_admin', $target['roles'], true)) {
            $others = Database::fetch(
                'SELECT COUNT(*) AS total FROM users u
                 INNER JOIN user_roles ur ON ur.user_id = u.id
                 INNER JOIN roles r ON r.id = ur.role_id
                 WHERE r.slug = \'super_admin\' AND u.status = \'active\' AND u.id <> :id',
                ['id' => $targetId]
            );
            if ((int) ($others['total'] ?? 0) < 1) {
                throw new RuntimeException('The last active super administrator cannot be suspended.');
            }
        }
        Database::update('users', ['status' => $status], 'id = :id', ['id' => $targetId]);
        if ($status === 'suspended') {
            Database::delete('remember_tokens', 'user_id = :id', ['id' => $targetId]);
        }
        AuditService::log('user.' . $status, 'user', $targetId);
    }
}
