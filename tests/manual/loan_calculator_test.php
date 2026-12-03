<?php

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Services\LoanCalculatorService;

$calculator = new LoanCalculatorService();

foreach (['flat', 'effective'] as $method) {
    $result = $calculator->simulate(
        '10000000.00',
        '1.500000',
        12,
        $method,
        '2026-12-15'
    );

    $totalPrincipal = '0.00';
    $totalInterest = '0.00';

    foreach ($result['schedule'] as $item) {
        $totalPrincipal = bcadd(
            $totalPrincipal,
            $item['principal_amount'],
            2
        );

        $totalInterest = bcadd(
            $totalInterest,
            $item['interest_amount'],
            2
        );
    }

    echo PHP_EOL . 'METODE: ' . strtoupper($method) . PHP_EOL;
    echo 'Total pokok: ' . $totalPrincipal . PHP_EOL;
    echo 'Total bunga: ' . $totalInterest . PHP_EOL;
    echo 'Total pembayaran: ' . $result['total_payment'] . PHP_EOL;
    echo 'Angsuran pertama: ' . $result['schedule'][0]['due_date'] . PHP_EOL;
    echo 'Angsuran terakhir: ' . $result['schedule'][11]['due_date'] . PHP_EOL;

    if (bccomp($totalPrincipal, '10000000.00', 2) !== 0) {
        throw new RuntimeException('Total pokok tidak seimbang.');
    }

    if ($result['schedule'][0]['due_date'] !== '2027-01-15') {
        throw new RuntimeException('Tanggal angsuran pertama tidak benar.');
    }

    echo "HASIL: LULUS\n";
}
