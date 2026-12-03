<?php

declare(strict_types=1);

namespace App\Commands;

use App\Services\FineAssessmentService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

final class AssessLoanFines extends BaseCommand
{
    protected $group = 'Koperasi';
    protected $name = 'fines:assess';
    protected $description = 'Menilai denda angsuran pinjaman terlambat.';
    protected $usage = 'fines:assess [YYYY-MM-DD]';

    protected $arguments = [
        'date' => 'Tanggal penilaian, opsional.',
    ];

    protected $options = [];

    public function run(array $params)
    {
        try {
            $date = isset($params[0])
                ? (string) $params[0]
                : null;

            $result = (new FineAssessmentService())
                ->assessDueFines($date);

            CLI::write('Penilaian denda selesai.', 'green');
            CLI::write(
                'Tanggal       : ' . $result['assessment_date']
            );
            CLI::write(
                'Denda dibuat  : ' . $result['assessed_count']
            );
            CLI::write(
                'Dilewati      : ' . $result['skipped_count']
            );
            CLI::write(
                'Total denda   : Rp ' . $result['assessed_total']
            );
        } catch (Throwable $exception) {
            CLI::error($exception->getMessage());
            throw $exception;
        }
    }
}
