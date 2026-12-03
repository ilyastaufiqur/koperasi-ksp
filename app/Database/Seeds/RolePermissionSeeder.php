<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;
use Throwable;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $this->db->transBegin();

        try {
            $now = date('Y-m-d H:i:s');

            $roles = [
                [
                    'name'        => 'Administrator',
                    'slug'        => 'admin',
                    'description' => 'Pengelola sistem dan konfigurasi koperasi.',
                    'is_system'   => 1,
                ],
                [
                    'name'        => 'Ketua / Manajer',
                    'slug'        => 'manager',
                    'description' => 'Pengawas operasional dan pemberi persetujuan transaksi tertentu.',
                    'is_system'   => 1,
                ],
                [
                    'name'        => 'Teller / Kasir',
                    'slug'        => 'teller',
                    'description' => 'Petugas transaksi simpanan dan pembayaran.',
                    'is_system'   => 1,
                ],
                [
                    'name'        => 'Anggota',
                    'slug'        => 'member',
                    'description' => 'Pengguna portal anggota koperasi.',
                    'is_system'   => 1,
                ],
            ];

            $permissions = [
                ['name' => 'Melihat Dashboard', 'slug' => 'dashboard.view', 'module' => 'dashboard'],

                ['name' => 'Mengelola Pengguna', 'slug' => 'admin.users', 'module' => 'users'],
                ['name' => 'Melihat Pengguna', 'slug' => 'users.view', 'module' => 'users'],
                ['name' => 'Membuat Pengguna', 'slug' => 'users.create', 'module' => 'users'],
                ['name' => 'Mengubah Pengguna', 'slug' => 'users.update', 'module' => 'users'],
                ['name' => 'Menonaktifkan Pengguna', 'slug' => 'users.deactivate', 'module' => 'users'],
                ['name' => 'Mengatur Role Pengguna', 'slug' => 'users.assign_role', 'module' => 'users'],
                ['name' => 'Reset Password Pengguna', 'slug' => 'users.reset_password', 'module' => 'users'],

                ['name' => 'Melihat Anggota', 'slug' => 'members.view', 'module' => 'members'],
                ['name' => 'Membuat Anggota', 'slug' => 'members.create', 'module' => 'members'],
                ['name' => 'Mengubah Anggota', 'slug' => 'members.update', 'module' => 'members'],
                ['name' => 'Menonaktifkan Anggota', 'slug' => 'members.deactivate', 'module' => 'members'],

                ['name' => 'Melihat Simpanan', 'slug' => 'savings.view', 'module' => 'savings'],
                ['name' => 'Membuat Setoran Simpanan', 'slug' => 'savings.deposit', 'module' => 'savings'],
                ['name' => 'Membuat Penarikan Simpanan', 'slug' => 'savings.withdraw', 'module' => 'savings'],
                ['name' => 'Mengelola Jenis Simpanan', 'slug' => 'savings.manage_types', 'module' => 'savings'],

                ['name' => 'Melihat Pinjaman', 'slug' => 'loans.view', 'module' => 'loans'],
                ['name' => 'Membuat Pengajuan Pinjaman', 'slug' => 'loans.apply', 'module' => 'loans'],
                ['name' => 'Meninjau Pengajuan Pinjaman', 'slug' => 'loans.review', 'module' => 'loans'],
                ['name' => 'Menyetujui Pinjaman', 'slug' => 'loans.approve', 'module' => 'loans'],
                ['name' => 'Mencairkan Pinjaman', 'slug' => 'loans.disburse', 'module' => 'loans'],
                ['name' => 'Mengelola Produk Pinjaman', 'slug' => 'loans.manage_products', 'module' => 'loans'],

                ['name' => 'Melihat Pembayaran Angsuran', 'slug' => 'payments.view', 'module' => 'payments'],
                ['name' => 'Mencatat Pembayaran Angsuran', 'slug' => 'payments.create', 'module' => 'payments'],

                ['name' => 'Melihat Jurnal Umum', 'slug' => 'accounting.journals.view', 'module' => 'accounting'],
                ['name' => 'Melihat Buku Besar', 'slug' => 'accounting.ledger.view', 'module' => 'accounting'],
                ['name' => 'Melihat Neraca Saldo', 'slug' => 'accounting.trial_balance.view', 'module' => 'accounting'],
                ['name' => 'Mengelola Bagan Akun', 'slug' => 'accounting.coa.manage', 'module' => 'accounting'],
                ['name' => 'Menutup Periode Akuntansi', 'slug' => 'accounting.period.close', 'module' => 'accounting'],

                ['name' => 'Melihat Laporan Keuangan', 'slug' => 'reports.financial.view', 'module' => 'reports'],
                ['name' => 'Mengekspor Laporan', 'slug' => 'reports.export', 'module' => 'reports'],

                ['name' => 'Melihat Activity Log', 'slug' => 'audit.view', 'module' => 'audit'],

                ['name' => 'Mengelola Pengaturan Sistem', 'slug' => 'settings.manage', 'module' => 'settings'],

                ['name' => 'Melihat Portal Anggota', 'slug' => 'member_portal.view', 'module' => 'member_portal'],
                ['name' => 'Melihat Riwayat Simpanan Sendiri', 'slug' => 'member_portal.savings.view', 'module' => 'member_portal'],
                ['name' => 'Melihat Pinjaman Sendiri', 'slug' => 'member_portal.loans.view', 'module' => 'member_portal'],
                ['name' => 'Melihat Angsuran Sendiri', 'slug' => 'member_portal.installments.view', 'module' => 'member_portal'],
            ];

            foreach ($roles as $role) {
                $existing = $this->db->table('roles')
                    ->where('slug', $role['slug'])
                    ->get()
                    ->getRowArray();

                if ($existing === null) {
                    $this->db->table('roles')->insert([
                        ...$role,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            foreach ($permissions as $permission) {
                $existing = $this->db->table('permissions')
                    ->where('slug', $permission['slug'])
                    ->get()
                    ->getRowArray();

                if ($existing === null) {
                    $this->db->table('permissions')->insert([
                        ...$permission,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            $rolePermissions = [
                'admin' => array_column($permissions, 'slug'),

                'manager' => [
                    'dashboard.view',
                    'users.view',
                    'members.view',
                    'savings.view',
                    'loans.view',
                    'loans.review',
                    'loans.approve',
                    'payments.view',
                    'accounting.journals.view',
                    'accounting.ledger.view',
                    'accounting.trial_balance.view',
                    'accounting.period.close',
                    'reports.financial.view',
                    'reports.export',
                    'audit.view',
                    'fines.view',
                    'fines.assess',
                ],

                'teller' => [
                    'dashboard.view',
                    'members.view',
                    'savings.view',
                    'savings.deposit',
                    'savings.withdraw',
                    'loans.view',
                    'loans.disburse',
                    'payments.view',
                    'payments.create',
                ],

                'member' => [
                    'member_portal.view',
                    'member_portal.savings.view',
                    'member_portal.loans.view',
                    'member_portal.installments.view',
                ],
            ];

            foreach ($rolePermissions as $roleSlug => $permissionSlugs) {
                $role = $this->db->table('roles')
                    ->where('slug', $roleSlug)
                    ->get()
                    ->getRowArray();

                if ($role === null) {
                    throw new RuntimeException(
                        "Role {$roleSlug} tidak ditemukan."
                    );
                }

                foreach ($permissionSlugs as $permissionSlug) {
                    $permission = $this->db->table('permissions')
                        ->where('slug', $permissionSlug)
                        ->get()
                        ->getRowArray();

                    if ($permission === null) {
                        throw new RuntimeException(
                            "Permission {$permissionSlug} tidak ditemukan."
                        );
                    }

                    $existing = $this->db->table('role_permissions')
                        ->where('role_id', $role['id'])
                        ->where('permission_id', $permission['id'])
                        ->countAllResults();

                    if ($existing === 0) {
                        $this->db->table('role_permissions')->insert([
                            'role_id'       => $role['id'],
                            'permission_id' => $permission['id'],
                            'created_at'    => $now,
                        ]);
                    }
                }
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException(
                    'Seeder RolePermission gagal disimpan.'
                );
            }

            $this->db->transCommit();
        } catch (Throwable $exception) {
            $this->db->transRollback();

            throw $exception;
        }
    }
}
