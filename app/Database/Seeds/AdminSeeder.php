<?php

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

/**
 * Creates the first Super Admin from .env (admin.email / admin.password), only when no admin exists.
 * Without admin.password a temporary one is generated and printed once; change it after first login.
 */
class AdminSeeder extends Seeder
{
    public function run()
    {
        if ($this->db->table('admins')->countAllResults() > 0) {
            CLI::write("Admin: already exists");

            return;
        }
        $email = (string) env('admin.email', '');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            CLI::write("Admin: skipped (set admin.email in .env, then run: php spark db:seed AdminSeeder)");

            return;
        }
        $password  = (string) env('admin.password', '');
        $generated = $password === '';
        if ($generated) {
            $password = bin2hex(random_bytes(8));
        }
        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        $this->db->table('admins')->insert([
            'name' => 'Administrator', 'email' => $email, 'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $adminId = $this->db->insertID();
        $role    = $this->db->table('roles')->where('slug', 'super-admin')->get()->getRowArray();
        $this->db->table('admin_role_assignments')->insert(['admin_id' => $adminId, 'role_id' => $role['id'], 'created_at' => $now, 'updated_at' => $now]);
        $this->db->transComplete();
        CLI::write("Admin created: {$email}" . ($generated ? " / temporary password: {$password}" : ' (password from .env)'));
    }
}
