<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLoanSettlementsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'settlement_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'loan_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'loan_payment_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'settlement_date' => [
                'type' => 'DATE',
            ],
            'remaining_principal' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
            ],
            'remaining_interest' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'remaining_fine' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'discount_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'total_settlement' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'posted',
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
            'settlement_no',
            false,
            true,
            'uq_loan_settlements_no'
        );
        $this->forge->addKey(
            'loan_id',
            false,
            true,
            'uq_loan_settlements_loan'
        );
        $this->forge->addKey(
            'loan_payment_id',
            false,
            true,
            'uq_loan_settlements_payment'
        );
        $this->forge->addKey('settlement_date');

        $this->forge->addForeignKey(
            'loan_id',
            'loans',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loan_settlements_loan'
        );

        $this->forge->addForeignKey(
            'loan_payment_id',
            'loan_payments',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loan_settlements_payment'
        );

        $this->forge->addForeignKey(
            'created_by',
            'users',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loan_settlements_creator'
        );

        $this->forge->createTable('loan_settlements', true, [
            'ENGINE' => 'InnoDB',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('loan_settlements', true);
    }
}
