<?php

declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DateTimeImmutable;

final class DashboardController extends BaseController
{
    private BaseConnection $db;

    public function index(): ResponseInterface|string
    {
        $roles = session()->get('roles') ?? [];
        if (!is_array($roles)) {
            $roles = [$roles];
        }

        // PRD 6.13 & 6.14: Role Anggota diarahkan ke Portal Anggota pribadi
        if (in_array('member', $roles, true) && count($roles) === 1) {
            return redirect()->to('/member-portal');
        }

        $this->db = Database::connect();

        $statistics = $this->getStatistics();

        return view('dashboard/index', [
            'title'             => 'Dashboard Utama',
            'userName'          => session()->get('user_name') ?? 'Pengguna',
            'roles'             => $roles,
            'permissions'       => session()->get('permissions') ?? [],
            'statistics'        => $statistics,
            'savingsChart'      => $this->getSavingsChart(),
            'recentSavings'     => $this->getRecentSavings(),
            'recentMembers'     => $this->getRecentMembers(),
            'recentActivities'  => $this->getRecentActivities(),
            'pendingLoans'      => $this->getPendingLoans(),
            'mandatoryStatus'   => $this->getMandatoryStatus(),
            'cashSummary'       => $this->getCashSummary(),
        ]);
    }

    private function hasTable(string $table): bool
    {
        return $this->db->tableExists($table);
    }

    private function hasColumn(string $table, string $column): bool
    {
        return $this->hasTable($table)
            && $this->db->fieldExists($column, $table);
    }

    private function getStatistics(): array
    {
        $result = [
            'members'              => 0,
            'activeMembers'        => 0,
            'users'                => 0,
            'principalSavings'     => '0.00',
            'mandatorySavings'     => '0.00',
            'voluntarySavings'     => '0.00',
            'totalSavings'         => '0.00',
            'activeLoans'          => 0,
            'borrowers'            => 0,
            'loanOutstanding'      => '0.00',
            'mandatoryPaid'        => 0,
            'mandatoryUnpaid'      => 0,
        ];

        if ($this->hasTable('members')) {
            $result['members'] = $this->db->table('members')->countAllResults();

            if ($this->hasColumn('members', 'status')) {
                $result['activeMembers'] = $this->db
                    ->table('members')
                    ->where('status', 'active')
                    ->countAllResults();
            } else {
                $result['activeMembers'] = $result['members'];
            }
        }

        if ($this->hasTable('users')) {
            $builder = $this->db->table('users');

            if ($this->hasColumn('users', 'is_active')) {
                $builder->where('is_active', 1);
            }

            $result['users'] = $builder->countAllResults();
        }

        $savings = $this->getSavingsBalancesByType();

        $result['principalSavings'] = $savings['POKOK'] ?? '0.00';
        $result['mandatorySavings'] = $savings['WAJIB'] ?? '0.00';
        $result['voluntarySavings'] = $savings['SUKARELA'] ?? '0.00';

        $result['totalSavings'] = bcadd(
            bcadd(
                $result['principalSavings'],
                $result['mandatorySavings'],
                2
            ),
            $result['voluntarySavings'],
            2
        );

        if ($this->hasTable('loans')) {
            if ($this->hasColumn('loans', 'status')) {
                $result['activeLoans'] = $this->db
                    ->table('loans')
                    ->whereIn('status', ['disbursed', 'active'])
                    ->countAllResults();

                $result['borrowers'] = $this->db
                    ->table('loans')
                    ->select('COUNT(DISTINCT member_id) AS total', false)
                    ->whereIn('status', ['disbursed', 'active'])
                    ->get()
                    ->getRowArray()['total'] ?? 0;
            }

            // Perbaikan nama kolom: outstanding_principal
            if ($this->hasColumn('loans', 'outstanding_principal')) {
                $row = $this->db->table('loans')
                    ->select('COALESCE(SUM(outstanding_principal), 0) AS total', false)
                    ->whereIn('status', ['disbursed', 'active'])
                    ->get()
                    ->getRowArray();

                $result['loanOutstanding'] = (string) ($row['total'] ?? '0.00');
            }
        }

        $mandatory = $this->getMandatoryStatus();
        $result['mandatoryPaid'] = $mandatory['paid'];

        return $result;
    }

