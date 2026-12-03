<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLoanFinesTable extends Migration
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
            'loan_installment_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'assessment_date' => [
                'type' => 'DATE',
            ],
            'due_date' => [
                'type' => 'DATE',
            ],
            'overdue_days' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'fine_base_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
            ],
            'fine_rate_daily' => [
                'type'       => 'DECIMAL',
                'constraint' => '9,6',
            ],
            'daily_fine_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'assessed_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'paid_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'unpaid',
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
        $this->forge->addKey('loan_id');
        $this->forge->addKey('loan_installment_id');
        $this->forge->addKey('assessment_date');
        $this->forge->addKey('status');
        $this->forge->addKey(
            ['loan_installment_id', 'assessment_date'],
            false,
            true,
            'uq_loan_fines_installment_date'
        );

        $this->forge->addForeignKey(
            'loan_id',
            'loans',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loan_fines_loan'
        );

        $this->forge->addForeignKey(
            'loan_installment_id',
            'loan_installments',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loan_fines_installment'
        );

        $this->forge->createTable('loan_fines', true, [
            'ENGINE' => 'InnoDB',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('loan_fines', true);
    }
}
