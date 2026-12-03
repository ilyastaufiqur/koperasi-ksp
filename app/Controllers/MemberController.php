<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\MemberModel;
use App\Services\MemberService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use RuntimeException;
use Throwable;

final class MemberController extends BaseController
{
    private MemberModel $members;
    private MemberService $memberService;

    public function __construct()
    {
        $this->members = new MemberModel();
        $this->memberService = new MemberService();
    }

    // public function index(): ResponseInterface|string
    // {
    //     $keyword = trim((string) $this->request->getGet('q'));

    //     if ($keyword !== '') {
    //         $this->members
    //             ->groupStart()
    //             ->like('member_no', $keyword)
    //             ->orLike('full_name', $keyword)
    //             ->orLike('nik', $keyword)
    //             ->orLike('phone', $keyword)
    //             ->groupEnd();
    //     }

    //     return view('members/index', [
    //         'title' => 'Data Anggota',
    //         'members' => $this->members
    //             ->orderBy('id', 'DESC')
    //             ->paginate(10),
    //         'pager' => $this->members->pager,
    //         'keyword' => $keyword,
    //     ]);
    // }


    public function index(): string
    {
        $keyword = trim((string) $this->request->getGet('q'));
        $status = trim((string) $this->request->getGet('status'));

        $model = new \App\Models\MemberModel();

        if ($keyword !== '') {
            $model->groupStart()
                ->like('member_no', $keyword)
                ->orLike('full_name', $keyword)
                ->orLike('nik', $keyword)
                ->orLike('phone', $keyword)
                ->groupEnd();
        }

        if (in_array($status, ['active', 'inactive', 'suspended'], true)) {
            $model->where('status', $status);
        }

        $members = $model
            ->orderBy('created_at', 'DESC')
            ->paginate(10, 'members');

        return view('members/index', [
            'members' => $members,
            'pager' => $model->pager,
            'keyword' => $keyword,
            'statusFilter' => $status,
        ]);
    }


    public function create(): ResponseInterface|string
    {
        return view('members/form', [
            'title' => 'Tambah Anggota',
            'member' => [
                'member_no' => $this->memberService->generateMemberNumber(),
                'joined_at' => date('Y-m-d'),
                'status' => 'active',
            ],
            'validation' => null,
            'action' => site_url('members'),
            'method' => 'post',
        ]);
    }

