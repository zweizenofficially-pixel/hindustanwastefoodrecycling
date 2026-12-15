<?php

namespace App\Database\Migrations;

use App\Database\SchemaMigration;

class CreateAccessControl extends SchemaMigration
{
    public function up()
    {
        $f = $this->forge;

        $f->addField($this->id() + [
            'name'          => $this->str(120),
            'email'         => $this->str(190),
            'password_hash' => $this->str(255),
            'status'        => $this->str(20, false, 'active'), // active|disabled
            'last_login_at' => ['type' => 'DATETIME', 'null' => true],
            'last_login_ip' => $this->str(45, true),
            'failed_logins' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 0],
            'locked_until'  => ['type' => 'DATETIME', 'null' => true],
            'password_changed_at' => ['type' => 'DATETIME', 'null' => true],
        ] + $this->ts(true));
        $f->addKey('id', true);
        $f->addUniqueKey('email');
        $f->addKey('status');
        $f->createTable('admins', true);

        $f->addField($this->id() + [
            'name'        => $this->str(60),
            'slug'        => $this->str(60),
            'description' => $this->str(255, true),
        ] + $this->ts());
        $f->addKey('id', true);
        $f->addUniqueKey('name');
        $f->addUniqueKey('slug');
        $f->createTable('roles', true);

        $f->addField($this->id() + [
            'slug'        => $this->str(80),
            'group'       => $this->str(40, false, 'general'),
            'description' => $this->str(255, true),
        ] + $this->ts());
        $f->addKey('id', true);
        $f->addUniqueKey('slug');
        $f->createTable('permissions', true);

        $f->addField([
            'role_id'       => $this->fk(false),
            'permission_id' => $this->fk(false),
        ]);
        $f->addPrimaryKey(['role_id', 'permission_id']);
        $f->addForeignKey('role_id', 'roles', 'id', 'CASCADE', 'CASCADE');
        $f->addForeignKey('permission_id', 'permissions', 'id', 'CASCADE', 'CASCADE');
        $f->createTable('role_permissions', true);

        $f->addField($this->id() + [
            'admin_id' => $this->fk(false),
            'role_id'  => $this->fk(false),
        ] + $this->ts());
        $f->addKey('id', true);
        $f->addUniqueKey(['admin_id', 'role_id']);
        $f->addForeignKey('admin_id', 'admins', 'id', 'CASCADE', 'CASCADE');
        $f->addForeignKey('role_id', 'roles', 'id', 'CASCADE', 'CASCADE');
        $f->createTable('admin_role_assignments', true);
    }

    public function down()
    {
        foreach (['admin_role_assignments', 'role_permissions', 'permissions', 'roles', 'admins'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
