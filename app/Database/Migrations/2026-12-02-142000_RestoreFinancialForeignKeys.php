<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class RestoreFinancialForeignKeys extends Migration
{
    public function up(): void
    {
        $constraints = [
            ['accounts', 'category_id', 'account_categories', 'fk_accounts_category'],
            ['accounts', 'parent_id', 'accounts', 'fk_accounts_parent'],
            ['accounting_periods', 'closed_by', 'users', 'fk_accounting_period_closed_by'],
            ['accounting_periods', 'reopened_by', 'users', 'fk_accounting_period_reopened_by'],
            ['loans', 'member_id', 'members', 'fk_loans_member'],
            ['loans', 'loan_product_id', 'loan_products', 'fk_loans_product'],
            ['loans', 'created_by', 'users', 'fk_loans_creator'],
            ['loan_installments', 'loan_id', 'loans', 'fk_loan_installments_loan'],
            ['loan_disbursements', 'loan_id', 'loans', 'fk_loan_disbursements_loan'],
            ['loan_disbursements', 'created_by', 'users', 'fk_loan_disbursements_creator'],
            ['loan_disbursements', 'journal_entry_id', 'journal_entries', 'fk_loan_disbursements_journal'],
            ['journal_entries', 'accounting_period_id', 'accounting_periods', 'fk_journal_entries_period'],
            ['journal_entries', 'reversal_of_id', 'journal_entries', 'fk_journal_entries_reversal'],
            ['journal_entries', 'created_by', 'users', 'fk_journal_entries_created_by'],
            ['journal_entries', 'posted_by', 'users', 'fk_journal_entries_posted_by'],
            ['journal_lines', 'journal_entry_id', 'journal_entries', 'fk_journal_lines_entry'],
            ['journal_lines', 'account_id', 'accounts', 'fk_journal_lines_account'],
        ];

        // Validasi seluruh relasi sebelum menjalankan ALTER TABLE pertama.
        foreach ($constraints as [$child, $column, $parent]) {
            $this->assertNoOrphans($child, $column, $parent);
        }

        foreach ($constraints as [$child, $column, $parent, $name]) {
            $existing = $this->db->query(
                'SELECT COUNT(*) AS total
                 FROM information_schema.TABLE_CONSTRAINTS
                 WHERE CONSTRAINT_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                   AND CONSTRAINT_NAME = ?
                   AND CONSTRAINT_TYPE = ?',
                [$child, $name, 'FOREIGN KEY']
            )->getRowArray();

            if ((int) ($existing['total'] ?? 0) > 0) {
                continue;
            }

            $sql = sprintf(
                'ALTER TABLE `%s`
                 ADD CONSTRAINT `%s`
                 FOREIGN KEY (`%s`)
                 REFERENCES `%s` (`id`)
                 ON UPDATE CASCADE
                 ON DELETE RESTRICT',
                $child,
                $name,
                $column,
                $parent
            );

            $this->db->query($sql);
        }

        $this->assertAllConstraintsExist($constraints);
    }

    private function assertNoOrphans(
        string $child,
        string $column,
        string $parent
    ): void {
        $sql = sprintf(
            'SELECT COUNT(*) AS total
             FROM `%s` c
             LEFT JOIN `%s` p ON p.`id` = c.`%s`
             WHERE c.`%s` IS NOT NULL
               AND p.`id` IS NULL',
            $child,
            $parent,
            $column,
            $column
        );

        $result = $this->db->query($sql)->getRowArray();
        $total = (int) ($result['total'] ?? 0);

        if ($total > 0) {
            throw new RuntimeException(
                sprintf(
                    'Foreign key dibatalkan: ditemukan %d orphan pada %s.%s.',
                    $total,
                    $child,
                    $column
                )
            );
        }
    }

    private function assertAllConstraintsExist(array $constraints): void
    {
        foreach ($constraints as [$child, $column, $parent, $name]) {
            $result = $this->db->query(
                'SELECT
                    k.COLUMN_NAME,
                    k.REFERENCED_TABLE_NAME,
                    k.REFERENCED_COLUMN_NAME,
                    r.UPDATE_RULE,
                    r.DELETE_RULE
                 FROM information_schema.KEY_COLUMN_USAGE k
                 INNER JOIN information_schema.REFERENTIAL_CONSTRAINTS r
                    ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
                    AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
                    AND r.TABLE_NAME = k.TABLE_NAME
                 WHERE k.CONSTRAINT_SCHEMA = DATABASE()
                   AND k.TABLE_NAME = ?
                   AND k.CONSTRAINT_NAME = ?
                   AND k.REFERENCED_TABLE_NAME IS NOT NULL',
                [$child, $name]
            )->getRowArray();

            if (
                $result === null
                || $result['COLUMN_NAME'] !== $column
                || $result['REFERENCED_TABLE_NAME'] !== $parent
                || $result['REFERENCED_COLUMN_NAME'] !== 'id'
                || $result['UPDATE_RULE'] !== 'CASCADE'
                || $result['DELETE_RULE'] !== 'RESTRICT'
            ) {
                throw new RuntimeException(
                    sprintf(
                        'Verifikasi foreign key gagal: %s.%s (%s).',
                        $child,
                        $column,
                        $name
                    )
                );
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'RestoreFinancialForeignKeys tidak boleh di-rollback otomatis.'
        );
    }
}