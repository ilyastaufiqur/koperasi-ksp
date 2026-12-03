<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\LoanRepaymentService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;
use Throwable;

final class LoanRepaymentController extends BaseController
{
    private BaseConnection $db;
    private LoanRepaymentService $service;

    public function __construct()
    {
        $this->db = Database::connect();
        $this->service = new LoanRepaymentService($this->db);

        helper(['form', 'url']);
    }

    public function index(): string
    {
        $this->authorizeView();

        $loans = $this->db->table('loans l')
            ->select([
                'l.id',
                'l.loan_no',
                'l.approved_amount',
                'l.outstanding_principal',
                'l.first_due_date',
                'l.maturity_date',
                'l.status',
                'm.member_no',
                'm.full_name',
                'p.name AS product_name',
            ])
            ->join('members m', 'm.id = l.member_id')
            ->join('loan_products p', 'p.id = l.loan_product_id')
            ->where('l.status', 'disbursed')
            ->where('l.disbursed_at IS NOT NULL', null, false)
            ->where('l.outstanding_principal >', '0.00')
            ->orderBy('l.id', 'DESC')
            ->get()
            ->getResultArray();

        $history = $this->db->table('loan_payments p')
            ->select([
                'p.id',
                'p.payment_no',
                'p.payment_date',
                'p.total_amount',
                'p.payment_method',
                'p.status',
                'l.loan_no',
                'm.full_name',
            ])
            ->join('loans l', 'l.id = p.loan_id')
            ->join('members m', 'm.id = p.member_id')
            ->where('p.status', 'posted')
            ->orderBy('p.id', 'DESC')
            ->limit(30)
            ->get()
            ->getResultArray();

        return view('loan_repayments/index', [
            'loans' => $loans,
            'history' => $history,
        ]);
    }

