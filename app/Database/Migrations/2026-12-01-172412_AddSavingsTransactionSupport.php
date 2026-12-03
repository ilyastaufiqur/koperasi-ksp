<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSavingsTransactionSupport extends Migration
{
    public function up(): void
    {
        // Metode pembayaran untuk transaksi simpanan.
        if (!$this->db->fieldExists('payment_method', 'savings_transactions')) {
            $this->forge->addColumn('savings_transactions', [
                'payment_method' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'cash',
                    'after'      => 'transaction_date',
                ],
            ]);
        }

        // Sequence nomor jurnal per periode YYYYMM.
        if (!$this->db->tableExists('journal_sequences')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'period_key' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 6,
                ],
                'last_number' => [
                    'type'       => 'BIGINT',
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
            $this->forge->addKey(
                'period_key',
                false,
                true,
                'uq_journal_sequences_period'
            );

            $this->forge->createTable('journal_sequences', true, [
                'ENGINE' => 'InnoDB',
            ]);
        }

        // Sequence nomor transaksi simpanan per tanggal.
        if (!$this->db->tableExists('savings_transaction_sequences')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'sequence_date' => [
                    'type' => 'DATE',
                ],
                'last_number' => [
                    'type'       => 'BIGINT',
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
            $this->forge->addKey(
                'sequence_date',
                false,
                true,
                'uq_savings_transaction_sequences_date'
            );

            $this->forge->createTable(
                'savings_transaction_sequences',
                true,
                ['ENGINE' => 'InnoDB']
            );
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('savings_transaction_sequences')) {
            $this->forge->dropTable('savings_transaction_sequences', true);
        }

        if ($this->db->tableExists('journal_sequences')) {
            $this->forge->dropTable('journal_sequences', true);
        }

        if ($this->db->fieldExists('payment_method', 'savings_transactions')) {
            $this->forge->dropColumn('savings_transactions', 'payment_method');
        }
    }
}
