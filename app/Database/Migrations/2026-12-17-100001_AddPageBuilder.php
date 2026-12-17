<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Page builder: per-page design overrides, and the launch content moved into sections_json. */
class AddPageBuilder extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('design_json', 'website_pages')) {
            $this->forge->addColumn('website_pages', ['design_json' => ['type' => 'TEXT', 'null' => true, 'after' => 'sections_json']]);
        }
        // Fill sections for existing pages (skips any page that already has sections).
        \Config\Database::seeder()->call(\App\Database\Seeds\PageSectionsSeeder::class);
    }

    public function down()
    {
        $this->forge->dropColumn('website_pages', 'design_json');
    }
}
