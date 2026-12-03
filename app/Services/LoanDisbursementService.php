<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class LoanDisbursementService
{
    private const SOURCE_TYPE = 'LOAN_DISBURSEMENT';

    private const FUNDING_MAPPINGS = [
        'CASH_DEFAULT',
        'BANK_DEFAULT',
    ];

    private BaseConnection $db;
    private LoanCalculatorService $calculator;
    private JournalService $journalService;
    private ActivityLogService $activityLogService;

    public function __construct(
        ?BaseConnection $db = null,
        ?LoanCalculatorService $calculator = null,
        ?JournalService $journalService = null,
        ?ActivityLogService $activityLogService = null
    ) {
        $this->db = $db ?? Database::connect();
        $this->calculator = $calculator ?? new LoanCalculatorService();
        $this->journalService = $journalService
            ?? new JournalService($this->db);
        $this->activityLogService = $activityLogService
            ?? new ActivityLogService($this->db);
    }

    public function disburse(
        int $loanId,
        string $fundingMappingKey,
        int $actorId,
        ?string $disbursedAt = null
    ): array {
        if ($loanId <= 0 || $actorId <= 0) {
            throw new InvalidArgumentException(
                'Data pencairan tidak valid.'
            );
        }

        if (!in_array(
            $fundingMappingKey,
            self::FUNDING_MAPPINGS,
            true
        )) {
            throw new InvalidArgumentException(
                'Sumber dana tidak valid.'
            );
        }

        if (
            !function_exists('bcadd')
            || !function_exists('bcsub')
            || !function_exists('bccomp')
        ) {
            throw new RuntimeException(
                'Ekstensi PHP BCMath belum aktif.'
            );
        }

        $dateTime = $this->parseDateTime($disbursedAt);
        $date = $dateTime->format('Y-m-d');
        $now = date('Y-m-d H:i:s');

        if (!$this->db->transBegin()) {
            throw new RuntimeException(
                'Gagal memulai transaksi pencairan pinjaman.'
            );
        }

        try {
            $loan = $this->db->query(
                'SELECT *
                 FROM loans
                 WHERE id = ?
                 LIMIT 1
                 FOR UPDATE',
                [$loanId]
            )->getRowArray();

            if (!is_array($loan)) {
                throw new RuntimeException(
                    'Pinjaman tidak ditemukan.'
                );
            }

            if ($loan['status'] !== 'approved') {
                throw new RuntimeException(
                    'Hanya pinjaman approved yang dapat dicairkan.'
                );
            }

            if (!empty($loan['disbursed_at'])) {
                throw new RuntimeException(
                    'Pinjaman sudah pernah dicairkan.'
                );
            }

            $existing = $this->db->table('loan_disbursements')
                ->where('loan_id', $loanId)
                ->get()
                ->getRowArray();

            if (is_array($existing)) {
                throw new RuntimeException(
                    'Pencairan pinjaman sudah tercatat.'
                );
            }

            $principalSource = $loan['approved_amount']
                ?? $loan['applied_amount'];

            $principal = $this->money($principalSource);

            if (bccomp($principal, '0.00', 2) <= 0) {
                throw new RuntimeException(
                    'Pokok pinjaman tidak valid.'
                );
            }

            $product = $this->db->table('loan_products')
                ->where('id', (int) $loan['loan_product_id'])
                ->where('is_active', 1)
                ->get()
                ->getRowArray();

            if (!is_array($product)) {
                throw new RuntimeException(
                    'Produk pinjaman tidak aktif.'
                );
            }

            if (
                (int) $loan['term_months']
                < (int) $product['min_term_months']
                || (int) $loan['term_months']
                > (int) $product['max_term_months']
            ) {
                throw new RuntimeException(
                    'Jangka waktu tidak sesuai produk pinjaman.'
                );
            }

            if (
                bccomp(
                    $principal,
                    $this->money($product['min_amount']),
                    2
                ) < 0
                || bccomp(
                    $principal,
                    $this->money($product['max_amount']),
                    2
                ) > 0
            ) {
                throw new RuntimeException(
                    'Nominal tidak sesuai batas produk pinjaman.'
                );
            }

            $adminFee = $this->money(
                $product['admin_fee'] ?? '0.00'
            );

            if (
                bccomp($adminFee, '0.00', 2) < 0
                || bccomp($adminFee, $principal, 2) > 0
            ) {
                throw new RuntimeException(
                    'Biaya administrasi tidak valid.'
                );
            }

            $netAmount = bcsub(
                $principal,
                $adminFee,
                2
            );

            $receivable = $this->mappedAccount(
                'LOAN_RECEIVABLE'
            );

            $funding = $this->mappedAccount(
                $fundingMappingKey
            );

            $adminRevenue = null;

            if (bccomp($adminFee, '0.00', 2) > 0) {
                $adminRevenue = $this->mappedAccount(
                    'ADMIN_FEE_REVENUE'
                );
            }

            /*
             * Row akun sumber dana dikunci agar pencairan yang
             * menggunakan akun yang sama berjalan secara serial.
             */
            $this->lockAccount((int) $funding['id']);

            $available = $this->accountBalance(
                (int) $funding['id']
            );

            if (bccomp($available, $netAmount, 2) < 0) {
                throw new RuntimeException(
                    'Saldo ' . $funding['name']
                        . ' tidak mencukupi. Saldo tersedia: Rp '
                        . $available
                );
            }

            $simulation = $this->calculator->simulate(
                $principal,
                (string) $loan['interest_rate'],
                (int) $loan['term_months'],
                (string) $loan['interest_method'],
                $date
            );

            $schedule = $simulation['schedule'] ?? [];

            if (
                !is_array($schedule)
                || count($schedule) !== (int) $loan['term_months']
            ) {
                throw new RuntimeException(
                    'Jumlah jadwal angsuran tidak sesuai tenor.'
                );
            }

            $disbursementNo = sprintf(
                'DSB-%s-%010d',
                $dateTime->format('Ymd'),
                $loanId
            );

            $inserted = $this->db->table('loan_disbursements')
                ->insert([
                    'disbursement_no' => $disbursementNo,
                    'loan_id' => $loanId,
                    'amount' => $principal,
                    'admin_fee' => $adminFee,
                    'net_amount' => $netAmount,
                    'disbursed_at' => $dateTime->format(
                        'Y-m-d H:i:s'
                    ),
                    'status' => 'posted',
                    'journal_entry_id' => null,
                    'created_by' => $actorId,
                    'created_at' => $now,
                ]);

            if (!$inserted) {
                throw new RuntimeException(
                    'Gagal membuat transaksi pencairan.'
                );
            }

            $disbursementId = (int) $this->db->insertID();

            if ($disbursementId <= 0) {
                throw new RuntimeException(
                    'ID pencairan pinjaman tidak valid.'
                );
            }

            $installments = [];
            $totalPrincipal = '0.00';
            $firstDueDate = null;
            $maturityDate = null;
            $previousDate = null;

            foreach ($schedule as $index => $item) {
                if (!is_array($item)) {
                    throw new RuntimeException(
                        'Format jadwal angsuran tidak valid.'
                    );
                }

                $installmentNumber = (int) ($item['installment_number'] ?? 0
                );

                $dueDate = $this->parseDate(
                    (string) ($item['due_date'] ?? '')
                );

                $principalPart = $this->money(
                    $item['principal_amount'] ?? ''
                );

                $interestPart = $this->money(
                    $item['interest_amount'] ?? ''
                );

                $totalPart = $this->money(
                    $item['total_amount'] ?? ''
                );

                if ($installmentNumber !== $index + 1) {
                    throw new RuntimeException(
                        'Nomor urut jadwal tidak valid.'
                    );
                }

                if (
                    bccomp($principalPart, '0.00', 2) < 0
                    || bccomp($interestPart, '0.00', 2) < 0
                    || bccomp($totalPart, '0.00', 2) <= 0
                ) {
                    throw new RuntimeException(
                        'Nominal jadwal tidak valid.'
                    );
                }

                $expectedTotal = bcadd(
                    $principalPart,
                    $interestPart,
                    2
                );

                if (bccomp($expectedTotal, $totalPart, 2) !== 0) {
                    throw new RuntimeException(
                        'Total angsuran tidak seimbang.'
                    );
                }

                if (
                    $previousDate !== null
                    && $dueDate <= $previousDate
                ) {
                    throw new RuntimeException(
                        'Tanggal jatuh tempo tidak berurutan.'
                    );
                }

                $previousDate = $dueDate;
                $firstDueDate ??= $dueDate;
                $maturityDate = $dueDate;

                $totalPrincipal = bcadd(
                    $totalPrincipal,
                    $principalPart,
                    2
                );

                $remaining = bcsub(
                    $principal,
                    $totalPrincipal,
                    2
                );

                if (bccomp($remaining, '0.00', 2) < 0) {
                    throw new RuntimeException(
                        'Total pokok jadwal melebihi pinjaman.'
                    );
                }

                $installments[] = [
                    'loan_id' => $loanId,
                    'installment_number' => $installmentNumber,
                    'due_date' => $dueDate,
                    'principal_amount' => $principalPart,
                    'interest_amount' => $interestPart,
                    'total_amount' => $totalPart,
                    'paid_principal' => '0.00',
                    'paid_interest' => '0.00',
                    'remaining_principal' => $remaining,
                    'status' => 'unpaid',
                    'paid_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (bccomp($totalPrincipal, $principal, 2) !== 0) {
                throw new RuntimeException(
                    'Total pokok jadwal tidak sama dengan pokok pinjaman.'
                );
            }

            if (
                $installments === []
                || $firstDueDate === null
                || $maturityDate === null
            ) {
                throw new RuntimeException(
                    'Jadwal angsuran kosong.'
                );
            }

            $insertedInstallments = $this->db
                ->table('loan_installments')
                ->insertBatch($installments);

            if (
                $insertedInstallments === false
                || $this->db->affectedRows() !== count($installments)
            ) {
                throw new RuntimeException(
                    'Gagal menyimpan seluruh jadwal angsuran.'
                );
            }

            $updatedLoan = $this->db->table('loans')
                ->where('id', $loanId)
                ->where('status', 'approved')
                ->where('disbursed_at', null)
                ->update([
                    'approved_amount' => $principal,
                    'disbursed_at' => $dateTime->format(
                        'Y-m-d H:i:s'
                    ),
                    'first_due_date' => $firstDueDate,
                    'maturity_date' => $maturityDate,
                    'outstanding_principal' => $principal,
                    'status' => 'disbursed',
                    'updated_at' => $now,
                ]);

            if (
                !$updatedLoan
                || $this->db->affectedRows() !== 1
            ) {
                throw new RuntimeException(
                    'Gagal memperbarui status pinjaman.'
                );
            }

            /*
             * Jurnal pencairan:
             *
             * Debit  Piutang Pinjaman             = pokok
             * Kredit Kas/Bank                    = dana bersih
             * Kredit Pendapatan Administrasi     = biaya admin
             */
            $lines = [
                [
                    'account_id' => (int) $receivable['id'],
                    'description' => 'Pengakuan piutang pinjaman anggota',
                    'debit' => $principal,
                    'credit' => '0.00',
                ],
                [
                    'account_id' => (int) $funding['id'],
                    'description' => 'Pencairan melalui '
                        . $funding['name'],
                    'debit' => '0.00',
                    'credit' => $netAmount,
                ],
            ];

            if ($adminRevenue !== null) {
                $lines[] = [
                    'account_id' => (int) $adminRevenue['id'],
                    'description' => 'Pendapatan administrasi pinjaman',
                    'debit' => '0.00',
                    'credit' => $adminFee,
                ];
            }

            $journalResult = $this->journalService->post([
                'entry_date' => $date,
                'source_type' => self::SOURCE_TYPE,
                'source_id' => $disbursementId,
                'description' => 'Pencairan pinjaman '
                    . $loan['loan_no'],
                'created_by' => $actorId,
                'posted_by' => $actorId,
                'lines' => $lines,
            ]);

            if (
                (int) ($journalResult['id'] ?? 0) <= 0
                || ($journalResult['status'] ?? '') !== 'posted'
            ) {
                throw new RuntimeException(
                    'Jurnal pencairan gagal diposting.'
                );
            }

            $journal = $this->db->table('journal_entries')
                ->select('id')
                ->where('source_type', self::SOURCE_TYPE)
                ->where('source_id', $disbursementId)
                ->where('status', 'posted')
                ->get()
                ->getRowArray();

            if (!is_array($journal)) {
                throw new RuntimeException(
                    'Jurnal pencairan gagal ditemukan.'
                );
            }

            if ((int) $journal['id'] !== (int) $journalResult['id']) {
                throw new RuntimeException(
                    'Referensi jurnal pencairan tidak konsisten.'
                );
            }

            $updatedDisbursement = $this->db
                ->table('loan_disbursements')
                ->where('id', $disbursementId)
                ->where('status', 'posted')
                ->where('journal_entry_id', null)
                ->update([
                    'journal_entry_id' => (int) $journal['id'],
                ]);

            if (
                !$updatedDisbursement
                || $this->db->affectedRows() !== 1
            ) {
                throw new RuntimeException(
                    'Gagal menghubungkan jurnal dengan pencairan.'
                );
            }

            $this->activityLogService->record(
                $actorId,
                'financial.posted',
                'loan_disbursements',
                sprintf(
                    'Pencairan pinjaman %s sebesar Rp %s, biaya administrasi Rp %s, dana bersih Rp %s. Nomor pencairan: %s.',
                    $loan['loan_no'],
                    $principal,
                    $adminFee,
                    $netAmount,
                    $disbursementNo
                ),
                'LOAN_DISBURSEMENT',
                $disbursementId
            );

            if ($this->db->transStatus() === false) {
                throw new RuntimeException(
                    'Transaksi pencairan gagal disimpan secara utuh.'
                );
            }

            if (!$this->db->transCommit()) {
                throw new RuntimeException(
                    'Gagal melakukan commit transaksi pencairan.'
                );
            }

            return [
                'success' => true,
                'disbursement_id' => $disbursementId,
                'disbursement_no' => $disbursementNo,
                'journal_entry_id' => (int) $journal['id'],
                'loan_id' => $loanId,
                'principal' => $principal,
                'admin_fee' => $adminFee,
                'net_amount' => $netAmount,
                'funding_account' => $funding['name'],
                'first_due_date' => $firstDueDate,
                'maturity_date' => $maturityDate,
                'installment_count' => count($installments),
            ];
        } catch (Throwable $exception) {
            $this->db->transRollback();

            throw $exception;
        }
    }

    public function find(int $disbursementId): ?array
    {
        return $this->db->table('loan_disbursements d')
            ->select(
                'd.*, l.loan_no, l.member_id, m.full_name, '
                    . 'j.entry_no, j.entry_date'
            )
            ->join('loans l', 'l.id = d.loan_id')
            ->join('members m', 'm.id = l.member_id')
            ->join(
                'journal_entries j',
                'j.id = d.journal_entry_id',
                'left'
            )
            ->where('d.id', $disbursementId)
            ->get()
            ->getRowArray();
    }

    private function mappedAccount(string $mappingKey): array
    {
        $account = $this->db->table('account_mappings am')
            ->select(
                'a.id, a.code, a.name, a.is_active, a.is_postable'
            )
            ->join('accounts a', 'a.id = am.account_id')
            ->where('am.mapping_key', $mappingKey)
            ->where('am.is_active', 1)
            ->get()
            ->getRowArray();

        if (
            !is_array($account)
            || (int) $account['is_active'] !== 1
            || (int) $account['is_postable'] !== 1
        ) {
            throw new RuntimeException(
                'Mapping akun tidak tersedia: ' . $mappingKey
            );
        }

        return $account;
    }

    private function lockAccount(int $accountId): void
    {
        $account = $this->db->query(
            'SELECT id
             FROM accounts
             WHERE id = ?
             FOR UPDATE',
            [$accountId]
        )->getRowArray();

        if (!is_array($account)) {
            throw new RuntimeException(
                'Akun sumber dana tidak ditemukan.'
            );
        }
    }

    private function accountBalance(int $accountId): string
    {
        $row = $this->db->query(
            "SELECT
                COALESCE(SUM(jl.debit), 0) AS debit_total,
                COALESCE(SUM(jl.credit), 0) AS credit_total
             FROM journal_lines jl
             INNER JOIN journal_entries je
                ON je.id = jl.journal_entry_id
             WHERE jl.account_id = ?
               AND je.status = 'posted'",
            [$accountId]
        )->getRowArray();

        if (!is_array($row)) {
            throw new RuntimeException(
                'Gagal membaca saldo akun sumber dana.'
            );
        }

        return bcsub(
            $this->money($row['debit_total'] ?? '0'),
            $this->money($row['credit_total'] ?? '0'),
            2
        );
    }

    private function money(mixed $value): string
    {
        $amount = trim((string) $value);

        if (!preg_match('/^\d{1,17}(?:\.\d{1,2})?$/', $amount)) {
            throw new InvalidArgumentException(
                'Format nominal tidak valid.'
            );
        }

        return bcadd($amount, '0', 2);
    }

    private function parseDate(string $date): string
    {
        $parsed = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date
        );

        if (
            $parsed === false
            || $parsed->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException(
                'Tanggal tidak valid.'
            );
        }

        return $parsed->format('Y-m-d');
    }

    private function parseDateTime(
        ?string $value
    ): DateTimeImmutable {
        if ($value === null || trim($value) === '') {
            return new DateTimeImmutable();
        }

        $value = trim($value);

        $formats = [
            '!Y-m-d\TH:i',
            '!Y-m-d H:i:s',
            '!Y-m-d H:i',
        ];

        foreach ($formats as $format) {
            $parsed = DateTimeImmutable::createFromFormat(
                $format,
                $value
            );

            if (
                $parsed !== false
                && $parsed->format(
                    str_contains($format, '\T')
                        ? 'Y-m-d\TH:i'
                        : (str_contains($format, ':s')
                            ? 'Y-m-d H:i:s'
                            : 'Y-m-d H:i'
                        )
                ) === $value
            ) {
                return $parsed;
            }
        }

        throw new InvalidArgumentException(
            'Tanggal pencairan tidak valid.'
        );
    }
}
