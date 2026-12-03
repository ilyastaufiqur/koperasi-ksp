<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AccountingService;
use CodeIgniter\Exceptions\PageNotFoundException;

final class JournalController extends BaseController
{
    private readonly AccountingService $accountingService;

    public function __construct()
    {
        $this->accountingService = new AccountingService();
    }

    public function index(): string
    {
        $startDate = (string) ($this->request->getGet('start_date') ?? date('Y-m-01'));
        $endDate = (string) ($this->request->getGet('end_date') ?? date('Y-m-t'));
        $status = (string) ($this->request->getGet('status') ?? '');

        return view('accounting/journals/index', [
            'title' => 'Jurnal Umum',
            'journals' => $this->accountingService->getJournals($startDate, $endDate, $status),
            'startDate' => $startDate,
            'endDate' => $endDate,
            'status' => $status,
        ]);
    }

    public function show(int $id): string
    {
        $journal = $this->accountingService->getJournalDetail($id);
        if ($journal === null) {
            throw PageNotFoundException::forPageNotFound('Jurnal tidak ditemukan.');
        }

        return view('accounting/journals/show', [
            'title' => 'Detail Jurnal ' . $journal['entry_no'],
            'journal' => $journal,
        ]);
    }
}
