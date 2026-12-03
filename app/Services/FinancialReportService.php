<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use InvalidArgumentException;
use RuntimeException;

final class FinancialReportService
{
    private readonly BaseConnection $db;
    private readonly ActivityLogService $activityLogService;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
        $this->activityLogService = new ActivityLogService($this->db);
    }

    /**
     * Menghasilkan Neraca Saldo (Trial Balance) per rentang periode (FR-TB-01).
     */
    public function getTrialBalance(string $startDate, string $endDate): array
    {
        $accounts = $this->db->query(
            "SELECT a.id, a.code, a.name, a.normal_balance, ac.name AS category_name, ac.report_group
             FROM accounts a
             INNER JOIN account_categories ac ON ac.id = a.category_id
             WHERE a.is_postable = 1
             ORDER BY a.code ASC"
        )->getResultArray();

        $rows = [];
        $sumOpeningDebit = '0.00';
        $sumOpeningCredit = '0.00';
        $sumMutationDebit = '0.00';
        $sumMutationCredit = '0.00';
        $sumEndingDebit = '0.00';
        $sumEndingCredit = '0.00';

        foreach ($accounts as $acc) {
            $accountId = (int) $acc['id'];

            // 1. Saldo Awal sebelum $startDate
            $openRow = $this->db->query(
                "SELECT COALESCE(SUM(jl.debit), 0) AS d, COALESCE(SUM(jl.credit), 0) AS c
                 FROM journal_lines jl
                 INNER JOIN journal_entries je ON je.id = jl.journal_entry_id
                 WHERE jl.account_id = ? AND je.status = 'posted' AND je.entry_date < ?",
                [$accountId, $startDate]
            )->getRowArray();

            $openDiff = bcsub((string) $openRow['d'], (string) $openRow['c'], 2);
            $openingDebit = bccomp($openDiff, '0.00', 2) > 0 ? $openDiff : '0.00';
            $openingCredit = bccomp($openDiff, '0.00', 2) < 0 ? bcmul($openDiff, '-1', 2) : '0.00';

            // 2. Mutasi dalam periode ($startDate s.d. $endDate)
            $mutRow = $this->db->query(
                "SELECT COALESCE(SUM(jl.debit), 0) AS d, COALESCE(SUM(jl.credit), 0) AS c
                 FROM journal_lines jl
                 INNER JOIN journal_entries je ON je.id = jl.journal_entry_id
                 WHERE jl.account_id = ? AND je.status = 'posted'
                   AND je.entry_date >= ? AND je.entry_date <= ?",
                [$accountId, $startDate, $endDate]
            )->getRowArray();

            $mutDebit = bcadd((string) $mutRow['d'], '0', 2);
            $mutCredit = bcadd((string) $mutRow['c'], '0', 2);

            // 3. Saldo Akhir
            $netDebit = bcadd($openingDebit, $mutDebit, 2);
            $netCredit = bcadd($openingCredit, $mutCredit, 2);
            $endDiff = bcsub($netDebit, $netCredit, 2);

            $endingDebit = bccomp($endDiff, '0.00', 2) > 0 ? $endDiff : '0.00';
            $endingCredit = bccomp($endDiff, '0.00', 2) < 0 ? bcmul($endDiff, '-1', 2) : '0.00';

            if (
                bccomp($openingDebit, '0.00', 2) === 0
                && bccomp($openingCredit, '0.00', 2) === 0
                && bccomp($mutDebit, '0.00', 2) === 0
                && bccomp($mutCredit, '0.00', 2) === 0
            ) {
                continue;
            }

            $sumOpeningDebit = bcadd($sumOpeningDebit, $openingDebit, 2);
            $sumOpeningCredit = bcadd($sumOpeningCredit, $openingCredit, 2);
            $sumMutationDebit = bcadd($sumMutationDebit, $mutDebit, 2);
            $sumMutationCredit = bcadd($sumMutationCredit, $mutCredit, 2);
            $sumEndingDebit = bcadd($sumEndingDebit, $endingDebit, 2);
            $sumEndingCredit = bcadd($sumEndingCredit, $endingCredit, 2);

            $rows[] = [
                'code' => $acc['code'],
                'name' => $acc['name'],
                'category_name' => $acc['category_name'],
                'opening_debit' => $openingDebit,
                'opening_credit' => $openingCredit,
                'mutation_debit' => $mutDebit,
                'mutation_credit' => $mutCredit,
                'ending_debit' => $endingDebit,
                'ending_credit' => $endingCredit,
            ];
        }

        $isBalanced = (bccomp($sumOpeningDebit, $sumOpeningCredit, 2) === 0
            && bccomp($sumMutationDebit, $sumMutationCredit, 2) === 0
            && bccomp($sumEndingDebit, $sumEndingCredit, 2) === 0
        );

        return [
            'rows' => $rows,
            'totals' => [
                'opening_debit' => $sumOpeningDebit,
                'opening_credit' => $sumOpeningCredit,
                'mutation_debit' => $sumMutationDebit,
                'mutation_credit' => $sumMutationCredit,
                'ending_debit' => $sumEndingDebit,
                'ending_credit' => $sumEndingCredit,
            ],
            'is_balanced' => $isBalanced,
        ];
    }

    /**
     * Menghasilkan Laporan Laba Rugi / Sisa Hasil Usaha (SHU) per periode (FR-SHU-01).
     */
    public function getIncomeStatement(string $startDate, string $endDate): array
    {
        $revenues = $this->getGroupBalances('revenue', $startDate, $endDate);
        $expenses = $this->getGroupBalances('expense', $startDate, $endDate);

        $totalRevenue = '0.00';
        foreach ($revenues as $rev) {
            $totalRevenue = bcadd($totalRevenue, $rev['amount'], 2);
        }

        $totalExpense = '0.00';
        foreach ($expenses as $exp) {
            $totalExpense = bcadd($totalExpense, $exp['amount'], 2);
        }

        $netShu = bcsub($totalRevenue, $totalExpense, 2);

        return [
            'revenues' => $revenues,
            'expenses' => $expenses,
            'total_revenue' => $totalRevenue,
            'total_expense' => $totalExpense,
            'net_shu' => $netShu,
        ];
    }

    private function getGroupBalances(string $reportGroup, string $startDate, string $endDate): array
    {
        $accounts = $this->db->query(
            "SELECT a.id, a.code, a.name, a.normal_balance
             FROM accounts a
             INNER JOIN account_categories ac ON ac.id = a.category_id
             WHERE ac.report_group = ? AND a.is_postable = 1
             ORDER BY a.code ASC",
            [$reportGroup]
        )->getResultArray();

        $items = [];
        foreach ($accounts as $acc) {
            $row = $this->db->query(
                "SELECT COALESCE(SUM(jl.debit), 0) AS d, COALESCE(SUM(jl.credit), 0) AS c
                 FROM journal_lines jl
                 INNER JOIN journal_entries je ON je.id = jl.journal_entry_id
                 WHERE jl.account_id = ? AND je.status = 'posted'
                   AND je.entry_date >= ? AND je.entry_date <= ?",
                [(int) $acc['id'], $startDate, $endDate]
            )->getRowArray();

            $d = (string) ($row['d'] ?? '0.00');
            $c = (string) ($row['c'] ?? '0.00');

            $amount = ($reportGroup === 'revenue') ? bcsub($c, $d, 2) : bcsub($d, $c, 2);

            $items[] = [
                'code' => $acc['code'],
                'name' => $acc['name'],
                'amount' => $amount,
            ];
        }

        return $items;
    }

    public function getAccountingPeriods(): array
    {
        return $this->db->query(
            "SELECT ap.*, c.name AS closed_by_name, r.name AS reopened_by_name
             FROM accounting_periods ap
             LEFT JOIN users c ON c.id = ap.closed_by
             LEFT JOIN users r ON r.id = ap.reopened_by
             ORDER BY ap.year DESC, ap.month ASC"
        )->getResultArray();
    }

    public function closePeriod(int $periodId, int $actorId): void
    {
        $period = $this->db->table('accounting_periods')->where('id', $periodId)->get()->getRowArray();
        if ($period === null) {
            throw new RuntimeException('Periode akuntansi tidak ditemukan.');
        }
        if ($period['status'] === 'closed') {
            throw new RuntimeException('Periode ini sudah ditutup.');
        }

        $draftCount = $this->db->table('journal_entries')
            ->where('accounting_period_id', $periodId)
            ->where('status', 'draft')
            ->countAllResults();

        if ($draftCount > 0) {
            throw new RuntimeException('Masih terdapat jurnal berstatus draft pada periode ini. Selesaikan terlebih dahulu.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('accounting_periods')->where('id', $periodId)->update([
            'status' => 'closed',
            'closed_at' => $now,
            'closed_by' => $actorId,
            'updated_at' => $now,
        ]);

        $this->activityLogService->record(
            $actorId,
            'accounting_period.closed',
            'accounting',
            'Menutup periode akuntansi: ' . $period['period_name'],
            'ACCOUNTING_PERIOD',
            $periodId
        );
    }

    public function reopenPeriod(int $periodId, int $actorId, string $reason): void
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException('Alasan pembukaan kembali periode wajib diisi.');
        }

        $period = $this->db->table('accounting_periods')->where('id', $periodId)->get()->getRowArray();
        if ($period === null || $period['status'] !== 'closed') {
            throw new RuntimeException('Periode tidak ditemukan atau tidak berstatus closed.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('accounting_periods')->where('id', $periodId)->update([
            'status' => 'open',
            'reopened_at' => $now,
            'reopened_by' => $actorId,
            'reopen_reason' => $reason,
            'updated_at' => $now,
        ]);
        $this->activityLogService->record(
            $actorId,
            'accounting_period.reopened',
            'accounting',
            sprintf('Membuka kembali periode %s. Alasan: %s', $period['period_name'], $reason),
            'ACCOUNTING_PERIOD',
            $periodId
        );
    }
}
