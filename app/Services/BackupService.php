<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use RuntimeException;

final class BackupService
{
    public static function download(): never
    {
        $database = (string) config('database.database');
        if (!preg_match('/^[A-Za-z0-9_]+$/', $database)) {
            throw new RuntimeException('The database name cannot be exported.');
        }

        $dir = storage_path('backups');
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Could not create the backup folder.');
        }

        $filename = 'foodie-lovers-' . date('Ymd-His') . '.sql';
        $path = $dir . DIRECTORY_SEPARATOR . $filename;
        $handle = fopen($path, 'wb');
        if ($handle === false) {
            throw new RuntimeException('Could not write the backup file.');
        }

        $pdo = Database::pdo();
        $write = static function (string $sql) use ($handle): void {
            fwrite($handle, $sql);
        };

        $write("-- Foodie Lovers backup\n");
        $write('-- Database: ' . $database . "\n");
        $write('-- Created: ' . date('c') . "\n\n");
        $write("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        $tables = Database::fetchAll('SHOW TABLES');
        foreach ($tables as $row) {
            $table = (string) array_values($row)[0];
            if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
                continue;
            }
            $create = Database::fetch('SHOW CREATE TABLE `' . $table . '`');
            $statement = (string) ($create['Create Table'] ?? '');
            if ($statement === '') {
                continue;
            }
            $write('DROP TABLE IF EXISTS `' . $table . "`;\n");
            $write($statement . ";\n\n");

            $stmt = $pdo->query('SELECT * FROM `' . $table . '`');
            if ($stmt === false) {
                continue;
            }
            while ($record = $stmt->fetch()) {
                $values = [];
                foreach ($record as $value) {
                    $values[] = $value === null ? 'NULL' : $pdo->quote((string) $value);
                }
                $write('INSERT INTO `' . $table . '` VALUES (' . implode(', ', $values) . ");\n");
            }
            $write("\n");
        }

        $write("SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);

        AuditService::log('database.backup', 'database', $database, ['file' => $filename]);

        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }
}
