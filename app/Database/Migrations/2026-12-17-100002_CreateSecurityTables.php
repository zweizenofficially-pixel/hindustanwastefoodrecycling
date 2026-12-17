<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Security Center (ported from the Kivotec admin):
 *   security_events   every detected attack or suspicious action
 *   blocked_ips       automatic and manual IP blocks (expires_at NULL = permanent)
 *   security_ip_rules admin allow / deny rules (single IP or IPv4 CIDR)
 *   email_log         every email the site tried to send (no message bodies)
 * plus two-factor sign-in and password-age columns on admins, the security.manage permission
 * (granted to Super Admin only) and default security settings.
 */
class CreateSecurityTables extends Migration
{
    public function up()
    {
        $f  = $this->forge;
        $id = ['id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true]];

        $f->addField($id + [
            'ip'              => ['type' => 'VARCHAR', 'constraint' => 64],
            'method'          => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'uri'             => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'query'           => ['type' => 'VARCHAR', 'constraint' => 1000, 'null' => true],
            'category'        => ['type' => 'VARCHAR', 'constraint' => 20],
            'rule'            => ['type' => 'VARCHAR', 'constraint' => 60],
            'severity'        => ['type' => 'VARCHAR', 'constraint' => 10],
            'score'           => ['type' => 'INT', 'constraint' => 5, 'default' => 0],
            'payload_excerpt' => ['type' => 'TEXT', 'null' => true],
            'location'        => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'user_agent'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'referer'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'action'          => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'logged'],
            'status_code'     => ['type' => 'SMALLINT', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $f->addKey('id', true);
        $f->addKey(['ip', 'created_at']);
        $f->addKey('created_at');
        $f->addKey(['category', 'created_at']);
        $f->addKey('severity');
        $f->createTable('security_events', true);

        $f->addField($id + [
            'ip'           => ['type' => 'VARCHAR', 'constraint' => 64],
            'reason'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'source'       => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'auto'],
            'hits'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'events_count' => ['type' => 'INT', 'constraint' => 7, 'default' => 0],
            'block_count'  => ['type' => 'INT', 'constraint' => 7, 'default' => 1],
            'expires_at'   => ['type' => 'DATETIME', 'null' => true],
            'created_by'   => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'system'],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $f->addKey('id', true);
        $f->addUniqueKey('ip');
        $f->addKey('expires_at');
        $f->createTable('blocked_ips', true);

        $f->addField($id + [
            'ip_or_cidr' => ['type' => 'VARCHAR', 'constraint' => 64],
            'type'       => ['type' => 'VARCHAR', 'constraint' => 5],
            'note'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $f->addKey('id', true);
        $f->addKey('type');
        $f->createTable('security_ip_rules', true);

        $f->addField($id + [
            'to_email'   => ['type' => 'VARCHAR', 'constraint' => 500],
            'subject'    => ['type' => 'VARCHAR', 'constraint' => 255],
            'status'     => ['type' => 'VARCHAR', 'constraint' => 10],   // sent | failed | skipped
            'error'      => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $f->addKey('id', true);
        $f->addKey('created_at');
        $f->createTable('email_log', true);

        $cols = [
            'totp_secret'         => ['type' => 'TEXT', 'null' => true],
            'totp_enabled'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'recovery_codes'      => ['type' => 'TEXT', 'null' => true],
            'totp_last_step'      => ['type' => 'BIGINT', 'null' => true],
            'password_changed_at' => ['type' => 'DATETIME', 'null' => true],
        ];
        $this->db->resetDataCache(); // field names may be cached from before a test-suite refresh
        foreach ($cols as $name => $def) {
            if (! $this->db->fieldExists($name, 'admins')) {
                $f->addColumn('admins', [$name => $def]);
            }
        }

        // New permission, granted to Super Admin only (other roles can be given it under Admin > Roles).
        $now = date('Y-m-d H:i:s');
        if ($this->db->table('permissions')->where('slug', 'security.manage')->countAllResults() === 0) {
            $this->db->table('permissions')->insert(['slug' => 'security.manage', 'group' => 'system', 'description' => 'Security Center: attack log, IP blocks, email log', 'created_at' => $now, 'updated_at' => $now]);
            $pid  = $this->db->insertID();
            $role = $this->db->table('roles')->where('slug', 'super-admin')->get()->getRowArray();
            if ($role) {
                $this->db->table('role_permissions')->insert(['role_id' => $role['id'], 'permission_id' => $pid]);
            }
        }

        // Default security settings (only adds missing keys).
        \Config\Database::seeder()->call(\App\Database\Seeds\SettingsSeeder::class);
        service('settings')->flush();
    }

    public function down()
    {
        $this->db->resetDataCache();
        foreach (['totp_secret', 'totp_enabled', 'recovery_codes', 'totp_last_step', 'password_changed_at'] as $col) {
            if ($this->db->fieldExists($col, 'admins')) {
                $this->forge->dropColumn('admins', $col);
            }
        }
        foreach (['email_log', 'security_ip_rules', 'blocked_ips', 'security_events'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
