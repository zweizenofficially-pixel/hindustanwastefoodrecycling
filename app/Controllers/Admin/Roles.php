<?php

namespace App\Controllers\Admin;

use App\Libraries\Access;
use App\Models\PermissionModel;
use App\Models\RoleModel;

/** Role permission matrix. The Super Admin role always keeps every permission. */
class Roles extends AdminController
{
    public function index()
    {
        $matrix = [];
        foreach (db_connect()->table('role_permissions')->get()->getResultArray() as $r) {
            $matrix[$r['role_id']][$r['permission_id']] = true;
        }

        return $this->render('roles/index', [
            'roles'       => (new RoleModel())->orderBy('id')->findAll(),
            'permissions' => (new PermissionModel())->orderBy('group')->orderBy('id')->findAll(),
            'matrix'      => $matrix,
        ], 'Roles and permissions');
    }

    public function update(int $id)
    {
        $role = (new RoleModel())->find($id) ?? throw $this->notFound();
        if ($role['slug'] === 'super-admin') {
            return redirect()->back()->with('error', 'The Super Admin role always has every permission.');
        }
        $valid = array_column((new PermissionModel())->findAll(), 'id');
        $ids   = array_values(array_intersect(array_map('intval', (array) $this->request->getPost('permissions')), array_map('intval', $valid)));

        $db = db_connect();
        $db->transStart();
        $db->table('role_permissions')->where('role_id', $id)->delete();
        foreach ($ids as $pid) {
            $db->table('role_permissions')->insert(['role_id' => $id, 'permission_id' => $pid]);
        }
        $db->transComplete();
        Access::reset();
        self::log('role_update', 'Updated permissions of role ' . $role['name'] . ' (' . count($ids) . ')', 'role', $id);

        return redirect()->to(site_url('admin/roles'))->with('success', 'Permissions for ' . $role['name'] . ' saved.');
    }
}
