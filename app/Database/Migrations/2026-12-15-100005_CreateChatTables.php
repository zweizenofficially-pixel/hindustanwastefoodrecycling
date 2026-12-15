<?php

namespace App\Database\Migrations;

use App\Database\SchemaMigration;

/** Website live chat: one conversation per visitor, messages from the visitor or a team member. */
class CreateChatTables extends SchemaMigration
{
    public function up()
    {
        $f = $this->forge;
        $f->addField($this->id() + [
            'token_hash'      => ['type' => 'CHAR', 'constraint' => 64], // sha256 of the visitor's secret token
            'visitor_name'    => $this->str(120),
            'visitor_mobile'  => $this->str(15),
            'status'          => $this->str(20, false, 'open'), // open|closed
            'assigned_to'     => $this->fk(),
            'unread_admin'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'unread_visitor'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'last_message_at' => ['type' => 'DATETIME', 'null' => true],
            'lead_type'       => $this->str(20, true),
            'lead_id'         => $this->fk(),
            'source_page'     => $this->str(190, true),
            'ip_address'      => $this->str(45, true),
            'user_agent'      => $this->str(255, true),
        ] + $this->ts());
        $f->addKey('id', true);
        $f->addUniqueKey('token_hash');
        $f->addKey(['status', 'last_message_at']);
        $f->addKey('assigned_to');
        $f->addForeignKey('assigned_to', 'admins', 'id', 'CASCADE', 'SET NULL');
        $f->createTable('chat_conversations', true);

        $f->addField($this->id() + [
            'conversation_id' => $this->fk(false),
            'sender'          => $this->str(10), // visitor|admin
            'admin_id'        => $this->fk(),
            'body'            => ['type' => 'TEXT'],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $f->addKey('id', true);
        $f->addKey(['conversation_id', 'id']);
        $f->addForeignKey('conversation_id', 'chat_conversations', 'id', 'CASCADE', 'CASCADE');
        $f->addForeignKey('admin_id', 'admins', 'id', 'CASCADE', 'SET NULL');
        $f->createTable('chat_messages', true);
    }

    public function down()
    {
        $this->forge->dropTable('chat_messages', true);
        $this->forge->dropTable('chat_conversations', true);
    }
}
