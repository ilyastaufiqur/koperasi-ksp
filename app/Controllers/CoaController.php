<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AccountingService;
use CodeIgniter\HTTP\RedirectResponse;
use Throwable;

final class CoaController extends BaseController
{
    private readonly AccountingService $accountingService;

    public function __construct()
    {
        $this->accountingService = new AccountingService();
    }

    public function index(): string
    {
        return view('accounting/coa/index', [
            'title' => 'Bagan Akun (COA) & Pemetaan',
            'accounts' => $this->accountingService->getAllAccounts(),
            'categories' => $this->accountingService->getAccountCategories(),
            'mappings' => $this->accountingService->getAccountMappings(),
        ]);
    }

    public function store(): RedirectResponse
    {
        try {
            $this->accountingService->createAccount(
                $this->request->getPost(),
                (int) session()->get('user_id')
            );
            return redirect()->to('/accounting/coa')->with('success', 'Akun COA berhasil ditambahkan.');
        } catch (Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function update(int $id): RedirectResponse
    {
        try {
            $this->accountingService->updateAccount(
                $id,
                $this->request->getPost(),
                (int) session()->get('user_id')
            );
            return redirect()->to('/accounting/coa')->with('success', 'Akun COA berhasil diperbarui.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function updateMapping(int $mappingId): RedirectResponse
    {
        try {
            $accountId = (int) $this->request->getPost('account_id');
            $this->accountingService->updateAccountMapping(
                $mappingId,
                $accountId,
                (int) session()->get('user_id')
            );
            return redirect()->to('/accounting/coa')->with('success', 'Pemetaan akun otomatis berhasil diperbarui.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
