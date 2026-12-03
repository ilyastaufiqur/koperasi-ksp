<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

final class AuditFineMigration extends BaseCommand
{
    protected $group = 'Koperasi';
    protected $name = 'audit:fine-migration';
    protected $description = 'Audit read-only integritas migration denda.';

    public function run(array $params)
    {
        $db = Database::connect();

        CLI::write('DATABASE: ' . $db->getDatabase(), 'green');

        $audits = [
            'A. FOREIGN KEYS' => "
                SELECT
                    k.TABLE_NAME,
                    k.CONSTRAINT_NAME,
                    k.COLUMN_NAME,
                    k.REFERENCED_TABLE_NAME,
                    k.REFERENCED_COLUMN_NAME,
                    r.UPDATE_RULE,
                    r.DELETE_RULE
                FROM information_schema.KEY_COLUMN_USAGE k
                LEFT JOIN information_schema.REFERENTIAL_CONSTRAINTS r
                    ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
                    AND r.TABLE_NAME = k.TABLE_NAME
                    AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
                WHERE k.CONSTRAINT_SCHEMA = DATABASE()
                  AND k.TABLE_NAME IN (
                    'loan_payments',
                    'loan_fines',
                    'loan_payment_allocations',
                    'loan_settlements'
                  )
                  AND k.REFERENCED_TABLE_NAME IS NOT NULL
                ORDER BY k.TABLE_NAME, k.COLUMN_NAME
            ",
            'B. INDEXES' => "
                SELECT
                    TABLE_NAME,
                    INDEX_NAME,
                    NON_UNIQUE,
                    GROUP_CONCAT(
                        COLUMN_NAME ORDER BY SEQ_IN_INDEX
                    ) AS indexed_columns
                FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME IN ('loan_payments', 'loan_fines')
                GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE
                ORDER BY TABLE_NAME, INDEX_NAME
            ",
            'C. TRIGGERS' => "
                SELECT
                    TRIGGER_NAME,
                    EVENT_OBJECT_TABLE,
                    ACTION_TIMING,
                    EVENT_MANIPULATION
                FROM information_schema.TRIGGERS
                WHERE TRIGGER_SCHEMA = DATABASE()
                  AND EVENT_OBJECT_TABLE = 'loan_payment_allocations'
            ",
            'D. DUPLIKASI PERIODE DENDA' => "
                SELECT
                    loan_installment_id,
                    DATE_FORMAT(assessment_date, '%Y-%m-%d') AS period_key,
                    COUNT(*) AS total
                FROM loan_fines
                GROUP BY
                    loan_installment_id,
                    DATE_FORMAT(assessment_date, '%Y-%m-%d')
                HAVING COUNT(*) > 1
            ",
        ];

        foreach ($audits as $title => $sql) {
            CLI::newLine();
            CLI::write(str_repeat('=', 65), 'yellow');
            CLI::write($title, 'yellow');
            CLI::write(str_repeat('=', 65), 'yellow');

            $rows = $db->query($sql)->getResultArray();

            if ($rows === []) {
                CLI::write('Tidak ditemukan data.', 'green');
                continue;
            }

            foreach ($rows as $row) {
                CLI::write(json_encode(
                    $row,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                ));
            }

            CLI::write('Jumlah baris: ' . count($rows));
        }

        CLI::newLine();
        CLI::write('AUDIT SELESAI. Tidak ada perubahan database.', 'green');
    }
}