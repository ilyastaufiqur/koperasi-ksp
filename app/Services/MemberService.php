<?php

declare(strict_types=1);

namespace App\Services;

use Config\Database;
use RuntimeException;

final class MemberService
{
    public function generateMemberNumber(): string
    {
        $db = Database::connect();
        $year = date('Y');
        $prefix = 'AGT-' . $year . '-';

        $lastMember = $db->table('members')
            ->select('member_no')
            ->like('member_no', $prefix, 'after')
            ->orderBy('member_no', 'DESC')
            ->get(1)
            ->getRowArray();

        $lastNumber = 0;

        if ($lastMember !== null) {
            $parts = explode('-', (string) $lastMember['member_no']);
            $lastNumber = (int) end($parts);
        }

        return $prefix . str_pad(
            (string) ($lastNumber + 1),
            5,
            '0',
            STR_PAD_LEFT
        );
    }

    public function recordStatusHistory(
        int $memberId,
        ?string $oldStatus,
        string $newStatus,
        int $userId
    ): void {
        $db = Database::connect();
        $table = 'member_status_histories';

        if (!$db->tableExists($table)) {
            throw new RuntimeException(
                'Tabel riwayat status anggota tidak ditemukan.'
            );
        }

        $columns = $db->getFieldNames($table);
        $available = array_flip($columns);

        if (!isset($available['member_id'])) {
            throw new RuntimeException(
                'Kolom member_id tidak ditemukan pada tabel riwayat.'
            );
        }

        $data = [
            'member_id' => $memberId,
        ];

        $this->putFirstExisting(
            $data,
            $available,
            ['old_status', 'previous_status', 'from_status'],
            $oldStatus
        );

        $this->putFirstExisting(
            $data,
            $available,
            ['new_status', 'current_status', 'to_status', 'status'],
            $newStatus
        );

        $this->putFirstExisting(
            $data,
            $available,
            ['changed_by', 'user_id', 'created_by'],
            $userId
        );

        $this->putFirstExisting(
            $data,
            $available,
            ['changed_at', 'created_at', 'recorded_at'],
            date('Y-m-d H:i:s')
        );

        $result = $db->table($table)->insert($data);

        if (!$result || $db->affectedRows() !== 1) {
            throw new RuntimeException(
                'Gagal menyimpan riwayat status anggota.'
            );
        }
    }

    private function putFirstExisting(
        array &$data,
        array $available,
        array $candidates,
        mixed $value
    ): void {
        foreach ($candidates as $column) {
            if (isset($available[$column])) {
                $data[$column] = $value;
                return;
            }
        }
    }
}
