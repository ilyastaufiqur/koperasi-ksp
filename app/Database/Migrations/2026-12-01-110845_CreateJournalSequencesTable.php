<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateJournalSequencesTable extends Migration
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
            'period_key' => [
                'type'       => 'CHAR',
                'constraint' => 6,
                'null'       => false,
            ],
            'last_number' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'default'    => 0,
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
        $this->forge->addUniqueKey(
            'period_key',
            'uq_journal_sequences_period'
        );

        $this->forge->createTable('journal_sequences', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('journal_sequences', true);
    }
}
