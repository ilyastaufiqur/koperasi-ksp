<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class FineAssessmentService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Menilai denda untuk seluruh pinjaman yang memenuhi syarat.
     *
     * Digunakan oleh Cron dan halaman penilaian denda.
     *
     * @return array{
     *   success: bool,
     *   assessment_date: string,
     *   assessed_count: int,
     *   skipped_count: int,
     *   assessed_total: string
     * }
     */
    public function assessDueFines(
        ?string $assessmentDate = null,
        ?int $actorId = null
    ): array {
        $date = $assessmentDate ?? date('Y-m-d');

        $this->validateAssessmentDate($date);
        $this->assertBcMath();

        if (!$this->db->transBegin()) {
            throw new RuntimeException(
                'Gagal memulai transaksi penilaian denda.'
            );
        }

        try {
            $installments = $this->db->query(
                "SELECT
                    li.id AS installment_id,
                    li.loan_id,
                    li.installment_number,
                    li.due_date,
                    li.principal_amount,
                    li.interest_amount,
                    li.paid_principal,
                    li.paid_interest,
                    li.status AS installment_status,
                    l.loan_no,
                    lp.fine_method,
                    lp.fine_rate_percent,
                    lp.fine_rate_daily,
                    lp.fine_fixed_daily_amount,
                    lp.fine_grace_days,
                    lp.fine_cap_percent
                 FROM loan_installments li
                 INNER JOIN loans l ON l.id = li.loan_id
                 INNER JOIN loan_products lp
                    ON lp.id = l.loan_product_id
                 WHERE li.due_date < ?
                   AND li.status IN ('unpaid', 'partial')
                   AND l.disbursed_at IS NOT NULL
                   AND l.status = 'disbursed'
                 ORDER BY
                    li.due_date ASC,
                    li.loan_id ASC,
                    li.installment_number ASC
                 FOR UPDATE",
                [$date]
            )->getResultArray();

            $result = $this->assessInstallmentCollection(
                $installments,
                $date,
                $actorId
            );

            if ($this->db->transStatus() === false) {
                throw new RuntimeException(
                    'Transaksi penilaian denda gagal.'
                );
            }

            if (!$this->db->transCommit()) {
                throw new RuntimeException(
                    'Gagal melakukan commit penilaian denda.'
                );
            }

            return [
                'success' => true,
                'assessment_date' => $date,
                'assessed_count' => $result['assessed_count'],
                'skipped_count' => $result['skipped_count'],
                'assessed_total' => $result['assessed_total'],
            ];
        } catch (Throwable $exception) {
            $this->db->transRollback();

            throw $exception;
        }
    }

    /**
     * Menilai denda khusus satu pinjaman.
     *
     * Method ini harus dipanggil di dalam transaksi database
     * yang sudah aktif, seperti transaksi LoanRepaymentService.
     *
     * Method ini TIDAK membuka, commit, atau rollback transaksi.
     *
     * @return array{
     *   success: bool,
     *   assessment_date: string,
     *   assessed_count: int,
     *   skipped_count: int,
     *   assessed_total: string
     * }
     */
    public function assessLoanFinesForPayment(
        int $loanId,
        string $assessmentDate,
        ?int $actorId = null
    ): array {
        if ($loanId <= 0) {
            throw new InvalidArgumentException(
                'ID pinjaman untuk penilaian denda tidak valid.'
            );
        }

        $this->validateAssessmentDate($assessmentDate);
        $this->assertBcMath();

        $installments = $this->db->query(
            "SELECT
                li.id AS installment_id,
                li.loan_id,
                li.installment_number,
                li.due_date,
                li.principal_amount,
                li.interest_amount,
                li.paid_principal,
                li.paid_interest,
                li.status AS installment_status,
                l.loan_no,
                lp.fine_method,
                lp.fine_rate_percent,
                lp.fine_rate_daily,
                lp.fine_fixed_daily_amount,
                lp.fine_grace_days,
                lp.fine_cap_percent
             FROM loan_installments li
             INNER JOIN loans l ON l.id = li.loan_id
             INNER JOIN loan_products lp
                ON lp.id = l.loan_product_id
             WHERE li.loan_id = ?
               AND li.due_date < ?
               AND li.status IN ('unpaid', 'partial')
               AND l.disbursed_at IS NOT NULL
               AND l.status = 'disbursed'
             ORDER BY
                li.due_date ASC,
                li.installment_number ASC
             FOR UPDATE",
            [$loanId, $assessmentDate]
        )->getResultArray();

        $result = $this->assessInstallmentCollection(
            $installments,
            $assessmentDate,
            $actorId
        );

        if ($this->db->transStatus() === false) {
            throw new RuntimeException(
                'Penilaian denda pinjaman gagal.'
            );
        }

        return [
            'success' => true,
            'assessment_date' => $assessmentDate,
            'assessed_count' => $result['assessed_count'],
            'skipped_count' => $result['skipped_count'],
            'assessed_total' => $result['assessed_total'],
        ];
    }

    /**
     * Memproses kumpulan angsuran menggunakan aturan yang sama.
     *
     * @param array<int, array<string, mixed>> $installments
     * @return array{
     *   assessed_count: int,
     *   skipped_count: int,
     *   assessed_total: string
     * }
     */
    private function assessInstallmentCollection(
        array $installments,
        string $assessmentDate,
        ?int $actorId
    ): array {
        $defaults = $this->loadCooperativeDefaults();

        $assessedCount = 0;
        $skippedCount = 0;
        $assessedTotal = '0.00';

        foreach ($installments as $installment) {
            $amount = $this->assessInstallment(
                $installment,
                $assessmentDate,
                $actorId,
                $defaults
            );

            if ($amount === null) {
                $skippedCount++;

                continue;
            }

            $assessedCount++;

            $assessedTotal = bcadd(
                $assessedTotal,
                $amount,
                2
            );
        }

        return [
            'assessed_count' => $assessedCount,
            'skipped_count' => $skippedCount,
            'assessed_total' => $assessedTotal,
        ];
    }

    /**
     * @param array<string, mixed> $installment
     * @param array<string, string> $defaults
     */
    private function assessInstallment(
        array $installment,
        string $assessmentDate,
        ?int $actorId,
        array $defaults
    ): ?string {
        $dueDate = new DateTimeImmutable(
            (string) $installment['due_date']
        );

        $runDate = new DateTimeImmutable($assessmentDate);

        $calendarDaysLate = (int) $dueDate
            ->diff($runDate)
            ->format('%r%a');

        $productGraceDays = (int) ($installment['fine_grace_days'] ?? 0
        );

        $graceDays = $productGraceDays > 0
            ? $productGraceDays
            : (int) ($defaults['default_fine_grace_days'] ?? 0
            );

        $overdueDays = $calendarDaysLate - $graceDays;

        if ($overdueDays <= 0) {
            return null;
        }

        $unpaidPrincipal = bcsub(
            (string) $installment['principal_amount'],
            (string) $installment['paid_principal'],
            2
        );

        $unpaidInterest = bcsub(
            (string) $installment['interest_amount'],
            (string) $installment['paid_interest'],
            2
        );

        $unpaidPrincipal = bccomp(
            $unpaidPrincipal,
            '0.00',
            2
        ) < 0 ? '0.00' : $unpaidPrincipal;

        $unpaidInterest = bccomp(
            $unpaidInterest,
            '0.00',
            2
        ) < 0 ? '0.00' : $unpaidInterest;

        $fineBase = bcadd(
            $unpaidPrincipal,
            $unpaidInterest,
            2
        );

        if (bccomp($fineBase, '0.00', 2) <= 0) {
            return null;
        }

        $method = (string) ($installment['fine_method'] ?? 'percentage_daily'
        );

        $rate = (string) ($installment['fine_rate_percent'] ?? '0.000000'
        );

        // Kompatibilitas dengan konfigurasi tarif lama.
        if (bccomp($rate, '0.000000', 6) === 0) {
            $rate = (string) ($installment['fine_rate_daily'] ?? '0.000000'
            );
        }

        if (bccomp($rate, '0.000000', 6) === 0) {
            $rate = (string) ($defaults['default_fine_rate_daily'] ?? '0.000000'
            );
        }

        $fixedDailyAmount = (string) ($installment['fine_fixed_daily_amount'] ?? '0.00'
        );

        $periodKey = $method === 'overdue_percentage'
            ? 'ONCE'
            : $assessmentDate;

        // Unique index tetap menjadi pengaman terakhir.
        $duplicate = $this->db->table('loan_fines')
            ->select('id')
            ->where(
                'loan_installment_id',
                (int) $installment['installment_id']
            )
            ->where('period_key', $periodKey)
            ->get(1)
            ->getRowArray();

        if ($duplicate !== null) {
            return null;
        }

        $fineAmount = match ($method) {
            'fixed_daily' => $this->toMoney($fixedDailyAmount),

            'overdue_percentage',
            'percentage_daily' => $this->percentageAmount(
                $fineBase,
                $rate
            ),

            default => throw new RuntimeException(
                'Metode denda tidak dikenal: ' . $method
            ),
        };

        if (bccomp($fineAmount, '0.00', 2) <= 0) {
            return null;
        }

        // Batas maksimal menggunakan kewajiban awal angsuran.
        $capPercent = (string) ($installment['fine_cap_percent'] ?? '0.000000'
        );

        if (bccomp($capPercent, '0.000000', 6) === 0) {
            $capPercent = (string) ($defaults['default_fine_cap_percent'] ?? '0.000000'
            );
        }

        if (bccomp($capPercent, '0.000000', 6) > 0) {
            $originalBase = bcadd(
                (string) $installment['principal_amount'],
                (string) $installment['interest_amount'],
                2
            );

            $capAmount = $this->percentageAmount(
                $originalBase,
                $capPercent
            );

            $assessedRow = $this->db->table('loan_fines')
                ->selectSum('assessed_amount', 'total')
                ->where(
                    'loan_installment_id',
                    (int) $installment['installment_id']
                )
                ->get()
                ->getRowArray();

            $alreadyAssessed = (string) ($assessedRow['total'] ?? '0.00'
            );

            $remainingCap = bcsub(
                $capAmount,
                $alreadyAssessed,
                2
            );

            if (bccomp($remainingCap, '0.00', 2) <= 0) {
                return null;
            }

            if (bccomp($fineAmount, $remainingCap, 2) > 0) {
                $fineAmount = $remainingCap;
            }
        }

        $now = date('Y-m-d H:i:s');

        $inserted = $this->db->table('loan_fines')->insert([
            'loan_id' => (int) $installment['loan_id'],
            'loan_installment_id' => (int) $installment['installment_id'],
            'assessment_date' => $assessmentDate,
            'due_date' => (string) $installment['due_date'],
            'overdue_days' => $overdueDays,
            'fine_base_amount' => $fineBase,
            'fine_rate_daily' => $rate,
            'fine_method' => $method,
            'fine_rate_percent' => $rate,
            'fixed_daily_amount' => $fixedDailyAmount,
            'daily_fine_amount' => $fineAmount,
            'assessed_amount' => $fineAmount,
            'paid_amount' => '0.00',
            'period_key' => $periodKey,
            'status' => 'unpaid',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($inserted !== true || $this->db->insertID() <= 0) {
            throw new RuntimeException(
                'Gagal menyimpan penilaian denda.'
            );
        }

        $fineId = (int) $this->db->insertID();

        $logInserted = $this->db->table('activity_logs')->insert([
            'user_id' => $actorId,
            'activity_type' => 'fine.assessed',
            'module' => 'loan_fines',
            'description' => sprintf(
                'Denda pinjaman %s angsuran ke-%d sebesar %s.',
                (string) $installment['loan_no'],
                (int) $installment['installment_number'],
                $fineAmount
            ),
            'reference_type' => 'LOAN_FINE',
            'reference_id' => $fineId,
            'ip_address' => PHP_SAPI === 'cli'
                ? null
                : service('request')->getIPAddress(),
            'user_agent' => PHP_SAPI === 'cli'
                ? null
                : substr(
                    (string) service('request')->getUserAgent(),
                    0,
                    255
                ),
            'created_at' => $now,
        ]);

        if ($logInserted !== true) {
            throw new RuntimeException(
                'Gagal mencatat audit penilaian denda.'
            );
        }

        return $fineAmount;
    }

    /**
     * @return array<string, string>
     */
    private function loadCooperativeDefaults(): array
    {
        $rows = $this->db->table('cooperative_settings')
            ->select('setting_key, setting_value')
            ->whereIn('setting_key', [
                'default_fine_rate_daily',
                'default_fine_grace_days',
                'default_fine_cap_percent',
            ])
            ->get()
            ->getResultArray();

        $defaults = [];

        foreach ($rows as $row) {
            $defaults[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '0'
            );
        }

        return $defaults;
    }

    private function percentageAmount(
        string $base,
        string $percent
    ): string {
        $raw = bcdiv(
            bcmul($base, $percent, 8),
            '100',
            8
        );

        // Pembulatan half-up ke dua desimal.
        $cents = bcadd(
            bcmul($raw, '100', 8),
            '0.5',
            0
        );

        return bcdiv($cents, '100', 2);
    }

    private function toMoney(string $amount): string
    {
        if (!preg_match('/^\d{1,15}(?:\.\d{1,2})?$/', $amount)) {
            throw new InvalidArgumentException(
                'Nominal denda harian tidak valid.'
            );
        }

        return bcadd($amount, '0.00', 2);
    }

    private function validateAssessmentDate(string $date): void
    {
        $parsedDate = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date
        );

        if (
            $parsedDate === false
            || $parsedDate->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException(
                'Tanggal penilaian denda tidak valid.'
            );
        }
    }

    private function assertBcMath(): void
    {
        if (
            !function_exists('bcadd')
            || !function_exists('bcsub')
            || !function_exists('bccomp')
            || !function_exists('bcmul')
            || !function_exists('bcdiv')
        ) {
            throw new RuntimeException(
                'Ekstensi BCMath wajib aktif.'
            );
        }
    }
}
