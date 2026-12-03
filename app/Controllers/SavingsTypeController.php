<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\SavingsTypeService;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;
use Throwable;

final class SavingsTypeController extends BaseController
{
    private SavingsTypeService $service;

    public function __construct()
    {
        $this->service = new SavingsTypeService();
    }

    public function index()
    {
        $filters = [
            'keyword' => trim((string) $this->request->getGet('keyword')),
            'status' => (string) $this->request->getGet('status'),
        ];

        return view('savings_types/index', [
            'title' => 'Jenis Simpanan',
            'types' => $this->service->getAll($filters),
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        return view('savings_types/form', [
            'title' => 'Tambah Jenis Simpanan',
            'type' => null,
        ]);
    }

    public function store()
    {
        $rules = [
            'code' => 'required|max_length[30]|alpha_numeric_punct',
            'name' => 'required|max_length[100]',
            'description' => 'permit_empty',
            'is_withdrawable' => 'required|in_list[0,1]',
            'is_mandatory' => 'required|in_list[0,1]',
            'is_active' => 'required|in_list[0,1]',
            'sort_order' => 'permit_empty|is_natural',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        try {
            $this->service->create($this->request->getPost());

            return redirect()->to(site_url('savings-types'))
                ->with('success', 'Jenis simpanan berhasil ditambahkan.');
        } catch (Throwable $e) {
            log_message('error', '[SavingsTypeController::store] {message}', [
                'message' => $e->getMessage(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', $e instanceof RuntimeException
                    ? $e->getMessage()
                    : 'Terjadi kesalahan saat menyimpan jenis simpanan.');
        }
    }

    public function edit(int $id)
    {
        $type = $this->service->getById($id);

        if ($type === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('savings_types/form', [
            'title' => 'Edit Jenis Simpanan',
            'type' => $type,
        ]);
    }

    public function update(int $id)
    {
        $rules = [
            'code' => 'required|max_length[30]|alpha_numeric_punct',
            'name' => 'required|max_length[100]',
            'description' => 'permit_empty',
            'is_withdrawable' => 'required|in_list[0,1]',
            'is_mandatory' => 'required|in_list[0,1]',
            'is_active' => 'required|in_list[0,1]',
            'sort_order' => 'permit_empty|is_natural',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        try {
            $this->service->update($id, $this->request->getPost());

            return redirect()->to(site_url('savings-types'))
                ->with('success', 'Jenis simpanan berhasil diperbarui.');
        } catch (Throwable $e) {
            log_message('error', '[SavingsTypeController::update] {message}', [
                'message' => $e->getMessage(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', $e instanceof RuntimeException
                    ? $e->getMessage()
                    : 'Terjadi kesalahan saat memperbarui jenis simpanan.');
        }
    }

    public function toggleStatus(int $id)
    {
        try {
            $this->service->toggleStatus($id);

            return redirect()->to(site_url('savings-types'))
                ->with('success', 'Status jenis simpanan berhasil diubah.');
        } catch (Throwable $e) {
            log_message('error', '[SavingsTypeController::toggleStatus] {message}', [
                'message' => $e->getMessage(),
            ]);

            return redirect()->to(site_url('savings-types'))
                ->with('error', $e instanceof RuntimeException
                    ? $e->getMessage()
                    : 'Terjadi kesalahan saat mengubah status.');
        }
    }
}
