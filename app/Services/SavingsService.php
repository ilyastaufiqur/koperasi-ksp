<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SavingsAccountModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class SavingsService
{
    private BaseConnection $db;
    private SavingsAccountModel $accounts;
    private JournalService $journalService;
    private ActivityLogService $activityLogService;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
        $this->accounts = new SavingsAccountModel();
        $this->journalService = new JournalService($this->db);
        $this->activityLogService = new ActivityLogService($this->db);
    }

    public function getAccounts(int $memberId): array
    {
        return $this->accounts->getMemberAccounts($memberId);
    }

    public function ensureAccountsForActiveMembers(): void
    {
        if (!$this->db->transBegin()) {
            throw new RuntimeException(
                'Gagal memulai transaksi pembentukan rekening simpanan.'
            );
        }

        try {
            $members = $this->db->table('members')
                ->select('id')
                ->where('status', 'active')
                ->get()
                ->getResultArray();

            $types = $this->db->table('savings_types')
                ->select('id')
                ->where('is_active', 1)
                ->get()
                ->getResultArray();

            if ($members === [] || $types === []) {
                if (!$this->db->transCommit()) {
                    throw new RuntimeException(
                        'Gagal menyelesaikan pembentukan rekening simpanan.'
                    );
                }

                return;
            }

            $now = date('Y-m-d H:i:s');

            foreach ($members as $member) {
                foreach ($types as $type) {
                    $memberId = (int) $member['id'];
                    $typeId = (int) $type['id'];

                    $accountNo = 'SA'
                        . str_pad(
                            (string) $memberId,
                            10,
                            '0',
                            STR_PAD_LEFT
                        )
                        . str_pad(
                            (string) $typeId,
                            4,
                            '0',
                            STR_PAD_LEFT
                        );

                    $this->db->query(
                        'INSERT IGNORE INTO savings_accounts
                            (
                                account_no,
                                member_id,
                                savings_type_id,
                                balance,
                                opened_at,
                                status,
                                created_at,
                                updated_at
                            )
                         VALUES (?, ?, ?, 0.00, ?, ?, ?, ?)',
                        [
                            $accountNo,
                            $memberId,
                            $typeId,
                            date('Y-m-d'),
                            'active',
                            $now,
                            $now,
                        ]
                    );
                }
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException(
                    'Gagal membentuk rekening simpanan anggota.'
                );
            }

            if (!$this->db->transCommit()) {
                throw new RuntimeException(
                    'Gagal melakukan commit pembentukan rekening simpanan.'
                );
            }
        } catch (Throwable $exception) {
            $this->db->transRollback();

            throw $exception;
        }
    }

    public function getTransactionAccounts(string $type): array
    {
        $builder = $this->db->table('savings_accounts sa')
            ->select([
                'sa.id',
                'sa.member_id',
                'sa.savings_type_id',
                'sa.account_no',
                'sa.balance',
                'm.member_no',
                'm.full_name',
                'sty.code AS savings_code',
                'sty.name AS savings_name',
                'sty.is_withdrawable',
            ])
            ->join('members m', 'm.id = sa.member_id')
            ->join('savings_types sty', 'sty.id = sa.savings_type_id')
            ->where('sa.status', 'active')
            ->where('sty.is_active', 1)
            ->where('m.status', 'active');

        if ($type === 'withdrawal') {
            $builder->where('sty.is_withdrawable', 1);
        }

        return $builder
            ->orderBy('m.full_name', 'ASC')
            ->orderBy('sty.sort_order', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getTransactions(array $filters = []): array
    {
        $builder = $this->db->table('savings_transactions st')
            ->select([
                'st.id',
                'st.transaction_no',
                'st.transaction_type',
                'st.amount',
                'st.balance_before',
                'st.balance_after',
                'st.transaction_date',
                'st.payment_method',
                'st.status',
                'st.journal_entry_id',
                'sa.account_no',
                'm.member_no',
                'm.full_name',
                'sty.name AS savings_name',
                'u.username AS created_by_name',
            ])
            ->join(
                'savings_accounts sa',
                'sa.id = st.savings_account_id'
            )
            ->join('members m', 'm.id = sa.member_id')
            ->join('savings_types sty', 'sty.id = sa.savings_type_id')
            ->join('users u', 'u.id = st.created_by');

        if (!empty($filters['member_id'])) {
            $builder->where(
                'sa.member_id',
                (int) $filters['member_id']
            );
        }

        if (!empty($filters['transaction_type'])) {
            $builder->where(
                'st.transaction_type',
                $filters['transaction_type']
            );
        }

        if (!empty($filters['status'])) {
            $builder->where('st.status', $filters['status']);
        }

        if (!empty($filters['keyword'])) {
            $keyword = trim((string) $filters['keyword']);

            $builder->groupStart()
                ->like('st.transaction_no', $keyword)
                ->orLike('sa.account_no', $keyword)
                ->orLike('m.member_no', $keyword)
                ->orLike('m.full_name', $keyword)
                ->groupEnd();
        }

        return $builder
            ->orderBy('st.transaction_date', 'DESC')
            ->orderBy('st.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function getTransaction(
        int $id,
        ?int $memberId = null
    ): ?array {
        $builder = $this->db->table('savings_transactions st')
            ->select([
                'st.*',
                'sa.account_no',
                'sa.member_id',
                'sa.balance AS current_balance',
                'm.member_no',
                'm.full_name',
                'sty.code AS savings_code',
                'sty.name AS savings_name',
                'u.username AS created_by_name',
            ])
            ->join(
                'savings_accounts sa',
                'sa.id = st.savings_account_id'
            )
            ->join('members m', 'm.id = sa.member_id')
            ->join('savings_types sty', 'sty.id = sa.savings_type_id')
            ->join('users u', 'u.id = st.created_by')
            ->where('st.id', $id);

        if ($memberId !== null) {
            $builder->where('sa.member_id', $memberId);
        }

        $result = $builder->get()->getRowArray();

        return is_array($result) ? $result : null;
    }

    public function deposit(array $input, int $userId): int
    {
        return $this->process($input, $userId, 'deposit');
    }

    public function withdraw(array $input, int $userId): int
    {
        return $this->process($input, $userId, 'withdrawal');
    }

    private function process(
        array $input,
        int $userId,
        string $type
    ): int {
        if (!in_array($type, ['deposit', 'withdrawal'], true)) {
            throw new InvalidArgumentException(
                'Jenis transaksi simpanan tidak valid.'
            );
        }

        $accountId = (int) ($input['savings_account_id'] ?? 0);
        $amount = trim((string) ($input['amount'] ?? ''));
        $idempotencyKey = trim(
            (string) ($input['idempotency_key'] ?? '')
        );
        $paymentMethod = strtolower(
            trim((string) ($input['payment_method'] ?? ''))
        );
        $transactionDate = trim(
            (string) ($input['transaction_date'] ?? '')
        );

        if ($accountId <= 0 || $userId <= 0) {
            throw new InvalidArgumentException(
                'Rekening atau pengguna tidak valid.'
            );
        }

        if (!preg_match('/^\d{1,17}(?:\.\d{1,2})?$/', $amount)) {
            throw new InvalidArgumentException(
                'Nominal transaksi tidak valid.'
            );
        }

        $amount = $this->money($amount);

        if (bccomp($amount, '0.00', 2) <= 0) {
            throw new InvalidArgumentException(
                'Nominal transaksi harus lebih dari nol.'
            );
        }

        if (!in_array($paymentMethod, ['cash', 'bank'], true)) {
            throw new InvalidArgumentException(
                'Metode pembayaran tidak valid.'
            );
        }

        if (
            $idempotencyKey === ''
            || strlen($idempotencyKey) > 100
        ) {
            throw new InvalidArgumentException(
                'Kunci transaksi tidak valid. Muat ulang formulir.'
            );
        }

        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $transactionDate
        );

        if (
            $date === false
            || $date->format('Y-m-d') !== $transactionDate
        ) {
            throw new InvalidArgumentException(
                'Tanggal transaksi tidak valid.'
            );
        }

        if ($transactionDate > date('Y-m-d')) {
            throw new InvalidArgumentException(
                'Tanggal transaksi tidak boleh melebihi hari ini.'
            );
        }

        if (
            !function_exists('bcadd')
            || !function_exists('bcsub')
            || !function_exists('bccomp')
        ) {
            throw new RuntimeException(
                'Ekstensi PHP BCMath belum aktif. Aktifkan extension=bcmath pada php.ini.'
            );
        }

        if (!$this->db->transBegin()) {
            throw new RuntimeException(
                'Gagal memulai transaksi database simpanan.'
            );
        }

        try {
            $existing = $this->db->table('savings_transactions')
                ->where('idempotency_key', $idempotencyKey)
                ->get()
                ->getRowArray();

            if (is_array($existing)) {
                throw new RuntimeException(
                    'Transaksi ini sudah pernah diproses.'
                );
            }

            $account = $this->db->query(
                'SELECT
                    sa.*,
                    st.code AS savings_code,
                    st.name AS savings_name,
                    st.is_withdrawable,
                    st.is_active AS savings_type_active,
                    m.status AS member_status
                 FROM savings_accounts sa
                 INNER JOIN savings_types st
                    ON st.id = sa.savings_type_id
                 INNER JOIN members m
                    ON m.id = sa.member_id
                 WHERE sa.id = ?
                 LIMIT 1
                 FOR UPDATE',
                [$accountId]
            )->getRowArray();

            if (!is_array($account)) {
                throw new RuntimeException(
                    'Rekening simpanan tidak ditemukan.'
                );
            }

            if ($account['status'] !== 'active') {
                throw new RuntimeException(
                    'Rekening simpanan tidak aktif.'
                );
            }

            if ((int) $account['savings_type_active'] !== 1) {
                throw new RuntimeException(
                    'Jenis simpanan sudah tidak aktif.'
                );
            }

            if ($account['member_status'] !== 'active') {
                throw new RuntimeException(
                    'Anggota tidak aktif.'
                );
            }

            if (
                $type === 'withdrawal'
                && (int) $account['is_withdrawable'] !== 1
            ) {
                throw new RuntimeException(
                    'Jenis simpanan ini tidak mengizinkan penarikan.'
                );
            }

            $balanceRow = $this->db->query(
                'SELECT
                    COALESCE(
                        SUM(
                            CASE
                                WHEN transaction_type = "deposit"
                                    THEN amount
                                WHEN transaction_type = "withdrawal"
                                    THEN -amount
                                ELSE 0
                            END
                        ),
                        0
                    ) AS ledger_balance
                 FROM savings_transactions
                 WHERE savings_account_id = ?
                   AND status = "posted"',
                [$accountId]
            )->getRowArray();

            $before = $this->money(
                $balanceRow['ledger_balance'] ?? '0.00'
            );

            if (bccomp($before, '0.00', 2) < 0) {
                throw new RuntimeException(
                    'Saldo buku simpanan tidak valid. Periksa transaksi terdahulu.'
                );
            }

            if (
                $type === 'withdrawal'
                && bccomp($amount, $before, 2) > 0
            ) {
                throw new RuntimeException(
                    'Saldo simpanan tidak mencukupi.'
                );
            }

            $after = $type === 'deposit'
                ? bcadd($before, $amount, 2)
                : bcsub($before, $amount, 2);

            $dateTime = $transactionDate . ' ' . date('H:i:s');
            $now = date('Y-m-d H:i:s');

            $transactionNo = $this->generateTransactionNumber(
                $transactionDate
            );

            $description = trim(
                (string) ($input['description'] ?? '')
            );

            $inserted = $this->db->table('savings_transactions')
                ->insert([
                    'transaction_no' => $transactionNo,
                    'savings_account_id' => $accountId,
                    'transaction_type' => $type,
                    'amount' => $amount,
                    'balance_before' => $before,
                    'balance_after' => $after,
                    'transaction_date' => $dateTime,
                    'payment_method' => $paymentMethod,
                    'status' => 'draft',
                    'idempotency_key' => $idempotencyKey,
                    'description' => $description !== ''
                        ? $description
                        : null,
                    'created_by' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

            if (!$inserted) {
                throw new RuntimeException(
                    'Gagal menyimpan transaksi simpanan.'
                );
            }

            $transactionId = (int) $this->db->insertID();

            if ($transactionId <= 0) {
                throw new RuntimeException(
                    'ID transaksi simpanan tidak valid.'
                );
            }

            $mappingKey = $this->resolveSavingsMapping(
                (string) $account['savings_code']
            );

            $savingsLedgerAccountId = $this->resolveMappedAccount(
                $mappingKey
            );

            $cashMapping = $paymentMethod === 'cash'
                ? 'CASH_DEFAULT'
                : 'BANK_DEFAULT';

            $cashAccountId = $this->resolveMappedAccount(
                $cashMapping
            );

            if ($type === 'deposit') {
                $lines = [
                    [
                        'account_id' => $cashAccountId,
                        'description' => 'Penerimaan setoran simpanan',
                        'debit' => $amount,
                        'credit' => '0.00',
                    ],
                    [
                        'account_id' => $savingsLedgerAccountId,
                        'description' => 'Penambahan kewajiban simpanan anggota',
                        'debit' => '0.00',
                        'credit' => $amount,
                    ],
                ];
            } else {
                $lines = [
                    [
                        'account_id' => $savingsLedgerAccountId,
                        'description' => 'Pengurangan kewajiban simpanan anggota',
                        'debit' => $amount,
                        'credit' => '0.00',
                    ],
                    [
                        'account_id' => $cashAccountId,
                        'description' => 'Pengeluaran penarikan simpanan',
                        'debit' => '0.00',
                        'credit' => $amount,
                    ],
                ];
            }

            $journal = $this->journalService->post([
                'entry_date' => $transactionDate,
                'description' => sprintf(
                    '%s simpanan %s - %s',
                    $type === 'deposit' ? 'Setoran' : 'Penarikan',
                    $account['savings_name'],
                    $account['account_no']
                ),
                'source_type' => 'SAVINGS_TRANSACTION',
                'source_id' => $transactionId,
                'created_by' => $userId,
                'posted_by' => $userId,
                'lines' => $lines,
            ]);

            if (
                (int) ($journal['id'] ?? 0) <= 0
                || ($journal['status'] ?? '') !== 'posted'
            ) {
                throw new RuntimeException(
                    'Jurnal simpanan gagal diposting.'
                );
            }

            $updatedTransaction = $this->db
                ->table('savings_transactions')
                ->where('id', $transactionId)
                ->where('status', 'draft')
                ->update([
                    'status' => 'posted',
                    'journal_entry_id' => (int) $journal['id'],
                    'posted_by' => $userId,
                    'posted_at' => $now,
                    'updated_at' => $now,
                ]);

            if (
                !$updatedTransaction
                || $this->db->affectedRows() !== 1
            ) {
                throw new RuntimeException(
                    'Gagal memperbarui status transaksi simpanan.'
                );
            }

            $updatedAccount = $this->db->table('savings_accounts')
                ->where('id', $accountId)
                ->update([
                    'balance' => $after,
                    'updated_at' => $now,
                ]);

            if (
                !$updatedAccount
                || $this->db->affectedRows() !== 1
            ) {
                throw new RuntimeException(
                    'Gagal memperbarui saldo rekening simpanan.'
                );
            }

            $activityDescription = sprintf(
                '%s simpanan %s sebesar Rp %s. Nomor transaksi: %s.',
                $type === 'deposit' ? 'Setoran' : 'Penarikan',
                $account['savings_name'],
                $amount,
                $transactionNo
            );

            $this->activityLogService->record(
                $userId,
                $type,
                'savings',
                $activityDescription,
                'SAVINGS_TRANSACTION',
                $transactionId
            );

            if ($this->db->transStatus() === false) {
                throw new RuntimeException(
                    'Transaksi simpanan gagal disimpan secara utuh.'
                );
            }

            if (!$this->db->transCommit()) {
                throw new RuntimeException(
                    'Gagal melakukan commit transaksi simpanan.'
                );
            }

            return $transactionId;
        } catch (Throwable $exception) {
            $this->db->transRollback();

            throw $exception;
        }
    }

    private function resolveSavingsMapping(string $code): string
    {
        return match (strtoupper($code)) {
            'POKOK' => 'SAVINGS_PRINCIPAL',
            'WAJIB' => 'SAVINGS_MANDATORY',
            'SUKARELA' => 'SAVINGS_VOLUNTARY',
            default => throw new RuntimeException(
                'Mapping akun untuk jenis simpanan tidak tersedia.'
            ),
        };
    }

    private function resolveMappedAccount(string $mappingKey): int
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

        if (!is_array($row)) {
            throw new RuntimeException(
                'Mapping akun "' . $mappingKey
                    . '" belum tersedia atau tidak aktif.'
            );
        }

        return (int) $row['id'];
    }

    private function generateTransactionNumber(string $date): string
    {
        $this->db->query(
            'INSERT IGNORE INTO savings_transaction_sequences
                (sequence_date, last_number, created_at, updated_at)
             VALUES (?, 0, NOW(), NOW())',
            [$date]
        );

        $row = $this->db->query(
            'SELECT id, last_number
             FROM savings_transaction_sequences
             WHERE sequence_date = ?
             LIMIT 1
             FOR UPDATE',
            [$date]
        )->getRowArray();

        if (!is_array($row)) {
            throw new RuntimeException(
                'Gagal mengunci nomor transaksi simpanan.'
            );
        }

        $next = (int) $row['last_number'] + 1;

        $updated = $this->db->table('savings_transaction_sequences')
            ->where('id', (int) $row['id'])
            ->update([
                'last_number' => $next,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        if (
            !$updated
            || $this->db->affectedRows() !== 1
            || $this->db->transStatus() === false
        ) {
            throw new RuntimeException(
                'Gagal memperbarui nomor transaksi simpanan.'
            );
        }

        return 'SS'
            . str_replace('-', '', $date)
            . str_pad(
                (string) $next,
                6,
                '0',
                STR_PAD_LEFT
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

        if (!function_exists('bcadd')) {
            throw new RuntimeException(
                'Ekstensi PHP BCMath belum aktif.'
            );
        }

        return bcadd($amount, '0', 2);
    }
}
