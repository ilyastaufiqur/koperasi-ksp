<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SavingsTypeModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use RuntimeException;
use Throwable;

final class SavingsTypeService
{
    private SavingsTypeModel $model;
    private BaseConnection $db;

    public function __construct()
    {
        $this->model = new SavingsTypeModel();
        $this->db = Database::connect();
    }

    public function getAll(array $filters = []): array
    {
        return $this->model->getTypesWithFilters($filters);
    }

    public function getById(int $id): ?array
    {
        $record = $this->model->find($id);

        return is_array($record) ? $record : null;
    }

    public function create(array $input): int
    {
        $data = $this->normalize($input);

        $this->validateBusinessRules($data);

        if ($this->model->isCodeUsed($data['code'])) {
            throw new RuntimeException('Kode jenis simpanan sudah digunakan.');
        }

        $this->db->transBegin();

        try {
            if (!$this->model->insert($data)) {
                throw new RuntimeException(
                    implode(' ', $this->model->errors())
                );
            }

            $id = (int) $this->model->getInsertID();

            $this->writeActivity(
                'create',
                'Menambahkan jenis simpanan ' . $data['name']
            );

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Gagal menyimpan jenis simpanan.');
            }

            $this->db->transCommit();

            return $id;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function update(int $id, array $input): void
    {
        $existing = $this->model->find($id);

        if (!is_array($existing)) {
            throw new RuntimeException('Jenis simpanan tidak ditemukan.');
        }

        $data = $this->normalize($input);
        $this->validateBusinessRules($data);

        if ($this->model->isCodeUsed($data['code'], $id)) {
            throw new RuntimeException('Kode jenis simpanan sudah digunakan.');
        }

        $this->db->transBegin();

        try {
            if (!$this->model->update($id, $data)) {
                throw new RuntimeException(
                    implode(' ', $this->model->errors())
                );
            }

            $this->writeActivity(
                'update',
                'Memperbarui jenis simpanan ' . $data['name']
            );

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Gagal memperbarui jenis simpanan.');
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function toggleStatus(int $id): void
    {
        $record = $this->model->find($id);

        if (!is_array($record)) {
            throw new RuntimeException('Jenis simpanan tidak ditemukan.');
        }

        $newStatus = (int) $record['is_active'] === 1 ? 0 : 1;

        $this->db->transBegin();

        try {
            if (!$this->model->update($id, ['is_active' => $newStatus])) {
                throw new RuntimeException('Gagal mengubah status jenis simpanan.');
            }

            $this->writeActivity(
                'status',
                sprintf(
                    'Mengubah status jenis simpanan %s menjadi %s',
                    $record['name'],
                    $newStatus === 1 ? 'aktif' : 'nonaktif'
                )
            );

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Gagal menyimpan perubahan status.');
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function normalize(array $input): array
    {
        return [
            'code' => strtoupper(trim((string) ($input['code'] ?? ''))),
            'name' => trim((string) ($input['name'] ?? '')),
            'description' => trim((string) ($input['description'] ?? '')) ?: null,
            'is_withdrawable' => (int) ($input['is_withdrawable'] ?? 0),
            'is_mandatory' => (int) ($input['is_mandatory'] ?? 0),
            'is_active' => (int) ($input['is_active'] ?? 0),
            'sort_order' => max(0, (int) ($input['sort_order'] ?? 0)),
        ];
    }

    private function validateBusinessRules(array $data): void
    {
        if (
            !in_array($data['is_withdrawable'], [0, 1], true)
            || !in_array($data['is_mandatory'], [0, 1], true)
            || !in_array($data['is_active'], [0, 1], true)
        ) {
            throw new RuntimeException('Pilihan status jenis simpanan tidak valid.');
        }

        if ($data['is_mandatory'] === 1 && $data['is_withdrawable'] === 1) {
            throw new RuntimeException(
                'Simpanan wajib tidak boleh diatur dapat ditarik.'
            );
        }

        if ($data['code'] === '' || $data['name'] === '') {
            throw new RuntimeException('Kode dan nama jenis simpanan wajib diisi.');
        }
    }

    private function writeActivity(string $action, string $description): void
    {
        $table = 'activity_logs';

        if (!$this->db->tableExists($table)) {
            return;
        }

        $available = $this->db->getFieldNames($table);
        $candidate = [
            'user_id' => session()->get('user_id'),
            'activity_type' => $action,
            'module' => 'savings_types',
            'description' => $description,
            'ip_address' => service('request')->getIPAddress(),
            'user_agent' => substr(
                (string) service('request')->getUserAgent(),
                0,
                255
            ),
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $payload = array_intersect_key(
            $candidate,
            array_flip($available)
        );

        if ($payload !== []) {
            $this->db->table($table)->insert($payload);
        }
    }
}
