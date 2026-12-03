<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class SetSavingsMappingsToLiabilities extends Migration
{
    public function up(): void
    {
        $db = $this->db;
        $now = date('Y-m-d H:i:s');

        $category = $db->table('account_categories')
            ->where('code', '2')
            ->get()
            ->getRowArray();

        if ($category === null) {
            throw new RuntimeException(
                'Kategori akun liabilitas dengan kode 2 belum tersedia.'
            );
        }

        $accounts = [
            [
                'code' => '2104',
                'name' => 'Simpanan Pokok Anggota',
                'mapping' => 'SAVINGS_PRINCIPAL',
            ],
            [
                'code' => '2105',
                'name' => 'Simpanan Wajib Anggota',
                'mapping' => 'SAVINGS_MANDATORY',
            ],
        ];

        $db->transBegin();

        try {
            foreach ($accounts as $item) {
                $existing = $db->table('accounts')
                    ->where('code', $item['code'])
                    ->get()
                    ->getRowArray();

                if ($existing === null) {
                    $db->table('accounts')->insert([
                        'code' => $item['code'],
                        'category_id' => (int) $category['id'],
                        'parent_id' => null,
                        'name' => $item['name'],
                        'is_postable' => 1,
                        'is_active' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    $accountId = (int) $db->insertID();
                } else {
                    $accountId = (int) $existing['id'];
                }

                $mapping = $db->table('account_mappings')
                    ->where('mapping_key', $item['mapping'])
                    ->get()
                    ->getRowArray();

                if ($mapping === null) {
                    $db->table('account_mappings')->insert([
                        'mapping_key' => $item['mapping'],
                        'account_id' => $accountId,
                        'description' => 'Mapping kewajiban ' . $item['name'],
                        'is_active' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } else {
                    $db->table('account_mappings')
                        ->where('id', $mapping['id'])
                        ->update([
                            'account_id' => $accountId,
                            'description' => 'Mapping kewajiban ' . $item['name'],
                            'is_active' => 1,
                            'updated_at' => $now,
                        ]);
                }
            }

            if (!$db->transStatus()) {
                throw new RuntimeException(
                    'Gagal memperbarui mapping akun simpanan.'
                );
            }

            $db->transCommit();
        } catch (\Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
    }

    public function down(): void
    {
        $db = $this->db;

        $principal = $db->table('accounts')
            ->where('code', '3101')
            ->get()
            ->getRowArray();

        $mandatory = $db->table('accounts')
            ->where('code', '3102')
            ->get()
            ->getRowArray();

        if ($principal !== null) {
            $db->table('account_mappings')
                ->where('mapping_key', 'SAVINGS_PRINCIPAL')
                ->update(['account_id' => $principal['id']]);
        }

        if ($mandatory !== null) {
            $db->table('account_mappings')
                ->where('mapping_key', 'SAVINGS_MANDATORY')
                ->update(['account_id' => $mandatory['id']]);
        }
    }
}
