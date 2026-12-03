<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateJournalLinesTable extends Migration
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
            'journal_entry_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'account_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'line_number' => [
                'type'       => 'SMALLINT',
                'unsigned'   => true,
            ],
            'description' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
            ],
            'debit' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'credit' => [
                'type'       => 'DECIMAL',
                'constraint' => '19,2',
                'default'    => '0.00',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);

        $this->forge->addKey(
            ['journal_entry_id', 'line_number'],
            false,
            true,
            'uq_journal_lines_entry_line'
        );

        $this->forge->addKey('account_id');

        $this->forge->addForeignKey(
            'journal_entry_id',
            'journal_entries',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_journal_lines_entry'
        );

        $this->forge->addForeignKey(
            'account_id',
            'accounts',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_journal_lines_account'
        );

        $this->forge->createTable('journal_lines', true);
        $this->forge->processIndexes('journal_lines');
    }

    public function down(): void
    {
        $this->forge->dropTable('journal_lines', true);
    }
}
