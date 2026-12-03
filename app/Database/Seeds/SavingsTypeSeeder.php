<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SavingsTypeSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'code'           => 'POKOK',
                'name'           => 'Simpanan Pokok',
                'description'    => 'Simpanan awal yang dibayarkan anggota satu kali saat bergabung sesuai ketentuan koperasi.',
                'is_withdrawable' => 0,
                'is_mandatory'   => 1,
                'is_active'      => 1,
                'sort_order'     => 1,
            ],
            [
                'code'           => 'WAJIB',
                'name'           => 'Simpanan Wajib',
                'description'    => 'Simpanan berkala yang wajib dibayarkan anggota sesuai ketentuan koperasi.',
                'is_withdrawable' => 0,
                'is_mandatory'   => 1,
                'is_active'      => 1,
                'sort_order'     => 2,
            ],
            [
                'code'           => 'SUKARELA',
                'name'           => 'Simpanan Sukarela',
                'description'    => 'Simpanan sukarela anggota yang dapat ditarik sesuai ketentuan koperasi.',
                'is_withdrawable' => 1,
                'is_mandatory'   => 0,
                'is_active'      => 1,
                'sort_order'     => 3,
            ],
        ];

        $this->db->transBegin();

        try {
            foreach ($data as $item) {
                $existing = $this->db
                    ->table('savings_types')
                    ->where('code', $item['code'])
                    ->get()
                    ->getRowArray();

                if ($existing === null) {
                    $this->db->table('savings_types')->insert($item);
                    continue;
                }

                $this->db
                    ->table('savings_types')
                    ->where('id', $existing['id'])
                    ->update($item);
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException(
                    'Gagal menyimpan master jenis simpanan.'
                );
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }
}
