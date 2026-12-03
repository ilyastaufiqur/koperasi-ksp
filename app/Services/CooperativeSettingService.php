<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use RuntimeException;

final class CooperativeSettingService
{
    private readonly BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public function get(string $key, ?string $default = null): ?string
    {
        $row = $this->db->table('cooperative_settings')
            ->select('setting_value')
            ->where('setting_key', $key)
            ->get()
            ->getRowArray();

        return $row === null
            ? $default
            : $row['setting_value'];
    }

    public function set(
        string $key,
        ?string $value,
        string $group = 'general',
        ?string $description = null,
        bool $isPublic = false
    ): void {
        if (trim($key) === '') {
            throw new RuntimeException('Kunci pengaturan wajib diisi.');
        }

        $existing = $this->db->table('cooperative_settings')
            ->select('id')
            ->where('setting_key', $key)
            ->get()
            ->getRowArray();

        $data = [
            'setting_key' => $key,
            'setting_value' => $value,
            'setting_group' => $group,
            'description' => $description,
            'is_public' => $isPublic ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($existing !== null) {
            $this->db->table('cooperative_settings')
                ->where('id', (int) $existing['id'])
                ->update($data);

            return;
        }

        $data['created_at'] = date('Y-m-d H:i:s');

        if (!$this->db->table('cooperative_settings')->insert($data)) {
            throw new RuntimeException('Gagal menyimpan pengaturan koperasi.');
        }
    }

    public function allByGroup(string $group): array
    {
        return $this->db->table('cooperative_settings')
            ->where('setting_group', $group)
            ->orderBy('setting_key', 'ASC')
            ->get()
            ->getResultArray();
    }
}
