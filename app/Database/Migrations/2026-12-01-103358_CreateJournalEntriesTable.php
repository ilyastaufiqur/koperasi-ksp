<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateJournalEntriesTable extends Migration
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
            'accounting_period_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'entry_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'entry_date' => [
                'type' => 'DATE',
            ],
            'source_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'source_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'draft',
            ],
            'reversal_of_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'created_by' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'posted_by' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'posted_at' => [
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
            'entry_no',
            false,
            true,
            'uq_journal_entries_entry_no'
        );

        $this->forge->addKey(
            ['source_type', 'source_id'],
            false,
            true,
            'uq_journal_entries_source'
        );

        $this->forge->addKey(
            'reversal_of_id',
            false,
            true,
            'uq_journal_entries_reversal'
        );

        $this->forge->addKey('accounting_period_id');
        $this->forge->addKey('entry_date');
        $this->forge->addKey('status');

        $this->forge->addForeignKey(
            'accounting_period_id',
            'accounting_periods',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_journal_entries_period'
        );

        $this->forge->addForeignKey(
            'reversal_of_id',
            'journal_entries',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_journal_entries_reversal'
        );

        $this->forge->addForeignKey(
            'created_by',
            'users',
            'id',
            'SET NULL',
            'CASCADE',
            'fk_journal_entries_created_by'
        );

        $this->forge->addForeignKey(
            'posted_by',
            'users',
            'id',
            'SET NULL',
            'CASCADE',
            'fk_journal_entries_posted_by'
        );

        $this->forge->createTable('journal_entries', true);
        $this->forge->processIndexes('journal_entries');
    }

    public function down(): void
    {
        $this->forge->dropTable('journal_entries', true);
    }
}
