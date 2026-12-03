<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

final class SavingsTransactionModel extends Model
{
    protected $table = 'savings_transactions';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';

    protected $allowedFields = [
        'transaction_no',
        'savings_account_id',
        'transaction_type',
        'amount',
        'balance_before',
        'balance_after',
        'transaction_date',
        'status',
        'idempotency_key',
        'reversal_of_id',
        'journal_entry_id',
        'description',
        'created_by',
        'posted_by',
        'posted_at',
        'voided_by',
        'voided_at',
    ];
}
