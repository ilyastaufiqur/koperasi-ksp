<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

final class UserManagementModel extends Model
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'member_id',
        'name',
        'username',
        'email',
        'password_hash',
        'is_active',
        'last_login_at',
    ];

    public function getUsers(string $keyword = ''): array
    {
        $builder = $this->db->table('users u')
            ->select([
                'u.id',
                'u.member_id',
                'u.name',
                'u.username',
                'u.email',
                'u.is_active',
                'u.created_at',
                'm.full_name AS member_name',
            ])
            ->join('members m', 'm.id = u.member_id', 'left');

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('u.name', $keyword)
                ->orLike('u.username', $keyword)
                ->orLike('u.email', $keyword)
                ->orLike('m.full_name', $keyword)
                ->groupEnd();
        }

        $users = $builder
            ->orderBy('u.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($users as &$user) {
            $user['roles'] = $this->db->table('user_roles ur')
                ->select('r.id, r.name, r.slug')
                ->join('roles r', 'r.id = ur.role_id')
                ->where('ur.user_id', $user['id'])
                ->get()
                ->getResultArray();
        }

        unset($user);

        return $users;
    }

    public function getUserWithRoles(int $id): ?array
    {
        $user = $this->find($id);

        if ($user === null) {
            return null;
        }

        $user['roles'] = $this->db->table('user_roles ur')
            ->select('r.id, r.name, r.slug')
            ->join('roles r', 'r.id = ur.role_id')
            ->where('ur.user_id', $id)
            ->get()
            ->getResultArray();

        return $user;
    }

    public function getAvailableRoles(): array
    {
        return $this->db->table('roles')
            ->select('id, name, slug')
            ->whereIn('slug', [
                'admin',
                'manager',
                'teller',
                'member',
            ])
            ->orderBy('id')
            ->get()
            ->getResultArray();
    }

    public function replaceUserRole(int $userId, int $roleId): void
    {
        $this->db->table('user_roles')
            ->where('user_id', $userId)
            ->delete();

        $this->db->table('user_roles')->insert([
            'user_id' => $userId,
            'role_id' => $roleId,
        ]);
    }

    public function memberAlreadyLinked(
        int $memberId,
        ?int $exceptUserId = null
    ): bool {
        $builder = $this->db->table('users')
            ->where('member_id', $memberId);

        if ($exceptUserId !== null) {
            $builder->where('id !=', $exceptUserId);
        }

        return $builder->countAllResults() > 0;
    }

    public function countActiveAdmins(): int
    {
        return (int) $this->db->table('user_roles ur')
            ->join('roles r', 'r.id = ur.role_id')
            ->join('users u', 'u.id = ur.user_id')
            ->where('r.slug', 'admin')
            ->where('u.is_active', 1)
            ->countAllResults();
    }
}
