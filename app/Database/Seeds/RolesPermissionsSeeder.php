<?php

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

class RolesPermissionsSeeder extends Seeder
{
    public const PERMISSIONS = [
        'dashboard.view'   => ['dashboard', 'View the dashboard'],
        'leads.view'       => ['leads', 'View enquiries'],
        'leads.update'     => ['leads', 'Change status, assign, add notes and follow-ups'],
        'leads.delete'     => ['leads', 'Delete enquiries'],
        'leads.export'     => ['leads', 'Export enquiries to CSV'],
        'chat.manage'      => ['leads', 'Answer website live chats'],
        'cms.edit'         => ['content', 'Edit website pages and SEO'],
        'media.manage'     => ['content', 'Upload and manage images'],
        'blog.edit'        => ['content', 'Create and edit blog posts'],
        'blog.publish'     => ['content', 'Publish and unpublish blog posts'],
        'settings.manage'  => ['system', 'Manage website settings'],
        'users.manage'     => ['system', 'Manage admin users and roles'],
        'activity.view'    => ['system', 'View activity logs'],
        'security.manage'  => ['system', 'Security Center: attack log, IP blocks, email log'],
    ];

    public const ROLES = [
        'super-admin' => ['Super Admin', 'Full access', '*'],
        'manager'     => ['Manager', 'Leads, content and blog', ['dashboard.view', 'leads.view', 'leads.update', 'leads.export', 'chat.manage', 'cms.edit', 'media.manage', 'blog.edit', 'blog.publish', 'activity.view']],
        'sales'       => ['Sales', 'Work assigned leads', ['dashboard.view', 'leads.view', 'leads.update', 'chat.manage']],
        'editor'      => ['Editor', 'Pages and blog', ['dashboard.view', 'cms.edit', 'media.manage', 'blog.edit', 'blog.publish']],
    ];

    public function run()
    {
        $now   = date('Y-m-d H:i:s');
        $perms = $this->db->table('permissions');
        foreach (self::PERMISSIONS as $slug => [$group, $desc]) {
            if ($perms->where('slug', $slug)->countAllResults() === 0) {
                $perms->insert(['slug' => $slug, 'group' => $group, 'description' => $desc, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        $permIds = array_column($this->db->table('permissions')->get()->getResultArray(), 'id', 'slug');

        foreach (self::ROLES as $slug => [$name, $desc, $grant]) {
            $roles = $this->db->table('roles');
            $role  = $roles->where('slug', $slug)->get()->getRowArray();
            if (! $role) {
                $this->db->table('roles')->insert(['name' => $name, 'slug' => $slug, 'description' => $desc, 'created_at' => $now, 'updated_at' => $now]);
                $roleId = $this->db->insertID();
            } else {
                $roleId = $role['id'];
            }
            $grant = $grant === '*' ? array_keys($permIds) : $grant;
            foreach ($grant as $p) {
                $row = ['role_id' => $roleId, 'permission_id' => $permIds[$p]];
                if ($this->db->table('role_permissions')->where($row)->countAllResults() === 0) {
                    $this->db->table('role_permissions')->insert($row);
                }
            }
        }
        CLI::write('Roles: ' . count(self::ROLES) . ', permissions: ' . count(self::PERMISSIONS));
    }
}
