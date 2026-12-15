<?php

namespace App\Database\Migrations;

use App\Database\SchemaMigration;

class CreateContentTables extends SchemaMigration
{
    public function up()
    {
        $f = $this->forge;

        $f->addField($this->id() + [
            'file_name'     => $this->str(190),
            'original_name' => $this->str(255),
            'path'          => $this->str(255),
            'webp_path'     => $this->str(255, true),
            'mime_type'     => $this->str(100),
            'extension'     => $this->str(10),
            'size_bytes'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'width'         => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'null' => true],
            'height'        => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'null' => true],
            'alt_text'      => $this->str(255, true),
            'uploaded_by'   => $this->fk(),
        ] + $this->ts(true));
        $f->addKey('id', true);
        $f->addUniqueKey('file_name');
        $f->addForeignKey('uploaded_by', 'admins', 'id', 'CASCADE', 'SET NULL');
        $f->createTable('media_library', true);

        $f->addField($this->id() + [
            'slug'             => $this->str(120),
            'title'            => $this->str(190),
            'h1'               => $this->str(190, true),
            'content'          => ['type' => 'MEDIUMTEXT', 'null' => true],
            'sections_json'    => ['type' => 'LONGTEXT', 'null' => true],
            'meta_title'       => $this->str(190, true),
            'meta_description' => $this->str(320, true),
            'og_image_id'      => $this->fk(),
            'status'           => $this->str(20, false, 'draft'), // draft|published
            'sort_order'       => ['type' => 'SMALLINT', 'constraint' => 5, 'default' => 0],
            'updated_by'       => $this->fk(),
        ] + $this->ts(true));
        $f->addKey('id', true);
        $f->addUniqueKey('slug');
        $f->addKey('status');
        $f->addForeignKey('og_image_id', 'media_library', 'id', 'CASCADE', 'SET NULL');
        $f->addForeignKey('updated_by', 'admins', 'id', 'CASCADE', 'SET NULL');
        $f->createTable('website_pages', true);

        $f->addField($this->id() + [
            'name'             => $this->str(120),
            'slug'             => $this->str(120),
            'description'      => ['type' => 'TEXT', 'null' => true],
            'meta_title'       => $this->str(190, true),
            'meta_description' => $this->str(320, true),
            'sort_order'       => ['type' => 'SMALLINT', 'constraint' => 5, 'default' => 0],
        ] + $this->ts());
        $f->addKey('id', true);
        $f->addUniqueKey('slug');
        $f->createTable('blog_categories', true);

        $f->addField($this->id() + [
            'category_id'       => $this->fk(),
            'author_id'         => $this->fk(),
            'title'             => $this->str(190),
            'slug'              => $this->str(190),
            'excerpt'           => $this->str(500, true),
            'content'           => ['type' => 'MEDIUMTEXT', 'null' => true],
            'featured_image_id' => $this->fk(),
            'meta_title'        => $this->str(190, true),
            'meta_description'  => $this->str(320, true),
            'status'            => $this->str(20, false, 'draft'), // draft|published|unpublished
            'published_at'      => ['type' => 'DATETIME', 'null' => true],
        ] + $this->ts(true));
        $f->addKey('id', true);
        $f->addUniqueKey('slug');
        $f->addKey(['status', 'published_at']);
        $f->addForeignKey('category_id', 'blog_categories', 'id', 'CASCADE', 'SET NULL');
        $f->addForeignKey('author_id', 'admins', 'id', 'CASCADE', 'SET NULL');
        $f->addForeignKey('featured_image_id', 'media_library', 'id', 'CASCADE', 'SET NULL');
        $f->createTable('blog_posts', true);
    }

    public function down()
    {
        foreach (['blog_posts', 'blog_categories', 'website_pages', 'media_library'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
