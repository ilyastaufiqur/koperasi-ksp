<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use Config\Database;
use RuntimeException;
use Throwable;

class ChartOfAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $db = Database::connect();

        if (!$db->transBegin()) {
            throw new RuntimeException(
                'Gagal memulai transaksi Chart of Accounts.'
            );
        }

        try {
            $now = date('Y-m-d H:i:s');

            $categories = [
                [
                    'code' => '1',
                    'name' => 'Aset',
                    'normal_balance' => 'debit',
                    'report_group' => 'asset',
                    'description' => 'Aset koperasi',
                    'sort_order' => 1,
                ],
                [
                    'code' => '2',
                    'name' => 'Liabilitas',
                    'normal_balance' => 'credit',
                    'report_group' => 'liability',
                    'description' => 'Kewajiban koperasi',
                    'sort_order' => 2,
                ],
                [
                    'code' => '3',
                    'name' => 'Ekuitas',
                    'normal_balance' => 'credit',
                    'report_group' => 'equity',
                    'description' => 'Modal koperasi',
                    'sort_order' => 3,
                ],
                [
                    'code' => '4',
                    'name' => 'Pendapatan',
                    'normal_balance' => 'credit',
                    'report_group' => 'revenue',
                    'description' => 'Pendapatan koperasi',
                    'sort_order' => 4,
                ],
                [
                    'code' => '5',
                    'name' => 'Beban',
                    'normal_balance' => 'debit',
                    'report_group' => 'expense',
                    'description' => 'Beban operasional koperasi',
                    'sort_order' => 5,
                ],
            ];

            $accounts = [
                ['code' => '1101', 'name' => 'Kas', 'category' => '1'],
                ['code' => '1102', 'name' => 'Bank', 'category' => '1'],
                ['code' => '1201', 'name' => 'Piutang Pinjaman Anggota', 'category' => '1'],
                ['code' => '1202', 'name' => 'Penyisihan Kerugian Pinjaman', 'category' => '1'],
                ['code' => '1301', 'name' => 'Perlengkapan Kantor', 'category' => '1'],
                ['code' => '1302', 'name' => 'Peralatan Kantor', 'category' => '1'],

                ['code' => '2101', 'name' => 'Simpanan Sukarela Anggota', 'category' => '2'],
                ['code' => '2102', 'name' => 'Utang Operasional', 'category' => '2'],
                ['code' => '2103', 'name' => 'Utang Pajak', 'category' => '2'],
                ['code' => '2104', 'name' => 'Simpanan Pokok Anggota', 'category' => '2'],
                ['code' => '2105', 'name' => 'Simpanan Wajib Anggota', 'category' => '2'],

                ['code' => '3103', 'name' => 'Modal Cadangan', 'category' => '3'],
                ['code' => '3104', 'name' => 'SHU Belum Dibagikan', 'category' => '3'],

                ['code' => '4101', 'name' => 'Pendapatan Bunga Pinjaman', 'category' => '4'],
                ['code' => '4102', 'name' => 'Pendapatan Denda', 'category' => '4'],
                ['code' => '4103', 'name' => 'Pendapatan Administrasi', 'category' => '4'],
                ['code' => '4104', 'name' => 'Pendapatan Lain-lain', 'category' => '4'],

                ['code' => '5101', 'name' => 'Beban Operasional', 'category' => '5'],
                ['code' => '5102', 'name' => 'Beban Gaji', 'category' => '5'],
                ['code' => '5103', 'name' => 'Beban Listrik dan Air', 'category' => '5'],
                ['code' => '5104', 'name' => 'Beban Penyusutan', 'category' => '5'],
                ['code' => '5105', 'name' => 'Beban Kerugian Pinjaman', 'category' => '5'],
            ];

            $mappings = [
                'CASH_DEFAULT' => '1101',
                'BANK_DEFAULT' => '1102',
                'LOAN_RECEIVABLE' => '1201',
                'LOAN_ALLOWANCE' => '1202',
                'SAVINGS_PRINCIPAL' => '2104',
                'SAVINGS_MANDATORY' => '2105',
                'SAVINGS_VOLUNTARY' => '2101',
                'INTEREST_REVENUE' => '4101',
                'FINE_REVENUE' => '4102',
                'ADMIN_FEE_REVENUE' => '4103',
                'OPERATIONAL_EXPENSE' => '5101',
            ];

            $categoryIds = [];

            foreach ($categories as $category) {
                $existing = $db->table('account_categories')
                    ->where('code', $category['code'])
                    ->get()
                    ->getRowArray();

                $data = [
                    ...$category,
                    'is_active' => 1,
                    'updated_at' => $now,
                ];

                if ($existing === null) {
                    $data['created_at'] = $now;

                    if (!$db->table('account_categories')->insert($data)) {
                        throw new RuntimeException(
                            'Gagal membuat kategori akun ' . $category['code']
                        );
                    }

                    $categoryIds[$category['code']] = (int) $db->insertID();
                } else {
                    $db->table('account_categories')
                        ->where('id', $existing['id'])
                        ->update($data);

                    $categoryIds[$category['code']] = (int) $existing['id'];
                }
            }

            $accountIds = [];

            foreach ($accounts as $account) {
                $categoryId = $categoryIds[$account['category']] ?? null;

                if ($categoryId === null) {
                    throw new RuntimeException(
                        'Kategori akun tidak ditemukan untuk ' . $account['code']
                    );
                }

                $existing = $db->table('accounts')
                    ->where('code', $account['code'])
                    ->get()
                    ->getRowArray();

                $data = [
                    'category_id' => $categoryId,
                    'parent_id' => null,
                    'name' => $account['name'],
                    'is_postable' => 1,
                    'is_active' => 1,
                    'updated_at' => $now,
                ];

                if ($existing === null) {
                    $data['code'] = $account['code'];
                    $data['created_at'] = $now;

                    if (!$db->table('accounts')->insert($data)) {
                        throw new RuntimeException(
                            'Gagal membuat akun ' . $account['code']
                        );
                    }

                    $accountIds[$account['code']] = (int) $db->insertID();
                } else {
                    $db->table('accounts')
                        ->where('id', $existing['id'])
                        ->update($data);

                    $accountIds[$account['code']] = (int) $existing['id'];
                }
            }

            foreach ($mappings as $key => $accountCode) {
                $accountId = $accountIds[$accountCode] ?? null;

                if ($accountId === null) {
                    throw new RuntimeException(
                        'Akun mapping tidak ditemukan: ' . $accountCode
                    );
                }

                $existing = $db->table('account_mappings')
                    ->where('mapping_key', $key)
                    ->get()
                    ->getRowArray();

                $data = [
                    'account_id' => $accountId,
                    'description' => 'Mapping otomatis ' . $key,
                    'is_active' => 1,
                    'updated_at' => $now,
                ];

                if ($existing === null) {
                    $data['mapping_key'] = $key;
                    $data['created_at'] = $now;

                    if (!$db->table('account_mappings')->insert($data)) {
                        throw new RuntimeException(
                            'Gagal membuat mapping ' . $key
                        );
                    }
                } else {
                    $db->table('account_mappings')
                        ->where('id', $existing['id'])
                        ->update($data);
                }
            }

            if ($db->transStatus() === false) {
                throw new RuntimeException(
                    'Gagal menyimpan Chart of Accounts.'
                );
            }

            if (!$db->transCommit()) {
                throw new RuntimeException(
                    'Gagal melakukan commit Chart of Accounts.'
                );
            }
        } catch (Throwable $exception) {
            $db->transRollback();

            throw $exception;
        }
    }
}
