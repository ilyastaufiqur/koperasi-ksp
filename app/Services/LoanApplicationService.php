<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;
use Config\Database;
use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class LoanApplicationService
{
    private BaseConnection $db;

    public function __construct(
        private readonly LoanCalculatorService $calculator,
        ?BaseConnection $db = null
    ) {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Membuat draft pengajuan pinjaman.
     */
    public function createDraft(array $data, int $actorId): int
    {
        if ($actorId <= 0) {
            throw new InvalidArgumentException('Pengguna tidak valid.');
        }

        $memberId = (int) ($data['member_id'] ?? 0);
        $productId = (int) ($data['loan_product_id'] ?? 0);
        $principal = $this->normalizeMoney(
            (string) ($data['applied_amount'] ?? '')
        );
        $termMonths = (int) ($data['term_months'] ?? 0);
        $applicationDate = trim(
            (string) ($data['application_date'] ?? '')
        );
        $purpose = trim((string) ($data['purpose'] ?? ''));

        if ($memberId <= 0 || $productId <= 0) {
            throw new InvalidArgumentException(
                'Anggota dan produk pinjaman wajib dipilih.'
            );
        }

        if (bccomp($principal, '0.00', 2) <= 0) {
            throw new InvalidArgumentException(
                'Jumlah pinjaman harus lebih besar dari nol.'
            );
        }

        if ($termMonths < 1 || $termMonths > 120) {
            throw new InvalidArgumentException(
                'Jangka waktu pinjaman tidak valid.'
            );
        }

        $this->validateDate($applicationDate);

        if ($purpose === '') {
            throw new InvalidArgumentException(
                'Tujuan pinjaman wajib diisi.'
            );
        }

        return $this->transaction(function () use (
            $memberId,
            $productId,
            $principal,
            $termMonths,
            $applicationDate,
            $purpose,
            $actorId
        ): int {
            $member = $this->db->query(
                'SELECT id, status
                 FROM members
                 WHERE id = ?
                 LIMIT 1
                 FOR UPDATE',
                [$memberId]
            )->getRowArray();

            if ($member === null || ($member['status'] ?? '') !== 'active') {
                throw new RuntimeException(
                    'Anggota tidak ditemukan atau tidak aktif.'
                );
            }

            $product = $this->db->query(
                'SELECT *
                 FROM loan_products
                 WHERE id = ?
                   AND is_active = 1
                 LIMIT 1
                 FOR UPDATE',
                [$productId]
            )->getRowArray();

            if ($product === null) {
                throw new RuntimeException(
                    'Produk pinjaman tidak ditemukan atau tidak aktif.'
                );
            }

            $minimumAmount = (string) $product['min_amount'];
            $maximumAmount = (string) $product['max_amount'];

            if (
                bccomp($principal, $minimumAmount, 2) < 0
                || bccomp($principal, $maximumAmount, 2) > 0
            ) {
                throw new InvalidArgumentException(
                    'Jumlah pinjaman berada di luar batas produk.'
                );
            }

            if (
                $termMonths < (int) $product['min_term_months']
                || $termMonths > (int) $product['max_term_months']
            ) {
                throw new InvalidArgumentException(
                    'Jangka waktu tidak sesuai ketentuan produk.'
                );
            }

            $interestRate = (string) $product['interest_rate'];
            $interestMethod = strtolower(
                (string) $product['interest_method']
            );

            $this->calculator->simulate(
                $principal,
                $interestRate,
                $termMonths,
                $interestMethod,
                $applicationDate
            );

            $now = date('Y-m-d H:i:s');

            $inserted = $this->db->table('loans')->insert([
                'loan_no' => $this->generateLoanNumber(),
                'member_id' => $memberId,
                'loan_product_id' => $productId,
                'applied_amount' => $principal,
                'approved_amount' => null,
                'interest_rate' => $interestRate,
                'interest_method' => $interestMethod,
                'term_months' => $termMonths,
                'application_date' => $applicationDate,
                'approved_at' => null,
                'disbursed_at' => null,
                'first_due_date' => null,
                'maturity_date' => null,
                'outstanding_principal' => '0.00',
                'status' => 'draft',
                'purpose' => $purpose,
                'notes' => null,
                'created_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if (!$inserted) {
                throw new RuntimeException(
                    'Gagal menyimpan pengajuan pinjaman.'
                );
            }

            $loanId = (int) $this->db->insertID();

            if ($loanId <= 0) {
                throw new RuntimeException(
                    'ID pengajuan pinjaman tidak berhasil dibuat.'
                );
            }

            return $loanId;
        });
    }

    /**
     * Mengirim draft pengajuan untuk proses persetujuan.
     */
    public function submit(int $loanId, int $actorId): void
    {
        if ($loanId <= 0 || $actorId <= 0) {
            throw new InvalidArgumentException(
                'Data pengajuan tidak valid.'
            );
        }

        $this->transaction(function () use ($loanId, $actorId): void {
            $loan = $this->lockLoan($loanId);

            if ($loan === null) {
                throw new RuntimeException(
                    'Pengajuan pinjaman tidak ditemukan.'
                );
            }

            if ((int) $loan['created_by'] !== $actorId) {
                throw new RuntimeException(
                    'Anda tidak berhak mengirim pengajuan ini.'
                );
            }

            if ($loan['status'] !== 'draft') {
                throw new RuntimeException(
                    'Hanya pengajuan berstatus draft yang dapat dikirim.'
                );
            }

            $updated = $this->db->table('loans')
                ->where('id', $loanId)
                ->where('status', 'draft')
                ->update([
                    'status' => 'submitted',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            if (!$updated || $this->db->affectedRows() !== 1) {
                throw new RuntimeException(
                    'Gagal mengirim pengajuan pinjaman.'
                );
            }
        });
    }

    /**
     * Keputusan manager atas pengajuan pinjaman.
     */
    public function decide(
        int $loanId,
        int $managerId,
        string $decision,
        string $reason
    ): void {
        if ($loanId <= 0 || $managerId <= 0) {
            throw new InvalidArgumentException(
                'Data keputusan pinjaman tidak valid.'
            );
        }

        $decision = strtolower(trim($decision));
        $reason = trim($reason);

        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw new InvalidArgumentException(
                'Keputusan pinjaman tidak valid.'
            );
        }

        if ($decision === 'rejected' && $reason === '') {
            throw new InvalidArgumentException(
                'Alasan penolakan wajib diisi.'
            );
        }

        if (mb_strlen($reason) > 1000) {
            throw new InvalidArgumentException(
                'Catatan keputusan maksimal 1000 karakter.'
            );
        }

        $this->transaction(function () use (
            $loanId,
            $managerId,
            $decision,
            $reason
        ): void {
            $loan = $this->lockLoan($loanId);

            if ($loan === null) {
                throw new RuntimeException(
                    'Pengajuan pinjaman tidak ditemukan.'
                );
            }

            if ($loan['status'] !== 'submitted') {
                throw new RuntimeException(
                    'Pengajuan tidak sedang menunggu persetujuan.'
                );
            }

            if ((int) $loan['created_by'] === $managerId) {
                throw new RuntimeException(
                    'Pemohon tidak boleh menyetujui pengajuannya sendiri.'
                );
            }

            $existingDecision = $this->db->table('loan_approvals')
                ->where('loan_id', $loanId)
                ->where('stage', 'manager')
                ->countAllResults();

            if ($existingDecision > 0) {
                throw new RuntimeException(
                    'Keputusan manager untuk pengajuan ini sudah tercatat.'
                );
            }

            $now = date('Y-m-d H:i:s');

            $inserted = $this->db->table('loan_approvals')->insert([
                'loan_id' => $loanId,
                'stage' => 'manager',
                'decision' => $decision,
                'notes' => $reason !== '' ? $reason : null,
                'reviewed_by' => $managerId,
                'reviewed_at' => $now,
                'created_at' => $now,
            ]);

            if (!$inserted) {
                throw new RuntimeException(
                    'Gagal menyimpan keputusan persetujuan pinjaman.'
                );
            }

            $updateData = [
                'status' => $decision,
                'updated_at' => $now,
            ];

            if ($decision === 'approved') {
                $updateData['approved_amount'] = $loan['applied_amount'];
                $updateData['approved_at'] = $now;
            }

            $updated = $this->db->table('loans')
                ->where('id', $loanId)
                ->where('status', 'submitted')
                ->update($updateData);

            if (!$updated || $this->db->affectedRows() !== 1) {
                throw new RuntimeException(
                    'Gagal memperbarui status pengajuan pinjaman.'
                );
            }
        });
    }

    /**
     * Menampilkan detail pengajuan.
     */
    public function find(int $loanId): ?array
    {
        if ($loanId <= 0) {
            return null;
        }

        $loan = $this->db->table('loans l')
            ->select(
                'l.*,
                 m.full_name AS member_name,
                 lp.name AS product_name,
                 u.username AS applicant_username'
            )
            ->join('members m', 'm.id = l.member_id')
            ->join('loan_products lp', 'lp.id = l.loan_product_id')
            ->join('users u', 'u.id = l.created_by', 'left')
            ->where('l.id', $loanId)
            ->get()
            ->getRowArray();

        if ($loan === null) {
            return null;
        }

        $loan['approvals'] = $this->db->table('loan_approvals la')
            ->select(
                'la.*,
                 u.username AS reviewer_username'
            )
            ->join('users u', 'u.id = la.reviewed_by', 'left')
            ->where('la.loan_id', $loanId)
            ->orderBy('la.id', 'ASC')
            ->get()
            ->getResultArray();

        return $loan;
    }

    /**
     * Daftar pengajuan pinjaman.
     */
    public function listing(?string $status = null): array
    {
        $builder = $this->db->table('loans l')
            ->select(
                'l.*,
                 m.full_name AS member_name,
                 lp.name AS product_name,
                 u.username AS applicant_username'
            )
            ->join('members m', 'm.id = l.member_id')
            ->join('loan_products lp', 'lp.id = l.loan_product_id')
            ->join('users u', 'u.id = l.created_by', 'left');

        $allowedStatuses = [
            'draft',
            'submitted',
            'approved',
            'rejected',
            'disbursed',
        ];

        if ($status !== null && $status !== '') {
            if (!in_array($status, $allowedStatuses, true)) {
                throw new InvalidArgumentException(
                    'Filter status pengajuan tidak valid.'
                );
            }

            $builder->where('l.status', $status);
        }

        return $builder
            ->orderBy('l.created_at', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Simulasi pinjaman berdasarkan produk.
     */
    public function simulate(
        int $productId,
        string $principal,
        int $termMonths,
        string $applicationDate
    ): array {
        if ($productId <= 0) {
            throw new InvalidArgumentException(
                'Produk pinjaman tidak valid.'
            );
        }

        $product = $this->db->table('loan_products')
            ->where('id', $productId)
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        if ($product === null) {
            throw new RuntimeException(
                'Produk pinjaman tidak ditemukan atau tidak aktif.'
            );
        }

        $principal = $this->normalizeMoney($principal);

        if (
            bccomp($principal, (string) $product['min_amount'], 2) < 0
            || bccomp($principal, (string) $product['max_amount'], 2) > 0
        ) {
            throw new InvalidArgumentException(
                'Jumlah pinjaman berada di luar batas produk.'
            );
        }

        if (
            $termMonths < (int) $product['min_term_months']
            || $termMonths > (int) $product['max_term_months']
        ) {
            throw new InvalidArgumentException(
                'Jangka waktu tidak sesuai ketentuan produk.'
            );
        }

        return $this->calculator->simulate(
            $principal,
            (string) $product['interest_rate'],
            $termMonths,
            (string) $product['interest_method'],
            $applicationDate
        );
    }

    /**
     * Mengunci baris pengajuan selama transaksi.
     */
    private function lockLoan(int $loanId): ?array
    {
        return $this->db->query(
            'SELECT *
             FROM loans
             WHERE id = ?
             LIMIT 1
             FOR UPDATE',
            [$loanId]
        )->getRowArray();
    }

    /**
     * Membuat nomor pengajuan.
     */
    private function generateLoanNumber(): string
    {
        $date = date('Ymd');

        $row = $this->db->query(
            'SELECT COUNT(*) AS total
             FROM loans
             WHERE loan_no LIKE ?',
            ['PJM-' . $date . '-%']
        )->getRowArray();

        $sequence = ((int) ($row['total'] ?? 0)) + 1;

        do {
            $number = 'PJM-' . $date . '-' . str_pad(
                (string) $sequence,
                5,
                '0',
                STR_PAD_LEFT
            );

            $exists = $this->db->table('loans')
                ->where('loan_no', $number)
                ->countAllResults();

            if ($exists > 0) {
                $sequence++;
            }
        } while ($exists > 0);

        return $number;
    }

    /**
     * Validasi nominal tanpa floating point.
     */
    private function normalizeMoney(string $value): string
    {
        $value = trim($value);

        if (!preg_match('/^\d{1,17}(?:\.\d{1,2})?$/', $value)) {
            throw new InvalidArgumentException(
                'Format nominal pinjaman tidak valid.'
            );
        }

        if (!function_exists('bcadd')) {
            throw new RuntimeException(
                'Ekstensi BCMath belum aktif.'
            );
        }

        return bcadd($value, '0', 2);
    }

    private function validateDate(string $date): void
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (
            $parsed === false
            || $parsed->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException(
                'Tanggal pengajuan tidak valid.'
            );
        }
    }

    /**
     * Transaksi database dengan rollback otomatis.
     */
    private function transaction(callable $callback): mixed
    {
        $this->db->transBegin();

        try {
            $result = $callback();

            if ($this->db->transStatus() === false) {
                throw new DatabaseException(
                    'Transaksi database gagal.'
                );
            }

            $this->db->transCommit();

            return $result;
        } catch (Throwable $exception) {
            $this->db->transRollback();

            throw $exception;
        }
    }
}
