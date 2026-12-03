<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSavingsAccountsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'account_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'member_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'savings_type_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'balance' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'opened_at' => [
                'type' => 'DATE',
            ],
            'closed_at' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'active',
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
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
            'account_no',
            false,
            true,
            'uq_savings_accounts_account_no'
        );
        $this->forge->addKey(
            ['member_id', 'savings_type_id'],
            false,
            true,
            'uq_savings_accounts_member_type'
        );
        $this->forge->addKey('status');

        $this->forge->addForeignKey(
            'member_id',
            'members',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_savings_accounts_member'
        );

        $this->forge->addForeignKey(
            'savings_type_id',
            'savings_types',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_savings_accounts_type'
        );

        $this->forge->createTable('savings_accounts', true, [
            'ENGINE' => 'InnoDB',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('savings_accounts', true);
    }
}
