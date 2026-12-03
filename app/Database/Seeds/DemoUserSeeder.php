<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;

final class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $db = $this->db;
        $now = date('Y-m-d H:i:s');

        $accounts = [
            [
                'username' => 'admin',
                'name' => 'Administrator',
                'email' => 'admin@koperasi.test',
                'password' => 'Admin123!',
                'role' => 'admin',
                'member_no' => null,
            ],
            [
                'username' => 'manager',
                'name' => 'Ketua Koperasi',
                'email' => 'manager@koperasi.test',
                'password' => 'Manager123!',
                'role' => 'manager',
                'member_no' => null,
            ],
            [
                'username' => 'teller',
                'name' => 'Petugas Teller',
                'email' => 'teller@koperasi.test',
                'password' => 'Teller123!',
                'role' => 'teller',
                'member_no' => null,
            ],
            [
                'username' => 'anggota',
                'name' => 'Anggota Demo',
                'email' => 'anggota@koperasi.test',
                'password' => 'Anggota123!',
                'role' => 'member',
                'member_no' => 'AGT-DEMO-001',
            ],
        ];

        $db->transBegin();

        try {
            foreach ($accounts as $account) {
                $memberId = null;

                if ($account['member_no'] !== null) {
                    $member = $db->table('members')
                        ->where('member_no', $account['member_no'])
                        ->get()
                        ->getRowArray();

                    if ($member === null) {
                        $db->table('members')->insert([
                            'member_no' => $account['member_no'],
                            'full_name' => $account['name'],
                            'email' => $account['email'],
                            'joined_at' => date('Y-m-d'),
                            'status' => 'active',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);

                        $memberId = (int) $db->insertID();
                    } else {
                        $memberId = (int) $member['id'];
                    }
                }

                $user = $db->table('users')
                    ->where('username', $account['username'])
                    ->get()
                    ->getRowArray();

                $userData = [
                    'member_id' => $memberId,
                    'name' => $account['name'],
                    'email' => $account['email'],
                    'username' => $account['username'],
                    'password_hash' => password_hash(
                        $account['password'],
                        PASSWORD_DEFAULT
                    ),
                    'is_active' => 1,
                    'updated_at' => $now,
                ];

                if ($user === null) {
                    $userData['created_at'] = $now;

                    $db->table('users')->insert($userData);
                    $userId = (int) $db->insertID();
                } else {
                    $userId = (int) $user['id'];

                    $db->table('users')
                        ->where('id', $userId)
                        ->update($userData);
                }

                $role = $db->table('roles')
                    ->where('slug', $account['role'])
                    ->get()
                    ->getRowArray();

                if ($role === null) {
                    throw new RuntimeException(
                        'Role tidak ditemukan: ' . $account['role']
                    );
                }

                $db->table('user_roles')
                    ->where('user_id', $userId)
                    ->delete();

                $db->table('user_roles')->insert([
                    'user_id' => $userId,
                    'role_id' => (int) $role['id'],
                ]);
            }

            if ($db->transStatus() === false) {
                throw new RuntimeException('Gagal menyimpan akun demo.');
            }

            $db->transCommit();
        } catch (\Throwable $exception) {
            $db->transRollback();

            throw $exception;
        }
    }
}
