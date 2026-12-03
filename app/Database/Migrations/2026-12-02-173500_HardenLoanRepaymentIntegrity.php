<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class HardenLoanRepaymentIntegrity extends Migration
{
    private const FOREIGN_KEYS = [
        ['loan_payments', 'loan_id', 'loans', 'fk_loan_payments_loan'],
        ['loan_payments', 'member_id', 'members', 'fk_loan_payments_member'],
        ['loan_payments', 'created_by', 'users', 'fk_loan_payments_creator'],
        ['loan_payments', 'posted_by', 'users', 'fk_loan_payments_poster'],
        ['loan_payments', 'reversal_of_id', 'loan_payments', 'fk_loan_payments_reversal'],
        ['loan_payments', 'journal_entry_id', 'journal_entries', 'fk_loan_payments_journal'],
        ['loan_fines', 'loan_id', 'loans', 'fk_loan_fines_loan'],
        ['loan_fines', 'loan_installment_id', 'loan_installments', 'fk_loan_fines_installment'],
        ['loan_payment_allocations', 'loan_payment_id', 'loan_payments', 'fk_payment_allocations_payment'],
        ['loan_payment_allocations', 'loan_installment_id', 'loan_installments', 'fk_payment_allocations_installment'],
        ['loan_payment_allocations', 'loan_fine_id', 'loan_fines', 'fk_payment_allocations_fine'],
        ['loan_settlements', 'loan_id', 'loans', 'fk_loan_settlements_loan'],
        ['loan_settlements', 'loan_payment_id', 'loan_payments', 'fk_loan_settlements_payment'],
        ['loan_settlements', 'created_by', 'users', 'fk_loan_settlements_creator'],
    ];

    private const CHECKS = [
        [
            'loan_payment_allocations',
            'chk_payment_allocation_amount',
            'amount > 0',
        ],
        [
            'loan_payment_allocations',
            'chk_payment_allocation_type',
            "allocation_type IN ('fine', 'interest', 'principal')",
        ],
        [
            'loan_products',
            'chk_loan_product_fine_method',
            "fine_method IN ('overdue_percentage', 'fixed_daily', 'percentage_daily')",
        ],
        [
            'loan_fines',
            'chk_loan_fine_method',
            "fine_method IN ('overdue_percentage', 'fixed_daily', 'percentage_daily')",
        ],
    ];

    public function up(): void
    {
        $this->assertRequiredTables();
        $this->assertNoOrphans();
        $this->assertNoDuplicateJournalReferences();
        $this->assertNoDuplicateFinePeriods();
        $this->assertValidExistingAllocations();

        $this->addColumnIfMissing('loan_products', 'fine_method', [
            'type'       => 'VARCHAR',
            'constraint' => 30,
            'default'    => 'percentage_daily',
        ]);

        $this->addColumnIfMissing('loan_products', 'fine_rate_percent', [
            'type'       => 'DECIMAL',
            'constraint' => '9,6',
            'default'    => '0.000000',
        ]);

        $this->addColumnIfMissing('loan_products', 'fine_fixed_daily_amount', [
            'type'       => 'DECIMAL',
            'constraint' => '19,2',
            'default'    => '0.00',
        ]);

        $this->addColumnIfMissing('loan_fines', 'period_key', [
            'type'       => 'VARCHAR',
            'constraint' => 20,
            'null'       => true,
        ]);

        $this->addColumnIfMissing('loan_fines', 'fine_method', [
            'type'       => 'VARCHAR',
            'constraint' => 30,
            'default'    => 'percentage_daily',
        ]);

        $this->addColumnIfMissing('loan_fines', 'fine_rate_percent', [
            'type'       => 'DECIMAL',
            'constraint' => '9,6',
            'default'    => '0.000000',
        ]);

        $this->addColumnIfMissing('loan_fines', 'fixed_daily_amount', [
            'type'       => 'DECIMAL',
            'constraint' => '19,2',
            'default'    => '0.00',
        ]);

        /*
         * Pertahankan satuan tarif lama.
         * 0.100000 tetap berarti 0,1%, bukan 10%.
         * Tidak ada perkalian atau pembagian tarif.
         */
        $this->db->query(
            'UPDATE loan_products
             SET fine_rate_percent = fine_rate_daily
             WHERE fine_rate_percent = 0
               AND fine_rate_daily > 0'
        );

        $this->db->query(
            'UPDATE loan_fines
             SET fine_rate_percent = fine_rate_daily
             WHERE fine_rate_percent = 0
               AND fine_rate_daily > 0'
        );

        $this->backfillPeriodKey();

        $this->ensureFinePeriodIndex();
        $this->ensurePaymentJournalIndex();
        $this->ensureForeignKeys();

        foreach (self::CHECKS as [$table, $constraint, $expression]) {
            $this->ensureCheckConstraint(
                $table,
                $constraint,
                $expression
            );
        }

        $this->ensureAllocationShapeTriggers();

        $this->verifyForeignKeys();
        $this->verifyRequiredColumns();
        $this->verifyIndexes();
        $this->verifyCheckConstraints();
        $this->verifyAllocationShapeTriggers();
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migration tidak dapat di-rollback otomatis. '
                . 'Perubahan integritas transaksi keuangan memerlukan review manual.'
        );
    }

    private function assertRequiredTables(): void
    {
        $tables = [
            'loan_products',
            'loan_installments',
            'loan_payments',
            'loan_fines',
            'loan_payment_allocations',
            'loan_settlements',
            'loans',
            'members',
            'users',
            'journal_entries',
        ];

        foreach ($tables as $table) {
            $row = $this->db->query(
                'SELECT TABLE_NAME
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                 LIMIT 1',
                [$table]
            )->getRowArray();

            if ($row === null) {
                throw new RuntimeException(
                    "Migration dihentikan: tabel {$table} tidak ditemukan."
                );
            }
        }
    }

    private function assertNoOrphans(): void
    {
        foreach (self::FOREIGN_KEYS as [$child, $column, $parent]) {
            $sql = sprintf(
                'SELECT COUNT(*) AS total
                 FROM `%s` c
                 LEFT JOIN `%s` p ON p.id = c.`%s`
                 WHERE c.`%s` IS NOT NULL
                   AND p.id IS NULL',
                $child,
                $parent,
                $column,
                $column
            );

            $total = (int) ($this->db->query($sql)->getRowArray()['total'] ?? 0
            );

            if ($total > 0) {
                throw new RuntimeException(
                    "Orphan ditemukan pada {$child}.{$column}: {$total}."
                );
            }
        }
    }

    private function assertNoDuplicateJournalReferences(): void
    {
        $row = $this->db->query(
            'SELECT journal_entry_id, COUNT(*) AS total
             FROM loan_payments
             WHERE journal_entry_id IS NOT NULL
             GROUP BY journal_entry_id
             HAVING COUNT(*) > 1
             LIMIT 1'
        )->getRowArray();

        if ($row !== null) {
            throw new RuntimeException(
                'Ditemukan journal_entry_id yang digunakan oleh '
                    . 'lebih dari satu pembayaran.'
            );
        }
    }

    private function assertNoDuplicateFinePeriods(): void
    {
        $row = $this->db->query(
            'SELECT
                loan_installment_id,
                DATE(assessment_date) AS assessment_day,
                COUNT(*) AS total
             FROM loan_fines
             GROUP BY loan_installment_id, DATE(assessment_date)
             HAVING COUNT(*) > 1
             LIMIT 1'
        )->getRowArray();

        if ($row !== null) {
            throw new RuntimeException(
                'Ditemukan lebih dari satu denda untuk angsuran '
                    . 'yang sama pada tanggal kalender yang sama. '
                    . 'Angsuran: ' . $row['loan_installment_id']
                    . ', tanggal: ' . $row['assessment_day']
            );
        }

        if ($this->columnExists('loan_fines', 'period_key')) {
            $row = $this->db->query(
                "SELECT
                    loan_installment_id,
                    period_key,
                    COUNT(*) AS total
                 FROM loan_fines
                 WHERE period_key IS NOT NULL
                   AND period_key <> ''
                 GROUP BY loan_installment_id, period_key
                 HAVING COUNT(*) > 1
                 LIMIT 1"
            )->getRowArray();

            if ($row !== null) {
                throw new RuntimeException(
                    'Ditemukan period_key denda yang duplikat. '
                        . 'Angsuran: ' . $row['loan_installment_id']
                        . ', periode: ' . $row['period_key']
                );
            }
        }
    }

    private function assertValidExistingAllocations(): void
    {
        $row = $this->db->query(
            "SELECT id, allocation_type
             FROM loan_payment_allocations
             WHERE amount IS NULL
                OR amount <= 0
                OR allocation_type IS NULL
                OR allocation_type NOT IN ('fine', 'interest', 'principal')
                OR (
                    allocation_type = 'fine'
                    AND (
                        loan_fine_id IS NULL
                        OR loan_installment_id IS NOT NULL
                    )
                )
                OR (
                    allocation_type IN ('interest', 'principal')
                    AND (
                        loan_installment_id IS NULL
                        OR loan_fine_id IS NOT NULL
                    )
                )
             LIMIT 1"
        )->getRowArray();

        if ($row !== null) {
            throw new RuntimeException(
                'Ditemukan alokasi pembayaran tidak valid. '
                    . 'ID alokasi: ' . $row['id']
            );
        }
    }

    private function addColumnIfMissing(
        string $table,
        string $column,
        array $definition
    ): void {
        if ($this->columnExists($table, $column)) {
            return;
        }

        $this->forge->addColumn($table, [
            $column => $definition,
        ]);

        if (!$this->columnExists($table, $column)) {
            throw new RuntimeException(
                "Gagal menambahkan kolom {$table}.{$column}."
            );
        }
    }

    private function columnExists(
        string $table,
        string $column
    ): bool {
        $row = $this->db->query(
            'SELECT COLUMN_NAME
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
             LIMIT 1',
            [$table, $column]
        )->getRowArray();

        return $row !== null;
    }

    private function backfillPeriodKey(): void
    {
        $this->db->query(
            "UPDATE loan_fines
             SET period_key = DATE_FORMAT(assessment_date, '%Y-%m-%d')
             WHERE period_key IS NULL OR period_key = ''"
        );

        $row = $this->db->query(
            "SELECT COUNT(*) AS total
             FROM loan_fines
             WHERE period_key IS NULL OR period_key = ''"
        )->getRowArray();

        if ((int) ($row['total'] ?? 0) > 0) {
            throw new RuntimeException(
                'Masih ada fine period_key yang kosong.'
            );
        }

        $this->db->query(
            'ALTER TABLE loan_fines
             MODIFY period_key VARCHAR(20) NOT NULL'
        );
    }

    private function ensureFinePeriodIndex(): void
    {
        $this->ensureUniqueIndex(
            'loan_fines',
            'uq_loan_fines_installment_period',
            ['loan_installment_id', 'period_key']
        );

        $oldIndex = 'uq_loan_fines_installment_date';
        $oldColumns = $this->getIndexColumns('loan_fines', $oldIndex);

        if ($oldColumns !== []) {
            if (
                $oldColumns !== ['loan_installment_id', 'assessment_date']
                || !$this->isUniqueIndex('loan_fines', $oldIndex)
            ) {
                throw new RuntimeException(
                    'Index lama uq_loan_fines_installment_date '
                        . 'memiliki struktur tidak terduga. '
                        . 'Index tidak akan dihapus otomatis.'
                );
            }

            $this->db->query(
                'ALTER TABLE loan_fines
                 DROP INDEX uq_loan_fines_installment_date'
            );
        }
    }

    private function ensurePaymentJournalIndex(): void
    {
        $this->ensureUniqueIndex(
            'loan_payments',
            'uq_loan_payments_journal',
            ['journal_entry_id']
        );
    }

    private function ensureUniqueIndex(
        string $table,
        string $index,
        array $expectedColumns
    ): void {
        $actualColumns = $this->getIndexColumns($table, $index);

        if ($actualColumns !== []) {
            if (
                $actualColumns !== $expectedColumns
                || !$this->isUniqueIndex($table, $index)
            ) {
                throw new RuntimeException(
                    "Index {$table}.{$index} sudah ada tetapi "
                        . 'strukturnya tidak sesuai. Index tidak dihapus otomatis.'
                );
            }

            return;
        }

        $columns = implode(
            ', ',
            array_map(
                static fn (string $column): string => "`{$column}`",
                $expectedColumns
            )
        );

        $this->db->query(
            sprintf(
                'ALTER TABLE `%s`
                 ADD UNIQUE KEY `%s` (%s)',
                $table,
                $index,
                $columns
            )
        );

        if (
            $this->getIndexColumns($table, $index) !== $expectedColumns
            || !$this->isUniqueIndex($table, $index)
        ) {
            throw new RuntimeException(
                "Gagal memverifikasi unique index {$table}.{$index}."
            );
        }
    }

    private function getIndexColumns(
        string $table,
        string $index
    ): array {
        $rows = $this->db->query(
            'SELECT COLUMN_NAME
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND INDEX_NAME = ?
             ORDER BY SEQ_IN_INDEX',
            [$table, $index]
        )->getResultArray();

        return array_map(
            static fn (array $row): string => (string) $row['COLUMN_NAME'],
            $rows
        );
    }

    private function isUniqueIndex(
        string $table,
        string $index
    ): bool {
        $row = $this->db->query(
            'SELECT MIN(NON_UNIQUE) AS non_unique
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND INDEX_NAME = ?',
            [$table, $index]
        )->getRowArray();

        return $row !== null
            && $row['non_unique'] !== null
            && (int) $row['non_unique'] === 0;
    }

    private function ensureForeignKeys(): void
    {
        foreach (self::FOREIGN_KEYS as [$table, $column, $parent, $constraint]) {
            $this->ensureForeignKey(
                $table,
                $column,
                $parent,
                $constraint
            );
        }
    }

    private function ensureForeignKey(
        string $table,
        string $column,
        string $parent,
        string $constraint
    ): void {
        $rows = $this->db->query(
            'SELECT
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
               AND k.TABLE_NAME = ?
               AND k.COLUMN_NAME = ?
               AND k.REFERENCED_TABLE_NAME IS NOT NULL',
            [$table, $column]
        )->getResultArray();

        if (count($rows) > 1) {
            throw new RuntimeException(
                "Ditemukan lebih dari satu foreign key pada {$table}.{$column}."
            );
        }

        if (count($rows) === 1) {
            $existing = $rows[0];
            $existingName = (string) $existing['CONSTRAINT_NAME'];

            $constraintColumns = $this->db->query(
                'SELECT COLUMN_NAME
                 FROM information_schema.KEY_COLUMN_USAGE
                 WHERE CONSTRAINT_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                   AND CONSTRAINT_NAME = ?
                   AND REFERENCED_TABLE_NAME IS NOT NULL
                 ORDER BY ORDINAL_POSITION',
                [$table, $existingName]
            )->getResultArray();

            if (
                count($constraintColumns) !== 1
                || $constraintColumns[0]['COLUMN_NAME'] !== $column
            ) {
                throw new RuntimeException(
                    "Foreign key {$existingName} merupakan relasi komposit "
                        . 'atau memiliki struktur tidak terduga. Migration dihentikan.'
                );
            }

            $sameRelation = $existing['REFERENCED_TABLE_NAME'] === $parent
                && $existing['REFERENCED_COLUMN_NAME'] === 'id';

            if (!$sameRelation) {
                throw new RuntimeException(
                    "Foreign key {$existingName} pada {$table}.{$column} "
                        . 'mengarah ke relasi berbeda. Tidak diubah otomatis.'
                );
            }

            if ($existing['UPDATE_RULE'] !== 'RESTRICT') {
                throw new RuntimeException(
                    "Aturan ON UPDATE foreign key {$existingName} "
                        . 'tidak sesuai. Tidak diubah otomatis.'
                );
            }

            if ($existing['DELETE_RULE'] === 'RESTRICT') {
                return;
            }

            if ($existing['DELETE_RULE'] !== 'CASCADE') {
                throw new RuntimeException(
                    "Aturan ON DELETE foreign key {$existingName} "
                        . 'tidak dikenal. Tidak diubah otomatis.'
                );
            }

            /*
             * Perubahan yang disengaja:
             * CASCADE menjadi RESTRICT.
             * ON UPDATE tetap RESTRICT.
             */
            $this->db->query(
                sprintf(
                    'ALTER TABLE `%s` DROP FOREIGN KEY `%s`',
                    $table,
                    $existingName
                )
            );
        }

        $this->db->query(
            sprintf(
                'ALTER TABLE `%s`
                 ADD CONSTRAINT `%s`
                 FOREIGN KEY (`%s`)
                 REFERENCES `%s` (`id`)
                 ON UPDATE RESTRICT
                 ON DELETE RESTRICT',
                $table,
                $constraint,
                $column,
                $parent
            )
        );

        $this->verifySingleForeignKey(
            $table,
            $column,
            $parent
        );
    }

    private function verifySingleForeignKey(
        string $table,
        string $column,
        string $parent
    ): void {
        $rows = $this->db->query(
            'SELECT
                k.CONSTRAINT_NAME,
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
               AND k.TABLE_NAME = ?
               AND k.COLUMN_NAME = ?
               AND k.REFERENCED_TABLE_NAME IS NOT NULL',
            [$table, $column]
        )->getResultArray();

        if (count($rows) !== 1) {
            throw new RuntimeException(
                "Verifikasi foreign key gagal pada {$table}.{$column}."
            );
        }

        $row = $rows[0];

        if (
            $row['REFERENCED_TABLE_NAME'] !== $parent
            || $row['REFERENCED_COLUMN_NAME'] !== 'id'
            || $row['UPDATE_RULE'] !== 'RESTRICT'
            || $row['DELETE_RULE'] !== 'RESTRICT'
        ) {
            throw new RuntimeException(
                "Aturan foreign key {$table}.{$column} tidak sesuai."
            );
        }
    }

    private function ensureCheckConstraint(
        string $table,
        string $constraint,
        string $expression
    ): void {
        $row = $this->getCheckConstraint($table, $constraint);

        if ($row !== null) {
            if (
                $this->normalizeSqlExpression(
                    (string) $row['CHECK_CLAUSE']
                ) !== $this->normalizeSqlExpression($expression)
            ) {
                throw new RuntimeException(
                    "CHECK constraint {$table}.{$constraint} sudah ada "
                        . 'tetapi ekspresinya berbeda. Tidak diubah otomatis.'
                );
            }

            return;
        }

        $otherTable = $this->db->query(
            'SELECT TABLE_NAME
             FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE()
               AND CONSTRAINT_NAME = ?
               AND CONSTRAINT_TYPE = \'CHECK\'
             LIMIT 1',
            [$constraint]
        )->getRowArray();

        if ($otherTable !== null) {
            throw new RuntimeException(
                "Nama CHECK constraint {$constraint} sudah digunakan "
                    . "oleh tabel {$otherTable['TABLE_NAME']}."
            );
        }

        $this->db->query(
            sprintf(
                'ALTER TABLE `%s`
                 ADD CONSTRAINT `%s`
                 CHECK (%s)',
                $table,
                $constraint,
                $expression
            )
        );

        $this->verifyCheckConstraint(
            $table,
            $constraint,
            $expression
        );
    }

    private function getCheckConstraint(
        string $table,
        string $constraint
    ): ?array {
        return $this->db->query(
            'SELECT cc.CHECK_CLAUSE
             FROM information_schema.CHECK_CONSTRAINTS cc
             INNER JOIN information_schema.TABLE_CONSTRAINTS tc
                ON tc.CONSTRAINT_SCHEMA = cc.CONSTRAINT_SCHEMA
               AND tc.CONSTRAINT_NAME = cc.CONSTRAINT_NAME
             WHERE tc.CONSTRAINT_SCHEMA = DATABASE()
               AND tc.TABLE_NAME = ?
               AND tc.CONSTRAINT_NAME = ?
               AND tc.CONSTRAINT_TYPE = \'CHECK\'
             LIMIT 1',
            [$table, $constraint]
        )->getRowArray();
    }

    private function normalizeSqlExpression(string $expression): string
    {
        $expression = strtolower($expression);
        $expression = str_replace('`', '', $expression);
        $expression = (string) preg_replace('/\s+/', '', $expression);

        while ($this->hasWrappingParentheses($expression)) {
            $expression = substr($expression, 1, -1);
        }

        return $expression;
    }

    private function hasWrappingParentheses(string $expression): bool
    {
        $length = strlen($expression);

        if (
            $length < 2
            || $expression[0] !== '('
            || $expression[$length - 1] !== ')'
        ) {
            return false;
        }

        $depth = 0;

        for ($i = 0; $i < $length; $i++) {
            if ($expression[$i] === '(') {
                $depth++;
            } elseif ($expression[$i] === ')') {
                $depth--;

                if ($depth === 0 && $i < $length - 1) {
                    return false;
                }

                if ($depth < 0) {
                    return false;
                }
            }
        }

        return $depth === 0;
    }

    private function verifyCheckConstraint(
        string $table,
        string $constraint,
        string $expression
    ): void {
        $row = $this->getCheckConstraint($table, $constraint);

        if (
            $row === null
            || $this->normalizeSqlExpression(
                (string) $row['CHECK_CLAUSE']
            ) !== $this->normalizeSqlExpression($expression)
        ) {
            throw new RuntimeException(
                "CHECK constraint {$table}.{$constraint} gagal diverifikasi."
            );
        }
    }

    private function ensureAllocationShapeTriggers(): void
    {
        $definitions = [
            'trg_payment_allocations_shape_bi' => [
                'event' => 'INSERT',
                'sql' => <<<'SQL'
CREATE TRIGGER trg_payment_allocations_shape_bi
BEFORE INSERT ON loan_payment_allocations
FOR EACH ROW
BEGIN
    IF NEW.allocation_type = 'fine' THEN
        IF NEW.loan_fine_id IS NULL
            OR NEW.loan_installment_id IS NOT NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Alokasi fine wajib memiliki loan_fine_id dan tidak boleh memiliki loan_installment_id';
        END IF;
    ELSEIF NEW.allocation_type IN ('interest', 'principal') THEN
        IF NEW.loan_installment_id IS NULL
            OR NEW.loan_fine_id IS NOT NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Alokasi interest/principal wajib memiliki loan_installment_id dan tidak boleh memiliki loan_fine_id';
        END IF;
    ELSE
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Jenis alokasi pembayaran tidak valid';
    END IF;
END
SQL,
            ],
            'trg_payment_allocations_shape_bu' => [
                'event' => 'UPDATE',
                'sql' => <<<'SQL'
CREATE TRIGGER trg_payment_allocations_shape_bu
BEFORE UPDATE ON loan_payment_allocations
FOR EACH ROW
BEGIN
    IF NEW.allocation_type = 'fine' THEN
        IF NEW.loan_fine_id IS NULL
            OR NEW.loan_installment_id IS NOT NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Alokasi fine wajib memiliki loan_fine_id dan tidak boleh memiliki loan_installment_id';
        END IF;
    ELSEIF NEW.allocation_type IN ('interest', 'principal') THEN
        IF NEW.loan_installment_id IS NULL
            OR NEW.loan_fine_id IS NOT NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Alokasi interest/principal wajib memiliki loan_installment_id dan tidak boleh memiliki loan_fine_id';
        END IF;
    ELSE
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Jenis alokasi pembayaran tidak valid';
    END IF;
END
SQL,
            ],
        ];

        foreach ($definitions as $name => $definition) {
            $this->ensureTrigger(
                $name,
                $definition['event'],
                $definition['sql']
            );
        }
    }

    private function ensureTrigger(
        string $name,
        string $event,
        string $createSql
    ): void {
        $row = $this->db->query(
            'SELECT
                EVENT_OBJECT_TABLE,
                ACTION_TIMING,
                EVENT_MANIPULATION,
                ACTION_STATEMENT
             FROM information_schema.TRIGGERS
             WHERE TRIGGER_SCHEMA = DATABASE()
               AND TRIGGER_NAME = ?
             LIMIT 1',
            [$name]
        )->getRowArray();

        if ($row !== null) {
            $body = strtolower((string) $row['ACTION_STATEMENT']);

            $requiredFragments = [
                'new.allocation_type',
                'new.loan_fine_id',
                'new.loan_installment_id',
                'signal sqlstate',
                '45000',
            ];

            foreach ($requiredFragments as $fragment) {
                if (!str_contains($body, $fragment)) {
                    throw new RuntimeException(
                        "Trigger {$name} memiliki definisi berbeda. "
                            . 'Trigger tidak dihapus otomatis.'
                    );
                }
            }

            if (
                $row['EVENT_OBJECT_TABLE'] !== 'loan_payment_allocations'
                || $row['ACTION_TIMING'] !== 'BEFORE'
                || $row['EVENT_MANIPULATION'] !== $event
            ) {
                throw new RuntimeException(
                    "Metadata trigger {$name} tidak sesuai. "
                        . 'Trigger tidak diubah otomatis.'
                );
            }

            return;
        }

        $this->db->query($createSql);

        $created = $this->db->query(
            'SELECT
                EVENT_OBJECT_TABLE,
                ACTION_TIMING,
                EVENT_MANIPULATION,
                ACTION_STATEMENT
             FROM information_schema.TRIGGERS
             WHERE TRIGGER_SCHEMA = DATABASE()
               AND TRIGGER_NAME = ?
             LIMIT 1',
            [$name]
        )->getRowArray();

        if (
            $created === null
            || $created['EVENT_OBJECT_TABLE'] !== 'loan_payment_allocations'
            || $created['ACTION_TIMING'] !== 'BEFORE'
            || $created['EVENT_MANIPULATION'] !== $event
        ) {
            throw new RuntimeException(
                "Trigger {$name} gagal dibuat atau metadata tidak sesuai."
            );
        }
    }

    private function verifyAllocationShapeTriggers(): void
    {
        $expected = [
            'trg_payment_allocations_shape_bi' => 'INSERT',
            'trg_payment_allocations_shape_bu' => 'UPDATE',
        ];

        foreach ($expected as $name => $event) {
            $row = $this->db->query(
                'SELECT
                    EVENT_OBJECT_TABLE,
                    ACTION_TIMING,
                    EVENT_MANIPULATION,
                    ACTION_STATEMENT
                 FROM information_schema.TRIGGERS
                 WHERE TRIGGER_SCHEMA = DATABASE()
                   AND TRIGGER_NAME = ?
                 LIMIT 1',
                [$name]
            )->getRowArray();

            if (
                $row === null
                || $row['EVENT_OBJECT_TABLE'] !== 'loan_payment_allocations'
                || $row['ACTION_TIMING'] !== 'BEFORE'
                || $row['EVENT_MANIPULATION'] !== $event
            ) {
                throw new RuntimeException(
                    "Verifikasi metadata trigger {$name} gagal."
                );
            }

            $body = strtolower((string) $row['ACTION_STATEMENT']);

            foreach ([
                'new.allocation_type',
                'new.loan_fine_id',
                'new.loan_installment_id',
                'signal sqlstate',
                '45000',
            ] as $fragment) {
                if (!str_contains($body, $fragment)) {
                    throw new RuntimeException(
                        "Verifikasi isi trigger {$name} gagal."
                    );
                }
            }
        }
    }

    private function verifyForeignKeys(): void
    {
        foreach (self::FOREIGN_KEYS as [$table, $column, $parent]) {
            $this->verifySingleForeignKey(
                $table,
                $column,
                $parent
            );
        }
    }

    private function verifyRequiredColumns(): void
    {
        $required = [
            ['loan_products', 'fine_method'],
            ['loan_products', 'fine_rate_percent'],
            ['loan_products', 'fine_fixed_daily_amount'],
            ['loan_fines', 'period_key'],
            ['loan_fines', 'fine_method'],
            ['loan_fines', 'fine_rate_percent'],
            ['loan_fines', 'fixed_daily_amount'],
        ];

        foreach ($required as [$table, $column]) {
            if (!$this->columnExists($table, $column)) {
                throw new RuntimeException(
                    "Verifikasi gagal: {$table}.{$column} tidak ditemukan."
                );
            }
        }
    }

    private function verifyIndexes(): void
    {
        $indexes = [
            [
                'loan_payments',
                'uq_loan_payments_journal',
                ['journal_entry_id'],
            ],
            [
                'loan_fines',
                'uq_loan_fines_installment_period',
                ['loan_installment_id', 'period_key'],
            ],
        ];

        foreach ($indexes as [$table, $index, $columns]) {
            if (
                $this->getIndexColumns($table, $index) !== $columns
                || !$this->isUniqueIndex($table, $index)
            ) {
                throw new RuntimeException(
                    "Verifikasi unique index {$table}.{$index} gagal."
                );
            }
        }
    }

    private function verifyCheckConstraints(): void
    {
        foreach (self::CHECKS as [$table, $constraint, $expression]) {
            $this->verifyCheckConstraint(
                $table,
                $constraint,
                $expression
            );
        }
    }
}
