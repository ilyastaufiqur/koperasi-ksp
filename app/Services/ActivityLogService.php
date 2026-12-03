<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use RuntimeException;

final class ActivityLogService
{
    private readonly BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public function record(
        ?int $userId,
        string $activityType,
        string $module,
        string $description,
        ?string $referenceType = null,
        ?int $referenceId = null
    ): int {
        if ($activityType === '' || $module === '') {
            throw new RuntimeException('Jenis aktivitas dan modul wajib diisi.');
        }

        $request = service('request');

        $data = [
            'user_id' => $userId,
            'activity_type' => $activityType,
            'module' => $module,
            'description' => $description,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'ip_address' => $request->getIPAddress(),
            'user_agent' => substr(
                (string) $request->getUserAgent(),
                0,
                255
            ),
            'created_at' => date('Y-m-d H:i:s'),
        ];

        if (!$this->db->table('activity_logs')->insert($data)) {
            throw new RuntimeException('Gagal menyimpan activity log.');
        }

        return (int) $this->db->insertID();
    }
}
