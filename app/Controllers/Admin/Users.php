<?php

namespace App\Controllers\Admin;

use App\Libraries\Access;
use App\Models\AdminModel;
use App\Models\RoleModel;

/**
 * Admin users: add, edit, roles, disable, reset password, delete (soft).
 * Guards: you cannot disable, delete or demote yourself, and at least one active Super Admin always remains.
 */
class Users extends AdminController
{
    public const MIN_PASSWORD = 10;

    public function index()
    {
        $users = (new AdminModel())->orderBy('name')->findAll();
        $roles = $this->roleNamesByAdmin();

        return $this->render('users/index', ['users' => $users, 'roles' => $roles], 'Users');
    }

    public function create()
    {
        return $this->render('users/form', ['user' => ['id' => null, 'name' => '', 'email' => '', 'status' => 'active'], 'userRoles' => [], 'roles' => $this->roles()], 'Add user');
    }

    public function edit(int $id)
    {
        $user = (new AdminModel())->find($id) ?? throw $this->notFound();

        return $this->render('users/form', ['user' => $user, 'userRoles' => $this->roleIds($id), 'roles' => $this->roles()], 'Edit user: ' . $user['name']);
    }

    public function store()
    {
        return $this->save(null);
    }

    public function update(int $id)
    {
        (new AdminModel())->find($id) ?? throw $this->notFound();

        return $this->save($id);
    }

    public function delete(int $id)
    {
        $user = (new AdminModel())->find($id) ?? throw $this->notFound();
        if ($id === $this->adminId()) {
            return redirect()->back()->with('error', 'You cannot delete your own account.');
        }
        if ($this->isSuperAdmin($id) && $this->activeSuperAdmins($id) === 0) {
            return redirect()->back()->with('error', 'At least one active Super Admin must remain.');
        }
        (new AdminModel())->delete($id);
        db_connect()->table('admin_role_assignments')->where('admin_id', $id)->delete();
        self::log('user_delete', 'Deleted user ' . $user['email'], 'admin', $id);

        return redirect()->to(site_url('admin/users'))->with('success', 'User deleted.');
    }

    private function save(?int $id)
    {
        $model    = new AdminModel();
        $password = (string) $this->request->getPost('password');
        $roleIds  = array_values(array_intersect(array_map('intval', (array) $this->request->getPost('roles')), array_keys($this->roles())));
        $data     = [
            'name'   => trim((string) $this->request->getPost('name')),
            'email'  => mb_strtolower(trim((string) $this->request->getPost('email'))),
            'status' => $this->request->getPost('status') === 'disabled' ? 'disabled' : 'active',
        ];

        $errors = [];
        if (($id === null || $password !== '') && mb_strlen($password) < self::MIN_PASSWORD) {
            $errors[] = 'The password must be at least ' . self::MIN_PASSWORD . ' characters.';
        }
        if ($password !== '' && $password !== (string) $this->request->getPost('password_confirm')) {
            $errors[] = 'The two passwords do not match.';
        }
        if (! $roleIds) {
            $errors[] = 'Choose at least one role.';
        }
        $superId = (int) (new RoleModel())->where('slug', 'super-admin')->first()['id'];
        if ($id !== null && $id === $this->adminId()) {
            if ($data['status'] !== 'active') {
                $errors[] = 'You cannot disable your own account.';
            }
            if ($this->isSuperAdmin($id) && ! in_array($superId, $roleIds, true)) {
                $errors[] = 'You cannot remove the Super Admin role from yourself.';
            }
        }
        if ($id !== null && $this->isSuperAdmin($id) && ($data['status'] !== 'active' || ! in_array($superId, $roleIds, true)) && $this->activeSuperAdmins($id) === 0) {
            $errors[] = 'At least one active Super Admin must remain.';
        }
        if ($errors) {
            return $this->invalid($errors);
        }

        if ($password !== '') {
            $data['password_hash']       = password_hash($password, PASSWORD_DEFAULT);
            $data['password_changed_at'] = date('Y-m-d H:i:s');
        }

        $db = db_connect();
        $db->transStart();
        $ok = $id === null ? $model->insert($data) : $model->update($id, $data + ['id' => $id]);
        if ($ok) {
            $id ??= (int) $model->getInsertID();
            $db->table('admin_role_assignments')->where('admin_id', $id)->delete();
            $now = date('Y-m-d H:i:s');
            foreach ($roleIds as $roleId) {
                $db->table('admin_role_assignments')->insert(['admin_id' => $id, 'role_id' => $roleId, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        $db->transComplete();
        if (! $ok || ! $db->transStatus()) {
            return $this->invalid($model->errors() ?: ['The user could not be saved.']);
        }
        Access::reset();
        self::log('user_save', 'Saved user ' . $data['email'] . ($password !== '' ? ' (password set)' : ''), 'admin', $id);

        return redirect()->to(site_url('admin/users'))->with('success', 'User ' . $data['name'] . ' saved.');
    }

    private function roles(): array
    {
        return array_column((new RoleModel())->orderBy('id')->findAll(), 'name', 'id');
    }

    private function roleIds(int $adminId): array
    {
        return array_map('intval', array_column(db_connect()->table('admin_role_assignments')->where('admin_id', $adminId)->get()->getResultArray(), 'role_id'));
    }

    private function roleNamesByAdmin(): array
    {
        $out = [];
        foreach (db_connect()->table('admin_role_assignments a')->select('a.admin_id, r.name')->join('roles r', 'r.id = a.role_id')->get()->getResultArray() as $r) {
            $out[$r['admin_id']][] = $r['name'];
        }

        return $out;
    }

    private function isSuperAdmin(int $adminId): bool
    {
        return db_connect()->table('admin_role_assignments a')->join('roles r', 'r.id = a.role_id')
            ->where(['a.admin_id' => $adminId, 'r.slug' => 'super-admin'])->countAllResults() > 0;
    }

    /** Active, not deleted Super Admins other than $exceptId. */
    private function activeSuperAdmins(int $exceptId): int
    {
        return db_connect()->table('admins ad')->join('admin_role_assignments a', 'a.admin_id = ad.id')->join('roles r', 'r.id = a.role_id')
            ->where(['r.slug' => 'super-admin', 'ad.status' => 'active', 'ad.deleted_at' => null])->where('ad.id !=', $exceptId)->countAllResults();
    }
}
