<?php

namespace App\Database;

use CodeIgniter\Database\Migration;

/**
 * Shared column helpers for the HWFR migrations (same convention as kivotec:
 * INT UNSIGNED ids, nullable DATETIME timestamps, VARCHAR status values
 * validated in the models instead of ENUMs, for MySQL/MariaDB portability).
 */
abstract class SchemaMigration extends Migration
{
    protected function id(): array
    {
        return ['id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true]];
    }

    protected function ts(bool $softDelete = false): array
    {
        $cols = [
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ];
        if ($softDelete) {
            $cols['deleted_at'] = ['type' => 'DATETIME', 'null' => true];
        }

        return $cols;
    }

    protected function fk(bool $null = true): array
    {
        return ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => $null];
    }

    protected function str(int $len, bool $null = false, ?string $default = null): array
    {
        $col = ['type' => 'VARCHAR', 'constraint' => $len, 'null' => $null];
        if ($default !== null) {
            $col['default'] = $default;
        }

        return $col;
    }
}
