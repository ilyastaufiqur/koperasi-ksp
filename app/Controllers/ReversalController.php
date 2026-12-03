<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\ReversalService;
use CodeIgniter\HTTP\RedirectResponse;
use Throwable;

final class ReversalController extends BaseController
{
    private readonly ReversalService $reversalService;

    public function __construct()
    {
        $this->reversalService = new ReversalService();
    }

    public function index(): string
    {
        $journals = $this->reversalService->getReversibleJournals(100);

        return view('reversals/index', [
            'title' => 'Reversal & Koreksi Transaksi',
            'journals' => $journals,
        ]);
    }

    public function store(int $journalEntryId): RedirectResponse
    {
        $reason = trim((string) $this->request->getPost('reason'));
        $reversalDate = (string) ($this->request->getPost('reversal_date') ?: date('Y-m-d'));
        $actorId = (int) session()->get('user_id');

        if ($reason === '') {
            return redirect()->back()->with('error', 'Alasan pembatalan (reversal) wajib diisi.');
        }

        try {
            $result = $this->reversalService->executeReversal(
                $journalEntryId,
                $reversalDate,
                $actorId,
                $reason
            );

            return redirect()->to('/reversals')->with(
                'success',
                'Transaksi berhasil dibalik dengan nomor jurnal pembalik: ' . $result['entry_no']
            );
        } catch (Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
