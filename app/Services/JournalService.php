<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class JournalService
{
    private readonly BaseConnection $db;
    private readonly JournalNumberService $numberService;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
        $this->numberService = new JournalNumberService($this->db);
    }

    public function post(array $payload): array
    {
        return $this->transaction(
            fn (): array => $this->postWithinTransaction($payload)
        );
    }

    public function reverse(
        int $journalEntryId,
        string $reversalDate,
        int $actorId,
        string $reason
    ): array {
        if ($journalEntryId <= 0 || $actorId <= 0 || trim($reason) === '') {
            throw new InvalidArgumentException('Data pembalikan jurnal tidak valid.');
        }

        $this->validateDate($reversalDate);

        return $this->transaction(function () use (
            $journalEntryId,
            $reversalDate,
            $actorId,
            $reason
        ): array {
            $original = $this->db->query(
                'SELECT *
                 FROM journal_entries
                 WHERE id = ?
                 LIMIT 1 FOR UPDATE',
                [$journalEntryId]
            )->getRowArray();

            if ($original === null || $original['status'] !== 'posted') {
                throw new RuntimeException('Jurnal asli tidak ditemukan atau belum posted.');
            }

            $existing = $this->db->table('journal_entries')
                ->where('reversal_of_id', $journalEntryId)
                ->get()
                ->getRowArray();

            if ($existing !== null) {
                throw new RuntimeException('Jurnal sudah pernah dibalik.');
            }

            $originalLines = $this->db->table('journal_lines')
                ->where('journal_entry_id', $journalEntryId)
                ->orderBy('line_number', 'ASC')
                ->get()
                ->getResultArray();

            $lines = [];

            foreach ($originalLines as $line) {
                $lines[] = [
                    'account_id' => (int) $line['account_id'],
                    'description' => 'Pembalikan: ' . $line['description'],
                    'debit' => (string) $line['credit'],
                    'credit' => (string) $line['debit'],
                ];
            }

            return $this->postWithinTransaction([
                'entry_date' => $reversalDate,
                'description' => 'Pembalikan ' . $original['entry_no'] . ': ' . trim($reason),
                'source_type' => 'REVERSAL',
                'source_id' => $journalEntryId,
                'created_by' => $actorId,
                'posted_by' => $actorId,
                'lines' => $lines,
            ], $journalEntryId);
        });
    }

    private function postWithinTransaction(
        array $payload,
        ?int $reversalOfId = null
    ): array {
        $entryDate = (string) ($payload['entry_date'] ?? '');
        $this->validateDate($entryDate);

        $createdBy = (int) ($payload['created_by'] ?? 0);
        $postedBy = (int) ($payload['posted_by'] ?? $createdBy);

        if ($createdBy <= 0 || $postedBy <= 0) {
            throw new InvalidArgumentException('Pengguna jurnal tidak valid.');
        }

        $sourceType = $payload['source_type'] ?? null;
        $sourceId = $payload['source_id'] ?? null;

        if (($sourceType === null) !== ($sourceId === null)) {
            throw new InvalidArgumentException('Sumber jurnal tidak lengkap.');
        }

        if ($sourceType !== null) {
            $sourceType = trim((string) $sourceType);
            $sourceId = (int) $sourceId;

            if ($sourceType === '' || strlen($sourceType) > 50 || $sourceId <= 0) {
                throw new InvalidArgumentException('Sumber jurnal tidak valid.');
            }

            $duplicate = $this->db->query(
                'SELECT id
                 FROM journal_entries
                 WHERE source_type = ? AND source_id = ?
                 LIMIT 1 FOR UPDATE',
                [$sourceType, $sourceId]
            )->getRowArray();

            if ($duplicate !== null) {
                throw new RuntimeException('Sumber transaksi sudah memiliki jurnal.');
            }
        }

        $period = $this->db->query(
            'SELECT id
             FROM accounting_periods
             WHERE status = ?
               AND start_date <= ?
               AND end_date >= ?
             LIMIT 1 FOR UPDATE',
            ['open', $entryDate, $entryDate]
        )->getRowArray();

        if ($period === null) {
            throw new RuntimeException('Periode akuntansi tidak tersedia atau sudah ditutup.');
        }

        $lines = $payload['lines'] ?? [];

        if (!is_array($lines) || count($lines) < 2) {
            throw new InvalidArgumentException('Minimal dua baris jurnal diperlukan.');
        }

        $periodKey = str_replace('-', '', substr($entryDate, 0, 7));
        $sequence = $this->numberService->next($periodKey);
        $entryNumber = 'JU/' . $periodKey . '/' . $sequence;
        $now = date('Y-m-d H:i:s');

        $this->db->table('journal_entries')->insert([
            'accounting_period_id' => (int) $period['id'],
            'entry_no' => $entryNumber,
            'entry_date' => $entryDate,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'description' => trim((string) ($payload['description'] ?? '')),
            'status' => 'draft',
            'reversal_of_id' => $reversalOfId,
            'created_by' => $createdBy,
            'posted_by' => null,
            'posted_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $entryId = (int) $this->db->insertID();

        if ($entryId <= 0) {
            throw new RuntimeException('Gagal membuat jurnal.');
        }

        $rows = [];

        foreach (array_values($lines) as $index => $line) {
            $accountId = (int) ($line['account_id'] ?? 0);

            $account = $this->db->query(
                'SELECT id
                 FROM accounts
                 WHERE id = ?
                   AND is_active = 1
                   AND is_postable = 1
                 LIMIT 1 FOR UPDATE',
                [$accountId]
            )->getRowArray();

            if ($account === null) {
                throw new RuntimeException('Akun jurnal tidak valid atau tidak aktif.');
            }

            $debit = $this->decimal($line['debit'] ?? '0');
            $credit = $this->decimal($line['credit'] ?? '0');

            $hasDebit = bccomp($debit, '0.00', 2) > 0;
            $hasCredit = bccomp($credit, '0.00', 2) > 0;

            if ($hasDebit === $hasCredit) {
                throw new InvalidArgumentException(
                    'Setiap baris wajib memiliki Debit atau Kredit.'
                );
            }

            $rows[] = [
                'journal_entry_id' => $entryId,
                'account_id' => $accountId,
                'line_number' => $index + 1,
                'description' => trim((string) ($line['description'] ?? '')),
                'debit' => $debit,
                'credit' => $credit,
                'created_at' => $now,
            ];
        }

        $this->db->table('journal_lines')->insertBatch($rows);

        $totals = $this->db->query(
            'SELECT
                COUNT(*) AS total_lines,
                COALESCE(SUM(debit), 0) AS total_debit,
                COALESCE(SUM(credit), 0) AS total_credit
             FROM journal_lines
             WHERE journal_entry_id = ?',
            [$entryId]
        )->getRowArray();

        $totalDebit = $this->decimal((string) $totals['total_debit']);
        $totalCredit = $this->decimal((string) $totals['total_credit']);

        if (
            (int) $totals['total_lines'] < 2
            || bccomp($totalDebit, '0.00', 2) <= 0
            || bccomp($totalDebit, $totalCredit, 2) !== 0
        ) {
            throw new RuntimeException('Jurnal tidak seimbang.');
        }

        $this->db->table('journal_entries')
            ->where('id', $entryId)
            ->where('status', 'draft')
            ->update([
                'status' => 'posted',
                'posted_by' => $postedBy,
                'posted_at' => $now,
                'updated_at' => $now,
            ]);

        if ($this->db->affectedRows() !== 1) {
            throw new RuntimeException('Gagal mem-posting jurnal.');
        }

        return [
            'id' => $entryId,
            'entry_no' => $entryNumber,
            'entry_date' => $entryDate,
            'status' => 'posted',
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'reversal_of_id' => $reversalOfId,
        ];
    }

    private function transaction(callable $callback): mixed
    {
        if (!$this->db->transBegin()) {
            throw new RuntimeException('Gagal memulai transaksi database.');
        }

        try {
            $result = $callback();

            if (!$this->db->transStatus()) {
                throw new RuntimeException('Transaksi database gagal.');
            }

            if (!$this->db->transCommit()) {
                throw new RuntimeException('Gagal melakukan commit.');
            }

            return $result;
        } catch (Throwable $exception) {
            $this->db->transRollback();

            throw $exception;
        }
    }

    private function validateDate(string $date): void
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Format tanggal harus YYYY-MM-DD.');
        }
    }

    private function decimal(mixed $value): string
    {
        if (!is_string($value) && !is_int($value)) {
            throw new InvalidArgumentException('Nominal wajib berupa string atau integer.');
        }

        $value = trim((string) $value);

        if (!preg_match('/^\d{1,17}(?:\.\d{1,2})?$/', $value)) {
            throw new InvalidArgumentException('Nominal DECIMAL(19,2) tidak valid.');
        }

        return bcadd($value, '0', 2);
    }
}
