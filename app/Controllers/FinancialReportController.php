<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\FinancialReportService;
use CodeIgniter\HTTP\RedirectResponse;
use Throwable;

final class FinancialReportController extends BaseController
{
    private readonly FinancialReportService $reportService;

    public function __construct()
    {
        $this->reportService = new FinancialReportService();
    }

    public function trialBalance(): string
    {
        $startDate = (string) ($this->request->getGet('start_date') ?? date('Y-m-01'));
        $endDate = (string) ($this->request->getGet('end_date') ?? date('Y-m-t'));

        return view('reports/trial_balance', [
            'title' => 'Neraca Saldo (Trial Balance)',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'report' => $this->reportService->getTrialBalance($startDate, $endDate),
        ]);
    }

    public function incomeStatement(): string
    {
        $startDate = (string) ($this->request->getGet('start_date') ?? date('Y-m-01'));
        $endDate = (string) ($this->request->getGet('end_date') ?? date('Y-m-t'));

        return view('reports/shu', [
            'title' => 'Laporan Laba Rugi / Sisa Hasil Usaha (SHU)',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'report' => $this->reportService->getIncomeStatement($startDate, $endDate),
        ]);
    }

    public function periods(): string
    {
        return view('accounting/periods/index', [
            'title' => 'Periode Akuntansi (Tutup Buku)',
            'periods' => $this->reportService->getAccountingPeriods(),
        ]);
    }

    public function closePeriod(int $id): RedirectResponse
    {
        try {
            $this->reportService->closePeriod($id, (int) session()->get('user_id'));
            return redirect()->to('/accounting/periods')->with('success', 'Periode akuntansi berhasil ditutup.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function reopenPeriod(int $id): RedirectResponse
    {
        try {
            $reason = (string) $this->request->getPost('reason');
            $this->reportService->reopenPeriod($id, (int) session()->get('user_id'), $reason);
            return redirect()->to('/accounting/periods')->with('success', 'Periode akuntansi berhasil dibuka kembali.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
