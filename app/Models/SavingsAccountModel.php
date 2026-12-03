<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

final class SavingsAccountModel extends Model
{
    protected $table = 'savings_accounts';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';

    protected $allowedFields = [
        'account_no',
        'member_id',
        'savings_type_id',
        'balance',
        'opened_at',
        'closed_at',
        'status',
        'notes',
    ];

    public function getMemberAccounts(int $memberId): array
    {
        return $this->db->table('savings_accounts sa')
            ->select([
                'sa.id',
                'sa.account_no',
                'sa.balance',
                'sa.status',
                'sa.opened_at',
                'st.code AS savings_code',
                'st.name AS savings_name',
                'st.is_withdrawable',
                'm.member_no',
                'm.full_name',
            ])
            ->join('savings_types st', 'st.id = sa.savings_type_id')
            ->join('members m', 'm.id = sa.member_id')
            ->where('sa.member_id', $memberId)
            ->orderBy('st.sort_order', 'ASC')
            ->get()
            ->getResultArray();
    }
}
