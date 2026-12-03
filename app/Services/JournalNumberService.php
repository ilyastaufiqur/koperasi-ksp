<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

final class JournalNumberService
{
    public function __construct(
        private readonly BaseConnection $db
    ) {
    }

    public function next(string $periodKey): string
    {
        if (!preg_match('/^\d{6}$/', $periodKey)) {
            throw new RuntimeException(
                'Format periode jurnal tidak valid.'
            );
        }

        $inserted = $this->db->query(
            'INSERT IGNORE INTO journal_sequences
                (period_key, last_number, created_at, updated_at)
             VALUES (?, 0, NOW(), NOW())',
            [$periodKey]
        );

        if ($inserted === false || !$this->db->transStatus()) {
            throw new RuntimeException(
                'Gagal menyiapkan sequence nomor jurnal.'
            );
        }

        $row = $this->db->query(
            'SELECT id, last_number
             FROM journal_sequences
             WHERE period_key = ?
             LIMIT 1
             FOR UPDATE',
            [$periodKey]
        )->getRowArray();

        if (!is_array($row)) {
            throw new RuntimeException(
                'Gagal mengunci nomor jurnal.'
            );
        }

        $next = (int) $row['last_number'] + 1;

        $updated = $this->db->table('journal_sequences')
            ->where('id', (int) $row['id'])
            ->update([
                'last_number' => $next,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        if (
            !$updated
            || $this->db->affectedRows() !== 1
            || !$this->db->transStatus()
        ) {
            throw new RuntimeException(
                'Gagal memperbarui nomor jurnal.'
            );
        }

        return sprintf('%06d', $next);
    }
}
