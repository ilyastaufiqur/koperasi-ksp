<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use DateTimeImmutable;
use RuntimeException;

class AccountingPeriodSeeder extends Seeder
{
    public function run(): void
    {
        $db = \Config\Database::connect();
        $year = (int) date('Y');

        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $db->transBegin();

        try {
            foreach ($months as $month => $monthName) {
                $start = new DateTimeImmutable(
                    sprintf('%04d-%02d-01', $year, $month)
                );

                $end = $start->modify('last day of this month');

                $exists = $db->table('accounting_periods')
                    ->where('year', $year)
                    ->where('month', $month)
                    ->countAllResults();

                if ($exists > 0) {
                    continue;
                }

                $db->table('accounting_periods')->insert([
                    'period_name' => $monthName . ' ' . $year,
                    'year' => $year,
                    'month' => $month,
                    'start_date' => $start->format('Y-m-d'),
                    'end_date' => $end->format('Y-m-d'),
                    'status' => 'open',
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            if (!$db->transStatus()) {
                throw new RuntimeException(
                    'Gagal membuat periode akuntansi.'
                );
            }

            $db->transCommit();
        } catch (\Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
    }
}
