<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Services\SavingsService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use RuntimeException;
use Throwable;

/**
 * @internal
 */
final class SavingsFinancialIntegrationTest extends CIUnitTestCase
{
    private BaseConnection $testDb;
    private SavingsService $savingsService;

    private int $memberId;
    private int $userId;
    private int $savingsTypeId;
    private int $savingsAccountId;
    private int $accountingPeriodId;

    private string $transactionDate;
    private string $periodKey;
    private string $suffix;

    private bool $periodCreated = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testDb = db_connect('tests');
        $this->savingsService = new SavingsService($this->testDb);

        $this->transactionDate = date('Y-m-d');
        $this->periodKey = date('Ym');
        $this->suffix = bin2hex(random_bytes(5));

        $this->createAccountingPeriod();
        $this->createMember();
        $this->createUser();
        $this->createSavingsType();
        $this->createSavingsAccount();
    }

    protected function tearDown(): void
    {
        try {
            $this->cleanupFixtures();
        } finally {
            parent::tearDown();
        }
    }

    public function testDepositPostsBalancedJournalAndUpdatesBalance(): void
    {
        $transactionId = $this->savingsService->deposit(
            $this->input('100000.00', 'deposit-test-' . $this->suffix),
            $this->userId
        );

        $transaction = $this->testDb->table('savings_transactions')
            ->where('id', $transactionId)
            ->get()
            ->getRowArray();

        $this->assertIsArray($transaction);
        $this->assertSame('deposit', $transaction['transaction_type']);
        $this->assertSame('posted', $transaction['status']);
        $this->assertSame('100000.00', $transaction['amount']);
        $this->assertNotNull($transaction['journal_entry_id']);

        $this->assertSame(
            'SS' . str_replace('-', '', $this->transactionDate)
                . '000001',
            $transaction['transaction_no']
        );

        $account = $this->getSavingsAccount();

        $this->assertSame('100000.00', $account['balance']);

        $this->assertJournalBalanced(
            (int) $transaction['journal_entry_id'],
            '100000.00'
        );

        $activityCount = $this->testDb->table('activity_logs')
            ->where('reference_type', 'SAVINGS_TRANSACTION')
            ->where('reference_id', $transactionId)
            ->where('module', 'savings')
            ->countAllResults();

        $this->assertSame(1, $activityCount);
    }

    public function testWithdrawalPostsBalancedJournalAndUpdatesBalance(): void
    {
        $this->savingsService->deposit(
            $this->input('100000.00', 'initial-deposit-' . $this->suffix),
            $this->userId
        );

        $transactionId = $this->savingsService->withdraw(
            $this->input('40000.00', 'withdrawal-test-' . $this->suffix),
            $this->userId
        );

        $transaction = $this->testDb->table('savings_transactions')
            ->where('id', $transactionId)
            ->get()
            ->getRowArray();

        $this->assertIsArray($transaction);
        $this->assertSame('withdrawal', $transaction['transaction_type']);
        $this->assertSame('posted', $transaction['status']);
        $this->assertSame('100000.00', $transaction['balance_before']);
        $this->assertSame('60000.00', $transaction['balance_after']);

        $account = $this->getSavingsAccount();

        $this->assertSame('60000.00', $account['balance']);

        $this->assertJournalBalanced(
            (int) $transaction['journal_entry_id'],
            '40000.00'
        );

        $transactionCount = $this->testDb->table('savings_transactions')
            ->where('savings_account_id', $this->savingsAccountId)
            ->where('status', 'posted')
            ->countAllResults();

        $this->assertSame(2, $transactionCount);
    }

    public function testWithdrawalCannotExceedAvailableBalance(): void
    {
        try {
            $this->savingsService->withdraw(
                $this->input('1000.00', 'insufficient-' . $this->suffix),
                $this->userId
            );

            $this->fail('Penarikan melebihi saldo seharusnya ditolak.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Saldo simpanan tidak mencukupi.',
                $exception->getMessage()
            );
        }

        $this->assertSame('0.00', $this->getSavingsAccount()['balance']);

        $transactionCount = $this->testDb->table('savings_transactions')
            ->where('savings_account_id', $this->savingsAccountId)
            ->countAllResults();

        $this->assertSame(0, $transactionCount);
    }

    public function testIdempotencyPreventsDuplicateDeposit(): void
    {
        $input = $this->input(
            '25000.00',
            'duplicate-test-' . $this->suffix
        );

        $firstTransactionId = $this->savingsService->deposit(
            $input,
            $this->userId
        );

        try {
            $this->savingsService->deposit($input, $this->userId);

            $this->fail('Transaksi dengan idempotency key sama harus ditolak.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Transaksi ini sudah pernah diproses.',
                $exception->getMessage()
            );
        }

        $transactionCount = $this->testDb->table('savings_transactions')
            ->where('savings_account_id', $this->savingsAccountId)
            ->countAllResults();

        $this->assertSame(1, $transactionCount);
        $this->assertGreaterThan(0, $firstTransactionId);
        $this->assertSame('25000.00', $this->getSavingsAccount()['balance']);
    }

    public function testMissingAccountMappingRollsBackEntireDeposit(): void
    {
        $mapping = $this->testDb->table('account_mappings')
            ->where('mapping_key', 'SAVINGS_VOLUNTARY')
            ->get()
            ->getRowArray();

        $this->assertIsArray($mapping);

        $this->testDb->table('account_mappings')
            ->where('id', (int) $mapping['id'])
            ->update(['is_active' => 0]);

        try {
            try {
                $this->savingsService->deposit(
                    $this->input(
                        '50000.00',
                        'rollback-test-' . $this->suffix
                    ),
                    $this->userId
                );

                $this->fail('Mapping tidak aktif seharusnya menggagalkan transaksi.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString(
                    'Mapping akun',
                    $exception->getMessage()
                );
            }
        } finally {
            $this->testDb->table('account_mappings')
                ->where('id', (int) $mapping['id'])
                ->update(['is_active' => $mapping['is_active']]);
        }

        $transactionCount = $this->testDb->table('savings_transactions')
            ->where('savings_account_id', $this->savingsAccountId)
            ->countAllResults();

        $this->assertSame(0, $transactionCount);
        $this->assertSame('0.00', $this->getSavingsAccount()['balance']);

        $journalCount = $this->testDb->table('journal_entries')
            ->where('source_type', 'SAVINGS_TRANSACTION')
            ->where('created_by', $this->userId)
            ->countAllResults();

        $this->assertSame(0, $journalCount);

        $activityCount = $this->testDb->table('activity_logs')
            ->where('user_id', $this->userId)
            ->where('module', 'savings')
            ->countAllResults();

        $this->assertSame(0, $activityCount);
    }

    private function input(string $amount, string $idempotencyKey): array
    {
        return [
            'savings_account_id' => $this->savingsAccountId,
            'amount' => $amount,
            'payment_method' => 'cash',
            'idempotency_key' => $idempotencyKey,
            'transaction_date' => $this->transactionDate,
            'description' => 'Automated financial integration test',
        ];
    }

    private function createAccountingPeriod(): void
    {
        $year = (int) date('Y');
        $month = (int) date('m');

        $existing = $this->testDb->table('accounting_periods')
            ->where('year', $year)
            ->where('month', $month)
            ->get()
            ->getRowArray();

        if (is_array($existing)) {
            if ($existing['status'] !== 'open') {
                throw new RuntimeException(
                    'Periode akuntansi untuk pengujian tidak terbuka.'
                );
            }

            $this->accountingPeriodId = (int) $existing['id'];

            return;
        }

        $this->testDb->table('accounting_periods')->insert([
            'period_name' => date('F Y'),
            'year' => $year,
            'month' => $month,
            'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-t'),
            'status' => 'open',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->accountingPeriodId = (int) $this->testDb->insertID();
        $this->periodCreated = true;
    }

    private function createMember(): void
    {
        $this->testDb->table('members')->insert([
            'member_no' => 'TEST-' . strtoupper($this->suffix),
            'full_name' => 'Integration Test Member',
            'joined_at' => $this->transactionDate,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->memberId = (int) $this->testDb->insertID();
    }

    private function createUser(): void
    {
        $this->testDb->table('users')->insert([
            'member_id' => $this->memberId,
            'name' => 'Integration Test User',
            'email' => 'test-' . $this->suffix . '@example.test',
            'username' => 'test-' . $this->suffix,
            'password_hash' => password_hash(
                bin2hex(random_bytes(16)),
                PASSWORD_DEFAULT
            ),
            'is_active' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->userId = (int) $this->testDb->insertID();
    }

    private function createSavingsType(): void
    {
        $this->testDb->table('savings_types')->insert([
            'code' => 'SUKARELA',
            'name' => 'Simpanan Sukarela',
            'description' => 'Integration test savings type',
            'is_withdrawable' => 1,
            'is_mandatory' => 0,
            'is_active' => 1,
            'sort_order' => 99,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->savingsTypeId = (int) $this->testDb->insertID();
    }

    private function createSavingsAccount(): void
    {
        $this->testDb->table('savings_accounts')->insert([
            'account_no' => 'TEST-SA-' . strtoupper($this->suffix),
            'member_id' => $this->memberId,
            'savings_type_id' => $this->savingsTypeId,
            'balance' => '0.00',
            'opened_at' => $this->transactionDate,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->savingsAccountId = (int) $this->testDb->insertID();
    }

    private function getSavingsAccount(): array
    {
        $account = $this->testDb->table('savings_accounts')
            ->where('id', $this->savingsAccountId)
            ->get()
            ->getRowArray();

        $this->assertIsArray($account);

        return $account;
    }

    private function assertJournalBalanced(
        int $journalId,
        string $expectedAmount
    ): void {
        $journal = $this->testDb->table('journal_entries')
            ->where('id', $journalId)
            ->get()
            ->getRowArray();

        $this->assertIsArray($journal);
        $this->assertSame('posted', $journal['status']);

        $totals = $this->testDb->query(
            'SELECT
                COUNT(*) AS line_count,
                COALESCE(SUM(debit), 0) AS total_debit,
                COALESCE(SUM(credit), 0) AS total_credit
             FROM journal_lines
             WHERE journal_entry_id = ?',
            [$journalId]
        )->getRowArray();

        $this->assertIsArray($totals);
        $this->assertGreaterThanOrEqual(2, (int) $totals['line_count']);
        $this->assertSame($expectedAmount, $totals['total_debit']);
        $this->assertSame($expectedAmount, $totals['total_credit']);
    }

    private function cleanupFixtures(): void
    {
        if (!isset($this->testDb) || !isset($this->userId)) {
            return;
        }

        $journalIds = $this->testDb->table('journal_entries')
            ->select('id')
            ->where('created_by', $this->userId)
            ->get()
            ->getResultArray();

        $ids = array_map(
            static fn (array $row): int => (int) $row['id'],
            $journalIds
        );

        if ($ids !== []) {
            $this->testDb->table('journal_lines')
                ->whereIn('journal_entry_id', $ids)
                ->delete();

            $this->testDb->table('journal_entries')
                ->whereIn('id', $ids)
                ->delete();
        }

        $this->testDb->table('activity_logs')
            ->where('user_id', $this->userId)
            ->delete();

        if (isset($this->savingsAccountId)) {
            $this->testDb->table('savings_transactions')
                ->where('savings_account_id', $this->savingsAccountId)
                ->delete();

            $this->testDb->table('savings_accounts')
                ->where('id', $this->savingsAccountId)
                ->delete();
        }

        if (isset($this->savingsTypeId)) {
            $this->testDb->table('savings_types')
                ->where('id', $this->savingsTypeId)
                ->delete();
        }

        if (isset($this->transactionDate)) {
            $this->testDb->table('savings_transaction_sequences')
                ->where('sequence_date', $this->transactionDate)
                ->delete();
        }

        if (isset($this->userId)) {
            $this->testDb->table('users')
                ->where('id', $this->userId)
                ->delete();
        }

        if (isset($this->memberId)) {
            $this->testDb->table('members')
                ->where('id', $this->memberId)
                ->delete();
        }

        if ($this->periodCreated) {
            $this->testDb->table('journal_sequences')
                ->where('period_key', $this->periodKey)
                ->delete();

            $this->testDb->table('accounting_periods')
                ->where('id', $this->accountingPeriodId)
                ->delete();
        }
    }
}

