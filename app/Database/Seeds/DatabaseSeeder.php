<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/** php spark db:seed DatabaseSeeder — safe to re-run (existing rows are kept). */
class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call('RolesPermissionsSeeder');
        $this->call('SettingsSeeder');
        $this->call('PagesSeeder');
        $this->call('PageSectionsSeeder');
        $this->call('BlogSeeder');
        $this->call('AdminSeeder');
        cache()->clean();
    }
}
