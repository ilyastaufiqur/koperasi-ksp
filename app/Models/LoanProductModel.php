<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

final class LoanProductModel extends Model
{
    protected $table = 'loan_products';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';

    protected $allowedFields = [
        'code',
        'name',
        'description',
        'min_amount',
        'max_amount',
        'interest_rate',
        'interest_method',
        'min_term_months',
        'max_term_months',
        'fine_rate_daily',
        'fine_grace_days',
        'fine_cap_percent',
        'admin_fee',
        'is_active',
    ];

    protected $validationRules = [
        'code' => 'required|max_length[30]',
        'name' => 'required|max_length[100]',
        'min_amount' => 'required|decimal',
        'max_amount' => 'required|decimal',
        'interest_rate' => 'required|decimal',
        'interest_method' => 'required|in_list[flat,effective]',
        'min_term_months' => 'required|integer|greater_than[0]',
        'max_term_months' => 'required|integer|greater_than[0]',
        'fine_rate_daily' => 'required|decimal',
        'fine_grace_days' => 'required|integer|greater_than_equal_to[0]',
        'fine_cap_percent' => 'required|decimal',
        'admin_fee' => 'required|decimal',
    ];
}
