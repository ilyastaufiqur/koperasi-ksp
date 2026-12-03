<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAccountsTable extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('accounts')) {
            return;
        }
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'category_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'parent_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'is_postable' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('code', false, true, 'uq_accounts_code');
        $this->forge->addKey('category_id');
        $this->forge->addKey('parent_id');

        $this->forge->addForeignKey(
            'category_id',
            'account_categories',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_accounts_category'
        );

        $this->forge->addForeignKey(
            'parent_id',
            'accounts',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_accounts_parent'
        );

        $this->forge->createTable('accounts', true);
        $this->forge->processIndexes('accounts');
    }

    public function down(): void
    {
        $this->forge->dropTable('accounts', true);
    }
}
