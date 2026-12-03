<?php

declare(strict_types=1);

use CodeIgniter\Boot;
use CodeIgniter\Database\MigrationRunner;
use Config\Migrations;
use Config\Paths;

define('FCPATH', __DIR__ . '/../public' . DIRECTORY_SEPARATOR);

chdir(FCPATH);

require FCPATH . '../app/Config/Paths.php';

$paths = new Paths();

require $paths->systemDirectory . '/Boot.php';

if (! defined('ENVIRONMENT')) {
    define('ENVIRONMENT', 'development');
}

Boot::bootConsole($paths);

function assertDatabaseName($db, string $expected): void
{
    $row = $db->query('SELECT DATABASE() AS database_name')->getRowArray();
    $actual = $row['database_name'] ?? '';

    if ($actual !== $expected) {
        throw new RuntimeException(
            "Database tidak sesuai. Expected: {$expected}; actual: {$actual}"
        );
    }

    echo "Database terverifikasi: {$actual}" . PHP_EOL;
}

try {
    echo PHP_EOL . "=== 1. VALIDASI KONEKSI TEST ===" . PHP_EOL;

    $testDb = db_connect('tests');
    assertDatabaseName($testDb, 'koperasi_test');

    echo PHP_EOL . "=== 2. JALANKAN MIGRATION KHUSUS TEST ===" . PHP_EOL;

    $runner = new MigrationRunner(
        config(Migrations::class),
        'tests'
    );

    $migrationPath = APPPATH
        . 'Database/Migrations/'
        . '2026-12-02-173500_HardenLoanRepaymentIntegrity.php';

    if (! is_file($migrationPath)) {
        throw new RuntimeException('File migration tidak ditemukan.');
    }

    $migrationVersion = '2026-12-02-173500';
    $migrationNamespace = 'App\\Database\\Migrations';
    $migrationClass = 'App\\Database\\Migrations\\HardenLoanRepaymentIntegrity';

    $existingHistory = $testDb->table('migrations')
        ->where('version', $migrationVersion)
        ->where('class', $migrationClass)
        ->where('namespace', $migrationNamespace)
        ->where('group', 'tests')
        ->get()
        ->getResultArray();

    if (count($existingHistory) > 1) {
        throw new RuntimeException(
            'Duplikasi history migration ditemukan.'
        );
    }

    if ($existingHistory === []) {
        echo "Migration belum tercatat. Menjalankan satu kali..." . PHP_EOL;

        $runner->force(
            $migrationPath,
            $migrationNamespace,
            'tests'
        );
    } else {
        echo "Migration sudah tercatat. Eksekusi ulang dilewati." . PHP_EOL;
    }

    assertDatabaseName($testDb, 'koperasi_test');

    echo "Pemeriksaan migration selesai." . PHP_EOL;

    echo PHP_EOL . "=== 3. AUDIT FOREIGN KEY ===" . PHP_EOL;

    $foreignKeys = $testDb->query(
        "SELECT
            k.TABLE_NAME,
            k.CONSTRAINT_NAME,
            k.COLUMN_NAME,
            k.REFERENCED_TABLE_NAME,
            k.REFERENCED_COLUMN_NAME,
            r.UPDATE_RULE,
            r.DELETE_RULE
         FROM information_schema.KEY_COLUMN_USAGE k
         INNER JOIN information_schema.REFERENTIAL_CONSTRAINTS r
            ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
           AND r.TABLE_NAME = k.TABLE_NAME
           AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
         WHERE k.CONSTRAINT_SCHEMA = DATABASE()
           AND k.TABLE_NAME IN (
                'loan_payments',
                'loan_fines',
                'loan_payment_allocations',
                'loan_settlements'
           )
           AND k.REFERENCED_TABLE_NAME IS NOT NULL
         ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME"
    )->getResultArray();

    $badForeignKeys = array_filter(
        $foreignKeys,
        static fn (array $row): bool =>
            $row['UPDATE_RULE'] !== 'CASCADE'
            || $row['DELETE_RULE'] !== 'RESTRICT'
    );

    echo 'Jumlah foreign key: ' . count($foreignKeys) . PHP_EOL;
    echo 'Foreign key dengan aturan salah: ' . count($badForeignKeys) . PHP_EOL;

    foreach ($foreignKeys as $fk) {
        printf(
            "%s | %s | %s -> %s | UPDATE %s | DELETE %s\n",
            $fk['TABLE_NAME'],
            $fk['CONSTRAINT_NAME'],
            $fk['COLUMN_NAME'],
            $fk['REFERENCED_TABLE_NAME'],
            $fk['UPDATE_RULE'],
            $fk['DELETE_RULE']
        );
    }

    if (count($foreignKeys) !== 14 || $badForeignKeys !== []) {
        throw new RuntimeException('Audit foreign key belum memenuhi target 14 relasi.');
    }

    echo PHP_EOL . "=== 4. AUDIT CHECK CONSTRAINT ===" . PHP_EOL;

    $checks = $testDb->query(
        "SELECT
            TABLE_NAME,
            CONSTRAINT_NAME,
            CONSTRAINT_TYPE
         FROM information_schema.TABLE_CONSTRAINTS
         WHERE CONSTRAINT_SCHEMA = DATABASE()
           AND TABLE_NAME IN (
                'loan_products',
                'loan_fines',
                'loan_payment_allocations'
           )
           AND CONSTRAINT_TYPE = 'CHECK'
         ORDER BY TABLE_NAME, CONSTRAINT_NAME"
    )->getResultArray();

    echo 'Jumlah CHECK constraint: ' . count($checks) . PHP_EOL;

    foreach ($checks as $check) {
        printf(
            "%s | %s | %s\n",
            $check['TABLE_NAME'],
            $check['CONSTRAINT_NAME'],
            $check['CONSTRAINT_TYPE']
        );
    }

    echo PHP_EOL . "=== 5. AUDIT KOLOM DAN INDEX ===" . PHP_EOL;

    $columns = $testDb->query(
        "SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND (
                (TABLE_NAME = 'loan_products' AND COLUMN_NAME IN (
                    'fine_method',
                    'fine_rate_percent',
                    'fine_fixed_daily_amount'
                ))
                OR
                (TABLE_NAME = 'loan_fines' AND COLUMN_NAME IN (
                    'period_key',
                    'fine_method',
                    'fine_rate_percent',
                    'fixed_daily_amount'
                ))
           )
         ORDER BY TABLE_NAME, ORDINAL_POSITION"
    )->getResultArray();

    foreach ($columns as $column) {
        printf(
            "%s.%s | %s | nullable=%s | default=%s\n",
            $column['TABLE_NAME'],
            $column['COLUMN_NAME'],
            $column['COLUMN_TYPE'],
            $column['IS_NULLABLE'],
            $column['COLUMN_DEFAULT'] ?? 'NULL'
        );
    }

    $indexes = $testDb->query(
        "SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS columns_used
         FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE()
           AND (
                (TABLE_NAME = 'loan_fines' AND INDEX_NAME = 'uq_loan_fines_installment_period')
                OR
                (TABLE_NAME = 'loan_payments' AND INDEX_NAME = 'uq_loan_payments_journal')
           )
         GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE
         ORDER BY TABLE_NAME, INDEX_NAME"
    )->getResultArray();

    foreach ($indexes as $index) {
        printf(
            "%s | %s | unique=%s | columns=%s\n",
            $index['TABLE_NAME'],
            $index['INDEX_NAME'],
            $index['NON_UNIQUE'] === '0' ? 'YES' : 'NO',
            $index['columns_used']
        );
    }

    if (count($columns) !== 7 || count($indexes) !== 2) {
        throw new RuntimeException('Kolom atau index migration belum lengkap.');
    }

    echo PHP_EOL . "=== 6. AUDIT MIGRATION HISTORY ===" . PHP_EOL;

    $history = $testDb->table('migrations')
        ->where('version', '2026-12-02-173500')
        ->where(
            'class',
            'App\\Database\\Migrations\\HardenLoanRepaymentIntegrity'
        )
        ->where('namespace', 'App\\Database\\Migrations')
        ->where('group', 'tests')
        ->get()
        ->getResultArray();

    echo 'Jumlah history migration target: ' . count($history) . PHP_EOL;

    foreach ($history as $row) {
        echo json_encode($row, JSON_PRETTY_PRINT) . PHP_EOL;
    }

    if (count($history) !== 1) {
        throw new RuntimeException('History migration tidak tercatat tepat satu kali.');
    }

    echo PHP_EOL . "=== HASIL AKHIR ===" . PHP_EOL;
    echo "MIGRATION DAN AUDIT BERHASIL." . PHP_EOL;
    echo "Database yang digunakan: koperasi_test" . PHP_EOL;

} catch (Throwable $e) {
    fwrite(STDERR, PHP_EOL . "MIGRATION/AUDIT GAGAL:" . PHP_EOL);
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    fwrite(STDERR, $e->getFile() . ':' . $e->getLine() . PHP_EOL);
    exit(1);
}