    public function store(): ResponseInterface|string
    {
        $data = $this->memberData();
        $data['member_no'] = $this->memberService->generateMemberNumber();

        $db = Database::connect();
        $db->transBegin();

        try {
            if (!$this->members->insert($data)) {
                $errors = $this->members->errors();
                $db->transRollback();

                return view('members/form', [
                    'title' => 'Tambah Anggota',
                    'member' => $data,
                    'validation' => $errors,
                    'action' => site_url('members'),
                    'method' => 'post',
                ]);
            }

            $memberId = (int) $this->members->getInsertID();

            $this->memberService->recordStatusHistory(
                $memberId,
                null,
                (string) $data['status'],
                (int) session()->get('user_id')
            );

            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi database gagal.');
            }

            $db->transCommit();

            return redirect()->to(site_url('members'))
                ->with('success', 'Anggota berhasil ditambahkan.');
        } catch (Throwable $exception) {
            $db->transRollback();

            log_message('error', 'Member store: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with(
                    'error',
                    'Gagal menyimpan data anggota. Silakan periksa kembali data.'
                );
        }
    }

    public function show(int $id): ResponseInterface|string
    {
        $member = $this->members->find($id);

        if ($member === null) {
            return redirect()->to(site_url('members'))
                ->with('error', 'Data anggota tidak ditemukan.');
        }

        $db = Database::connect();
        $history = [];

        if ($db->tableExists('member_status_histories')) {
            $history = $db->table('member_status_histories')
                ->where('member_id', $id)
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray();
        }

        return view('members/show', [
            'title' => 'Detail Anggota',
            'member' => $member,
            'history' => $history,
            'statusHistories' => $this->statusHistory($id),
        ]);
    }

    public function edit(int $id): ResponseInterface|string
    {
        $member = $this->members->find($id);

        if ($member === null) {
            return redirect()->to(site_url('members'))
                ->with('error', 'Data anggota tidak ditemukan.');
        }

        return view('members/form', [
            'title' => 'Edit Anggota',
            'member' => $member,
            'validation' => null,
            'action' => site_url('members/' . $id),
            'method' => 'put',
        ]);
    }

    public function update(int $id): ResponseInterface|string
    {
        $oldMember = $this->members->find($id);

        if ($oldMember === null) {
            return redirect()->to(site_url('members'))
                ->with('error', 'Data anggota tidak ditemukan.');
        }

        $data = $this->memberData();
        $data['member_no'] = $oldMember['member_no'];

        $db = Database::connect();
        $db->transBegin();

        try {
            if (!$this->members->update($id, $data)) {
                $errors = $this->members->errors();
                $db->transRollback();

                return view('members/form', [
                    'title' => 'Edit Anggota',
                    'member' => array_merge($oldMember, $data),
                    'validation' => $errors,
                    'action' => site_url('members/' . $id),
                    'method' => 'put',
                ]);
            }

            if ($oldMember['status'] !== $data['status']) {
                $this->memberService->recordStatusHistory(
                    $id,
                    (string) $oldMember['status'],
                    (string) $data['status'],
                    (int) session()->get('user_id')
                );
            }

            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi database gagal.');
            }

            $db->transCommit();

            return redirect()->to(site_url('members/' . $id))
                ->with('success', 'Data anggota berhasil diperbarui.');
        } catch (Throwable $exception) {
            $db->transRollback();

            log_message('error', 'Member update: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui data anggota.');
        }
    }

    private function memberData(): array
    {
        return [
            'nik' => trim((string) $this->request->getPost('nik')),
            'full_name' => trim((string) $this->request->getPost('full_name')),
            'gender' => (string) $this->request->getPost('gender'),
            'birth_place' => trim((string) $this->request->getPost('birth_place')),
            'birth_date' => $this->request->getPost('birth_date') ?: null,
            'phone' => trim((string) $this->request->getPost('phone')),
            'email' => trim((string) $this->request->getPost('email')),
            'address' => trim((string) $this->request->getPost('address')),
            'occupation' => trim((string) $this->request->getPost('occupation')),
            'joined_at' => (string) $this->request->getPost('joined_at'),
            'status' => (string) $this->request->getPost('status'),
            'notes' => trim((string) $this->request->getPost('notes')),
        ];
    }

    // public function statusHistory(int $memberId): array
    // {
    //     $db = \Config\Database::connect();

    //     if (!$db->tableExists('member_status_histories')) {
    //         return [];
    //     }

    //     $fields = $db->getFieldNames('member_status_histories');

    //     $oldField = $this->firstExistingField(
    //         $fields,
    //         ['old_status', 'previous_status', 'from_status']
    //     );

    //     $newField = $this->firstExistingField(
    //         $fields,
    //         ['new_status', 'current_status', 'to_status', 'status']
    //     );

    //     $dateField = $this->firstExistingField(
    //         $fields,
    //         ['changed_at', 'created_at', 'recorded_at']
    //     );

    //     $userField = $this->firstExistingField(
    //         $fields,
    //         ['changed_by', 'user_id', 'created_by']
    //     );

    //     $builder = $db->table('member_status_histories')
    //         ->where('member_id', $memberId);

    //     if ($dateField !== null) {
    //         $builder->orderBy($dateField, 'DESC');
    //     } else {
    //         $builder->orderBy('id', 'DESC');
    //     }

    //     $rows = $builder->get()->getResultArray();

    //     return array_map(static function (array $row) use (
    //         $oldField,
    //         $newField,
    //         $dateField,
    //         $userField
    //     ): array {
    //         return [
    //             'old_status' => $oldField !== null ? ($row[$oldField] ?? '-') : '-',
    //             'new_status' => $newField !== null ? ($row[$newField] ?? '-') : '-',
    //             'changed_at' => $dateField !== null ? ($row[$dateField] ?? null) : null,
    //             'changed_by' => $userField !== null ? ($row[$userField] ?? null) : null,
    //         ];
    //     }, $rows);
    // }

    private function statusHistory(int $memberId): array
    {
        $db = \Config\Database::connect();

        if (!$db->tableExists('member_status_histories')) {
            return [];
        }

        $historyFields = $db->getFieldNames('member_status_histories');

        $oldField = $this->firstExistingField(
            $historyFields,
            ['old_status', 'previous_status', 'from_status']
        );

        $newField = $this->firstExistingField(
            $historyFields,
            ['new_status', 'current_status', 'to_status', 'status']
        );

        $dateField = $this->firstExistingField(
            $historyFields,
            ['changed_at', 'created_at', 'recorded_at']
        );

        $userField = $this->firstExistingField(
            $historyFields,
            ['changed_by', 'user_id', 'created_by']
        );

        if ($newField === null) {
            return [];
        }

        $builder = $db->table('member_status_histories h');

        $builder->select('h.' . $newField . ' AS new_status');

        $builder->select(
            $oldField !== null
                ? 'h.' . $oldField . ' AS old_status'
                : 'NULL AS old_status',
            false
        );

        $builder->select(
            $dateField !== null
                ? 'h.' . $dateField . ' AS changed_at'
                : 'NULL AS changed_at',
            false
        );

        $builder->where('h.member_id', $memberId);

        if ($userField !== null && $db->tableExists('users')) {
            $userFields = $db->getFieldNames('users');

            $nameField = $this->firstExistingField(
                $userFields,
                ['full_name', 'name', 'username', 'email']
            );

            if ($nameField !== null) {
                $builder->select('u.' . $nameField . ' AS changed_by');
                $builder->join(
                    'users u',
                    'u.id = h.' . $userField,
                    'left'
                );
            } else {
                $builder->select(
                    'h.' . $userField . ' AS changed_by',
                    false
                );
            }
        } elseif ($userField !== null) {
            $builder->select(
                'h.' . $userField . ' AS changed_by',
                false
            );
        } else {
            $builder->select('NULL AS changed_by', false);
        }

        if ($dateField !== null) {
            $builder->orderBy('h.' . $dateField, 'DESC');
        }

        return $builder->get()->getResultArray();
    }


    private function firstExistingField(array $fields, array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (in_array($candidate, $fields, true)) {
                return $candidate;
            }
        }

        return null;
    }
}
