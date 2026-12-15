<?php

namespace App\Database\Migrations;

use App\Database\SchemaMigration;

class CreateLeadTables extends SchemaMigration
{
    /** Columns shared by the three enquiry tables. */
    private function leadCommon(): array
    {
        return [
            'reference_no'    => $this->str(24),
            'status'          => $this->str(20, false, 'new'), // new|contacted|qualified|converted|lost|spam
            'assigned_to'     => $this->fk(),
            'source_page'     => $this->str(190, true),
            'utm_source'      => $this->str(100, true),
            'utm_medium'      => $this->str(100, true),
            'utm_campaign'    => $this->str(100, true),
            'submission_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'ip_address'      => $this->str(45, true),
            'user_agent'      => $this->str(255, true),
            'email_status'    => $this->str(20, false, 'pending'), // pending|sent|failed
            'email_error'     => $this->str(500, true),
        ];
    }

    private function createLeadTable(string $table, array $fields): void
    {
        $f = $this->forge;
        $f->addField($this->id() + $fields + $this->leadCommon() + $this->ts(true));
        $f->addKey('id', true);
        $f->addUniqueKey('reference_no');
        $f->addKey('status');
        $f->addKey('assigned_to');
        $f->addKey('submission_hash');
        $f->addKey('mobile');
        $f->addKey('created_at');
        $f->addForeignKey('assigned_to', 'admins', 'id', 'CASCADE', 'SET NULL');
        $f->createTable($table, true);
    }

    public function up()
    {
        $this->createLeadTable('collection_enquiries', [
            'name'                 => $this->str(120),
            'mobile'               => $this->str(15),
            'whatsapp'             => $this->str(15, true),
            'email'                => $this->str(190, true),
            'organization'         => $this->str(190, true),
            'establishment_type'   => $this->str(60),
            'address'              => ['type' => 'TEXT'],
            'daily_quantity'       => $this->str(40),
            'waste_type'           => $this->str(80),
            'collection_frequency' => $this->str(40),
            'message'              => ['type' => 'TEXT', 'null' => true],
        ]);

        $this->createLeadTable('industrial_enquiries', [
            'company_name'   => $this->str(190),
            'contact_person' => $this->str(120),
            'mobile'         => $this->str(15),
            'email'          => $this->str(190),
            'industry'       => $this->str(80),
            'location'       => $this->str(190),
            'daily_quantity' => $this->str(40),
            'waste_type'     => $this->str(80),
            'requirements'   => ['type' => 'TEXT', 'null' => true],
        ]);

        $this->createLeadTable('contact_enquiries', [
            'name'    => $this->str(120),
            'mobile'  => $this->str(15),
            'email'   => $this->str(190, true),
            'subject' => $this->str(190, true),
            'message' => ['type' => 'TEXT'],
        ]);

        // enquiry_type + enquiry_id point at one of the three tables above (checked in code, not by FK).
        $f = $this->forge;
        $f->addField($this->id() + [
            'enquiry_type' => $this->str(20), // collection|industrial|contact
            'enquiry_id'   => $this->fk(false),
            'admin_id'     => $this->fk(),
            'note'         => ['type' => 'TEXT'],
        ] + $this->ts());
        $f->addKey('id', true);
        $f->addKey(['enquiry_type', 'enquiry_id']);
        $f->addForeignKey('admin_id', 'admins', 'id', 'CASCADE', 'SET NULL');
        $f->createTable('enquiry_notes', true);

        $f->addField($this->id() + [
            'enquiry_type' => $this->str(20),
            'enquiry_id'   => $this->fk(false),
            'admin_id'     => $this->fk(),
            'due_at'       => ['type' => 'DATETIME'],
            'note'         => $this->str(500, true),
            'status'       => $this->str(20, false, 'pending'), // pending|done|cancelled
            'completed_at' => ['type' => 'DATETIME', 'null' => true],
        ] + $this->ts());
        $f->addKey('id', true);
        $f->addKey(['enquiry_type', 'enquiry_id']);
        $f->addKey(['status', 'due_at']);
        $f->addForeignKey('admin_id', 'admins', 'id', 'CASCADE', 'SET NULL');
        $f->createTable('enquiry_followups', true);
    }

    public function down()
    {
        foreach (['enquiry_followups', 'enquiry_notes', 'contact_enquiries', 'industrial_enquiries', 'collection_enquiries'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
