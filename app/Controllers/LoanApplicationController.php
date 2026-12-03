<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\LoanApplicationService;
use App\Services\LoanCalculatorService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Exceptions\PageNotFoundException;
use Throwable;

final class LoanApplicationController extends BaseController
{
    private LoanApplicationService $loanService;

    private BaseConnection $db;

    public function __construct()
    {
        $this->loanService = new LoanApplicationService(
            new LoanCalculatorService()
        );

        $this->db = db_connect();

        helper(['form', 'url']);
    }

    public function index()
    {
        $status = $this->request->getGet('status');

        return view('loans/index', [
            'loans' => $this->loanService->listing(
                is_string($status) ? $status : null
            ),
            'selectedStatus' => $status,
        ]);
    }

    public function create()
    {
        $members = model('MemberModel')
            ->where('status', 'active')
            ->orderBy('full_name', 'ASC')
            ->findAll();

        $products = $this->db
            ->table('loan_products')
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        return view('loans/form', [
            'members' => $members,
            'products' => $products,
        ]);
    }

    public function store()
    {
        $rules = [
            'member_id' => 'required|is_natural_no_zero',
            'loan_product_id' => 'required|is_natural_no_zero',
            'principal_amount' => [
                'rules' => 'required|regex_match[/^\d+(\.\d{1,2})?$/]',
                'errors' => [
                    'regex_match' => 'Nominal pinjaman tidak valid.',
                ],
            ],
            'term_months' => 'required|integer|greater_than[0]|less_than_equal_to[120]',
            'application_date' => 'required|valid_date[Y-m-d]',
            'purpose' => 'required|min_length[3]|max_length[500]',
        ];

        if (!$this->validate($rules)) {
            return redirect()
                ->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $data = $this->request->getPost();

        $data['applied_amount'] = $data['principal_amount'] ?? '';

        try {
            $loanId = $this->loanService->createDraft(
                $data,
                (int) session()->get('user_id')
            );

            return redirect()
                ->to(site_url('loans/' . $loanId))
                ->with('success', 'Draft pengajuan pinjaman berhasil dibuat.');
        } catch (Throwable $exception) {
            log_message('error', 'Loan draft error: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }
    }

    public function show(int $id)
    {
        $loan = $this->loanService->find($id);

        if ($loan === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $approval = $this->db
            ->table('loan_approvals la')
            ->select('la.*, u.username AS reviewer_username')
            ->join('users u', 'u.id = la.reviewed_by')
            ->where('la.loan_id', $id)
            ->orderBy('la.id', 'DESC')
            ->get()
            ->getRowArray();

        return view('loans/show', [
            'loan' => $loan,
            'approval' => $approval,
        ]);
    }

    public function simulate()
    {
        $rules = [
            'loan_product_id' => 'required|is_natural_no_zero',
            'principal_amount' => [
                'rules' => 'required|regex_match[/^\d+(\.\d{1,2})?$/]',
                'errors' => [
                    'regex_match' => 'Nominal pinjaman tidak valid.',
                ],
            ],
            'term_months' => 'required|integer|greater_than[0]|less_than_equal_to[120]',
            'application_date' => 'required|valid_date[Y-m-d]',
        ];

        if (!$this->validate($rules)) {
            return $this->response
                ->setStatusCode(422)
                ->setJSON([
                    'success' => false,
                    'errors' => $this->validator->getErrors(),
                    'csrf' => csrf_hash(),
                ]);
        }

        try {
            $result = $this->loanService->simulate(
                (int) $this->request->getPost('loan_product_id'),
                (string) $this->request->getPost('principal_amount'),
                (int) $this->request->getPost('term_months'),
                (string) $this->request->getPost('application_date')
            );

            return $this->response->setJSON([
                'success' => true,
                'data' => $result,
                'csrf' => csrf_hash(),
            ]);
        } catch (Throwable $exception) {
            log_message('error', 'Loan simulation error: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->response
                ->setStatusCode(422)
                ->setJSON([
                    'success' => false,
                    'message' => 'Simulasi pinjaman gagal diproses.',
                    'csrf' => csrf_hash(),
                ]);
        }
    }

    public function submit(int $id)
    {
        try {
            $this->loanService->submit(
                $id,
                (int) session()->get('user_id')
            );

            return redirect()
                ->back()
                ->with('success', 'Pengajuan berhasil dikirim untuk persetujuan.');
        } catch (Throwable $exception) {
            log_message('error', 'Loan submit error: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', $exception->getMessage());
        }
    }

    public function decide(int $id)
    {
        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return $this->response
                ->setStatusCode(405)
                ->setBody('Method Not Allowed');
        }

        if (!$this->canApproveLoans()) {
            return $this->response
                ->setStatusCode(403)
                ->setBody('403 Forbidden: Anda tidak berwenang menyetujui pinjaman.');
        }

        $decision = (string) $this->request->getPost('decision');
        $notes = trim((string) $this->request->getPost('notes'));

        if (!in_array($decision, ['approved', 'rejected'], true)) {
            return redirect()
                ->back()
                ->with('error', 'Keputusan tidak valid.');
        }

        if ($decision === 'rejected' && $notes === '') {
            return redirect()
                ->back()
                ->with('error', 'Alasan penolakan wajib diisi.');
        }

        try {
            $this->loanService->decide(
                $id,
                (int) session()->get('user_id'),
                $decision,
                $notes
            );

            return redirect()
                ->to(site_url('loans/' . $id))
                ->with('success', 'Keputusan pinjaman berhasil dicatat.');
        } catch (Throwable $exception) {
            log_message('error', 'Loan decision error: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', $exception->getMessage());
        }
    }

    private function canApproveLoans(): bool
    {
        $permissions = session()->get('permissions') ?? [];
        $roles = session()->get('roles') ?? [];

        if (!is_array($permissions)) {
            $permissions = [];
        }

        if (!is_array($roles)) {
            $roles = [$roles];
        }

        return in_array('manager', $roles, true)
            && in_array('loans.approve', $permissions, true);
    }
}