    public function create(int $loanId): string
    {
        $this->authorizeCreate();

        $loan = $this->findPayableLoan($loanId);

        if ($loan === null) {
            throw PageNotFoundException::forPageNotFound(
                'Pinjaman tidak ditemukan atau tidak dapat menerima pembayaran.'
            );
        }

        $paymentDate = date('Y-m-d');

        $installments = $this->db->table('loan_installments')
            ->where('loan_id', $loanId)
            ->whereIn('status', ['unpaid', 'partial'])
            ->where('due_date <=', $paymentDate)
            ->orderBy('due_date', 'ASC')
            ->orderBy('installment_number', 'ASC')
            ->get()
            ->getResultArray();

        $fines = $this->db->table('loan_fines')
            ->where('loan_id', $loanId)
            ->whereIn('status', ['unpaid', 'partial'])
            ->where('assessment_date <=', $paymentDate)
            ->where('due_date <=', $paymentDate)
            ->orderBy('due_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return view('loan_repayments/form', [
            'loan' => $loan,
            'installments' => $installments,
            'fines' => $fines,
            'paymentDate' => $paymentDate,
            'idempotencyKey' => bin2hex(random_bytes(32)),
        ]);
    }

    public function store()
    {
        $this->authorizeCreate();

        $rules = [
            'loan_id' => 'required|is_natural_no_zero',
            'amount' => [
                'label' => 'Nominal pembayaran',
                'rules' => 'required|regex_match[/^\d{1,17}(\.\d{1,2})?$/]',
            ],
            'payment_date' => [
                'label' => 'Tanggal pembayaran',
                'rules' => 'required|regex_match[/^\d{4}-\d{2}-\d{2}$/]',
            ],
            'payment_method' => 'required|in_list[cash,bank]',
            'idempotency_key' => 'required|min_length[32]|max_length[100]',
            'reference_no' => 'permit_empty|max_length[100]',
            'description' => 'permit_empty|max_length[1000]',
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

        $loanId = (int) $this->request->getPost('loan_id');
        $paymentDate = trim((string) $this->request->getPost('payment_date'));

        [$year, $month, $day] = array_map(
            'intval',
            explode('-', $paymentDate)
        );

        if (!checkdate($month, $day, $year)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Tanggal pembayaran tidak valid.');
        }

        try {
            $result = $this->service->pay([
                'loan_id' => $loanId,
                'actor_id' => $actorId,
                'amount' => trim((string) $this->request->getPost('amount')),
                'payment_method' => (string) $this->request->getPost('payment_method'),
                'payment_date' => $paymentDate,
                'idempotency_key' => (string) $this->request->getPost('idempotency_key'),
                'reference_no' => (string) $this->request->getPost('reference_no'),
                'description' => (string) $this->request->getPost('description'),
            ]);

            return redirect()
                ->to(site_url('loan-repayments/' . $result['payment_id']))
                ->with('success', 'Pembayaran berhasil diposting dan jurnal otomatis telah dibuat.');
        } catch (Throwable $exception) {
            log_message(
                'error',
                '[LoanRepaymentController::store] Loan {loanId}: {message}',
                [
                    'loanId' => $loanId,
                    'message' => $exception->getMessage(),
                ]
            );

            return redirect()->back()
                ->withInput()
                ->with(
                    'error',
                    'Pembayaran gagal diproses. Silakan periksa data atau hubungi administrator.'
                );
        }
    }

    public function show(int $id): string
    {
        $this->authorizeView();

        $payment = $this->db->table('loan_payments p')
            ->select([
                'p.*',
                'l.loan_no',
                'm.member_no',
                'm.full_name',
                'j.entry_no',
                'j.entry_date',
                'j.status AS journal_status',
            ])
            ->join('loans l', 'l.id = p.loan_id')
            ->join('members m', 'm.id = p.member_id')
            ->join('journal_entries j', 'j.id = p.journal_entry_id', 'left')
            ->where('p.id', $id)
            ->get()
            ->getRowArray();

        if ($payment === null) {
            throw PageNotFoundException::forPageNotFound(
                'Pembayaran tidak ditemukan.'
            );
        }

        $allocations = $this->db->table('loan_payment_allocations a')
            ->select([
                'a.id',
                'a.allocation_type',
                'a.amount',
                'i.installment_number',
                'i.due_date AS installment_due_date',
                'f.due_date AS fine_due_date',
                'f.assessment_date',
            ])
            ->join(
                'loan_installments i',
                'i.id = a.loan_installment_id',
                'left'
            )
            ->join(
                'loan_fines f',
                'f.id = a.loan_fine_id',
                'left'
            )
            ->where('a.loan_payment_id', $id)
            ->orderBy('a.id', 'ASC')
            ->get()
            ->getResultArray();

        $journalLines = [];

        if (!empty($payment['journal_entry_id'])) {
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
                    (int) $payment['journal_entry_id']
                )
                ->orderBy('jl.line_number', 'ASC')
                ->get()
                ->getResultArray();
        }

        $totalDebit = '0.00';
        $totalCredit = '0.00';

        foreach ($journalLines as $line) {
            $totalDebit = bcadd(
                $totalDebit,
                (string) $line['debit'],
                2
            );

            $totalCredit = bcadd(
                $totalCredit,
                (string) $line['credit'],
                2
            );
        }

        $journalBalanced = $journalLines !== []
            && ($payment['journal_status'] ?? null) === 'posted'
            && bccomp($totalDebit, $totalCredit, 2) === 0;

        return view('loan_repayments/show', [
            'payment' => $payment,
            'allocations' => $allocations,
            'journalLines' => $journalLines,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
            'journalBalanced' => $journalBalanced,
        ]);
    }

    private function findPayableLoan(int $loanId): ?array
    {
        $loan = $this->db->table('loans l')
            ->select([
                'l.id',
                'l.loan_no',
                'l.member_id',
                'l.loan_product_id',
                'l.approved_amount',
                'l.outstanding_principal',
                'l.status',
                'l.disbursed_at',
                'm.member_no',
                'm.full_name',
                'p.name AS product_name',
            ])
            ->join('members m', 'm.id = l.member_id')
            ->join('loan_products p', 'p.id = l.loan_product_id')
            ->where('l.id', $loanId)
            ->where('l.status', 'disbursed')
            ->where('l.disbursed_at IS NOT NULL', null, false)
            ->where('l.outstanding_principal >', '0.00')
            ->get()
            ->getRowArray();

        return $loan === null ? null : $loan;
    }

    private function authorizeView(): void
    {
        $roles = session()->get('roles') ?? [];
        $permissions = session()->get('permissions') ?? [];

        if (!is_array($roles) || !is_array($permissions)) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (
            !in_array('admin', $roles, true)
            && !in_array('payments.view', $permissions, true)
        ) {
            throw PageNotFoundException::forPageNotFound(
                'Anda tidak memiliki akses melihat pembayaran.'
            );
        }
    }

    private function authorizeCreate(): void
    {
        $roles = session()->get('roles') ?? [];
        $permissions = session()->get('permissions') ?? [];

        if (!is_array($roles) || !is_array($permissions)) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (
            in_array('member', $roles, true)
            || (!in_array('admin', $roles, true)
                && (!in_array('teller', $roles, true)
                    || !in_array('payments.create', $permissions, true)
                )
            )
        ) {
            throw PageNotFoundException::forPageNotFound(
                'Anda tidak memiliki akses mencatat pembayaran.'
            );
        }
    }
}
