<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Services\JournalService;
use App\Services\LoanDisbursementService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use RuntimeException;

/**
 * @internal
 */
final class LoanDisbursementFinancialIntegrationTest extends CIUnitTestCase
{
    private BaseConnection $testDb;
    private LoanDisbursementService $service;

    private int $memberId;
    private int $userId;
    private int $productId;
    private int $loanId;
    private int $periodId;

    private string $date;
    private string $periodKey;
    private string $suffix;
    private bool $periodCreated = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testDb = db_connect('tests');
        $this->service = new LoanDisbursementService($this->testDb);

        $this->date = date('Y-m-d');
        $this->periodKey = date('Ym');
        $this->suffix = strtoupper(bin2hex(random_bytes(5)));

        $this->createAccountingPeriod();
        $this->createMember();
        $this->createUser();
        $this->createLoanProduct();
        $this->createApprovedLoan();
    }

    protected function tearDown(): void
    {
        try {
            $this->cleanupFixtures();
        } finally {
            parent::tearDown();
        }
    }

    public function testDisbursementPostsBalancedJournalAndInstallments(): void
    {
        $this->createOpeningBankBalance('2000000.00');

        $result = $this->service->disburse(
            $this->loanId,
            'BANK_DEFAULT',
            $this->userId,
            $this->date . ' 10:00:00'
        );

        $this->assertTrue($result['success']);
        $this->assertSame('1000000.00', $result['principal']);
        $this->assertSame('10000.00', $result['admin_fee']);
        $this->assertSame('990000.00', $result['net_amount']);
        $this->assertSame(6, $result['installment_count']);

        $disbursement = $this->testDb->table('loan_disbursements')
            ->where('id', $result['disbursement_id'])
            ->get()
            ->getRowArray();

        $this->assertIsArray($disbursement);
        $this->assertSame('posted', $disbursement['status']);
        $this->assertSame('1000000.00', $disbursement['amount']);
        $this->assertSame('10000.00', $disbursement['admin_fee']);
        $this->assertSame('990000.00', $disbursement['net_amount']);

        $loan = $this->testDb->table('loans')
            ->where('id', $this->loanId)
            ->get()
            ->getRowArray();

        $this->assertIsArray($loan);
        $this->assertSame('disbursed', $loan['status']);
        $this->assertSame('1000000.00', $loan['outstanding_principal']);

        $schedule = $this->testDb->table('loan_installments')
            ->where('loan_id', $this->loanId)
            ->orderBy('installment_number', 'ASC')
            ->get()
            ->getResultArray();

        $this->assertCount(6, $schedule);
        $principalTotal = '0.00';

        foreach ($schedule as $index => $installment) {
            $this->assertSame($index + 1, (int) $installment['installment_number']);
            $principalTotal = bcadd(
                $principalTotal,
                $installment['principal_amount'],
                2
            );
        }

        $this->assertSame('1000000.00', $principalTotal);
        $this->assertJournalBalanced(
            (int) $result['journal_entry_id'],
            '1000000.00'
        );

        $lines = $this->testDb->table('journal_lines')
            ->where('journal_entry_id', $result['journal_entry_id'])
            ->orderBy('line_number', 'ASC')
            ->get()
            ->getResultArray();

        $this->assertCount(3, $lines);
        $this->assertSame('1000000.00', $this->lineAmount(
            $lines,
            3,
            'debit'
        ));
        $this->assertSame('990000.00', $this->lineAmount(
            $lines,
            2,
            'credit'
        ));
        $this->assertSame('10000.00', $this->lineAmount(
            $lines,
            16,
            'credit'
        ));

        $activityCount = $this->testDb->table('activity_logs')
            ->where('user_id', $this->userId)
            ->where('reference_type', 'LOAN_DISBURSEMENT')
            ->where('reference_id', $result['disbursement_id'])
            ->countAllResults();

        $this->assertSame(1, $activityCount);
    }

    public function testInsufficientFundingRollsBackEntireDisbursement(): void
    {
        $this->createOpeningBankBalance('1000.00');

        try {
            $this->service->disburse(
                $this->loanId,
                'BANK_DEFAULT',
                $this->userId,
                $this->date . ' 10:00:00'
            );

            $this->fail('Pencairan dengan saldo tidak cukup harus ditolak.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString(
                'Saldo Bank tidak mencukupi',
                $exception->getMessage()
            );
        }

        $this->assertSame(0, $this->testDb->table('loan_disbursements')
            ->where('loan_id', $this->loanId)
            ->countAllResults());

        $this->assertSame(0, $this->testDb->table('loan_installments')
            ->where('loan_id', $this->loanId)
            ->countAllResults());

        $loan = $this->testDb->table('loans')
            ->where('id', $this->loanId)
            ->get()
            ->getRowArray();

        $this->assertIsArray($loan);
        $this->assertSame('approved', $loan['status']);
        $this->assertSame('0.00', $loan['outstanding_principal']);

        $disbursementJournalCount = $this->testDb->table('journal_entries')
            ->where('source_type', 'LOAN_DISBURSEMENT')
            ->where('created_by', $this->userId)
            ->countAllResults();

        $this->assertSame(0, $disbursementJournalCount);
    }

    public function testDuplicateDisbursementIsRejected(): void
    {
        $this->createOpeningBankBalance('2000000.00');

        $first = $this->service->disburse(
            $this->loanId,
            'BANK_DEFAULT',
            $this->userId,
            $this->date . ' 10:00:00'
        );

        try {
            $this->service->disburse(
                $this->loanId,
                'BANK_DEFAULT',
                $this->userId,
                $this->date . ' 10:00:00'
            );

            $this->fail('Pencairan kedua untuk pinjaman sama harus ditolak.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString(
                'Hanya pinjaman approved',
                $exception->getMessage()
            );
        }

        $this->assertSame(1, $this->testDb->table('loan_disbursements')
            ->where('loan_id', $this->loanId)
            ->countAllResults());

        $this->assertSame(6, $this->testDb->table('loan_installments')
            ->where('loan_id', $this->loanId)
            ->countAllResults());

        $this->assertSame(1, $this->testDb->table('journal_entries')
            ->where('source_type', 'LOAN_DISBURSEMENT')
            ->where('source_id', $first['disbursement_id'])
            ->countAllResults());
    }

    public function testMissingAdminRevenueMappingRollsBackDisbursement(): void
    {
        $this->createOpeningBankBalance('2000000.00');

        $mapping = $this->testDb->table('account_mappings')
            ->where('mapping_key', 'ADMIN_FEE_REVENUE')
            ->get()
            ->getRowArray();

        $this->assertIsArray($mapping);

        $this->testDb->table('account_mappings')
            ->where('id', (int) $mapping['id'])
            ->update(['is_active' => 0]);

        try {
            try {
                $this->service->disburse(
                    $this->loanId,
                    'BANK_DEFAULT',
                    $this->userId,
                    $this->date . ' 10:00:00'
                );

                $this->fail('Mapping pendapatan administrasi wajib tersedia.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString(
                    'Mapping akun tidak tersedia: ADMIN_FEE_REVENUE',
                    $exception->getMessage()
                );
            }
        } finally {
            $this->testDb->table('account_mappings')
                ->where('id', (int) $mapping['id'])
                ->update(['is_active' => $mapping['is_active']]);
        }

        $this->assertSame(0, $this->testDb->table('loan_disbursements')
            ->where('loan_id', $this->loanId)
            ->countAllResults());

        $this->assertSame(0, $this->testDb->table('loan_installments')
            ->where('loan_id', $this->loanId)
            ->countAllResults());

        $loan = $this->testDb->table('loans')
            ->where('id', $this->loanId)
            ->get()
            ->getRowArray();

        $this->assertIsArray($loan);
        $this->assertSame('approved', $loan['status']);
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

            $this->periodId = (int) $existing['id'];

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

        $this->periodId = (int) $this->testDb->insertID();
        $this->periodCreated = true;
    }

    private function createMember(): void
    {
        $this->testDb->table('members')->insert([
            'member_no' => 'TEST-' . $this->suffix,
            'full_name' => 'Loan Integration Test Member',
            'joined_at' => $this->date,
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
            'name' => 'Loan Integration Test User',
            'email' => 'loan-' . strtolower($this->suffix) . '@example.test',
            'username' => 'loan-' . strtolower($this->suffix),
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

    private function createLoanProduct(): void
    {
        $this->testDb->table('loan_products')->insert([
            'code' => 'TST-' . $this->suffix,
            'name' => 'Integration Test Loan Product',
            'description' => 'Automated integration test fixture',
            'min_amount' => '100000.00',
            'max_amount' => '5000000.00',
            'interest_rate' => '0.015000',
            'interest_method' => 'flat',
            'min_term_months' => 1,
            'max_term_months' => 12,
            'fine_rate_daily' => '0.001000',
            'fine_grace_days' => 0,
            'fine_cap_percent' => '0.100000',
            'admin_fee' => '10000.00',
            'is_active' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->productId = (int) $this->testDb->insertID();
    }

    private function createApprovedLoan(): void
    {
        $this->testDb->table('loans')->insert([
            'loan_no' => 'TST-LN-' . $this->suffix,
            'member_id' => $this->memberId,
            'loan_product_id' => $this->productId,
            'applied_amount' => '1000000.00',
            'approved_amount' => '1000000.00',
            'interest_rate' => '0.015000',
            'interest_method' => 'flat',
            'term_months' => 6,
            'application_date' => $this->date,
            'approved_at' => date('Y-m-d H:i:s'),
            'disbursed_at' => null,
            'first_due_date' => null,
            'maturity_date' => null,
            'outstanding_principal' => '0.00',
            'status' => 'approved',
            'purpose' => 'Automated integration test',
            'notes' => null,
            'created_by' => $this->userId,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->loanId = (int) $this->testDb->insertID();
    }

    private function createOpeningBankBalance(string $amount): void
    {
        (new JournalService($this->testDb))->post([
            'entry_date' => $this->date,
            'source_type' => 'TEST_OPENING',
            'source_id' => $this->memberId,
            'description' => 'Test-only opening bank balance',
            'created_by' => $this->userId,
            'posted_by' => $this->userId,
            'lines' => [
                [
                    'account_id' => 2,
                    'description' => 'Bank opening balance',
                    'debit' => $amount,
                    'credit' => '0.00',
                ],
                [
                    'account_id' => 12,
                    'description' => 'Opening balance equity',
                    'debit' => '0.00',
                    'credit' => $amount,
                ],
            ],
        ]);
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

    private function lineAmount(
        array $lines,
        int $accountId,
        string $side
    ): string {
        foreach ($lines as $line) {
            if ((int) $line['account_id'] === $accountId) {
                return $line[$side];
            }
        }

        $this->fail('Baris jurnal untuk akun ' . $accountId . ' tidak ditemukan.');

        return '0.00';
    }

    private function cleanupFixtures(): void
    {
        if (!isset($this->testDb)) {
            return;
        }

        if (isset($this->loanId)) {
            $this->testDb->table('loan_disbursements')
                ->where('loan_id', $this->loanId)
                ->delete();

            $this->testDb->table('loan_installments')
                ->where('loan_id', $this->loanId)
                ->delete();
        }

        if (isset($this->userId)) {
            $journalRows = $this->testDb->table('journal_entries')
                ->select('id')
                ->where('created_by', $this->userId)
                ->get()
                ->getResultArray();

            $journalIds = array_map(
                static fn (array $row): int => (int) $row['id'],
                $journalRows
            );

            if ($journalIds !== []) {
                $reversalRows = $this->testDb->table('journal_entries')
                    ->select('id')
                    ->whereIn('reversal_of_id', $journalIds)
                    ->get()
                    ->getResultArray();

                $reversalIds = array_map(
                    static fn (array $row): int => (int) $row['id'],
                    $reversalRows
                );

                if ($reversalIds !== []) {
                    $this->testDb->table('journal_lines')
                        ->whereIn('journal_entry_id', $reversalIds)
                        ->delete();

                    $this->testDb->table('journal_entries')
                        ->whereIn('id', $reversalIds)
                        ->delete();
                }

                $this->testDb->table('journal_lines')
                    ->whereIn('journal_entry_id', $journalIds)
                    ->delete();

                $this->testDb->table('journal_entries')
                    ->whereIn('id', $journalIds)
                    ->delete();
            }

            $this->testDb->table('activity_logs')
                ->where('user_id', $this->userId)
                ->delete();
        }

        if (isset($this->loanId)) {
            $this->testDb->table('loans')
                ->where('id', $this->loanId)
                ->delete();
        }

        if (isset($this->productId)) {
            $this->testDb->table('loan_products')
                ->where('id', $this->productId)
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

        if ($this->periodCreated && isset($this->periodId)) {
            $this->testDb->table('journal_sequences')
                ->where('period_key', $this->periodKey)
                ->delete();

            $this->testDb->table('accounting_periods')
                ->where('id', $this->periodId)
                ->delete();
        }
    }
}
