<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class HardenFinancialForeignKeys extends Migration
{
    public function up(): void
    {
        // Accounts
        $this->forge->dropForeignKey('accounts', 'fk_accounts_category');
        $this->forge->dropForeignKey('accounts', 'fk_accounts_parent');

        $this->forge->addForeignKey(
            'category_id',
            'account_categories',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_accounts_category'
        );

        $this->forge->addForeignKey(
            'parent_id',
            'accounts',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_accounts_parent'
        );

        // Accounting periods: protect period history from user deletion.
        $this->forge->dropForeignKey(
            'accounting_periods',
            'fk_accounting_period_closed_by'
        );

        $this->forge->dropForeignKey(
            'accounting_periods',
            'fk_accounting_period_reopened_by'
        );

        $this->forge->addForeignKey(
            'closed_by',
            'users',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_accounting_period_closed_by'
        );

        $this->forge->addForeignKey(
            'reopened_by',
            'users',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_accounting_period_reopened_by'
        );

        // Loans
        $this->forge->dropForeignKey('loans', 'fk_loans_member');
        $this->forge->dropForeignKey('loans', 'fk_loans_product');
        $this->forge->dropForeignKey('loans', 'fk_loans_creator');

        $this->forge->addForeignKey(
            'member_id',
            'members',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_loans_member'
        );

        $this->forge->addForeignKey(
            'loan_product_id',
            'loan_products',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_loans_product'
        );

        $this->forge->addForeignKey(
            'created_by',
            'users',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_loans_creator'
        );

        // Installment history
        $this->forge->dropForeignKey(
            'loan_installments',
            'fk_loan_installments_loan'
        );

        $this->forge->addForeignKey(
            'loan_id',
            'loans',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_loan_installments_loan'
        );

        // Disbursement history
        $this->forge->dropForeignKey(
            'loan_disbursements',
            'fk_loan_disbursements_loan'
        );

        $this->forge->dropForeignKey(
            'loan_disbursements',
            'fk_loan_disbursements_creator'
        );

        $this->forge->addForeignKey(
            'loan_id',
            'loans',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_loan_disbursements_loan'
        );

        $this->forge->addForeignKey(
            'created_by',
            'users',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_loan_disbursements_creator'
        );

        $this->forge->addForeignKey(
            'journal_entry_id',
            'journal_entries',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_loan_disbursements_journal'
        );

        // Journal headers
        $this->forge->dropForeignKey(
            'journal_entries',
            'fk_journal_entries_period'
        );

        $this->forge->dropForeignKey(
            'journal_entries',
            'fk_journal_entries_reversal'
        );

        $this->forge->dropForeignKey(
            'journal_entries',
            'fk_journal_entries_created_by'
        );

        $this->forge->dropForeignKey(
            'journal_entries',
            'fk_journal_entries_posted_by'
        );

        $this->forge->addForeignKey(
            'accounting_period_id',
            'accounting_periods',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_journal_entries_period'
        );

        $this->forge->addForeignKey(
            'reversal_of_id',
            'journal_entries',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_journal_entries_reversal'
        );

        $this->forge->addForeignKey(
            'created_by',
            'users',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_journal_entries_created_by'
        );

        $this->forge->addForeignKey(
            'posted_by',
            'users',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_journal_entries_posted_by'
        );

        // Journal details
        $this->forge->dropForeignKey(
            'journal_lines',
            'fk_journal_lines_entry'
        );

        $this->forge->dropForeignKey(
            'journal_lines',
            'fk_journal_lines_account'
        );

        $this->forge->addForeignKey(
            'journal_entry_id',
            'journal_entries',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_journal_lines_entry'
        );

        $this->forge->addForeignKey(
            'account_id',
            'accounts',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_journal_lines_account'
        );
    }

    public function down(): void
    {
        // Rollback is intentionally blocked.
        // Restoring ON DELETE CASCADE would put financial history at risk.
        throw new \RuntimeException(
            'HardenFinancialForeignKeys cannot be rolled back automatically. '
                . 'Review financial data and foreign-key dependencies manually.'
        );
    }
}
