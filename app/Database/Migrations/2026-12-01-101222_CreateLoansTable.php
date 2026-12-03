<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLoansTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'loan_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'member_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'loan_product_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'applied_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
            ],
            'approved_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'null'       => true,
            ],
            'interest_rate' => [
                'type'       => 'DECIMAL',
                'constraint' => '9,6',
            ],
            'interest_method' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'term_months' => [
                'type'     => 'SMALLINT',
                'unsigned' => true,
            ],
            'application_date' => [
                'type' => 'DATE',
            ],
            'approved_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'disbursed_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'first_due_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'maturity_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'outstanding_principal' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'default'    => 'pending',
            ],
            'purpose' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_by' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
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
        $this->forge->addKey('loan_no', false, true, 'uq_loans_loan_no');
        $this->forge->addKey('member_id');
        $this->forge->addKey('loan_product_id');
        $this->forge->addKey('status');
        $this->forge->addKey(['member_id', 'status']);

        $this->forge->addForeignKey(
            'member_id',
            'members',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loans_member'
        );

        $this->forge->addForeignKey(
            'loan_product_id',
            'loan_products',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loans_product'
        );

        $this->forge->addForeignKey(
            'created_by',
            'users',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loans_creator'
        );

        $this->forge->createTable('loans', true, [
            'ENGINE' => 'InnoDB',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('loans', true);
    }
}
