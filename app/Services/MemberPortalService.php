<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use RuntimeException;

final class MemberPortalService
{
    private readonly BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Mengambil profil anggota yang terikat dengan akun user yang sedang login.
     */
    public function getAuthenticatedMember(int $userId): array
    {
        $row = $this->db->query(
            "SELECT m.*, u.username, u.email AS user_email
             FROM users u
             INNER JOIN members m ON m.id = u.member_id
             WHERE u.id = ? AND u.is_active = 1
             LIMIT 1",
            [$userId]
        )->getRowArray();

        if ($row === null) {
            throw new RuntimeException('Akun pengguna ini tidak terhubung dengan profil anggota koperasi.');
        }

        return $row;
    }

    /**
     * Ringkasan dashboard & portal pribadi anggota (PRD 6.13 & 6.14).
     */
    public function getPortalSummary(int $memberId): array
    {
        // 1. Rekening simpanan per jenis (Pokok, Wajib, Sukarela)
        $savingsAccounts = $this->db->query(
            "SELECT sa.*, st.code AS type_code, st.name AS type_name, st.is_withdrawable
             FROM savings_accounts sa
             INNER JOIN savings_types st ON st.id = sa.savings_type_id
             WHERE sa.member_id = ?
             ORDER BY st.sort_order ASC, sa.id ASC",
            [$memberId]
        )->getResultArray();

        $totalSavings = '0.00';
        foreach ($savingsAccounts as $acc) {
            $totalSavings = bcadd($totalSavings, (string) $acc['balance'], 2);
        }

        // 2. Pinjaman aktif milik anggota
        $activeLoans = $this->db->query(
            "SELECT l.*, lp.name AS product_name
             FROM loans l
             INNER JOIN loan_products lp ON lp.id = l.loan_product_id
             WHERE l.member_id = ?
               AND l.status IN ('approved', 'disbursed', 'active', 'overdue')
             ORDER BY l.id DESC",
            [$memberId]
        )->getResultArray();

        $totalOutstanding = '0.00';
        foreach ($activeLoans as $loan) {
            $totalOutstanding = bcadd($totalOutstanding, (string) $loan['outstanding_principal'], 2);
        }

        // 3. Jadwal angsuran terdekat yang belum lunas
        $upcomingInstallments = $this->db->query(
            "SELECT li.*, l.loan_no
             FROM loan_installments li
             INNER JOIN loans l ON l.id = li.loan_id
             WHERE l.member_id = ?
               AND l.status IN ('disbursed', 'active', 'overdue')
               AND li.status IN ('unpaid', 'partial', 'overdue')
             ORDER BY li.due_date ASC, li.installment_number ASC
             LIMIT 10",
            [$memberId]
        )->getResultArray();

        // 4. Riwayat mutasi simpanan pribadi (15 transaksi terakhir)
        $recentSavingsMutations = $this->db->query(
            "SELECT st.*, sy.name AS savings_type_name, sa.account_no
             FROM savings_transactions st
             INNER JOIN savings_accounts sa ON sa.id = st.savings_account_id
             INNER JOIN savings_types sy ON sy.id = sa.savings_type_id
             WHERE sa.member_id = ?
             ORDER BY st.transaction_date DESC, st.id DESC
             LIMIT 15",
            [$memberId]
        )->getResultArray();

        // 5. Histori pembayaran angsuran & denda pribadi (OQ-22)
        $recentPayments = $this->db->query(
            "SELECT lp.*, l.loan_no
             FROM loan_payments lp
             INNER JOIN loans l ON l.id = lp.loan_id
             WHERE lp.member_id = ?
             ORDER BY lp.payment_date DESC, lp.id DESC
             LIMIT 15",
            [$memberId]
        )->getResultArray();

        $fines = $this->db->query(
            "SELECT lf.*, l.loan_no, li.installment_number
             FROM loan_fines lf
             INNER JOIN loans l ON l.id = lf.loan_id
             INNER JOIN loan_installments li ON li.id = lf.loan_installment_id
             WHERE l.member_id = ?
             ORDER BY lf.assessment_date DESC, lf.id DESC",
            [$memberId]
        )->getResultArray();

        return [
            'savingsAccounts'        => $savingsAccounts,
            'totalSavings'           => $totalSavings,
            'activeLoans'            => $activeLoans,
            'totalOutstanding'       => $totalOutstanding,
            'upcomingInstallments'   => $upcomingInstallments,
            'recentSavingsMutations' => $recentSavingsMutations,
            'recentPayments'         => $recentPayments,
            'fines'                  => $fines,
        ];
    }

    /**
     * Seluruh mutasi simpanan anggota untuk halaman cetak mutasi (PRD 6.14).
     */
    public function getAllSavingsMutations(int $memberId, ?string $startDate = null, ?string $endDate = null): array
    {
        $sql = "SELECT st.*, sy.name AS savings_type_name, sa.account_no
                FROM savings_transactions st
                INNER JOIN savings_accounts sa ON sa.id = st.savings_account_id
                INNER JOIN savings_types sy ON sy.id = sa.savings_type_id
                WHERE sa.member_id = ?";
        $params = [$memberId];

        if ($startDate !== null && $startDate !== '') {
            $sql .= " AND DATE(st.transaction_date) >= ?";
            $params[] = $startDate;
        }
        if ($endDate !== null && $endDate !== '') {
            $sql .= " AND DATE(st.transaction_date) <= ?";
            $params[] = $endDate;
        }

        $sql .= " ORDER BY st.transaction_date DESC, st.id DESC";

        return $this->db->query($sql, $params)->getResultArray();
    }
}
