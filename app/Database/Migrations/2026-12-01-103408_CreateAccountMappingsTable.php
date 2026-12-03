<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAccountMappingsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'mapping_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
            ],
            'account_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'description' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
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

        $this->forge->addKey(
            'mapping_key',
            false,
            true,
            'uq_account_mappings_key'
        );

        $this->forge->addKey('account_id');

        $this->forge->addForeignKey(
            'account_id',
            'accounts',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_account_mappings_account'
        );

        $this->forge->createTable('account_mappings', true);
        $this->forge->processIndexes('account_mappings');
    }

    public function down(): void
    {
        $this->forge->dropTable('account_mappings', true);
    }
}