    private function getSavingsBalancesByType(): array
    {
        $balances = [];

        if (
            !$this->hasTable('savings_transactions')
            || !$this->hasTable('savings_accounts')
            || !$this->hasTable('savings_types')
        ) {
            return $balances;
        }

        $builder = $this->db->table('savings_transactions st')
            ->select('UPPER(sy.code) AS type_code', false)
            ->select(
                "SUM(CASE
                    WHEN st.transaction_type IN ('deposit', 'setoran')
                    THEN st.amount
                    WHEN st.transaction_type IN ('withdrawal', 'penarikan')
                    THEN -st.amount
                    ELSE 0
                END) AS balance",
                false
            )
            ->join('savings_accounts sa', 'sa.id = st.savings_account_id')
            ->join('savings_types sy', 'sy.id = sa.savings_type_id')
            ->where('st.status', 'posted')
            ->groupBy('sy.code');

        foreach ($builder->get()->getResultArray() as $row) {
            $balances[$row['type_code']] = (string) $row['balance'];
        }

        return $balances;
    }

    private function getSavingsChart(): array
    {
        $labels = [];
        $deposits = [];
        $withdrawals = [];
        $netBalances = [];

        $now = new DateTimeImmutable('first day of this month');
        $monthly = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = $now->modify("-{$i} months");
            $key = $date->format('Y-m');

            $labels[] = $date->format('M Y');

            $monthly[$key] = [
                'deposit' => '0.00',
                'withdrawal' => '0.00',
            ];
        }

        if (
            $this->hasTable('savings_transactions')
            && $this->hasColumn('savings_transactions', 'transaction_date')
        ) {
            $builder = $this->db->table('savings_transactions')
                ->select("DATE_FORMAT(transaction_date, '%Y-%m') AS period", false)
                ->select(
                    "SUM(CASE
                        WHEN transaction_type IN ('deposit', 'setoran')
                        THEN amount ELSE 0 END) AS deposits",
                    false
                )
                ->select(
                    "SUM(CASE
                        WHEN transaction_type IN ('withdrawal', 'penarikan')
                        THEN amount ELSE 0 END) AS withdrawals",
                    false
                )
                ->where('status', 'posted')
                ->where('transaction_date >=', $now->modify('-5 months')->format('Y-m-01'))
                ->groupBy('period');

            foreach ($builder->get()->getResultArray() as $row) {
                $key = $row['period'];

                if (isset($monthly[$key])) {
                    $monthly[$key]['deposit'] = (string) $row['deposits'];
                    $monthly[$key]['withdrawal'] = (string) $row['withdrawals'];
                }
            }
        }

        $runningBalance = '0.00';

        foreach ($monthly as $item) {
            $deposits[] = (float) $item['deposit'];
            $withdrawals[] = (float) $item['withdrawal'];

            $net = bcsub($item['deposit'], $item['withdrawal'], 2);
            $runningBalance = bcadd($runningBalance, $net, 2);

            $netBalances[] = (float) $runningBalance;
        }

        return [
            'labels'      => $labels,
            'deposits'    => $deposits,
            'withdrawals' => $withdrawals,
            'balances'    => $netBalances,
        ];
    }

    private function getRecentSavings(): array
    {
        if (!$this->hasTable('savings_transactions')) {
            return [];
        }

        $builder = $this->db->table('savings_transactions st')
            ->select('st.id, st.transaction_no, st.transaction_date')
            ->select('st.transaction_type, st.amount, st.status')
            ->where('st.status', 'posted')
            ->orderBy('st.id', 'DESC')
            ->limit(7);

        if ($this->hasTable('savings_accounts')) {
            $builder->select('m.full_name AS member_name')
                ->join('savings_accounts sa', 'sa.id = st.savings_account_id', 'left')
                ->join('members m', 'm.id = sa.member_id', 'left');
        }

        if ($this->hasTable('users')) {
            $builder->select('u.name AS teller_name')
                ->join('users u', 'u.id = st.created_by', 'left');
        }

        return $builder->get()->getResultArray();
    }

    private function getRecentMembers(): array
    {
        if (!$this->hasTable('members')) {
            return [];
        }

        return $this->db->table('members')
            ->select('id, member_no, full_name, status, joined_at')
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();
    }

    private function getRecentActivities(): array
    {
        if (!$this->hasTable('activity_logs')) {
            return [];
        }
        return $this->db->table('activity_logs al')
            ->select('al.id, al.module, al.description, al.created_at, u.name AS user_name')
            ->join('users u', 'u.id = al.user_id', 'left')
            ->orderBy('al.id', 'DESC')
            ->limit(8)
            ->get()
            ->getResultArray();
    }
    private function getPendingLoans(): array
    {
        if (!$this->hasTable('loans')) {
            return [];
        }
        return $this->db->table('loans l')
            ->select('l.id, l.loan_no, l.status, l.applied_amount AS principal_amount, m.full_name AS member_name')
            ->join('members m', 'm.id = l.member_id', 'left')
            ->whereIn('l.status', ['pending', 'submitted'])
            ->orderBy('l.id', 'ASC')
            ->limit(5)
            ->get()
            ->getResultArray();
    }
    private function getMandatoryStatus(): array
    {
        $result = [
            'paid' => 0,
            'unpaid' => 0,
            'available' => false,
        ];
        if (
            !$this->hasTable('savings_transactions')
            || !$this->hasTable('savings_accounts')
            || !$this->hasTable('savings_types')
        ) {
            return $result;
        }
        $month = date('Y-m');
        $row = $this->db->table('savings_transactions st')
            ->select('COUNT(DISTINCT sa.member_id) AS total', false)
            ->join('savings_accounts sa', 'sa.id = st.savings_account_id')
            ->join('savings_types sy', 'sy.id = sa.savings_type_id')
            ->where('UPPER(sy.code)', 'WAJIB')
            ->where('st.status', 'posted')
            ->where('st.transaction_type', 'deposit')
            ->where("DATE_FORMAT(st.transaction_date, '%Y-%m') =", $month)
            ->get()
            ->getRowArray();
        if ($row !== null) {
            $result['paid'] = (int) ($row['total'] ?? 0);
            $result['available'] = true;
        }
        return $result;
    }
    /**
     * Menghitung Ringkasan Kas & Bank (Akun 1101 & 1102) hari ini dari jurnal posted.
     */
    private function getCashSummary(): array
    {
        if (
            !$this->hasTable('journal_entries')
            || !$this->hasTable('journal_lines')
            || !$this->hasTable('accounts')
        ) {
            return [
                'available' => false,
                'opening' => '0.00',
                'incoming' => '0.00',
                'outgoing' => '0.00',
                'closing' => '0.00',
            ];
        }
        $today = date('Y-m-d');
        $openRow = $this->db->query(
            "SELECT COALESCE(SUM(jl.debit - jl.credit), 0) AS bal
        FROM journal_lines jl
        INNER JOIN journal_entries je ON je.id = jl.journal_entry_id
        INNER JOIN accounts a ON a.id = jl.account_id
        WHERE a.code IN ('1101', '1102')
        AND je.status = 'posted'
        AND je.entry_date < ?",
            [$today]
        )->getRowArray();
        $todayRow = $this->db->query(
            "SELECT COALESCE(SUM(jl.debit), 0) AS incoming,
        COALESCE(SUM(jl.credit), 0) AS outgoing
        FROM journal_lines jl
        INNER JOIN journal_entries je ON je.id = jl.journal_entry_id
        INNER JOIN accounts a ON a.id = jl.account_id
        WHERE a.code IN ('1101', '1102')
        AND je.status = 'posted'
        AND je.entry_date = ?",
            [$today]
        )->getRowArray();
        $opening = bcadd((string) ($openRow['bal'] ?? '0.00'), '0', 2);
        $incoming = bcadd((string) ($todayRow['incoming'] ?? '0.00'), '0', 2);
        $outgoing = bcadd((string) ($todayRow['outgoing'] ?? '0.00'), '0', 2);
        $closing = bcsub(bcadd($opening, $incoming, 2), $outgoing, 2);
        return [
            'available' => true,
            'opening'   => $opening,
            'incoming'  => $incoming,
            'outgoing'  => $outgoing,
            'closing'   => $closing,
        ];
    }
}
