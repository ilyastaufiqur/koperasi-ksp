<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLoanInstallmentsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'loan_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'installment_number' => [
                'type'     => 'SMALLINT',
                'unsigned' => true,
            ],
            'due_date' => [
                'type' => 'DATE',
            ],
            'principal_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'interest_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'total_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'paid_principal' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'paid_interest' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'remaining_principal' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'unpaid',
            ],
            'paid_at' => [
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
            ['loan_id', 'installment_number'],
            false,
            true,
            'uq_loan_installments_number'
        );
        $this->forge->addKey('due_date');
        $this->forge->addKey('status');

        $this->forge->addForeignKey(
            'loan_id',
            'loans',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loan_installments_loan'
        );

        $this->forge->createTable('loan_installments', true, [
            'ENGINE' => 'InnoDB',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('loan_installments', true);
    }
}
