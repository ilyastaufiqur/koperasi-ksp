<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\FineAssessmentService;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;
use Throwable;

final class LoanFineController extends BaseController
{
    public function index()
    {
        $db = Database::connect();

        $status = trim((string) $this->request->getGet('status'));
        $keyword = trim((string) $this->request->getGet('keyword'));

        $builder = $db->table('loan_fines f')
            ->select(
                'f.id,
                 f.assessment_date,
                 f.due_date,
                 f.overdue_days,
                 f.fine_base_amount,
                 f.assessed_amount,
                 f.paid_amount,
                 f.status,
                 li.installment_number,
                 l.loan_no,
                 m.member_no,
                 m.full_name'
            )
            ->join(
                'loan_installments li',
                'li.id = f.loan_installment_id'
            )
            ->join('loans l', 'l.id = f.loan_id')
            ->join('members m', 'm.id = l.member_id');

        if (in_array($status, ['unpaid', 'partial', 'paid'], true)) {
            $builder->where('f.status', $status);
        }

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('l.loan_no', $keyword)
                ->orLike('m.member_no', $keyword)
                ->orLike('m.full_name', $keyword)
                ->groupEnd();
        }

        $fines = $builder
            ->orderBy('f.assessment_date', 'DESC')
            ->orderBy('f.id', 'DESC')
            ->get()
            ->getResultArray();

        $summary = $db->query(
            "SELECT
                COALESCE(SUM(assessed_amount), 0) AS total_assessed,
                COALESCE(SUM(paid_amount), 0) AS total_paid,
                COALESCE(
                    SUM(assessed_amount - paid_amount),
                    0
                ) AS total_outstanding,
                COUNT(*) AS total_records
             FROM loan_fines"
        )->getRowArray();

        return view('loan_fines/index', [
            'title' => 'Manajemen Denda Pinjaman',
            'fines' => $fines,
            'summary' => $summary,
            'selectedStatus' => $status,
            'keyword' => $keyword,
        ]);
    }

    public function show(int $id)
    {
        $fine = Database::connect()
            ->table('loan_fines f')
            ->select(
                'f.*,
                 li.installment_number,
                 li.principal_amount,
                 li.interest_amount,
                 li.paid_principal,
                 li.paid_interest,
                 l.loan_no,
                 l.id AS loan_id,
                 m.member_no,
                 m.full_name'
            )
            ->join(
                'loan_installments li',
                'li.id = f.loan_installment_id'
            )
            ->join('loans l', 'l.id = f.loan_id')
            ->join('members m', 'm.id = l.member_id')
            ->where('f.id', $id)
            ->get()
            ->getRowArray();

        if ($fine === null) {
            return redirect()
                ->to(site_url('loan-fines'))
                ->with('error', 'Data denda tidak ditemukan.');
        }

        $allocations = Database::connect()
            ->table('loan_payment_allocations a')
            ->select(
                'a.amount,
                 a.created_at,
                 p.payment_no,
                 p.payment_date,
                 p.status AS payment_status'
            )
            ->join(
                'loan_payments p',
                'p.id = a.loan_payment_id'
            )
            ->where('a.loan_fine_id', $id)
            ->orderBy('a.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('loan_fines/show', [
            'title' => 'Detail Denda',
            'fine' => $fine,
            'allocations' => $allocations,
        ]);
    }

    public function assess(): RedirectResponse
    {
        if (!$this->request->is('post')) {
            return redirect()->to(site_url('loan-fines'));
        }

        $date = trim(
            (string) $this->request->getPost('assessment_date')
        );

        $actorId = (int) (session()->get('user_id')
            ?? session()->get('id')
            ?? 0
        );

        if ($actorId <= 0) {
            return redirect()
                ->to(site_url('loan-fines'))
                ->with('error', 'Sesi pengguna tidak valid.');
        }

        try {
            $result = (new FineAssessmentService())
                ->assessDueFines($date !== '' ? $date : null, $actorId);

            return redirect()
                ->to(site_url('loan-fines'))
                ->with(
                    'success',
                    sprintf(
                        'Penilaian selesai. %d denda dibuat dengan total Rp %s.',
                        $result['assessed_count'],
                        number_format(
                            (float) $result['assessed_total'],
                            2,
                            ',',
                            '.'
                        )
                    )
                );
        } catch (Throwable $exception) {
            log_message(
                'error',
                '[LoanFineController::assess] {message}',
                ['message' => $exception->getMessage()]
            );

            return redirect()
                ->to(site_url('loan-fines'))
                ->with(
                    'error',
                    'Penilaian denda gagal. Periksa log aplikasi.'
                );
        }
    }
}
