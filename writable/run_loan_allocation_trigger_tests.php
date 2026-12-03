<?php

declare(strict_types=1);

use CodeIgniter\Boot;
use Config\Paths;

define('FCPATH', __DIR__ . '/../public' . DIRECTORY_SEPARATOR);

chdir(FCPATH);

require FCPATH . '../app/Config/Paths.php';

$paths = new Paths();

require rtrim($paths->systemDirectory, '\\/') . DIRECTORY_SEPARATOR . 'Boot.php';

if (!defined('ENVIRONMENT')) {
    define('ENVIRONMENT', 'development');
}

Boot::bootConsole($paths);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function triggerTestAssert(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function triggerTestCount(
    mysqli $connection,
    string $table
): int {
    $allowed = [
        'users',
        'members',
        'loan_products',
        'loans',
        'loan_installments',
        'loan_fines',
        'loan_payments',
        'loan_payment_allocations',
    ];

    if (!in_array($table, $allowed, true)) {
        throw new InvalidArgumentException('Nama tabel tidak diizinkan.');
    }

    $result = $connection->query(
        "SELECT COUNT(*) AS total FROM `{$table}`"
    );

    return (int) $result->fetch_assoc()['total'];
}

function triggerTestInsert(
    mysqli $connection,
    string $sql
): int {
    $connection->query($sql);

    return (int) $connection->insert_id;
}

function triggerTestExpectRejected(
    mysqli $connection,
    string $label,
    string $sql,
    string $expectedMessage
): void {
    try {
        $connection->query($sql);
    } catch (mysqli_sql_exception $exception) {
        if (!str_contains($exception->getMessage(), $expectedMessage)) {
            throw new RuntimeException(
                $label . ': Ditolak dengan alasan yang tidak sesuai. '
                . $exception->getMessage(),
                0,
                $exception
            );
        }

        echo "[PASS] {$label}" . PHP_EOL;

        return;
    }

    throw new RuntimeException(
        $label . ': Data tidak valid justru berhasil diterima.'
    );
}

function triggerTestExpectUpdateRejected(
    mysqli $connection,
    string $label,
    int $allocationId,
    string $type,
    ?int $installmentId,
    ?int $fineId,
    string $expectedMessage
): void {
    $installment = $installmentId === null
        ? 'NULL'
        : (string) $installmentId;

    $fine = $fineId === null
        ? 'NULL'
        : (string) $fineId;

    $typeValue = "'" . $connection->real_escape_string($type) . "'";

    $sql = "
        UPDATE loan_payment_allocations
        SET allocation_type = {$typeValue},
            loan_installment_id = {$installment},
            loan_fine_id = {$fine}
        WHERE id = {$allocationId}
    ";

    triggerTestExpectRejected(
        $connection,
        $label,
        $sql,
        $expectedMessage
    );
}

$tables = [
    'users',
    'members',
    'loan_products',
    'loans',
    'loan_installments',
    'loan_fines',
    'loan_payments',
    'loan_payment_allocations',
];

$connection = null;
$transactionStarted = false;
$baseline = [];

try {
    echo PHP_EOL . "=== 1. VALIDASI DATABASE ===" . PHP_EOL;

    $db = db_connect('tests');
    $db->initialize();

    triggerTestAssert(
        $db->connID instanceof mysqli,
        'Koneksi database bukan MySQLi.'
    );

    $connection = $db->connID;

    $database = $connection->query(
        'SELECT DATABASE() AS database_name'
    )->fetch_assoc()['database_name'];

    triggerTestAssert(
        $database === 'koperasi_test',
        'Database tidak sesuai. Pengujian dihentikan.'
    );

    echo "Database: {$database}" . PHP_EOL;

    echo PHP_EOL . "=== 2. SNAPSHOT DATA AWAL ===" . PHP_EOL;

    foreach ($tables as $table) {
        $baseline[$table] = triggerTestCount(
            $connection,
            $table
        );

        echo "{$table}: {$baseline[$table]}" . PHP_EOL;
    }

    echo PHP_EOL . "=== 3. MEMBUAT FIXTURE TRANSAKSIONAL ===" . PHP_EOL;

    $connection->begin_transaction();
    $transactionStarted = true;

    $suffix = strtoupper(bin2hex(random_bytes(5)));
    $now = date('Y-m-d H:i:s');
    $today = date('Y-m-d');

    $email = "trigger-test-{$suffix}@example.test";
    $username = "triggertest{$suffix}";
    $memberNo = "TRG-{$suffix}";
    $productCode = "TRG-{$suffix}";
    $loanNo = "TRG-LOAN-{$suffix}";
    $paymentNo = "TRG-PAY-{$suffix}";

    $passwordHash = password_hash(
        bin2hex(random_bytes(16)),
        PASSWORD_DEFAULT
    );

    $userId = triggerTestInsert(
        $connection,
        "INSERT INTO users (
            name, email, username, password_hash,
            is_active, created_at, updated_at
        ) VALUES (
            'Trigger Test',
            '{$email}',
            '{$username}',
            '{$passwordHash}',
            1,
            '{$now}',
            '{$now}'
        )"
    );

    $memberId = triggerTestInsert(
        $connection,
        "INSERT INTO members (
            member_no, full_name, joined_at,
            status, created_at, updated_at
        ) VALUES (
            '{$memberNo}',
            'Anggota Pengujian Trigger',
            '{$today}',
            'active',
            '{$now}',
            '{$now}'
        )"
    );

    $productId = triggerTestInsert(
        $connection,
        "INSERT INTO loan_products (
            code, name, max_amount, interest_rate,
            interest_method, min_term_months,
            max_term_months, is_active,
            created_at, updated_at
        ) VALUES (
            '{$productCode}',
            'Produk Pengujian Trigger',
            10000000.00,
            1.000000,
            'flat',
            1,
            12,
            1,
            '{$now}',
            '{$now}'
        )"
    );

    $loanId = triggerTestInsert(
        $connection,
        "INSERT INTO loans (
            loan_no, member_id, loan_product_id,
            applied_amount, approved_amount,
            interest_rate, interest_method,
            term_months, application_date,
            outstanding_principal, status,
            created_by, created_at, updated_at
        ) VALUES (
            '{$loanNo}',
            {$memberId},
            {$productId},
            1000000.00,
            1000000.00,
            1.000000,
            'flat',
            1,
            '{$today}',
            1000000.00,
            'disbursed',
            {$userId},
            '{$now}',
            '{$now}'
        )"
    );

    $installmentId = triggerTestInsert(
        $connection,
        "INSERT INTO loan_installments (
            loan_id, installment_number, due_date,
            principal_amount, interest_amount,
            total_amount, remaining_principal,
            status, created_at, updated_at
        ) VALUES (
            {$loanId},
            1,
            '{$today}',
            1000000.00,
            10000.00,
            1010000.00,
            1000000.00,
            'unpaid',
            '{$now}',
            '{$now}'
        )"
    );

    $fineId = triggerTestInsert(
        $connection,
        "INSERT INTO loan_fines (
            loan_id, loan_installment_id,
            assessment_date, due_date,
            overdue_days, fine_base_amount,
            fine_rate_daily, daily_fine_amount,
            assessed_amount, paid_amount,
            status, period_key, fine_method,
            fine_rate_percent, fixed_daily_amount,
            created_at, updated_at
        ) VALUES (
            {$loanId},
            {$installmentId},
            '{$today}',
            '{$today}',
            1,
            1010000.00,
            0.001000,
            1010.00,
            1010.00,
            0.00,
            'unpaid',
            '{$today}',
            'percentage_daily',
            0.100000,
            0.00,
            '{$now}',
            '{$now}'
        )"
    );

    $paymentId = triggerTestInsert(
        $connection,
        "INSERT INTO loan_payments (
            payment_no, loan_id, member_id,
            payment_date, total_amount,
            payment_method, status,
            created_by, created_at, updated_at
        ) VALUES (
            '{$paymentNo}',
            {$loanId},
            {$memberId},
            '{$now}',
            3.00,
            'cash',
            'draft',
            {$userId},
            '{$now}',
            '{$now}'
        )"
    );

    echo "Fixture berhasil dibuat dalam transaksi." . PHP_EOL;

    echo PHP_EOL . "=== 4. UJI INSERT VALID ===" . PHP_EOL;

    $fineAllocationId = triggerTestInsert(
        $connection,
        "INSERT INTO loan_payment_allocations (
            loan_payment_id, loan_installment_id,
            loan_fine_id, allocation_type,
            amount, created_at
        ) VALUES (
            {$paymentId}, NULL, {$fineId},
            'fine', 1.00, '{$now}'
        )"
    );

    echo "[PASS] INSERT fine valid" . PHP_EOL;

    $interestAllocationId = triggerTestInsert(
        $connection,
        "INSERT INTO loan_payment_allocations (
            loan_payment_id, loan_installment_id,
            loan_fine_id, allocation_type,
            amount, created_at
        ) VALUES (
            {$paymentId}, {$installmentId}, NULL,
            'interest', 1.00, '{$now}'
        )"
    );

    echo "[PASS] INSERT interest valid" . PHP_EOL;

    $principalAllocationId = triggerTestInsert(
        $connection,
        "INSERT INTO loan_payment_allocations (
            loan_payment_id, loan_installment_id,
            loan_fine_id, allocation_type,
            amount, created_at
        ) VALUES (
            {$paymentId}, {$installmentId}, NULL,
            'principal', 1.00, '{$now}'
        )"
    );

    echo "[PASS] INSERT principal valid" . PHP_EOL;

    echo PHP_EOL . "=== 5. UJI INSERT TIDAK VALID ===" . PHP_EOL;

    $invalidInsertCases = [
        [
            'fine tanpa fine_id',
            'fine',
            'NULL',
            'NULL',
            'Alokasi fine wajib memiliki',
        ],
        [
            'fine dengan installment_id',
            'fine',
            (string) $installmentId,
            (string) $fineId,
            'Alokasi fine wajib memiliki',
        ],
        [
            'interest tanpa installment_id',
            'interest',
            'NULL',
            'NULL',
            'Alokasi interest/principal wajib memiliki',
        ],
        [
            'interest dengan fine_id',
            'interest',
            'NULL',
            (string) $fineId,
            'Alokasi interest/principal wajib memiliki',
        ],
        [
            'principal tanpa installment_id',
            'principal',
            'NULL',
            'NULL',
            'Alokasi interest/principal wajib memiliki',
        ],
        [
            'principal dengan fine_id',
            'principal',
            'NULL',
            (string) $fineId,
            'Alokasi interest/principal wajib memiliki',
        ],
        [
            'jenis alokasi tidak dikenal',
            'unknown',
            'NULL',
            'NULL',
            'Jenis alokasi pembayaran tidak valid',
        ],
    ];

    foreach ($invalidInsertCases as $case) {
        [$label, $type, $installment, $fine, $expected] = $case;

        $typeValue = "'" . $connection->real_escape_string($type) . "'";

        $sql = "
            INSERT INTO loan_payment_allocations (
                loan_payment_id, loan_installment_id,
                loan_fine_id, allocation_type,
                amount, created_at
            ) VALUES (
                {$paymentId},
                {$installment},
                {$fine},
                {$typeValue},
                1.00,
                '{$now}'
            )
        ";

        triggerTestExpectRejected(
            $connection,
            "INSERT {$label}",
            $sql,
            $expected
        );
    }

    echo PHP_EOL . "=== 6. UJI UPDATE TIDAK VALID ===" . PHP_EOL;

    $invalidUpdateCases = [
        [
            'UPDATE fine tanpa fine_id',
            $fineAllocationId,
            'fine',
            null,
            null,
            'Alokasi fine wajib memiliki',
        ],
        [
            'UPDATE fine dengan installment_id',
            $fineAllocationId,
            'fine',
            $installmentId,
            $fineId,
            'Alokasi fine wajib memiliki',
        ],
        [
            'UPDATE interest tanpa installment_id',
            $interestAllocationId,
            'interest',
            null,
            null,
            'Alokasi interest/principal wajib memiliki',
        ],
        [
            'UPDATE interest dengan fine_id',
            $interestAllocationId,
            'interest',
            null,
            $fineId,
            'Alokasi interest/principal wajib memiliki',
        ],
        [
            'UPDATE principal tanpa installment_id',
            $principalAllocationId,
            'principal',
            null,
            null,
            'Alokasi interest/principal wajib memiliki',
        ],
        [
            'UPDATE principal dengan fine_id',
            $principalAllocationId,
            'principal',
            null,
            $fineId,
            'Alokasi interest/principal wajib memiliki',
        ],
        [
            'UPDATE jenis tidak dikenal',
            $principalAllocationId,
            'unknown',
            null,
            null,
            'Jenis alokasi pembayaran tidak valid',
        ],
    ];

    foreach ($invalidUpdateCases as $case) {
        triggerTestExpectUpdateRejected(
            $connection,
            $case[0],
            $case[1],
            $case[2],
            $case[3],
            $case[4],
            $case[5]
        );
    }

    echo PHP_EOL . "=== 7. UJI UPDATE VALID ===" . PHP_EOL;

    $connection->query(
        "UPDATE loan_payment_allocations
         SET allocation_type = 'fine',
             loan_installment_id = NULL,
             loan_fine_id = {$fineId}
         WHERE id = {$fineAllocationId}"
    );

    echo "[PASS] UPDATE fine valid" . PHP_EOL;

    $connection->query(
        "UPDATE loan_payment_allocations
         SET allocation_type = 'principal',
             loan_installment_id = {$installmentId},
             loan_fine_id = NULL
         WHERE id = {$interestAllocationId}"
    );

    echo "[PASS] UPDATE principal valid" . PHP_EOL;

    $connection->query(
        "UPDATE loan_payment_allocations
         SET allocation_type = 'interest',
             loan_installment_id = {$installmentId},
             loan_fine_id = NULL
         WHERE id = {$principalAllocationId}"
    );

    echo "[PASS] UPDATE interest valid" . PHP_EOL;

    echo PHP_EOL . "=== 8. VERIFIKASI FIXTURE ===" . PHP_EOL;

    $validCount = triggerTestCount(
        $connection,
        'loan_payment_allocations'
    );

    triggerTestAssert(
        $validCount === 3,
        "Jumlah alokasi valid seharusnya 3, ditemukan {$validCount}."
    );

    echo "Tiga alokasi valid berhasil dipertahankan." . PHP_EOL;

} catch (Throwable $exception) {
    echo PHP_EOL . "[FAIL] " . $exception->getMessage() . PHP_EOL;

    $failure = true;

} finally {
    if ($connection instanceof mysqli && $transactionStarted) {
        try {
            $connection->rollback();
            echo PHP_EOL . "Fixture di-ROLLBACK." . PHP_EOL;
        } catch (Throwable $rollbackException) {
            echo "[CRITICAL] Rollback gagal: "
                . $rollbackException->getMessage()
                . PHP_EOL;
            $failure = true;
        }
    }

    if ($connection instanceof mysqli && !$transactionStarted) {
        echo "Transaksi tidak pernah dimulai." . PHP_EOL;
    }
}

if (!isset($failure)) {
    $failure = false;
}

if ($connection instanceof mysqli && $transactionStarted) {
    echo PHP_EOL . "=== 9. VERIFIKASI SETELAH ROLLBACK ===" . PHP_EOL;

    foreach ($tables as $table) {
        $current = triggerTestCount($connection, $table);
        $expected = $baseline[$table];

        echo "{$table}: {$current} (awal {$expected})" . PHP_EOL;

        if ($current !== $expected) {
            $failure = true;
        }
    }
}

if ($connection instanceof mysqli) {
    $connection->close();
}

if ($failure) {
    echo PHP_EOL . "HASIL: PENGUJIAN GAGAL." . PHP_EOL;
    exit(1);
}

echo PHP_EOL . "HASIL: SELURUH PENGUJIAN TRIGGER LULUS." . PHP_EOL;
exit(0);