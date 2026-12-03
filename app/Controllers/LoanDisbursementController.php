<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\LoanDisbursementService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;
use Throwable;

final class LoanDisbursementController extends BaseController
{
    private BaseConnection $db;
    private LoanDisbursementService $disbursementService;

    public function __construct()
    {
        $this->db = Database::connect();

        $this->disbursementService = new LoanDisbursementService(
            $this->db
        );

        helper(['form', 'url']);
    }

    public function index(): string
    {
        $this->authorizeView();

        $loans = $this->db->table('loans l')
            ->select([
                'l.id',
                'l.loan_no',
                'l.applied_amount',
                'l.approved_amount',
                'l.interest_rate',
                'l.interest_method',
                'l.term_months',
                'l.approved_at',
                'l.status',
                'm.full_name',
                'p.name AS product_name',
                'p.admin_fee',
            ])
            ->join('members m', 'm.id = l.member_id')
            ->join('loan_products p', 'p.id = l.loan_product_id')
            ->where('l.status', 'approved')
            ->where('l.disbursed_at', null)
            ->orderBy('l.approved_at', 'ASC')
            ->get()
            ->getResultArray();

        $history = $this->db->table('loan_disbursements d')
            ->select([
                'd.id',
                'd.disbursement_no',
                'd.amount',
                'd.admin_fee',
                'd.net_amount',
                'd.disbursed_at',
                'd.status',
                'l.loan_no',
                'm.full_name',
            ])
            ->join('loans l', 'l.id = d.loan_id')
            ->join('members m', 'm.id = l.member_id')
            ->orderBy('d.id', 'DESC')
            ->limit(20)
            ->get()
            ->getResultArray();

        return view('loans/disbursements/index', [
            'loans' => $loans,
            'history' => $history,
            'canDisburse' => $this->canDisburse(),
        ]);
    }

    public function store(int $loanId)
    {
        $this->authorizeDisbursement();

        if ($this->request->getMethod() !== 'POST') {
            return redirect()->to(site_url('loan-disbursements'));
        }

        $rules = [
            'funding_account' => [
                'label' => 'Sumber dana',
                'rules' => 'required|in_list[CASH_DEFAULT,BANK_DEFAULT]',
            ],
            'disbursed_at' => [
                'label' => 'Tanggal pencairan',
                'rules' => 'permit_empty|valid_date[Y-m-d\TH:i]',
            ],
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $actorId = (int) session()->get('user_id');

        if ($actorId <= 0) {
            return redirect()->to(site_url('login'));
        }

        $fundingAccount = (string) $this->request->getPost(
            'funding_account'
        );

        $dateTime = trim(
            (string) $this->request->getPost('disbursed_at')
        );

        try {
            $result = $this->disbursementService->disburse(
                $loanId,
                $fundingAccount,
                $actorId,
                $dateTime !== ''
                    ? str_replace('T', ' ', $dateTime) . ':00'
                    : null
            );

            return redirect()
                ->to(site_url(
                    'loan-disbursements/' . $result['disbursement_id']
                ))
                ->with('success', 'Pencairan pinjaman berhasil diproses.');
        } catch (Throwable $e) {
            log_message(
                'error',
                '[LoanDisbursementController] Gagal mencairkan pinjaman '
                    . $loanId . ': ' . $e->getMessage()
            );

            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function show(int $id): string
    {
        $this->authorizeView();

        $disbursement = $this->disbursementService->find($id);

        if ($disbursement === null) {
            throw PageNotFoundException::forPageNotFound(
                'Data pencairan tidak ditemukan.'
            );
        }

        $installments = $this->db->table('loan_installments')
            ->where('loan_id', (int) $disbursement['loan_id'])
            ->orderBy('installment_number', 'ASC')
            ->get()
            ->getResultArray();

        $journalLines = [];

        if (!empty($disbursement['journal_entry_id'])) {
            $journalLines = $this->db->table('journal_lines jl')
                ->select([
                    'jl.line_number',
                    'jl.description',
                    'jl.debit',
                    'jl.credit',
                    'a.code AS account_code',
                    'a.name AS account_name',
                ])
                ->join('accounts a', 'a.id = jl.account_id')
                ->where(
                    'jl.journal_entry_id',
                    (int) $disbursement['journal_entry_id']
                )
                ->orderBy('jl.line_number', 'ASC')
                ->get()
                ->getResultArray();
        }

        return view('loans/disbursements/show', [
            'disbursement' => $disbursement,
            'installments' => $installments,
            'journalLines' => $journalLines,
            'canDisburse' => $this->canDisburse(),
        ]);
    }

    private function authorizeView(): void
    {
        $roles = session()->get('roles') ?? [];
        $permissions = session()->get('permissions') ?? [];

        if (!is_array($roles) || !is_array($permissions)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $isAdmin = in_array('admin', $roles, true);
        $hasViewPermission = in_array(
            'loans.view',
            $permissions,
            true
        );

        if (!$isAdmin && !$hasViewPermission) {
            throw PageNotFoundException::forPageNotFound(
                'Anda tidak memiliki akses melihat pencairan pinjaman.'
            );
        }
    }

    private function authorizeDisbursement(): void
    {
        $roles = session()->get('roles') ?? [];
        $permissions = session()->get('permissions') ?? [];

        if (
            !is_array($roles)
            || !in_array('teller', $roles, true)
            || !is_array($permissions)
            || !in_array('loans.disburse', $permissions, true)
        ) {
            throw PageNotFoundException::forPageNotFound(
                'Akses pencairan hanya tersedia untuk Teller.'
            );
        }
    }

    private function canDisburse(): bool
    {
        $roles = session()->get('roles') ?? [];
        $permissions = session()->get('permissions') ?? [];

        return is_array($roles)
            && in_array('teller', $roles, true)
            && is_array($permissions)
            && in_array('loans.disburse', $permissions, true);
    }
}
