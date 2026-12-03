<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLoanDisbursementsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'disbursement_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'loan_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
            ],
            'admin_fee' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'net_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
            ],
            'disbursed_at' => [
                'type' => 'DATETIME',
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'posted',
            ],
            'journal_entry_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],
            'created_by' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey(
            'disbursement_no',
            false,
            true,
            'uq_loan_disbursements_no'
        );
        $this->forge->addKey(
            'loan_id',
            false,
            true,
            'uq_loan_disbursements_loan'
        );
        $this->forge->addKey('disbursed_at');
        $this->forge->addKey('status');

        $this->forge->addForeignKey(
            'loan_id',
            'loans',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loan_disbursements_loan'
        );

        $this->forge->addForeignKey(
            'created_by',
            'users',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loan_disbursements_creator'
        );

        $this->forge->createTable('loan_disbursements', true, [
            'ENGINE' => 'InnoDB',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('loan_disbursements', true);
    }
}
