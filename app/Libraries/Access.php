<?php

namespace App\Libraries;

/** Permission lookup for admins: admin → role assignments → role permissions. Cached per request. */
class Access
{
    private static array $cache = [];

    /** @return list<string> permission slugs */
    public static function permissions(int $adminId): array
    {
        if ($adminId <= 0) {
            return [];
        }

        return self::$cache[$adminId] ??= array_column(
            db_connect()->table('admin_role_assignments ara')
                ->select('p.slug')->distinct()
                ->join('role_permissions rp', 'rp.role_id = ara.role_id')
                ->join('permissions p', 'p.id = rp.permission_id')
                ->where('ara.admin_id', $adminId)
                ->get()->getResultArray(),
            'slug'
        );
    }

    public static function can(string $permission, ?int $adminId = null): bool
    {
        return in_array($permission, self::permissions($adminId ?? (int) session('admin_id')), true);
    }

    /** Tests and role changes within one request. */
    public static function reset(): void
    {
        self::$cache = [];
    }
}
