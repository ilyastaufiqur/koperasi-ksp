<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\MemberModel;
use App\Services\UserManagementService;
use CodeIgniter\Exceptions\PageNotFoundException;
use Throwable;

final class UserManagementController extends BaseController
{
    private UserManagementService $service;

    public function __construct()
    {
        helper(['form', 'url']);
        $this->service = new UserManagementService();
    }

    public function index()
    {
        return view('users/index', [
            'title' => 'Manajemen Pengguna',
            'users' => $this->service->getAll(
                (string) $this->request->getGet('q')
            ),
            'keyword' => (string) $this->request->getGet('q'),
        ]);
    }

    public function create()
    {
        return view('users/form', [
            'title' => 'Tambah Pengguna',
            'user' => null,
            'roles' => $this->service->getRoles(),
            'members' => model(MemberModel::class)
                ->orderBy('full_name', 'ASC')
                ->findAll(),
        ]);
    }

    public function store()
    {
        $rules = [
            'name' => [
                'label' => 'Nama pengguna',
                'rules' => 'permit_empty|max_length[150]',
            ],
            'username' => [
                'label' => 'Username',
                'rules' => 'required|min_length[3]|max_length[50]|alpha_numeric_punct|is_unique[users.username]',
            ],
            'email' => [
                'label' => 'Email',
                'rules' => 'required|valid_email|max_length[150]|is_unique[users.email]',
            ],
            'password' => [
                'label' => 'Password',
                'rules' => 'required|min_length[10]|max_length[72]',
            ],
            'role_id' => [
                'label' => 'Role',
                'rules' => 'required|is_natural_no_zero',
            ],
            'member_id' => [
                'label' => 'Anggota',
                'rules' => 'permit_empty|is_natural_no_zero',
            ],
            'is_active' => [
                'label' => 'Status',
                'rules' => 'required|in_list[0,1]',
            ],
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        try {
            $this->service->create($this->request->getPost());

            return redirect()->to(site_url('users'))
                ->with('success', 'Pengguna berhasil ditambahkan.');
        } catch (Throwable $e) {
            log_message(
                'error',
                'Gagal membuat pengguna: {message}',
                ['message' => $e->getMessage()]
            );

            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function edit(int $id)
    {
        $user = $this->service->getById($id);

        if ($user === null) {
            throw PageNotFoundException::forPageNotFound(
                'Pengguna tidak ditemukan.'
            );
        }

        return view('users/form', [
            'title' => 'Edit Pengguna',
            'user' => $user,
            'roles' => $this->service->getRoles(),
            'members' => model(MemberModel::class)
                ->orderBy('full_name', 'ASC')
                ->findAll(),
        ]);
    }

    public function update(int $id)
    {
        $user = $this->service->getById($id);

        if ($user === null) {
            throw PageNotFoundException::forPageNotFound(
                'Pengguna tidak ditemukan.'
            );
        }

        $rules = [
            'name' => [
                'label' => 'Nama pengguna',
                'rules' => 'permit_empty|max_length[150]',
            ],
            'username' => [
                'label' => 'Username',
                'rules' => "required|min_length[3]|max_length[50]|alpha_numeric_punct|is_unique[users.username,id,{$id}]",
            ],
            'email' => [
                'label' => 'Email',
                'rules' => "required|valid_email|max_length[150]|is_unique[users.email,id,{$id}]",
            ],
            'password' => [
                'label' => 'Password baru',
                'rules' => 'permit_empty|min_length[10]|max_length[72]',
            ],
            'role_id' => [
                'label' => 'Role',
                'rules' => 'required|is_natural_no_zero',
            ],
            'member_id' => [
                'label' => 'Anggota',
                'rules' => 'permit_empty|is_natural_no_zero',
            ],
            'is_active' => [
                'label' => 'Status',
                'rules' => 'required|in_list[0,1]',
            ],
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        try {
            $this->service->update(
                $id,
                $this->request->getPost()
            );

            return redirect()->to(site_url('users'))
                ->with('success', 'Data pengguna berhasil diperbarui.');
        } catch (Throwable $e) {
            log_message(
                'error',
                'Gagal memperbarui pengguna: {message}',
                ['message' => $e->getMessage()]
            );

            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }
}
