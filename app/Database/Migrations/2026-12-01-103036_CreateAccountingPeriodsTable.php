<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAccountingPeriodsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'period_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'year' => [
                'type'       => 'SMALLINT',
                'unsigned'   => true,
            ],
            'month' => [
                'type'       => 'TINYINT',
                'unsigned'   => true,
            ],
            'start_date' => [
                'type' => 'DATE',
            ],
            'end_date' => [
                'type' => 'DATE',
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'open',
            ],
            'closed_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'closed_by' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'reopened_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'reopened_by' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'reopen_reason' => [
                'type' => 'TEXT',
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
            ['year', 'month'],
            false,
            true,
            'uq_accounting_period_year_month'
        );

        $this->forge->addKey('status');

        $this->forge->addForeignKey(
            'closed_by',
            'users',
            'id',
            'SET NULL',
            'CASCADE',
            'fk_accounting_period_closed_by'
        );

        $this->forge->addForeignKey(
            'reopened_by',
            'users',
            'id',
            'SET NULL',
            'CASCADE',
            'fk_accounting_period_reopened_by'
        );

        $this->forge->createTable('accounting_periods', true);
        $this->forge->processIndexes('accounting_periods');
    }

    public function down(): void
    {
        $this->forge->dropTable('accounting_periods', true);
    }
}
