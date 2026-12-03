<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class CooperativeSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'setting_key' => 'cooperative_name',
                'setting_value' => 'Koperasi Simpan Pinjam',
                'setting_group' => 'general',
                'description' => 'Nama koperasi',
                'is_public' => 1,
            ],
            [
                'setting_key' => 'cooperative_address',
                'setting_value' => '',
                'setting_group' => 'general',
                'description' => 'Alamat koperasi',
                'is_public' => 1,
            ],
            [
                'setting_key' => 'cooperative_phone',
                'setting_value' => '',
                'setting_group' => 'general',
                'description' => 'Nomor telepon koperasi',
                'is_public' => 1,
            ],
            [
                'setting_key' => 'currency',
                'setting_value' => 'IDR',
                'setting_group' => 'financial',
                'description' => 'Mata uang sistem',
                'is_public' => 1,
            ],
            [
                'setting_key' => 'currency_symbol',
                'setting_value' => 'Rp',
                'setting_group' => 'financial',
                'description' => 'Simbol mata uang',
                'is_public' => 1,
            ],
            [
                'setting_key' => 'decimal_places',
                'setting_value' => '2',
                'setting_group' => 'financial',
                'description' => 'Jumlah angka desimal nominal',
                'is_public' => 1,
            ],
            [
                'setting_key' => 'default_fine_rate_daily',
                'setting_value' => '0.100000',
                'setting_group' => 'loan',
                'description' => 'Persentase denda harian default',
                'is_public' => 0,
            ],
            [
                'setting_key' => 'default_fine_grace_days',
                'setting_value' => '0',
                'setting_group' => 'loan',
                'description' => 'Masa tenggang denda',
                'is_public' => 0,
            ],
            [
                'setting_key' => 'default_fine_cap_percent',
                'setting_value' => '10.000000',
                'setting_group' => 'loan',
                'description' => 'Batas maksimal denda dalam persen',
                'is_public' => 0,
            ],
        ];

        $this->db->transBegin();

        try {
            foreach ($settings as $setting) {
                $existing = $this->db->table('cooperative_settings')
                    ->where('setting_key', $setting['setting_key'])
                    ->get()
                    ->getRowArray();

                if ($existing !== null) {
                    continue;
                }

                $setting['created_at'] = date('Y-m-d H:i:s');
                $setting['updated_at'] = date('Y-m-d H:i:s');

                $this->db->table('cooperative_settings')->insert($setting);
            }

            if (!$this->db->transStatus()) {
                throw new \RuntimeException('Seeder pengaturan gagal.');
            }

            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();

            throw $exception;
        }
    }
}
