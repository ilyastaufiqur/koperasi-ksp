<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

final class AuditFinePreflight extends BaseCommand
{
    protected $group = 'Koperasi';
    protected $name = 'audit:fine-preflight';
    protected $description = 'Pemeriksaan awal integritas data pembayaran dan denda.';

    public function run(array $params)
    {
        $db = Database::connect();

        $checks = [
            'loan_payments' => [
                'loan_id', 'member_id', 'created_by',
                'posted_by', 'reversal_of_id', 'journal_entry_id',
            ],
            'loan_fines' => [
                'loan_id', 'loan_installment_id',
            ],
            'loan_payment_allocations' => [
                'loan_payment_id', 'loan_installment_id', 'loan_fine_id',
                'allocation_type', 'amount',
            ],
            'loan_settlements' => [
                'loan_id', 'loan_payment_id', 'created_by',
            ],
        ];

        CLI::write('DATABASE: ' . $db->getDatabase(), 'green');

        $missing = [];

        foreach ($checks as $table => $columns) {
            foreach ($columns as $column) {
                $exists = $db->query(
                    'SELECT 1
                     FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE()
                       AND TABLE_NAME = ?
                       AND COLUMN_NAME = ?
                     LIMIT 1',
                    [$table, $column]
                )->getRowArray();

                if ($exists === null) {
                    $missing[] = "{$table}.{$column}";
                }
            }
        }

        CLI::newLine();
        CLI::write('A. REQUIRED COLUMNS', 'yellow');

        if ($missing === []) {
            CLI::write('Semua kolom tersedia.', 'green');
        } else {
            foreach ($missing as $column) {
                CLI::error('Kolom tidak ditemukan: ' . $column);
            }
        }

        $relations = [
            ['loan_payments', 'loan_id', 'loans'],
            ['loan_payments', 'member_id', 'members'],
            ['loan_payments', 'created_by', 'users'],
            ['loan_payments', 'posted_by', 'users'],
            ['loan_payments', 'reversal_of_id', 'loan_payments'],
            ['loan_payments', 'journal_entry_id', 'journal_entries'],
            ['loan_fines', 'loan_id', 'loans'],
            ['loan_fines', 'loan_installment_id', 'loan_installments'],
            ['loan_payment_allocations', 'loan_payment_id', 'loan_payments'],
            ['loan_payment_allocations', 'loan_installment_id', 'loan_installments'],
            ['loan_payment_allocations', 'loan_fine_id', 'loan_fines'],
            ['loan_settlements', 'loan_id', 'loans'],
            ['loan_settlements', 'loan_payment_id', 'loan_payments'],
            ['loan_settlements', 'created_by', 'users'],
        ];

        CLI::newLine();
        CLI::write('B. ORPHAN RECORDS', 'yellow');

        foreach ($relations as [$child, $column, $parent]) {
            if (in_array("{$child}.{$column}", $missing, true)) {
                continue;
            }

            $sql = sprintf(
                'SELECT COUNT(*) AS total
                 FROM `%s` c
                 LEFT JOIN `%s` p ON p.id = c.`%s`
                 WHERE c.`%s` IS NOT NULL
                   AND p.id IS NULL',
                $child,
                $parent,
                $column,
                $column
            );

            $total = (int) $db->query($sql)->getRowArray()['total'];

            CLI::write(
                "{$child}.{$column}: {$total}",
                $total === 0 ? 'green' : 'red'
            );
        }

        CLI::newLine();
        CLI::write('C. DUPLICATE JOURNAL REFERENCES', 'yellow');

        $duplicates = $db->query(
            'SELECT journal_entry_id, COUNT(*) AS total
             FROM loan_payments
             WHERE journal_entry_id IS NOT NULL
             GROUP BY journal_entry_id
             HAVING COUNT(*) > 1'
        )->getResultArray();

        if ($duplicates === []) {
            CLI::write('Tidak ditemukan duplikasi.', 'green');
        } else {
            foreach ($duplicates as $row) {
                CLI::write(json_encode($row), 'red');
            }
        }

        CLI::newLine();
        CLI::write('D. INVALID PAYMENT ALLOCATIONS', 'yellow');

        $invalid = $db->query(
            "SELECT id, allocation_type, amount,
                    loan_installment_id, loan_fine_id
             FROM loan_payment_allocations
             WHERE amount <= 0
                OR allocation_type NOT IN ('fine', 'interest', 'principal')
                OR (
                    allocation_type = 'fine'
                    AND (
                        loan_fine_id IS NULL
                        OR loan_installment_id IS NOT NULL
                    )
                )
                OR (
                    allocation_type IN ('interest', 'principal')
                    AND (
                        loan_installment_id IS NULL
                        OR loan_fine_id IS NOT NULL
                    )
                )"
        )->getResultArray();

        if ($invalid === []) {
            CLI::write('Tidak ditemukan alokasi tidak valid.', 'green');
        } else {
            foreach ($invalid as $row) {
                CLI::write(json_encode($row), 'red');
            }
        }

        CLI::newLine();
        CLI::write('PREFLIGHT SELESAI. DATABASE TIDAK DIUBAH.', 'green');
    }
}