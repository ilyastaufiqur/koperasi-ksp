<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLoanProductsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'min_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'max_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
            ],
            'interest_rate' => [
                'type'       => 'DECIMAL',
                'constraint' => '9,6',
            ],
            'interest_method' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'min_term_months' => [
                'type'     => 'SMALLINT',
                'unsigned' => true,
            ],
            'max_term_months' => [
                'type'     => 'SMALLINT',
                'unsigned' => true,
            ],
            'fine_rate_daily' => [
                'type'       => 'DECIMAL',
                'constraint' => '9,6',
                'default'    => '0.000000',
            ],
            'fine_grace_days' => [
                'type'     => 'SMALLINT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'fine_cap_percent' => [
                'type'       => 'DECIMAL',
                'constraint' => '9,6',
                'default'    => '0.000000',
            ],
            'admin_fee' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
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
        $this->forge->addKey('code', false, true, 'uq_loan_products_code');
        $this->forge->addKey('is_active');

        $this->forge->createTable('loan_products', true, [
            'ENGINE' => 'InnoDB',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('loan_products', true);
    }
}
