<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class LoanRepaymentService
{
    private const SOURCE_TYPE = 'LOAN_REPAYMENT';

    private BaseConnection $db;
    private JournalService $journalService;
    private ActivityLogService $activityLogService;
    private FineAssessmentService $fineAssessmentService;

    public function __construct(
        ?BaseConnection $db = null,
        ?JournalService $journalService = null,
        ?ActivityLogService $activityLogService = null,
        ?FineAssessmentService $fineAssessmentService = null
    ) {
        $this->db = $db ?? Database::connect();

        $this->journalService = $journalService
            ?? new JournalService($this->db);

        $this->activityLogService = $activityLogService
            ?? new ActivityLogService($this->db);

        $this->fineAssessmentService = $fineAssessmentService
            ?? new FineAssessmentService($this->db);
    }

    /**
     * Memproses pembayaran secara atomik.
     *
     * Prioritas alokasi:
     * Denda -> Bunga -> Pokok.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function pay(array $payload): array
    {
        $this->assertBcMath();

        $loanId = (int) ($payload['loan_id'] ?? 0);
        $actorId = (int) ($payload['actor_id'] ?? 0);
        $amount = $this->decimal($payload['amount'] ?? null);

        $paymentMethod = strtolower(trim(
            (string) ($payload['payment_method'] ?? '')
        ));

        $paymentDate = trim(
            (string) ($payload['payment_date'] ?? '')
        );

        $idempotencyKey = trim(
            (string) ($payload['idempotency_key'] ?? '')
        );

        $referenceNo = trim(
            (string) ($payload['reference_no'] ?? '')
        );

        $description = trim(
            (string) ($payload['description'] ?? '')
        );

        if ($loanId <= 0 || $actorId <= 0) {
            throw new InvalidArgumentException(
                'Data pinjaman atau pengguna pembayaran tidak valid.'
            );
        }

        if (bccomp($amount, '0.00', 2) <= 0) {
            throw new InvalidArgumentException(
                'Nominal pembayaran harus lebih besar dari nol.'
            );
        }

        if (!in_array($paymentMethod, ['cash', 'bank'], true)) {
            throw new InvalidArgumentException(
                'Metode pembayaran hanya boleh cash atau bank.'
            );
        }

        $this->validateDate($paymentDate);

        if (
            $idempotencyKey === ''
            || strlen($idempotencyKey) > 100
        ) {
            throw new InvalidArgumentException(
                'Kunci transaksi pembayaran tidak valid.'
            );
        }

        if (strlen($referenceNo) > 100) {
            throw new InvalidArgumentException(
                'Nomor referensi maksimal 100 karakter.'
            );
        }

        try {
            return $this->transaction(function () use (
                $loanId,
                $actorId,
                $amount,
                $paymentMethod,
                $paymentDate,
                $idempotencyKey,
                $referenceNo,
                $description
            ): array {
                /*
                 * Lock pinjaman terlebih dahulu.
                 *
                 * Request pembayaran untuk pinjaman yang sama
                 * diproses secara berurutan.
                 */
                $loan = $this->db->query(
                    'SELECT
                        l.id,
                        l.loan_no,
                        l.member_id,
                        l.status,
                        l.disbursed_at,
                        l.outstanding_principal,
                        m.full_name
                     FROM loans l
                     INNER JOIN members m ON m.id = l.member_id
                     WHERE l.id = ?
                     LIMIT 1
                     FOR UPDATE',
                    [$loanId]
                )->getRowArray();

                if ($loan === null) {
                    throw new RuntimeException(
                        'Data pinjaman tidak ditemukan.'
                    );
                }

                /*
                 * Periksa idempotency key menggunakan locking read.
                 */
                $existing = $this->findExistingPayment(
                    $idempotencyKey,
                    true
                );

                if ($existing !== null) {
                    $this->assertMatchingIdempotencyRequest(
                        $existing,
                        $loanId,
                        $amount,
                        $paymentMethod,
                        $paymentDate,
                        $referenceNo,
                        $description
                    );

                    $this->assertExistingPaymentPosted($existing);

                    return $this->formatExistingPayment($existing);
                }

                if (empty($loan['disbursed_at'])) {
                    throw new RuntimeException(
                        'Pinjaman belum pernah dicairkan.'
                    );
                }

                /*
                 * Penilaian denda otomatis hanya untuk tanggal hari ini.
                 *
                 * Pembayaran historis tidak boleh menghitung ulang
                 * denda menggunakan saldo kewajiban saat ini.
                 *
                 * Metode ini berjalan di dalam transaksi pembayaran
                 * dan menggunakan koneksi database yang sama.
                 */
                $today = $this->today();

                if ($paymentDate === $today) {
                    $this->fineAssessmentService
                        ->assessLoanFinesForPayment(
                            $loanId,
                            $paymentDate,
                            $actorId
                        );
                }

                /*
                 * Ambil dan kunci seluruh jadwal angsuran.
                 */
                $allInstallments = $this->lockInstallments($loanId);

                /*
                 * Hanya angsuran yang sudah jatuh tempo
                 * dan masih memiliki kewajiban yang dialokasikan.
                 */
                $installments = array_values(array_filter(
                    $allInstallments,
                    static fn (array $row): bool =>
                    in_array(
                        $row['status'],
                        ['unpaid', 'partial'],
                        true
                    )
                        && $row['due_date'] <= $paymentDate
                ));

                /*
                 * Ambil denda yang masih harus dibayar.
                 */
                $fines = $this->lockOutstandingFines(
                    $loanId,
                    $paymentDate
                );

                /*
                 * Pinjaman boleh memiliki kewajiban denda saja.
                 * Karena itu, tidak boleh hanya bergantung
                 * pada outstanding_principal.
                 */
                if ($installments === [] && $fines === []) {
                    throw new RuntimeException(
                        'Tidak ada kewajiban jatuh tempo yang dapat dibayar.'
                    );
                }

                $fineAllocations = [];
                $interestAllocations = [];
                $principalAllocations = [];

                $remainingPayment = $amount;

                /*
                 * PRIORITAS 1: DENDA
                 */
                foreach ($fines as $fine) {
                    if (
                        bccomp($remainingPayment, '0.00', 2) <= 0
                    ) {
                        break;
                    }

                    $fineOutstanding = bcsub(
                        (string) $fine['assessed_amount'],
                        (string) $fine['paid_amount'],
                        2
                    );

                    if (
                        bccomp($fineOutstanding, '0.00', 2) <= 0
                    ) {
                        continue;
                    }

                    $allocated = $this->minDecimal(
                        $remainingPayment,
                        $fineOutstanding
                    );

                    $fineAllocations[] = [
                        'loan_fine_id' => (int) $fine['id'],
                        'amount' => $allocated,
                    ];

                    $remainingPayment = bcsub(
                        $remainingPayment,
                        $allocated,
                        2
                    );
                }

                /*
                 * PRIORITAS 2: BUNGA
                 */
                foreach ($installments as $installment) {
                    if (
                        bccomp($remainingPayment, '0.00', 2) <= 0
                    ) {
                        break;
                    }

                    $interestOutstanding = bcsub(
                        (string) $installment['interest_amount'],
                        (string) $installment['paid_interest'],
                        2
                    );

                    if (
                        bccomp($interestOutstanding, '0.00', 2) <= 0
                    ) {
                        continue;
                    }

                    $allocated = $this->minDecimal(
                        $remainingPayment,
                        $interestOutstanding
                    );

                    $interestAllocations[] = [
                        'loan_installment_id' =>
                        (int) $installment['id'],
                        'amount' => $allocated,
                    ];

                    $remainingPayment = bcsub(
                        $remainingPayment,
                        $allocated,
                        2
                    );
                }

                /*
                 * PRIORITAS 3: POKOK
                 */
                foreach ($installments as $installment) {
                    if (
                        bccomp($remainingPayment, '0.00', 2) <= 0
                    ) {
                        break;
                    }

                    $principalOutstanding = bcsub(
                        (string) $installment['principal_amount'],
                        (string) $installment['paid_principal'],
                        2
                    );

                    if (
                        bccomp($principalOutstanding, '0.00', 2) <= 0
                    ) {
                        continue;
                    }

                    $allocated = $this->minDecimal(
                        $remainingPayment,
                        $principalOutstanding
                    );

                    $principalAllocations[] = [
                        'loan_installment_id' =>
                        (int) $installment['id'],
                        'amount' => $allocated,
                    ];

                    $remainingPayment = bcsub(
                        $remainingPayment,
                        $allocated,
                        2
                    );
                }

                /*
                 * Kelebihan pembayaran tidak diperbolehkan.
                 */
                if (
                    bccomp($remainingPayment, '0.00', 2) > 0
                ) {
                    throw new RuntimeException(
                        'Pembayaran melebihi total kewajiban yang '
                            . 'sudah jatuh tempo. Kelebihan pembayaran '
                            . 'tidak diperbolehkan.'
                    );
                }

                $allocatedFine = $this->sumAllocations(
                    $fineAllocations
                );

                $allocatedInterest = $this->sumAllocations(
                    $interestAllocations
                );

                $allocatedPrincipal = $this->sumAllocations(
                    $principalAllocations
                );

                $totalAllocated = bcadd(
                    bcadd(
                        $allocatedFine,
                        $allocatedInterest,
                        2
                    ),
                    $allocatedPrincipal,
                    2
                );

                if (
                    bccomp($totalAllocated, $amount, 2) !== 0
                ) {
                    throw new RuntimeException(
                        'Total alokasi pembayaran tidak sama '
                            . 'dengan nominal transaksi.'
                    );
                }

                $paymentNo = $this->generatePaymentNumber(
                    $paymentDate
                );

                $now = $this->now();

                /*
                 * Buat transaksi pembayaran dalam status draft.
                 */
                $inserted = $this->db
                    ->table('loan_payments')
                    ->insert([
                        'payment_no' => $paymentNo,
                        'loan_id' => $loanId,
                        'member_id' => (int) $loan['member_id'],
                        'payment_date' => $paymentDate . ' 00:00:00',
                        'total_amount' => $amount,
                        'allocated_fine' => $allocatedFine,
                        'allocated_interest' => $allocatedInterest,
                        'allocated_principal' => $allocatedPrincipal,
                        'payment_method' => $paymentMethod,
                        'reference_no' => $referenceNo !== ''
                            ? $referenceNo
                            : null,
                        'idempotency_key' => $idempotencyKey,
                        'status' => 'draft',
                        'journal_entry_id' => null,
                        'description' => $description !== ''
                            ? $description
                            : null,
                        'created_by' => $actorId,
                        'posted_by' => null,
                        'posted_at' => null,
                        'reversal_of_id' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                if (!$inserted) {
                    throw new RuntimeException(
                        'Gagal membuat transaksi pembayaran.'
                    );
                }

                $paymentId = (int) $this->db->insertID();

                if ($paymentId <= 0) {
                    throw new RuntimeException(
                        'ID transaksi pembayaran tidak valid.'
                    );
                }

                /*
                 * Bentuk baris alokasi pembayaran.
                 */
                $allocationRows = [];

                foreach ($fineAllocations as $allocation) {
                    $allocationRows[] = [
                        'loan_payment_id' => $paymentId,
                        'loan_installment_id' => null,
                        'loan_fine_id' =>
                        $allocation['loan_fine_id'],
                        'allocation_type' => 'fine',
                        'amount' => $allocation['amount'],
                        'created_at' => $now,
                    ];
                }

                foreach ($interestAllocations as $allocation) {
                    $allocationRows[] = [
                        'loan_payment_id' => $paymentId,
                        'loan_installment_id' =>
                        $allocation['loan_installment_id'],
                        'loan_fine_id' => null,
                        'allocation_type' => 'interest',
                        'amount' => $allocation['amount'],
                        'created_at' => $now,
                    ];
                }

                foreach ($principalAllocations as $allocation) {
                    $allocationRows[] = [
                        'loan_payment_id' => $paymentId,
                        'loan_installment_id' =>
                        $allocation['loan_installment_id'],
                        'loan_fine_id' => null,
                        'allocation_type' => 'principal',
                        'amount' => $allocation['amount'],
                        'created_at' => $now,
                    ];
                }

                if ($allocationRows === []) {
                    throw new RuntimeException(
                        'Tidak ada alokasi pembayaran yang terbentuk.'
                    );
                }

                $insertedAllocations = $this->db
                    ->table('loan_payment_allocations')
                    ->insertBatch($allocationRows);

                if (
                    $insertedAllocations === false
                    || $insertedAllocations !== count($allocationRows)
                ) {
                    throw new RuntimeException(
                        'Penyimpanan alokasi pembayaran tidak lengkap.'
                    );
                }

                /*
                 * Perbarui saldo denda.
                 */
                $this->updateFineBalances($fineAllocations);

                /*
                 * Perbarui angsuran hanya jika ada alokasi bunga
                 * atau pokok. Pembayaran denda saja tidak perlu
                 * mengubah proyeksi saldo angsuran.
                 */
                if (
                    $interestAllocations !== []
                    || $principalAllocations !== []
                ) {
                    $this->updateInstallmentBalances(
                        $allInstallments,
                        $interestAllocations,
                        $principalAllocations
                    );
                }

                /*
                 * Perbarui sisa pokok pinjaman.
                 */
                if (
                    bccomp($allocatedPrincipal, '0.00', 2) > 0
                ) {
                    $newOutstanding = bcsub(
                        (string) $loan['outstanding_principal'],
                        $allocatedPrincipal,
                        2
                    );

                    if (
                        bccomp($newOutstanding, '0.00', 2) < 0
                    ) {
                        throw new RuntimeException(
                            'Pembayaran pokok melebihi sisa pokok pinjaman.'
                        );
                    }

                    $updatedLoan = $this->db
                        ->table('loans')
                        ->where('id', $loanId)
                        ->update([
                            'outstanding_principal' => $newOutstanding,
                            'updated_at' => $now,
                        ]);

                    if (
                        !$updatedLoan
                        || $this->db->affectedRows() !== 1
                    ) {
                        throw new RuntimeException(
                            'Gagal memperbarui sisa pokok pinjaman.'
                        );
                    }
                }

                /*
                 * JURNAL DOUBLE-ENTRY
                 *
                 * Debit:
                 *   Kas / Bank
                 *
                 * Kredit:
                 *   Pendapatan Denda
                 *   Pendapatan Bunga
                 *   Piutang Pinjaman
                 */
                $fundingMapping = $paymentMethod === 'cash'
                    ? 'CASH_DEFAULT'
                    : 'BANK_DEFAULT';

                $fundingAccountId = $this->mappedAccountId(
                    $fundingMapping
                );

                $journalLines = [
                    [
                        'account_id' => $fundingAccountId,
                        'description' => 'Penerimaan pembayaran angsuran '
                            . $loan['loan_no'],
                        'debit' => $amount,
                        'credit' => '0.00',
                    ],
                ];

                if (
                    bccomp($allocatedFine, '0.00', 2) > 0
                ) {
                    $journalLines[] = [
                        'account_id' => $this->mappedAccountId(
                            'FINE_REVENUE'
                        ),
                        'description' => 'Pendapatan denda pinjaman '
                            . $loan['loan_no'],
                        'debit' => '0.00',
                        'credit' => $allocatedFine,
                    ];
                }

                if (
                    bccomp($allocatedInterest, '0.00', 2) > 0
                ) {
                    $journalLines[] = [
                        'account_id' => $this->mappedAccountId(
                            'INTEREST_REVENUE'
                        ),
                        'description' => 'Pendapatan bunga pinjaman '
                            . $loan['loan_no'],
                        'debit' => '0.00',
                        'credit' => $allocatedInterest,
                    ];
                }

                if (
                    bccomp($allocatedPrincipal, '0.00', 2) > 0
                ) {
                    $journalLines[] = [
                        'account_id' => $this->mappedAccountId(
                            'LOAN_RECEIVABLE'
                        ),
                        'description' => 'Pengurangan piutang pokok pinjaman '
                            . $loan['loan_no'],
                        'debit' => '0.00',
                        'credit' => $allocatedPrincipal,
                    ];
                }

                $journal = $this->journalService->post([
                    'entry_date' => $paymentDate,
                    'source_type' => self::SOURCE_TYPE,
                    'source_id' => $paymentId,
                    'description' => 'Pembayaran angsuran pinjaman '
                        . $loan['loan_no']
                        . ' - '
                        . $loan['full_name'],
                    'created_by' => $actorId,
                    'posted_by' => $actorId,
                    'lines' => $journalLines,
                ]);

                if (
                    empty($journal['id'])
                    || empty($journal['entry_no'])
                    || ($journal['status'] ?? null) !== 'posted'
                ) {
                    throw new RuntimeException(
                        'Jurnal pembayaran belum berhasil diposting.'
                    );
                }

                /*
                 * Finalisasi pembayaran.
                 */
                $updatedPayment = $this->db
                    ->table('loan_payments')
                    ->where('id', $paymentId)
                    ->where('status', 'draft')
                    ->update([
                        'journal_entry_id' => (int) $journal['id'],
                        'status' => 'posted',
                        'posted_by' => $actorId,
                        'posted_at' => $now,
                        'updated_at' => $now,
                    ]);

                if (
                    !$updatedPayment
                    || $this->db->affectedRows() !== 1
                ) {
                    throw new RuntimeException(
                        'Gagal menghubungkan jurnal dengan pembayaran.'
                    );
                }

                /*
                 * Activity log menggunakan koneksi database yang sama.
                 */
                $activityLogId = $this->activityLogService->record(
                    $actorId,
                    'financial.posted',
                    'loan_repayments',
                    sprintf(
                        'Pembayaran pinjaman %s sebesar Rp %s. '
                            . 'Alokasi denda Rp %s, bunga Rp %s, pokok Rp %s. '
                            . 'Nomor pembayaran: %s.',
                        $loan['loan_no'],
                        $amount,
                        $allocatedFine,
                        $allocatedInterest,
                        $allocatedPrincipal,
                        $paymentNo
                    ),
                    self::SOURCE_TYPE,
                    $paymentId
                );

                if ($activityLogId <= 0) {
                    throw new RuntimeException(
                        'Gagal mencatat aktivitas pembayaran.'
                    );
                }

                if ($this->db->transStatus() === false) {
                    throw new RuntimeException(
                        'Transaksi pembayaran gagal disimpan secara utuh.'
                    );
                }

                return [
                    'success' => true,
                    'payment_id' => $paymentId,
                    'payment_no' => $paymentNo,
                    'loan_id' => $loanId,
                    'loan_no' => (string) $loan['loan_no'],
                    'member_name' => (string) $loan['full_name'],
                    'total_amount' => $amount,
                    'allocated_fine' => $allocatedFine,
                    'allocated_interest' => $allocatedInterest,
                    'allocated_principal' => $allocatedPrincipal,
                    'journal_entry_id' => (int) $journal['id'],
                    'journal_entry_no' => (string) $journal['entry_no'],
                    'status' => 'posted',
                    'idempotent_replay' => false,
                ];
            });
        } catch (Throwable $exception) {
            /*
             * Transaction sudah rollback.
             *
             * Periksa apakah request lain berhasil commit
             * menggunakan idempotency key yang sama.
             */
            try {
                $existing = $this->findExistingPayment(
                    $idempotencyKey,
                    false
                );
            } catch (Throwable) {
                throw $exception;
            }

            if ($existing === null) {
                throw $exception;
            }

            $this->assertMatchingIdempotencyRequest(
                $existing,
                $loanId,
                $amount,
                $paymentMethod,
                $paymentDate,
                $referenceNo,
                $description
            );

            $this->assertExistingPaymentPosted($existing);

            return $this->formatExistingPayment($existing);
        }
    }

    /**
     * Memastikan transaksi dan jurnal yang ditemukan sudah posted.
     *
     * @param array<string, mixed> $payment
     */
    private function assertExistingPaymentPosted(array $payment): void
    {
        if ((string) ($payment['status'] ?? '') !== 'posted') {
            throw new RuntimeException(
                'Transaksi dengan kunci tersebut belum berstatus posted.'
            );
        }

        if (
            empty($payment['journal_entry_id'])
            || (string) ($payment['journal_status'] ?? '') !== 'posted'
        ) {
            throw new RuntimeException(
                'Pembayaran ditemukan, tetapi jurnalnya belum berstatus posted.'
            );
        }
    }

    /**
     * Membaca transaksi berdasarkan idempotency key.
     *
     * @return array<string, mixed>|null
     */
    private function findExistingPayment(
        string $idempotencyKey,
        bool $forUpdate
    ): ?array {
        $sql = 'SELECT id
                FROM loan_payments
                WHERE idempotency_key = ?
                LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $row = $this->db->query(
            $sql,
            [$idempotencyKey]
        )->getRowArray();

        if ($row === null) {
            return null;
        }

        $detailSql = 'SELECT
                        p.*,
                        l.loan_no,
                        m.full_name,
                        je.entry_no AS journal_entry_no,
                        je.status AS journal_status
                      FROM loan_payments p
                      INNER JOIN loans l ON l.id = p.loan_id
                      INNER JOIN members m ON m.id = p.member_id
                      LEFT JOIN journal_entries je
                        ON je.id = p.journal_entry_id
                      WHERE p.id = ?
                      LIMIT 1';

        if ($forUpdate) {
            $detailSql .= ' FOR UPDATE';
        }

        return $this->db->query(
            $detailSql,
            [(int) $row['id']]
        )->getRowArray();
    }

    /**
     * Memastikan key tidak digunakan untuk request berbeda.
     *
     * @param array<string, mixed> $payment
     */
    private function assertMatchingIdempotencyRequest(
        array $payment,
        int $loanId,
        string $amount,
        string $paymentMethod,
        string $paymentDate,
        string $referenceNo,
        string $description
    ): void {
        $sameRequest =
            (int) $payment['loan_id'] === $loanId
            && bccomp(
                (string) $payment['total_amount'],
                $amount,
                2
            ) === 0
            && substr(
                (string) $payment['payment_date'],
                0,
                10
            ) === $paymentDate
            && (string) $payment['payment_method'] === $paymentMethod
            && trim((string) ($payment['reference_no'] ?? ''))
            === $referenceNo
            && trim((string) ($payment['description'] ?? ''))
            === $description;

        if (!$sameRequest) {
            throw new RuntimeException(
                'Kunci transaksi sudah digunakan untuk data pembayaran berbeda.'
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function lockInstallments(int $loanId): array
    {
        return $this->db->query(
            'SELECT *
             FROM loan_installments
             WHERE loan_id = ?
             ORDER BY installment_number ASC, id ASC
             FOR UPDATE',
            [$loanId]
        )->getResultArray();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function lockOutstandingFines(
        int $loanId,
        string $paymentDate
    ): array {
        return $this->db->query(
            'SELECT f.*
             FROM loan_fines f
             INNER JOIN loan_installments i
                ON i.id = f.loan_installment_id
             WHERE f.loan_id = ?
               AND f.assessment_date <= ?
               AND i.due_date <= ?
               AND f.status IN (?, ?)
             ORDER BY f.due_date ASC, f.assessment_date ASC, f.id ASC
             FOR UPDATE',
            [
                $loanId,
                $paymentDate,
                $paymentDate,
                'unpaid',
                'partial',
            ]
        )->getResultArray();
    }

    /**
     * @param array<int, array<string, mixed>> $allocations
     */
    private function updateFineBalances(array $allocations): void
    {
        $now = $this->now();

        foreach ($allocations as $allocation) {
            $fineId = (int) $allocation['loan_fine_id'];
            $amount = (string) $allocation['amount'];

            $fine = $this->db->query(
                'SELECT assessed_amount, paid_amount
                 FROM loan_fines
                 WHERE id = ?
                 LIMIT 1
                 FOR UPDATE',
                [$fineId]
            )->getRowArray();

            if ($fine === null) {
                throw new RuntimeException(
                    'Data denda tidak ditemukan saat pembaruan saldo.'
                );
            }

            $newPaid = bcadd(
                (string) $fine['paid_amount'],
                $amount,
                2
            );

            if (
                bccomp(
                    $newPaid,
                    (string) $fine['assessed_amount'],
                    2
                ) > 0
            ) {
                throw new RuntimeException(
                    'Pembayaran denda melebihi nilai denda yang ditetapkan.'
                );
            }

            $status = bccomp(
                $newPaid,
                (string) $fine['assessed_amount'],
                2
            ) === 0 ? 'paid' : 'partial';

            $updated = $this->db
                ->table('loan_fines')
                ->where('id', $fineId)
                ->update([
                    'paid_amount' => $newPaid,
                    'status' => $status,
                    'updated_at' => $now,
                ]);

            if (
                !$updated
                || $this->db->affectedRows() !== 1
            ) {
                throw new RuntimeException(
                    'Gagal memperbarui saldo denda.'
                );
            }
        }
    }

    /**
     * Memperbarui saldo angsuran dan proyeksi sisa pokok.
     *
     * @param array<int, array<string, mixed>> $installments
     * @param array<int, array<string, mixed>> $interestAllocations
     * @param array<int, array<string, mixed>> $principalAllocations
     */
    private function updateInstallmentBalances(
        array $installments,
        array $interestAllocations,
        array $principalAllocations
    ): void {
        $interestByInstallment = [];
        $principalByInstallment = [];

        foreach ($interestAllocations as $allocation) {
            $id = (int) $allocation['loan_installment_id'];

            $interestByInstallment[$id] = bcadd(
                $interestByInstallment[$id] ?? '0.00',
                (string) $allocation['amount'],
                2
            );
        }

        foreach ($principalAllocations as $allocation) {
            $id = (int) $allocation['loan_installment_id'];

            $principalByInstallment[$id] = bcadd(
                $principalByInstallment[$id] ?? '0.00',
                (string) $allocation['amount'],
                2
            );
        }

        $newPaidPrincipalByInstallment = [];
        $newPaidInterestByInstallment = [];

        foreach ($installments as $installment) {
            $id = (int) $installment['id'];

            $newPaidPrincipal = bcadd(
                (string) $installment['paid_principal'],
                $principalByInstallment[$id] ?? '0.00',
                2
            );

            $newPaidInterest = bcadd(
                (string) $installment['paid_interest'],
                $interestByInstallment[$id] ?? '0.00',
                2
            );

            if (
                bccomp(
                    $newPaidPrincipal,
                    (string) $installment['principal_amount'],
                    2
                ) > 0
                || bccomp(
                    $newPaidInterest,
                    (string) $installment['interest_amount'],
                    2
                ) > 0
            ) {
                throw new RuntimeException(
                    'Pembayaran melebihi kewajiban angsuran.'
                );
            }

            $newPaidPrincipalByInstallment[$id] = $newPaidPrincipal;
            $newPaidInterestByInstallment[$id] = $newPaidInterest;
        }

        /*
         * Proyeksi sisa pokok berdasarkan sisa kewajiban pokok
         * pada angsuran setelah nomor angsuran terkait.
         */
        $remainingByInstallment = [];

        foreach ($installments as $installment) {
            $currentNumber = (int) $installment['installment_number'];
            $remainingPrincipal = '0.00';

            foreach ($installments as $futureInstallment) {
                if (
                    (int) $futureInstallment['installment_number']
                    <= $currentNumber
                ) {
                    continue;
                }

                $futureId = (int) $futureInstallment['id'];

                $futureOutstanding = bcsub(
                    (string) $futureInstallment['principal_amount'],
                    $newPaidPrincipalByInstallment[$futureId],
                    2
                );

                $remainingPrincipal = bcadd(
                    $remainingPrincipal,
                    $futureOutstanding,
                    2
                );
            }

            $remainingByInstallment[(int) $installment['id']]
                = $remainingPrincipal;
        }

        $now = $this->now();

        foreach ($installments as $installment) {
            $id = (int) $installment['id'];

            $newPaidPrincipal =
                $newPaidPrincipalByInstallment[$id];

            $newPaidInterest =
                $newPaidInterestByInstallment[$id];

            $newRemainingPrincipal =
                $remainingByInstallment[$id];

            $isPaid =
                bccomp(
                    $newPaidPrincipal,
                    (string) $installment['principal_amount'],
                    2
                ) === 0
                && bccomp(
                    $newPaidInterest,
                    (string) $installment['interest_amount'],
                    2
                ) === 0;

            $hasPayment =
                bccomp($newPaidPrincipal, '0.00', 2) > 0
                || bccomp($newPaidInterest, '0.00', 2) > 0;

            $newStatus = $isPaid
                ? 'paid'
                : ($hasPayment ? 'partial' : 'unpaid');

            $newPaidAt = null;

            if ($isPaid) {
                $newPaidAt = !empty($installment['paid_at'])
                    ? $installment['paid_at']
                    : $now;
            }

            $changed =
                bccomp(
                    (string) $installment['paid_principal'],
                    $newPaidPrincipal,
                    2
                ) !== 0
                || bccomp(
                    (string) $installment['paid_interest'],
                    $newPaidInterest,
                    2
                ) !== 0
                || bccomp(
                    (string) $installment['remaining_principal'],
                    $newRemainingPrincipal,
                    2
                ) !== 0
                || (string) $installment['status'] !== $newStatus
                || (string) ($installment['paid_at'] ?? '')
                !== (string) ($newPaidAt ?? '');

            if (!$changed) {
                continue;
            }

            $updated = $this->db
                ->table('loan_installments')
                ->where('id', $id)
                ->update([
                    'paid_principal' => $newPaidPrincipal,
                    'paid_interest' => $newPaidInterest,
                    'remaining_principal' => $newRemainingPrincipal,
                    'status' => $newStatus,
                    'paid_at' => $newPaidAt,
                    'updated_at' => $now,
                ]);

            if (
                !$updated
                || $this->db->affectedRows() !== 1
            ) {
                throw new RuntimeException(
                    'Gagal memperbarui saldo angsuran nomor '
                        . $installment['installment_number'] . '.'
                );
            }
        }
    }

    private function mappedAccountId(string $mappingKey): int
    {
        $row = $this->db->query(
            'SELECT a.id
             FROM account_mappings am
             INNER JOIN accounts a ON a.id = am.account_id
             WHERE am.mapping_key = ?
               AND am.is_active = 1
               AND a.is_active = 1
               AND a.is_postable = 1
             LIMIT 1
             FOR UPDATE',
            [$mappingKey]
        )->getRowArray();

        if ($row === null) {
            throw new RuntimeException(
                'Mapping akun "' . $mappingKey
                    . '" belum tersedia atau tidak aktif.'
            );
        }

        return (int) $row['id'];
    }

    private function generatePaymentNumber(string $paymentDate): string
    {
        $datePart = str_replace('-', '', $paymentDate);

        return 'PAY-' . $datePart . '-'
            . strtoupper(bin2hex(random_bytes(5)));
    }

    /**
     * @param array<int, array<string, mixed>> $allocations
     */
    private function sumAllocations(array $allocations): string
    {
        $total = '0.00';

        foreach ($allocations as $allocation) {
            $total = bcadd(
                $total,
                (string) $allocation['amount'],
                2
            );
        }

        return $total;
    }

    private function minDecimal(
        string $first,
        string $second
    ): string {
        return bccomp($first, $second, 2) <= 0
            ? $first
            : $second;
    }

    private function decimal(mixed $value): string
    {
        if (!is_string($value) && !is_int($value)) {
            throw new InvalidArgumentException(
                'Nominal pembayaran harus berupa string atau integer.'
            );
        }

        $value = trim((string) $value);

        if (!preg_match('/^\d{1,17}(?:\.\d{1,2})?$/', $value)) {
            throw new InvalidArgumentException(
                'Format nominal pembayaran tidak valid.'
            );
        }

        return bcadd($value, '0', 2);
    }

    private function assertBcMath(): void
    {
        if (
            !function_exists('bcadd')
            || !function_exists('bcsub')
            || !function_exists('bccomp')
        ) {
            throw new RuntimeException(
                'Ekstensi BCMath wajib diaktifkan untuk pembayaran.'
            );
        }
    }

    private function validateDate(string $date): void
    {
        $parsed = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date,
            new DateTimeZone('Asia/Jakarta')
        );

        if (
            $parsed === false
            || $parsed->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException(
                'Tanggal pembayaran harus menggunakan format YYYY-MM-DD.'
            );
        }
    }

    private function today(): string
    {
        return (new DateTimeImmutable(
            'now',
            new DateTimeZone('Asia/Jakarta')
        ))->format('Y-m-d');
    }

    private function now(): string
    {
        return (new DateTimeImmutable(
            'now',
            new DateTimeZone('Asia/Jakarta')
        ))->format('Y-m-d H:i:s');
    }

    /**
     * @param array<string, mixed> $payment
     * @return array<string, mixed>
     */
    private function formatExistingPayment(array $payment): array
    {
        return [
            'success' => true,
            'payment_id' => (int) $payment['id'],
            'payment_no' => (string) $payment['payment_no'],
            'loan_id' => (int) $payment['loan_id'],
            'loan_no' => (string) $payment['loan_no'],
            'member_name' => (string) $payment['full_name'],
            'total_amount' => (string) $payment['total_amount'],
            'allocated_fine' => (string) $payment['allocated_fine'],
            'allocated_interest' => (string) $payment['allocated_interest'],
            'allocated_principal' => (string) $payment['allocated_principal'],
            'journal_entry_id' => (int) $payment['journal_entry_id'],
            'journal_entry_no' => (string) ($payment['journal_entry_no'] ?? ''
            ),
            'status' => (string) $payment['status'],
            'idempotent_replay' => true,
        ];
    }

    /**
     * @return mixed
     */
    private function transaction(callable $callback): mixed
    {
        if (!$this->db->transBegin()) {
            throw new RuntimeException(
                'Gagal memulai transaksi database pembayaran.'
            );
        }

        try {
            $result = $callback();

            if ($this->db->transStatus() === false) {
                throw new RuntimeException(
                    'Transaksi pembayaran gagal.'
                );
            }

            if (!$this->db->transCommit()) {
                throw new RuntimeException(
                    'Gagal melakukan commit pembayaran.'
                );
            }

            return $result;
        } catch (Throwable $exception) {
            $this->db->transRollback();

            throw $exception;
        }
    }
}
