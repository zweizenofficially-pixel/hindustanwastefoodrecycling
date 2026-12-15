<?php

namespace App\Database\Migrations;

use App\Database\SchemaMigration;

class CreateSystemTables extends SchemaMigration
{
    public function up()
    {
        $f = $this->forge;

        $f->addField($this->id() + [
            'group'     => $this->str(40, false, 'site'), // company|contact|social|smtp|analytics|site
            'key'       => $this->str(80),
            'value'     => ['type' => 'TEXT', 'null' => true],
            'is_secret' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ] + $this->ts());
        $f->addKey('id', true);
        $f->addUniqueKey('key');
        $f->addKey('group');
        $f->createTable('website_settings', true);

        $f->addField($this->id() + [
            'admin_id'     => $this->fk(),
            'action'       => $this->str(60),
            'subject_type' => $this->str(40, true),
            'subject_id'   => $this->fk(),
            'description'  => $this->str(255, true),
            'ip_address'   => $this->str(45, true),
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $f->addKey('id', true);
        $f->addKey(['admin_id', 'created_at']);
        $f->addKey(['subject_type', 'subject_id']);
        $f->addForeignKey('admin_id', 'admins', 'id', 'CASCADE', 'SET NULL');
        $f->createTable('activity_logs', true);

        // WhatsApp / phone / email click counts; no personal data.
        $f->addField($this->id() + [
            'type'       => $this->str(20), // whatsapp|phone|email
            'page'       => $this->str(190, true),
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $f->addKey('id', true);
        $f->addKey(['type', 'created_at']);
        $f->createTable('click_events', true);
    }

    public function down()
    {
        foreach (['click_events', 'activity_logs', 'website_settings'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
