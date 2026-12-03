<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

final class GeneralLedgerService
{
    private readonly BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public function getLedger(int $accountId, string $startDate, string $endDate): array
    {
        $account = $this->db->query(
            "SELECT a.*, ac.name AS category_name, ac.report_group
             FROM accounts a
             INNER JOIN account_categories ac ON ac.id = a.category_id
             WHERE a.id = ? LIMIT 1",
            [$accountId]
        )->getRowArray();

        if ($account === null) {
            return [
                'account' => null,
                'opening_balance' => '0.00',
                'mutations' => [],
                'total_debit' => '0.00',
                'total_credit' => '0.00',
                'closing_balance' => '0.00',
            ];
        }

        $isDebitNormal = ($account['normal_balance'] === 'debit');

        $openingRow = $this->db->query(
            "SELECT COALESCE(SUM(jl.debit), 0) AS sum_debit,
                    COALESCE(SUM(jl.credit), 0) AS sum_credit
             FROM journal_lines jl
             INNER JOIN journal_entries je ON je.id = jl.journal_entry_id
             WHERE jl.account_id = ?
               AND je.status = 'posted'
               AND je.entry_date < ?",
            [$accountId, $startDate]
        )->getRowArray();

        $openDebit = (string) ($openingRow['sum_debit'] ?? '0.00');
        $openCredit = (string) ($openingRow['sum_credit'] ?? '0.00');

        $openingBalance = $isDebitNormal
            ? bcsub($openDebit, $openCredit, 2)
            : bcsub($openCredit, $openDebit, 2);

        $rows = $this->db->query(
            "SELECT je.id AS journal_entry_id, je.entry_no, je.entry_date,
                    je.description AS journal_description,
                    jl.description AS line_description, jl.debit, jl.credit
             FROM journal_lines jl
             INNER JOIN journal_entries je ON je.id = jl.journal_entry_id
             WHERE jl.account_id = ?
               AND je.status = 'posted'
               AND je.entry_date >= ?
               AND je.entry_date <= ?
             ORDER BY je.entry_date ASC, je.id ASC, jl.line_number ASC",
            [$accountId, $startDate, $endDate]
        )->getResultArray();

        $runningBalance = $openingBalance;
        $totalDebit = '0.00';
        $totalCredit = '0.00';
        $mutations = [];

        foreach ($rows as $row) {
            $debit = bcadd((string) $row['debit'], '0', 2);
            $credit = bcadd((string) $row['credit'], '0', 2);

            $totalDebit = bcadd($totalDebit, $debit, 2);
            $totalCredit = bcadd($totalCredit, $credit, 2);

            if ($isDebitNormal) {
                $runningBalance = bcadd($runningBalance, bcsub($debit, $credit, 2), 2);
            } else {
                $runningBalance = bcadd($runningBalance, bcsub($credit, $debit, 2), 2);
            }

            $row['running_balance'] = $runningBalance;
            $mutations[] = $row;
        }

        return [
            'account' => $account,
            'opening_balance' => $openingBalance,
            'mutations' => $mutations,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'closing_balance' => $runningBalance,
        ];
    }
}
