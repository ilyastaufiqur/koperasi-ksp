<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\UserModel;
use Config\Database;

final class AuthService
{
    public function login(string $identity, string $password): bool
    {
        $db = Database::connect();

        $user = $db->table('users')
            ->groupStart()
            ->where('username', $identity)
            ->orWhere('email', $identity)
            ->groupEnd()
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            return false;
        }

        session()->regenerate(true);

        session()->set([
            'user_id'       => (int) $user['id'],
            'user_name'     => $user['name'],
            'user_email'    => $user['email'],
            'is_logged_in'  => true,
        ]);

        $roles = $db->table('user_roles ur')
            ->select('r.slug')
            ->join('roles r', 'r.id = ur.role_id')
            ->where('ur.user_id', $user['id'])
            ->get()
            ->getResultArray();

        session()->set('roles', array_column($roles, 'slug'));

        $permissions = $db->table('role_permissions rp')
            ->select('p.slug')
            ->distinct()
            ->join('permissions p', 'p.id = rp.permission_id')
            ->join('user_roles ur', 'ur.role_id = rp.role_id')
            ->where('ur.user_id', $user['id'])
            ->get()
            ->getResultArray();

        session()->set('permissions', array_column($permissions, 'slug'));

        $db->table('users')
            ->where('id', $user['id'])
            ->update([
                'last_login_at' => date('Y-m-d H:i:s'),
                'last_login_ip' => service('request')->getIPAddress(),
            ]);

        return true;
    }

    public function logout(): void
    {
        session()->remove([
            'user_id',
            'user_name',
            'user_email',
            'is_logged_in',
            'roles',
            'permissions',
        ]);

        session()->regenerate(true);
    }
}
