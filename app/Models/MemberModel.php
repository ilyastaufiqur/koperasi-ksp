<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

final class MemberModel extends Model
{
    protected $table = 'members';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;
    protected $protectFields = true;

    protected $allowedFields = [
        'member_no',
        'nik',
        'full_name',
        'gender',
        'birth_place',
        'birth_date',
        'phone',
        'email',
        'address',
        'occupation',
        'joined_at',
        'status',
        'notes',
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'member_no' => 'required|max_length[30]',
        'nik' => 'permit_empty|max_length[30]',
        'full_name' => 'required|min_length[3]|max_length[150]',
        'gender' => 'required|in_list[L,P]',
        'phone' => 'permit_empty|max_length[30]',
        'email' => 'permit_empty|valid_email|max_length[150]',
        'address' => 'permit_empty',
        'occupation' => 'permit_empty|max_length[100]',
        'joined_at' => 'required|valid_date[Y-m-d]',
        'status' => 'required|in_list[active,inactive,suspended]',
        'notes' => 'permit_empty',
    ];

    protected $validationMessages = [
        'full_name' => [
            'required' => 'Nama lengkap wajib diisi.',
            'min_length' => 'Nama lengkap minimal 3 karakter.',
        ],
        'gender' => [
            'required' => 'Jenis kelamin wajib dipilih.',
            'in_list' => 'Jenis kelamin tidak valid.',
        ],
        'joined_at' => [
            'required' => 'Tanggal bergabung wajib diisi.',
            'valid_date' => 'Tanggal bergabung tidak valid.',
        ],
        'status' => [
            'required' => 'Status anggota wajib dipilih.',
            'in_list' => 'Status anggota tidak valid.',
        ],
    ];

    protected $skipValidation = false;
    protected $cleanValidationRules = true;
}
