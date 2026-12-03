<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Services\JournalService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use RuntimeException;

/**
 * @internal
 */
final class JournalReversalIntegrationTest extends CIUnitTestCase
{
    private BaseConnection $testDb;
    private JournalService $journalService;

    private int $memberId;
    private int $userId;
    private int $periodId;

    private string $date;
    private string $periodKey;
    private string $suffix;
    private bool $periodCreated = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testDb = db_connect('tests');
        $this->journalService = new JournalService($this->testDb);

        $this->date = date('Y-m-d');
        $this->periodKey = date('Ym');
        $this->suffix = strtoupper(bin2hex(random_bytes(5)));

        $this->createAccountingPeriod();
        $this->createMember();
        $this->createUser();
    }

    protected function tearDown(): void
    {
        try {
            $this->cleanupFixtures();
        } finally {
            parent::tearDown();
        }
    }

    public function testReversalPostsOppositeLinesAndPreservesOriginal(): void
    {
        $original = $this->createOriginalJournal('REVERSAL-TEST');

        $reversal = $this->journalService->reverse(
            (int) $original['id'],
            $this->date,
            $this->userId,
            'Integration test reversal'
        );

        $originalRow = $this->testDb->table('journal_entries')
            ->where('id', $original['id'])
            ->get()
            ->getRowArray();

        $reversalRow = $this->testDb->table('journal_entries')
            ->where('id', $reversal['id'])
            ->get()
            ->getRowArray();

        $this->assertIsArray($originalRow);
        $this->assertIsArray($reversalRow);
        $this->assertSame('posted', $originalRow['status']);
        $this->assertSame('posted', $reversalRow['status']);
        $this->assertSame(
            (string) $original['id'],
            (string) $reversalRow['reversal_of_id']
        );
        $this->assertSame('REVERSAL', $reversalRow['source_type']);
        $this->assertSame((string) $original['id'], (string) $reversalRow['source_id']);

        $originalLines = $this->testDb->table('journal_lines')
            ->where('journal_entry_id', $original['id'])
            ->orderBy('line_number', 'ASC')
            ->get()
            ->getResultArray();

        $reversalLines = $this->testDb->table('journal_lines')
            ->where('journal_entry_id', $reversal['id'])
            ->orderBy('line_number', 'ASC')
            ->get()
            ->getResultArray();

        $this->assertCount(2, $originalLines);
        $this->assertCount(2, $reversalLines);

        foreach ($originalLines as $index => $line) {
            $this->assertSame(
                (string) $line['account_id'],
                (string) $reversalLines[$index]['account_id']
            );
            $this->assertSame(
                $line['debit'],
                $reversalLines[$index]['credit']
            );
            $this->assertSame(
                $line['credit'],
                $reversalLines[$index]['debit']
            );
        }

        $this->assertJournalBalanced((int) $original['id'], '1000.00');
        $this->assertJournalBalanced((int) $reversal['id'], '1000.00');
    }

    public function testSecondReversalOfSameJournalIsRejected(): void
    {
        $original = $this->createOriginalJournal('REVERSAL-DUPLICATE');

        $firstReversal = $this->journalService->reverse(
            (int) $original['id'],
            $this->date,
            $this->userId,
            'First integration reversal'
        );

        $this->assertGreaterThan(0, (int) $firstReversal['id']);

        try {
            $this->journalService->reverse(
                (int) $original['id'],
                $this->date,
                $this->userId,
                'Second integration reversal'
            );

            $this->fail('Jurnal yang sudah dibalik tidak boleh dibalik ulang.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString(
                'sudah',
                strtolower($exception->getMessage())
            );
        }

        $reversalCount = $this->testDb->table('journal_entries')
            ->where('reversal_of_id', $original['id'])
            ->countAllResults();

        $this->assertSame(1, $reversalCount);
        $this->assertJournalBalanced((int) $original['id'], '1000.00');
        $this->assertJournalBalanced((int) $firstReversal['id'], '1000.00');
    }

    private function createOriginalJournal(string $sourceType): array
    {
        return $this->journalService->post([
            'entry_date' => $this->date,
            'source_type' => $sourceType,
            'source_id' => $this->memberId,
            'description' => 'Original journal for reversal integration test',
            'created_by' => $this->userId,
            'posted_by' => $this->userId,
            'lines' => [
                [
                    'account_id' => 2,
                    'description' => 'Bank debit test',
                    'debit' => '1000.00',
                    'credit' => '0.00',
                ],
                [
                    'account_id' => 12,
                    'description' => 'Equity credit test',
                    'debit' => '0.00',
                    'credit' => '1000.00',
                ],
            ],
        ]);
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
            'member_no' => 'REV-' . $this->suffix,
            'full_name' => 'Journal Reversal Test Member',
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
            'name' => 'Journal Reversal Test User',
            'email' => 'reversal-' . strtolower($this->suffix) . '@example.test',
            'username' => 'reversal-' . strtolower($this->suffix),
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
        if (!isset($this->testDb)) {
            return;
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
