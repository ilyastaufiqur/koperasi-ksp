<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use InvalidArgumentException;
use RuntimeException;

final class AccountingService
{
    private readonly BaseConnection $db;
    private readonly ActivityLogService $activityLogService;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
        $this->activityLogService = new ActivityLogService($this->db);
    }

    public function getAllAccounts(): array
    {
        return $this->db->query(
            "SELECT a.*, ac.code AS category_code, ac.name AS category_name, ac.report_group,
                    p.code AS parent_code, p.name AS parent_name
             FROM accounts a
             INNER JOIN account_categories ac ON ac.id = a.category_id
             LEFT JOIN accounts p ON p.id = a.parent_id
             ORDER BY a.code ASC"
        )->getResultArray();
    }

    public function getAccountCategories(): array
    {
        return $this->db->table('account_categories')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function findAccount(int $id): ?array
    {
        return $this->db->table('accounts')->where('id', $id)->get()->getRowArray();
    }

    public function createAccount(array $data, int $actorId): int
    {
        $code = trim((string) ($data['code'] ?? ''));
        $name = trim((string) ($data['name'] ?? ''));
        $categoryId = (int) ($data['category_id'] ?? 0);
        $normalBalance = (string) ($data['normal_balance'] ?? '');
        $parentId = !empty($data['parent_id']) ? (int) $data['parent_id'] : null;

        if ($code === '' || $name === '' || $categoryId <= 0) {
            throw new InvalidArgumentException('Kode akun, nama akun, dan kategori wajib diisi.');
        }

        if (!in_array($normalBalance, ['debit', 'credit'], true)) {
            throw new InvalidArgumentException('Saldo normal harus debit atau credit.');
        }

        $exists = $this->db->table('accounts')->where('code', $code)->countAllResults();
        if ($exists > 0) {
            throw new RuntimeException('Kode akun ' . $code . ' sudah digunakan.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('accounts')->insert([
            'category_id' => $categoryId,
            'normal_balance' => $normalBalance,
            'parent_id' => $parentId,
            'code' => $code,
            'name' => $name,
            'description' => trim((string) ($data['description'] ?? '')),
            'is_postable' => isset($data['is_postable']) ? 1 : 0,
            'is_active' => isset($data['is_active']) ? 1 : 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $id = (int) $this->db->insertID();

        $this->activityLogService->record(
            $actorId,
            'coa.created',
            'accounting',
            sprintf('Menambahkan akun COA baru: %s - %s', $code, $name),
            'ACCOUNT',
            $id
        );

        return $id;
    }

    public function updateAccount(int $id, array $data, int $actorId): void
    {
        $existing = $this->findAccount($id);
        if ($existing === null) {
            throw new RuntimeException('Akun tidak ditemukan.');
        }

        $name = trim((string) ($data['name'] ?? ''));
        $normalBalance = (string) ($data['normal_balance'] ?? $existing['normal_balance']);
        $isActive = isset($data['is_active']) ? 1 : 0;

        if ($name === '' || !in_array($normalBalance, ['debit', 'credit'], true)) {
            throw new InvalidArgumentException('Data pembaruan akun tidak valid.');
        }

        if ($isActive === 0) {
            $mapped = $this->db->table('account_mappings')
                ->where('account_id', $id)
                ->where('is_active', 1)
                ->countAllResults();
            if ($mapped > 0) {
                throw new RuntimeException('Akun sedang digunakan pada pemetaan transaksi aktif dan tidak boleh dinonaktifkan.');
            }
        }

        $this->db->table('accounts')->where('id', $id)->update([
            'name' => $name,
            'normal_balance' => $normalBalance,
            'description' => trim((string) ($data['description'] ?? '')),
            'is_postable' => isset($data['is_postable']) ? 1 : 0,
            'is_active' => $isActive,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->activityLogService->record(
            $actorId,
            'coa.updated',
            'accounting',
            sprintf('Memperbarui akun COA: %s - %s (normal: %s, aktif: %d)', $existing['code'], $name, $normalBalance, $isActive),
            'ACCOUNT',
            $id
        );
    }

    public function getAccountMappings(): array
    {
        return $this->db->query(
            "SELECT am.*, a.code AS account_code, a.name AS account_name
             FROM account_mappings am
             INNER JOIN accounts a ON a.id = am.account_id
             ORDER BY am.id ASC"
        )->getResultArray();
    }

    public function updateAccountMapping(int $mappingId, int $accountId, int $actorId): void
    {
        $account = $this->db->table('accounts')
            ->where('id', $accountId)
            ->where('is_active', 1)
            ->where('is_postable', 1)
            ->get()
            ->getRowArray();

        if ($account === null) {
            throw new RuntimeException('Akun tujuan pemetaan tidak valid, tidak aktif, atau bukan akun postable.');
        }

        $mapping = $this->db->table('account_mappings')->where('id', $mappingId)->get()->getRowArray();
        if ($mapping === null) {
            throw new RuntimeException('Data pemetaan tidak ditemukan.');
        }

        $this->db->table('account_mappings')->where('id', $mappingId)->update([
            'account_id' => $accountId,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->activityLogService->record(
            $actorId,
            'coa.mapping_updated',
            'accounting',
            sprintf('Mengubah pemetaan %s ke akun %s - %s', $mapping['mapping_key'], $account['code'], $account['name']),
            'ACCOUNT_MAPPING',
            $mappingId
        );
    }

    public function getJournals(?string $startDate = null, ?string $endDate = null, ?string $status = null): array
    {
        $sql = "SELECT je.*, u.name AS created_by_name,
                       COALESCE(SUM(jl.debit), 0) AS total_debit,
                       COALESCE(SUM(jl.credit), 0) AS total_credit
                FROM journal_entries je
                LEFT JOIN users u ON u.id = je.created_by
                LEFT JOIN journal_lines jl ON jl.journal_entry_id = je.id
                WHERE 1=1";
        $params = [];

        if ($startDate !== null && $startDate !== '') {
            $sql .= " AND je.entry_date >= ?";
            $params[] = $startDate;
        }
        if ($endDate !== null && $endDate !== '') {
            $sql .= " AND je.entry_date <= ?";
            $params[] = $endDate;
        }
        if ($status !== null && $status !== '') {
            $sql .= " AND je.status = ?";
            $params[] = $status;
        }

        $sql .= " GROUP BY je.id ORDER BY je.entry_date DESC, je.id DESC";

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function getJournalDetail(int $journalEntryId): ?array
    {
        $entry = $this->db->query(
            "SELECT je.*, u.name AS created_by_name, p.name AS posted_by_name,
                    rev.entry_no AS reversal_of_entry_no
             FROM journal_entries je
             LEFT JOIN users u ON u.id = je.created_by
             LEFT JOIN users p ON p.id = je.posted_by
             LEFT JOIN journal_entries rev ON rev.id = je.reversal_of_id
             WHERE je.id = ? LIMIT 1",
            [$journalEntryId]
        )->getRowArray();

        if ($entry === null) {
            return null;
        }

        $entry['lines'] = $this->db->query(
            "SELECT jl.*, a.code AS account_code, a.name AS account_name
             FROM journal_lines jl
             INNER JOIN accounts a ON a.id = jl.account_id
             WHERE jl.journal_entry_id = ?
             ORDER BY jl.line_number ASC",
            [$journalEntryId]
        )->getResultArray();

        return $entry;
    }
}
