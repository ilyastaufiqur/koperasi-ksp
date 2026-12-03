<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLoanApprovalsTable extends Migration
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
            'stage' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'decision' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'reviewed_by' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'reviewed_at' => [
                'type' => 'DATETIME',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('loan_id');
        $this->forge->addKey('reviewed_by');
        $this->forge->addKey(['loan_id', 'stage']);

        $this->forge->addForeignKey(
            'loan_id',
            'loans',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loan_approvals_loan'
        );

        $this->forge->addForeignKey(
            'reviewed_by',
            'users',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_loan_approvals_reviewer'
        );

        $this->forge->createTable('loan_approvals', true, [
            'ENGINE' => 'InnoDB',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('loan_approvals', true);
    }
}
