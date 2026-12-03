<?php

declare(strict_types=1);

namespace App\Models;

use App\Entities\LoanFine;
use CodeIgniter\Model;

final class LoanFineModel extends Model
{
    protected $table = 'loan_fines';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = LoanFine::class;
    protected $protectFields = true;

    protected $allowedFields = [
        'loan_id',
        'loan_installment_id',
        'assessment_date',
        'due_date',
        'overdue_days',
        'fine_base_amount',
        'fine_rate_daily',
        'fine_method',
        'fine_rate_percent',
        'fixed_daily_amount',
        'daily_fine_amount',
        'assessed_amount',
        'paid_amount',
        'period_key',
        'status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'loan_id' => 'required|is_natural_no_zero',
        'loan_installment_id' => 'required|is_natural_no_zero',
        'assessment_date' => 'required|valid_date[Y-m-d]',
        'due_date' => 'required|valid_date[Y-m-d]',
        'overdue_days' => 'required|integer|greater_than[0]',
        'fine_base_amount' => 'required|decimal',
        'assessed_amount' => 'required|decimal',
        'paid_amount' => 'required|decimal',
        'status' => 'required|in_list[unpaid,partial,paid]',
    ];

    protected $validationMessages = [
        'loan_id' => [
            'required' => 'Pinjaman wajib dipilih.',
        ],
        'loan_installment_id' => [
            'required' => 'Angsuran wajib dipilih.',
        ],
        'assessment_date' => [
            'required' => 'Tanggal penilaian wajib diisi.',
        ],
        'assessed_amount' => [
            'decimal' => 'Nominal denda tidak valid.',
        ],
    ];
}
