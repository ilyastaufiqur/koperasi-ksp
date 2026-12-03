<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLoanPaymentsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'payment_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'loan_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'member_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'payment_date' => [
                'type' => 'DATETIME',
            ],
            'total_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
            ],
            'allocated_fine' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'allocated_interest' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'allocated_principal' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'payment_method' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'reference_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'idempotency_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'draft',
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
            'reversal_of_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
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
            'payment_no',
            false,
            true,
            'uq_loan_payments_no'
        );
        $this->forge->addKey(
            'idempotency_key',
            false,
            true,
            'uq_loan_payments_idempotency'
        );
        $this->forge->addKey(
            'reversal_of_id',
            false,
            true,
            'uq_loan_payments_reversal'
        );
        $this->forge->addKey('loan_id');
        $this->forge->addKey('member_id');
        $this->forge->addKey('payment_date');
        $this->forge->addKey('status');

        $this->forge->addForeignKey(
            'loan_id',
            'loans',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loan_payments_loan'
        );

        $this->forge->addForeignKey(
            'member_id',
            'members',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loan_payments_member'
        );

        $this->forge->addForeignKey(
            'created_by',
            'users',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loan_payments_creator'
        );

        $this->forge->addForeignKey(
            'posted_by',
            'users',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loan_payments_poster'
        );

        $this->forge->addForeignKey(
            'reversal_of_id',
            'loan_payments',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loan_payments_reversal'
        );

        $this->forge->createTable('loan_payments', true, [
            'ENGINE' => 'InnoDB',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('loan_payments', true);
    }
}
