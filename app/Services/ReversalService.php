<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class ReversalService
{
    private readonly BaseConnection $db;
    private readonly JournalService $journalService;
    private readonly ActivityLogService $activityLogService;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
        $this->journalService = new JournalService($this->db);
        $this->activityLogService = new ActivityLogService($this->db);
    }

    /**
     * Mengambil daftar jurnal posted yang memenuhi syarat untuk dibalik.
     */
    public function getReversibleJournals(int $limit = 50): array
    {
        return $this->db->query(
            "SELECT je.*, u.name AS created_by_name
             FROM journal_entries je
             LEFT JOIN users u ON u.id = je.created_by
             WHERE je.status = 'posted'
               AND je.reversal_of_id IS NULL
               AND je.source_type IN ('SAVINGS_TRANSACTION', 'LOAN_REPAYMENT')
               AND NOT EXISTS (
                   SELECT 1 FROM journal_entries rev WHERE rev.reversal_of_id = je.id
               )
             ORDER BY je.id DESC
             LIMIT ?",
            [$limit]
        )->getResultArray();
    }

    /**
     * Mengeksekusi pembalikan transaksi operasional beserta jurnal akuntansinya (FR-REV-01 & FR-REV-02).
     */
    public function executeReversal(
        int $journalEntryId,
        string $reversalDate,
        int $actorId,
        string $reason
    ): array {
        $reason = trim($reason);

        if ($journalEntryId <= 0 || $actorId <= 0) {
            throw new InvalidArgumentException('Parameter reversal tidak valid.');
        }

        if ($reason === '') {
            throw new InvalidArgumentException('Alasan pembatalan (reversal) wajib diisi.');
        }

        if (!$this->db->transBegin()) {
            throw new RuntimeException('Gagal memulai transaksi database.');
        }

        try {
            // 1. Kunci jurnal asli
            $journal = $this->db->query(
                'SELECT * FROM journal_entries WHERE id = ? LIMIT 1 FOR UPDATE',
                [$journalEntryId]
            )->getRowArray();

            if ($journal === null || $journal['status'] !== 'posted') {
                throw new RuntimeException('Jurnal tidak ditemukan atau belum berstatus posted.');
            }

            if ($journal['reversal_of_id'] !== null) {
                throw new RuntimeException('Jurnal pembalik tidak dapat dibalik kembali.');
            }

            // 2. Pastikan belum pernah dibalik sebelumnya (FR-REV-02)
            $alreadyReversed = $this->db->table('journal_entries')
                ->where('reversal_of_id', $journalEntryId)
                ->countAllResults();

            if ($alreadyReversed > 0) {
                throw new RuntimeException('Transaksi ini sudah pernah dibalik sebelumnya.');
            }

            // 3. Jalankan pembalikan berdasarkan sumber transaksi
            $sourceType = (string) ($journal['source_type'] ?? '');
            $sourceId = (int) ($journal['source_id'] ?? 0);

            if ($sourceType === 'SAVINGS_TRANSACTION') {
                $this->reverseSavingsTransaction($sourceId, $actorId, $reason);
            } elseif ($sourceType === 'LOAN_REPAYMENT') {
                $this->reverseLoanRepayment($sourceId, $actorId, $reason);
            } else {
                throw new RuntimeException('Jenis transaksi (' . $sourceType . ') tidak mendukung reversal otomatis.');
            }

            // 4. Buat jurnal pembalik melalui JournalService
            $reversalJournal = $this->journalService->reverse(
                $journalEntryId,
                $reversalDate,
                $actorId,
                $reason
            );

            // 5. Catat ke Audit Trail (FR-REV-01 & 6.15)
            $this->activityLogService->record(
                $actorId,
                'reversal.executed',
                'accounting',
                sprintf(
                    'Reversal jurnal %s menjadi %s (Sumber: %s #%d). Alasan: %s',
                    $journal['entry_no'],
                    $reversalJournal['entry_no'],
                    $sourceType,
                    $sourceId,
                    $reason
                ),
                'JOURNAL_ENTRY',
                (int) $reversalJournal['id']
            );

            if (!$this->db->transStatus()) {
                throw new RuntimeException('Status transaksi database gagal.');
            }

            $this->db->transCommit();

            return $reversalJournal;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Membalik transaksi simpanan (setoran/penarikan) & memeriksa kecukupan saldo (transaksi turunan).
     */
    private function reverseSavingsTransaction(int $transactionId, int $actorId, string $reason): void
    {
        $trx = $this->db->query(
            'SELECT * FROM savings_transactions WHERE id = ? LIMIT 1 FOR UPDATE',
            [$transactionId]
        )->getRowArray();

        if ($trx === null || $trx['status'] !== 'posted') {
            throw new RuntimeException('Transaksi simpanan tidak ditemukan atau belum posted.');
        }

        $account = $this->db->query(
            'SELECT * FROM savings_accounts WHERE id = ? LIMIT 1 FOR UPDATE',
            [(int) $trx['savings_account_id']]
        )->getRowArray();

        if ($account === null) {
            throw new RuntimeException('Rekening simpanan anggota tidak ditemukan.');
        }

        $currentBalance = (string) $account['balance'];
        $amount = (string) $trx['amount'];

        if ($trx['transaction_type'] === 'deposit') {
            // Cek transaksi turunan: jika dana setoran sudah ditarik anggota, tolak reversal
            if (bccomp($currentBalance, $amount, 2) < 0) {
                throw new RuntimeException(
                    'Setoran tidak dapat dibalik karena sebagian saldo sudah ditarik anggota (transaksi turunan).'
                );
            }
            $newBalance = bcsub($currentBalance, $amount, 2);
        } elseif ($trx['transaction_type'] === 'withdrawal') {
            $newBalance = bcadd($currentBalance, $amount, 2);
        } else {
            throw new RuntimeException('Tipe transaksi simpanan tidak valid untuk dibalik.');
        }

        $now = date('Y-m-d H:i:s');

        // Perbarui saldo rekening simpanan
        $this->db->table('savings_accounts')
            ->where('id', (int) $account['id'])
            ->update([
                'balance' => $newBalance,
                'updated_at' => $now,
            ]);

        // Tandai transaksi simpanan sebagai reversed tanpa menghapus data asli (Immutability)
        $this->db->table('savings_transactions')
            ->where('id', $transactionId)
            ->update([
                'status' => 'reversed',
                'voided_by' => $actorId,
                'voided_at' => $now,
                'description' => trim((string) $trx['description']) . ' [REVERSED: ' . $reason . ']',
                'updated_at' => $now,
            ]);
    }

    /**
     * Membalik pembayaran angsuran & mengembalikan kewajiban pokok/bunga/denda pada jadwal angsuran.
     */
    private function reverseLoanRepayment(int $paymentId, int $actorId, string $reason): void
    {
        $payment = $this->db->query(
            'SELECT * FROM loan_payments WHERE id = ? LIMIT 1 FOR UPDATE',
            [$paymentId]
        )->getRowArray();

        if ($payment === null || $payment['status'] !== 'posted') {
            throw new RuntimeException('Data pembayaran angsuran tidak ditemukan atau belum posted.');
        }

        $loanId = (int) $payment['loan_id'];

        // Cek transaksi turunan: pastikan tidak ada pembayaran lebih baru di atas pinjaman ini
        $newerPayment = $this->db->query(
            "SELECT id FROM loan_payments
             WHERE loan_id = ? AND id > ? AND status = 'posted'
             LIMIT 1",
            [$loanId, $paymentId]
        )->getRowArray();

        if ($newerPayment !== null) {
            throw new RuntimeException(
                'Pembayaran ini tidak dapat dibalik karena sudah ada pembayaran angsuran berikutnya (balik dari pembayaran terbaru terlebih dahulu).'
            );
        }

        $loan = $this->db->query(
            'SELECT * FROM loans WHERE id = ? LIMIT 1 FOR UPDATE',
            [$loanId]
        )->getRowArray();

        if ($loan === null) {
            throw new RuntimeException('Data pinjaman tidak ditemukan.');
        }

        // Ambil rincian alokasi pembayaran (denda, bunga, pokok)
        $allocations = $this->db->table('loan_payment_allocations')
            ->where('loan_payment_id', $paymentId)
            ->get()
            ->getResultArray();

        $now = date('Y-m-d H:i:s');

        foreach ($allocations as $alloc) {
            $type = (string) $alloc['allocation_type'];
            $allocAmount = (string) $alloc['amount'];

            if ($type === 'fine' && $alloc['loan_fine_id'] !== null) {
                $fine = $this->db->query(
                    'SELECT * FROM loan_fines WHERE id = ? LIMIT 1 FOR UPDATE',
                    [(int) $alloc['loan_fine_id']]
                )->getRowArray();

                if ($fine !== null) {
                    $newPaidFine = bcsub((string) $fine['paid_amount'], $allocAmount, 2);
                    if (bccomp($newPaidFine, '0.00', 2) < 0) {
                        $newPaidFine = '0.00';
                    }
                    $fineStatus = bccomp($newPaidFine, '0.00', 2) === 0 ? 'unpaid' : 'partial';

                    $this->db->table('loan_fines')
                        ->where('id', (int) $fine['id'])
                        ->update([
                            'paid_amount' => $newPaidFine,
                            'status' => $fineStatus,
                            'updated_at' => $now,
                        ]);
                }
            } elseif (in_array($type, ['interest', 'principal'], true) && $alloc['loan_installment_id'] !== null) {
                $inst = $this->db->query(
                    'SELECT * FROM loan_installments WHERE id = ? LIMIT 1 FOR UPDATE',
                    [(int) $alloc['loan_installment_id']]
                )->getRowArray();
                if ($inst !== null) {
                    $paidInterest = (string) $inst['paid_interest'];
                    $paidPrincipal = (string) $inst['paid_principal'];
                    if ($type === 'interest') {
                        $paidInterest = bcsub($paidInterest, $allocAmount, 2);
                        if (bccomp($paidInterest, '0.00', 2) < 0) {
                            $paidInterest = '0.00';
                        }
                    } else {
                        $paidPrincipal = bcsub($paidPrincipal, $allocAmount, 2);
                        if (bccomp($paidPrincipal, '0.00', 2) < 0) {
                            $paidPrincipal = '0.00';
                        }
                    }
                    $totalPaid = bcadd($paidInterest, $paidPrincipal, 2);
                    $instStatus = bccomp($totalPaid, '0.00', 2) === 0 ? 'unpaid' : 'partial';
                    $this->db->table('loan_installments')
                        ->where('id', (int) $inst['id'])
                        ->update([
                            'paid_interest' => $paidInterest,
                            'paid_principal' => $paidPrincipal,
                            'status' => $instStatus,
                            'paid_at' => null,
                            'updated_at' => $now,
                        ]);
                }
            }
        }
        // Kembalikan sisa pokok pinjaman (outstanding_principal)
        $restoredPrincipal = bcadd(
            (string) $loan['outstanding_principal'],
            (string) $payment['allocated_principal'],
            2
        );
        $this->db->table('loans')
            ->where('id', $loanId)
            ->update([
                'outstanding_principal' => $restoredPrincipal,
                'status' => 'disbursed',
                'updated_at' => $now,
            ]);
        // Tandai pembayaran sebagai reversed tanpa menghapus baris asli
        $this->db->table('loan_payments')
            ->where('id', $paymentId)
            ->update([
                'status' => 'reversed',
                'description' => trim((string) $payment['description']) . ' [REVERSED: ' . $reason . ']',
                'updated_at' => $now,
            ]);
    }
}
