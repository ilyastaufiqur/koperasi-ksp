<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

final class AuditLogService
{
    private readonly BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Mengambil daftar activity_logs secara read-only dengan filter (PRD 6.15).
     */
    public function getLogs(
        ?string $module = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $keyword = null,
        int $limit = 150
    ): array {
        $sql = "SELECT al.*, u.name AS user_name, u.username
                FROM activity_logs al
                LEFT JOIN users u ON u.id = al.user_id
                WHERE 1=1";
        $params = [];

        if ($module !== null && $module !== '') {
            $sql .= " AND al.module = ?";
            $params[] = $module;
        }

        if ($startDate !== null && $startDate !== '') {
            $sql .= " AND DATE(al.created_at) >= ?";
            $params[] = $startDate;
        }

        if ($endDate !== null && $endDate !== '') {
            $sql .= " AND DATE(al.created_at) <= ?";
            $params[] = $endDate;
        }

        if ($keyword !== null && trim($keyword) !== '') {
            $sql .= " AND (al.description LIKE ? OR al.activity_type LIKE ? OR u.name LIKE ?)";
            $like = '%' . trim($keyword) . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= " ORDER BY al.id DESC LIMIT ?";
        $params[] = $limit;

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function getDistinctModules(): array
    {
        $rows = $this->db->query(
            "SELECT DISTINCT module FROM activity_logs ORDER BY module ASC"
        )->getResultArray();

        return array_column($rows, 'module');
    }
}
