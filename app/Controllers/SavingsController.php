<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\SavingsService;
use CodeIgniter\Exceptions\PageNotFoundException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class SavingsController extends BaseController
{
    private SavingsService $service;

    public function __construct()
    {
        $this->service = new SavingsService();
    }

    public function index()
    {
        $roles = session()->get('roles') ?? [];
        $isMember = in_array('member', $roles, true);

        $memberId = $isMember
            ? (int) (session()->get('member_id') ?? 0)
            : null;

        if ($isMember && $memberId <= 0) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('savings/index', [
            'title' => 'Transaksi Simpanan',
            'accounts' => $memberId !== null
                ? $this->service->getAccounts($memberId)
                : [],
            'transactions' => $this->service->getTransactions([
                'member_id' => $memberId,
                'keyword' => $this->request->getGet('keyword'),
                'transaction_type' => $this->request->getGet('transaction_type'),
                'status' => $this->request->getGet('status'),
            ]),
            'isMember' => $isMember,
        ]);
    }

    public function createDeposit()
    {
        return $this->transactionForm('deposit');
    }

    public function createWithdrawal()
    {
        return $this->transactionForm('withdrawal');
    }

    public function storeDeposit()
    {
        return $this->saveTransaction('deposit');
    }

    public function storeWithdrawal()
    {
        return $this->saveTransaction('withdrawal');
    }

    public function show(int $id)
    {
        $roles = session()->get('roles') ?? [];

        $memberId = in_array('member', $roles, true)
            ? (int) (session()->get('member_id') ?? 0)
            : null;

        $transaction = $this->service->getTransaction($id, $memberId);

        if ($transaction === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('savings/show', [
            'title' => 'Detail Transaksi Simpanan',
            'transaction' => $transaction,
        ]);
    }

    private function transactionForm(string $type)
    {
        if (in_array('member', session()->get('roles') ?? [], true)) {
            return redirect()->to(site_url('savings'))
                ->with(
                    'error',
                    'Anggota tidak memiliki akses membuat transaksi.'
                );
        }

        try {
            $this->service->ensureAccountsForActiveMembers();

            return view('savings/form', [
                'title' => $type === 'deposit'
                    ? 'Setoran Simpanan'
                    : 'Penarikan Simpanan',
                'type' => $type,
                'accounts' => $this->service->getTransactionAccounts($type),
            ]);
        } catch (Throwable $exception) {
            log_message(
                'error',
                '[SavingsController::transactionForm] {message}',
                ['message' => $exception->getMessage()]
            );

            return redirect()->to(site_url('savings'))
                ->with('error', 'Gagal memuat rekening simpanan.');
        }
    }

    private function saveTransaction(string $type)
    {
        $rules = [
            'savings_account_id' => 'required|is_natural_no_zero',
            'amount' => [
                'label' => 'Nominal',
                'rules' => 'required|regex_match[/^\d{1,15}(\.\d{1,2})?$/]',
            ],
            'transaction_date' => [
                'label' => 'Tanggal transaksi',
                'rules' => 'required|regex_match[/^\d{4}-\d{2}-\d{2}$/]',
            ],
            'payment_method' => 'required|in_list[cash,bank]',
            'idempotency_key' => 'required|max_length[100]',
            'description' => 'permit_empty|max_length[1000]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        try {
            $userId = (int) session()->get('user_id');

            if ($userId <= 0) {
                throw new RuntimeException(
                    'Sesi pengguna tidak valid. Silakan login kembali.'
                );
            }

            $transactionId = $type === 'deposit'
                ? $this->service->deposit($this->request->getPost(), $userId)
                : $this->service->withdraw($this->request->getPost(), $userId);

            return redirect()->to(
                site_url('savings/detail/' . $transactionId)
            )->with(
                'success',
                'Transaksi berhasil diposting dan jurnal otomatis telah dibuat.'
            );
        } catch (Throwable $exception) {
            log_message(
                'error',
                '[SavingsController::saveTransaction] {message}',
                ['message' => $exception->getMessage()]
            );

            $message = $exception instanceof InvalidArgumentException
                || $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Terjadi kesalahan saat memproses transaksi.';

            return redirect()->back()
                ->withInput()
                ->with('error', $message);
        }
    }
}
