<?php

declare(strict_types=1);

namespace App\Entities;

use CodeIgniter\Entity\Entity;

final class LoanFine extends Entity
{
    protected $casts = [
        'id' => 'integer',
        'loan_id' => 'integer',
        'loan_installment_id' => 'integer',
        'overdue_days' => 'integer',
        'fine_base_amount' => 'float',
        'fine_rate_daily' => 'float',
        'fine_rate_percent' => 'float',
        'fixed_daily_amount' => 'float',
        'daily_fine_amount' => 'float',
        'assessed_amount' => 'float',
        'paid_amount' => 'float',
    ];
}
