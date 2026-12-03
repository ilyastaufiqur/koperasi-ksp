<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLoanPaymentAllocationsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'loan_payment_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'loan_installment_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],
            'loan_fine_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],
            'allocation_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('loan_payment_id');
        $this->forge->addKey('loan_installment_id');
        $this->forge->addKey('loan_fine_id');
        $this->forge->addKey('allocation_type');

        $this->forge->addForeignKey(
            'loan_payment_id',
            'loan_payments',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_payment_allocations_payment'
        );

        $this->forge->addForeignKey(
            'loan_installment_id',
            'loan_installments',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_payment_allocations_installment'
        );

        $this->forge->addForeignKey(
            'loan_fine_id',
            'loan_fines',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_payment_allocations_fine'
        );

        $this->forge->createTable('loan_payment_allocations', true, [
            'ENGINE' => 'InnoDB',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('loan_payment_allocations', true);
    }
}
