<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\UserManagementModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use RuntimeException;
use Throwable;

final class UserManagementService
{
    private BaseConnection $db;
    private UserManagementModel $users;

    public function __construct()
    {
        $this->db = Database::connect();
        $this->users = new UserManagementModel();
    }

    public function getAll(string $keyword = ''): array
    {
        return $this->users->getUsers(trim($keyword));
    }

    public function getRoles(): array
    {
        return $this->users->getAvailableRoles();
    }

    public function getById(int $id): ?array
    {
        return $this->users->getUserWithRoles($id);
    }

    public function create(array $data): int
    {
        $role = $this->validateRole((int) $data['role_id']);

        $username = trim((string) $data['username']);
        $name = trim((string) ($data['name'] ?? $username));

        if ($name === '') {
            throw new RuntimeException('Nama pengguna wajib diisi.');
        }

        $memberId = $this->validateMember(
            $data['member_id'] ?? '',
            null,
            $role['slug']
        );

        $this->db->transBegin();

        try {
            $userId = $this->users->insert([
                'member_id' => $memberId,
                'name' => $name,
                'username' => $username,
                'email' => strtolower(trim((string) $data['email'])),
                'password_hash' => password_hash(
                    (string) $data['password'],
                    PASSWORD_DEFAULT
                ),
                'is_active' => (int) $data['is_active'],
            ], true);

            if (!$userId) {
                throw new RuntimeException(
                    'Gagal menyimpan akun pengguna: '
                        . implode(', ', $this->users->errors())
                );
            }

            $this->users->replaceUserRole(
                (int) $userId,
                (int) $role['id']
            );

            $this->writeActivity(
                'user.created',
                (int) $userId,
                null,
                [
                    'name' => $name,
                    'username' => $username,
                    'email' => strtolower(trim((string) $data['email'])),
                    'role' => $role['slug'],
                    'member_id' => $memberId,
                ]
            );

            if ($this->db->transStatus() === false) {
                throw new RuntimeException(
                    'Transaksi pembuatan pengguna gagal.'
                );
            }

            $this->db->transCommit();

            return (int) $userId;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function update(int $id, array $data): void
    {
        $existing = $this->users->getUserWithRoles($id);

        if ($existing === null) {
            throw new RuntimeException('Pengguna tidak ditemukan.');
        }

        $role = $this->validateRole((int) $data['role_id']);

        $username = trim((string) $data['username']);
        $name = trim((string) ($data['name'] ?? $existing['name'] ?? $username));

        if ($name === '') {
            throw new RuntimeException('Nama pengguna wajib diisi.');
        }

        $memberId = $this->validateMember(
            $data['member_id'] ?? '',
            $id,
            $role['slug']
        );

        $currentUserId = (int) session('user_id');

        if ($id === $currentUserId) {
            if ((int) $data['is_active'] !== 1) {
                throw new RuntimeException(
                    'Anda tidak dapat menonaktifkan akun sendiri.'
                );
            }

            $oldRole = $existing['roles'][0]['slug'] ?? '';

            if ($oldRole !== $role['slug']) {
                throw new RuntimeException(
                    'Anda tidak dapat mengubah role akun sendiri.'
                );
            }
        }

        $oldRole = $existing['roles'][0]['slug'] ?? '';

        if (
            $oldRole === 'admin'
            && ($role['slug'] !== 'admin'
                || (int) $data['is_active'] !== 1
            )
            && $this->users->countActiveAdmins() <= 1
        ) {
            throw new RuntimeException(
                'Tidak dapat mengubah admin terakhir yang masih aktif.'
            );
        }

        $this->db->transBegin();

        try {
            $payload = [
                'member_id' => $memberId,
                'name' => $name,
                'username' => $username,
                'email' => strtolower(trim((string) $data['email'])),
                'is_active' => (int) $data['is_active'],
            ];

            if (!empty($data['password'])) {
                $payload['password_hash'] = password_hash(
                    (string) $data['password'],
                    PASSWORD_DEFAULT
                );
            }

            if (!$this->users->update($id, $payload)) {
                throw new RuntimeException(
                    'Gagal memperbarui pengguna: '
                        . implode(', ', $this->users->errors())
                );
            }

            $this->users->replaceUserRole(
                $id,
                (int) $role['id']
            );

            $this->writeActivity(
                'user.updated',
                $id,
                [
                    'name' => $existing['name'] ?? null,
                    'username' => $existing['username'],
                    'email' => $existing['email'],
                    'is_active' => $existing['is_active'],
                    'role' => $oldRole,
                    'member_id' => $existing['member_id'],
                ],
                [
                    'name' => $name,
                    'username' => $payload['username'],
                    'email' => $payload['email'],
                    'is_active' => $payload['is_active'],
                    'role' => $role['slug'],
                    'member_id' => $memberId,
                ]
            );

            if ($this->db->transStatus() === false) {
                throw new RuntimeException(
                    'Transaksi perubahan pengguna gagal.'
                );
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function validateRole(int $roleId): array
    {
        $role = $this->db->table('roles')
            ->where('id', $roleId)
            ->whereIn('slug', [
                'admin',
                'manager',
                'teller',
                'member',
            ])
            ->get()
            ->getRowArray();

        if ($role === null) {
            throw new RuntimeException('Role pengguna tidak valid.');
        }

        return $role;
    }

    private function validateMember(
        mixed $memberId,
        ?int $exceptUserId,
        string $roleSlug
    ): ?int {
        if ($memberId === '' || $memberId === null) {
            if ($roleSlug === 'member') {
                throw new RuntimeException(
                    'Akun dengan role Member wajib terhubung ke data anggota.'
                );
            }

            return null;
        }

        $memberId = (int) $memberId;

        $member = $this->db->table('members')
            ->where('id', $memberId)
            ->get()
            ->getRowArray();

        if ($member === null) {
            throw new RuntimeException('Data anggota tidak ditemukan.');
        }

        if (
            $this->users->memberAlreadyLinked(
                $memberId,
                $exceptUserId
            )
        ) {
            throw new RuntimeException(
                'Anggota tersebut sudah memiliki akun pengguna.'
            );
        }

        if (
            isset($member['status'])
            && $roleSlug === 'member'
            && $member['status'] !== 'active'
        ) {
            throw new RuntimeException(
                'Anggota tidak aktif tidak dapat diberikan akun Member.'
            );
        }

        return $memberId;
    }


    private function writeActivity(
        string $action,
        int $entityId,
        ?array $oldValues,
        ?array $newValues
    ): void {
        if (!$this->db->tableExists('activity_logs')) {
            throw new RuntimeException(
                'Tabel activity_logs tidak ditemukan.'
            );
        }

        $fields = $this->db->getFieldNames('activity_logs');

        $candidate = [
            'user_id' => session('user_id'),
            'activity_type' => $action,
            'module' => 'users',
            'description' => 'Aktivitas pengelolaan pengguna: ' . $action,
            'ip_address' => service('request')->getIPAddress(),
            'user_agent' => substr(
                (string) service('request')->getUserAgent(),
                0,
                500
            ),
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $row = [];

        foreach ($candidate as $field => $value) {
            if (in_array($field, $fields, true)) {
                $row[$field] = $value;
            }
        }

        foreach (['activity_type', 'module', 'description'] as $required) {
            if (!isset($row[$required]) || $row[$required] === '') {
                throw new RuntimeException(
                    "Kolom wajib {$required} tidak tersedia pada activity_logs."
                );
            }
        }

        if (!$this->db->table('activity_logs')->insert($row)) {
            throw new RuntimeException(
                'Gagal mencatat activity log: '
                    . $this->db->error()['message']
            );
        }

        if ($this->db->affectedRows() !== 1) {
            throw new RuntimeException(
                'Activity log tidak berhasil disimpan.'
            );
        }
    }
}
