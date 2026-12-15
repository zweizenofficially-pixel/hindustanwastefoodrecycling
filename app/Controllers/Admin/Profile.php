<?php

namespace App\Controllers\Admin;

use App\Filters\AdminAuth;
use App\Models\AdminModel;

/** The signed-in admin's own name and password. */
class Profile extends AdminController
{
    public function index()
    {
        return $this->render('profile/index', ['user' => (new AdminModel())->find($this->adminId())], 'My profile');
    }

    public function update()
    {
        $model   = new AdminModel();
        $user    = $model->find($this->adminId());
        $name    = trim((string) $this->request->getPost('name'));
        $current = (string) $this->request->getPost('current_password');
        $new     = (string) $this->request->getPost('new_password');

        if (! password_verify($current, $user['password_hash'])) {
            return $this->invalid(['Your current password is not correct.']);
        }
        $data = ['name' => $name];
        if ($new !== '') {
            if (mb_strlen($new) < Users::MIN_PASSWORD) {
                return $this->invalid(['The new password must be at least ' . Users::MIN_PASSWORD . ' characters.']);
            }
            if ($new !== (string) $this->request->getPost('new_password_confirm')) {
                return $this->invalid(['The two new passwords do not match.']);
            }
            $data['password_hash']       = password_hash($new, PASSWORD_DEFAULT);
            $data['password_changed_at'] = date('Y-m-d H:i:s');
        }
        if (! $model->update($user['id'], $data + ['id' => $user['id'], 'email' => $user['email']])) {
            return $this->invalid($model->errors());
        }
        if (isset($data['password_hash'])) {
            // Keep this session; other sessions of this account are signed out by AdminAuth.
            session()->set(AdminAuth::PW_KEY, AdminAuth::fingerprint($data['password_hash'], (int) $user['id']));
        }
        session()->set('admin_name', $name);
        self::log('profile_update', isset($data['password_hash']) ? 'Changed own password' : 'Updated own profile', 'admin', (int) $user['id']);

        return redirect()->to(site_url('admin/profile'))->with('success', 'Profile saved.');
    }
}
