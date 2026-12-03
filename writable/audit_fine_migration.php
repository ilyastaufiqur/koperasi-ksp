<?php

declare(strict_types=1);

$db = \Config\Database::connect();

echo PHP_EOL . "========================================" . PHP_EOL;
echo "A. FOREIGN KEYS" . PHP_EOL;
echo "========================================" . PHP_EOL;

$sql = "
    SELECT
        k.TABLE_NAME,
        k.CONSTRAINT_NAME,
        k.COLUMN_NAME,
        k.REFERENCED_TABLE_NAME,
        k.REFERENCED_COLUMN_NAME,
        r.UPDATE_RULE,
        r.DELETE_RULE
    FROM information_schema.KEY_COLUMN_USAGE k
    LEFT JOIN information_schema.REFERENTIAL_CONSTRAINTS r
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
    ORDER BY k.TABLE_NAME, k.COLUMN_NAME
";

foreach ($db->query($sql)->getResultArray() as $row) {
    print_r($row);
}

echo PHP_EOL . "========================================" . PHP_EOL;
echo "B. INDEXES" . PHP_EOL;
echo "========================================" . PHP_EOL;

$sql = "
    SELECT
        TABLE_NAME,
        INDEX_NAME,
        NON_UNIQUE,
        GROUP_CONCAT(
            COLUMN_NAME ORDER BY SEQ_IN_INDEX
        ) AS indexed_columns
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME IN ('loan_payments', 'loan_fines')
    GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE
    ORDER BY TABLE_NAME, INDEX_NAME
";

foreach ($db->query($sql)->getResultArray() as $row) {
    print_r($row);
}

echo PHP_EOL . "========================================" . PHP_EOL;
echo "C. TRIGGERS" . PHP_EOL;
echo "========================================" . PHP_EOL;

$sql = "
    SELECT
        TRIGGER_NAME,
        EVENT_OBJECT_TABLE,
        ACTION_TIMING,
        EVENT_MANIPULATION
    FROM information_schema.TRIGGERS
    WHERE TRIGGER_SCHEMA = DATABASE()
      AND EVENT_OBJECT_TABLE = 'loan_payment_allocations'
";

foreach ($db->query($sql)->getResultArray() as $row) {
    print_r($row);
}

echo PHP_EOL . "========================================" . PHP_EOL;
echo "D. DUPLIKASI PERIODE DENDA" . PHP_EOL;
echo "========================================" . PHP_EOL;

$sql = "
    SELECT
        loan_installment_id,
        DATE_FORMAT(assessment_date, '%Y-%m-%d') AS period_key,
        COUNT(*) AS total
    FROM loan_fines
    GROUP BY
        loan_installment_id,
        DATE_FORMAT(assessment_date, '%Y-%m-%d')
    HAVING COUNT(*) > 1
";

$duplicates = $db->query($sql)->getResultArray();

if ($duplicates === []) {
    echo "Tidak ditemukan duplikasi." . PHP_EOL;
} else {
    foreach ($duplicates as $row) {
        print_r($row);
    }
}

echo PHP_EOL . "========================================" . PHP_EOL;
echo "AUDIT SELESAI" . PHP_EOL;
echo "Database: " . $db->getDatabase() . PHP_EOL;
echo "========================================" . PHP_EOL;

