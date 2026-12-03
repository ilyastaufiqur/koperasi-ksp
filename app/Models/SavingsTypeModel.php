<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

final class SavingsTypeModel extends Model
{
    protected $table            = 'savings_types';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = true;
    protected $dateFormat       = 'datetime';

    protected $allowedFields = [
        'code',
        'name',
        'description',
        'is_withdrawable',
        'is_mandatory',
        'is_active',
        'sort_order',
    ];

    protected $validationRules = [
        'code' => 'required|max_length[30]|alpha_numeric_punct',
        'name' => 'required|max_length[100]',
        'description' => 'permit_empty',
        'is_withdrawable' => 'required|in_list[0,1]',
        'is_mandatory' => 'required|in_list[0,1]',
        'is_active' => 'required|in_list[0,1]',
        'sort_order' => 'permit_empty|is_natural',
    ];

    protected $validationMessages = [
        'code' => [
            'required' => 'Kode jenis simpanan wajib diisi.',
            'is_unique' => 'Kode jenis simpanan sudah digunakan.',
        ],
        'name' => [
            'required' => 'Nama jenis simpanan wajib diisi.',
        ],
    ];

    public function getActiveTypes(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    public function getTypesWithFilters(array $filters = []): array
    {
        $builder = $this->builder();

        if (isset($filters['keyword']) && $filters['keyword'] !== '') {
            $keyword = trim((string) $filters['keyword']);

            $builder->groupStart()
                ->like('code', $keyword)
                ->orLike('name', $keyword)
                ->orLike('description', $keyword)
                ->groupEnd();
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $builder->where('is_active', (int) $filters['status']);
        }

        return $builder
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function isCodeUsed(string $code, ?int $exceptId = null): bool
    {
        $builder = $this->builder()
            ->where('code', strtoupper(trim($code)));

        if ($exceptId !== null) {
            $builder->where('id !=', $exceptId);
        }

        return $builder->countAllResults() > 0;
    }
}
