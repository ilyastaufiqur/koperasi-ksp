<?php

declare(strict_types=1);

namespace App\Commands;

use App\Services\LoanRepaymentService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

final class ReplayLoanPayment extends BaseCommand
{
    protected $group = 'Testing';

    protected $name = 'payment:replay';

    protected $description = 'Test idempotency replay pembayaran pinjaman.';

    protected $usage = 'payment:replay';

    protected $arguments = [];

    protected $options = [];

    public function run(array $params)
    {
        try {
            $service = new LoanRepaymentService();

            $result = $service->pay([
                'loan_id' => 4,
                'actor_id' => 1,
                'amount' => '50000.00',
                'payment_method' => 'cash',
                'payment_date' => '2026-12-02',
                'reference_no' => null,
                'description' => 'tes 50000',
                'idempotency_key' =>
                '4073e7972f85fc9c24bdbbea6bdc99990ad016d28ae47d8300b6c628579909b6',
            ]);

            CLI::write(
                json_encode(
                    $result,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
                ),
                'green'
            );
        } catch (Throwable $exception) {
            CLI::error($exception->getMessage());

            throw $exception;
        }
    }
}
