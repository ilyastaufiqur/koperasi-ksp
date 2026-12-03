<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSavingsTransactionsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'transaction_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'savings_account_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'transaction_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
            ],
            'balance_before' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'balance_after' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'transaction_date' => [
                'type' => 'DATETIME',
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'draft',
            ],
            'idempotency_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'reversal_of_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],
            'journal_entry_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_by' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'posted_by' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],
            'posted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'voided_by' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],
            'voided_at' => [
                'type' => 'DATETIME',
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
            'transaction_no',
            false,
            true,
            'uq_savings_transactions_no'
        );
        $this->forge->addKey(
            'idempotency_key',
            false,
            true,
            'uq_savings_transactions_idempotency'
        );
        $this->forge->addKey(
            'reversal_of_id',
            false,
            true,
            'uq_savings_transactions_reversal'
        );
        $this->forge->addKey('savings_account_id');
        $this->forge->addKey('transaction_date');
        $this->forge->addKey('status');
        $this->forge->addKey(['savings_account_id', 'status']);

        $this->forge->addForeignKey(
            'savings_account_id',
            'savings_accounts',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_savings_transactions_account'
        );

        $this->forge->addForeignKey(
            'reversal_of_id',
            'savings_transactions',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_savings_transactions_reversal'
        );

        $this->forge->addForeignKey(
            'created_by',
            'users',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_savings_transactions_creator'
        );

        $this->forge->addForeignKey(
            'posted_by',
            'users',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_savings_transactions_poster'
        );

        $this->forge->addForeignKey(
            'voided_by',
            'users',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_savings_transactions_voider'
        );

        $this->forge->createTable('savings_transactions', true, [
            'ENGINE' => 'InnoDB',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('savings_transactions', true);
    }
}
