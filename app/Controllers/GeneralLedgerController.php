<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AccountingService;
use App\Services\GeneralLedgerService;

final class GeneralLedgerController extends BaseController
{
    private readonly AccountingService $accountingService;
    private readonly GeneralLedgerService $ledgerService;

    public function __construct()
    {
        $this->accountingService = new AccountingService();
        $this->ledgerService = new GeneralLedgerService();
    }

    public function index(): string
    {
        $accounts = $this->accountingService->getAllAccounts();
        $selectedAccountId = (int) ($this->request->getGet('account_id') ?? ($accounts[0]['id'] ?? 0));
        $startDate = (string) ($this->request->getGet('start_date') ?? date('Y-m-01'));
        $endDate = (string) ($this->request->getGet('end_date') ?? date('Y-m-t'));

        $ledger = $selectedAccountId > 0
            ? $this->ledgerService->getLedger($selectedAccountId, $startDate, $endDate)
            : null;

        return view('accounting/ledger/index', [
            'title' => 'Buku Besar (General Ledger)',
            'accounts' => $accounts,
            'selectedAccountId' => $selectedAccountId,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'ledger' => $ledger,
        ]);
    }
}
