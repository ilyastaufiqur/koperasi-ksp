<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\LoanProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;

final class LoanProductController extends BaseController
{
    private LoanProductModel $products;

    public function __construct()
    {
        $this->products = new LoanProductModel();
    }

    public function index(): string
    {
        return view('loan_products/index', [
            'products' => $this->products
                ->orderBy('created_at', 'DESC')
                ->findAll(),
        ]);
    }

    public function new(): string
    {
        return view('loan_products/form', [
            'product' => null,
            'formTitle' => 'Tambah Produk Pinjaman',
        ]);
    }

    public function create()
    {
        $data = $this->validatedData();

        if ($data === null) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        if ($this->codeExists($data['code'])) {
            return redirect()->back()
                ->withInput()
                ->with('errors', [
                    'code' => 'Kode produk sudah digunakan.',
                ]);
        }

        if ($this->compareDecimal($data['min_amount'], $data['max_amount']) > 0) {
            return redirect()->back()
                ->withInput()
                ->with('errors', [
                    'max_amount' => 'Plafon maksimum harus lebih besar atau sama dengan plafon minimum.',
                ]);
        }

        if ((int) $data['min_term_months'] > (int) $data['max_term_months']) {
            return redirect()->back()
                ->withInput()
                ->with('errors', [
                    'max_term_months' => 'Tenor maksimum harus lebih besar atau sama dengan tenor minimum.',
                ]);
        }

        $data['is_active'] = 1;

        if (!$this->products->insert($data)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->products->errors());
        }

        return redirect()->to(site_url('loan-products'))
            ->with('success', 'Produk pinjaman berhasil ditambahkan.');
    }

    public function edit(int $id): string
    {
        $product = $this->products->find($id);

        if ($product === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('loan_products/form', [
            'product' => $product,
            'formTitle' => 'Edit Produk Pinjaman',
        ]);
    }

    public function update(int $id)
    {
        $product = $this->products->find($id);

        if ($product === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $data = $this->validatedData();

        if ($data === null) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        if ($this->codeExists($data['code'], $id)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', [
                    'code' => 'Kode produk sudah digunakan produk lain.',
                ]);
        }

        if ($this->compareDecimal($data['min_amount'], $data['max_amount']) > 0) {
            return redirect()->back()
                ->withInput()
                ->with('errors', [
                    'max_amount' => 'Plafon maksimum harus lebih besar atau sama dengan plafon minimum.',
                ]);
        }

        if ((int) $data['min_term_months'] > (int) $data['max_term_months']) {
            return redirect()->back()
                ->withInput()
                ->with('errors', [
                    'max_term_months' => 'Tenor maksimum harus lebih besar atau sama dengan tenor minimum.',
                ]);
        }

        if (!$this->products->update($id, $data)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->products->errors());
        }

        return redirect()->to(site_url('loan-products'))
            ->with('success', 'Produk pinjaman berhasil diperbarui.');
    }

    public function toggle(int $id)
    {
        $product = $this->products->find($id);

        if ($product === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $newStatus = (int) $product['is_active'] === 1 ? 0 : 1;

        if (!$this->products->update($id, [
            'is_active' => $newStatus,
        ])) {
            return redirect()->back()
                ->with('error', 'Status produk gagal diperbarui.');
        }

        $message = $newStatus === 1
            ? 'Produk pinjaman berhasil diaktifkan.'
            : 'Produk pinjaman berhasil dinonaktifkan.';

        return redirect()->to(site_url('loan-products'))
            ->with('success', $message);
    }

    private function validatedData(): ?array
    {
        $rules = [
            'code' => 'required|max_length[30]',
            'name' => 'required|max_length[100]',
            'description' => 'permit_empty|max_length[5000]',
            'min_amount' => 'required|decimal',
            'max_amount' => 'required|decimal',
            'interest_rate' => 'required|decimal',
            'interest_method' => 'required|in_list[flat,effective]',
            'min_term_months' => 'required|integer|greater_than[0]|less_than_equal_to[120]',
            'max_term_months' => 'required|integer|greater_than[0]|less_than_equal_to[120]',
            'fine_rate_daily' => 'required|decimal',
            'fine_grace_days' => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[365]',
            'fine_cap_percent' => 'required|decimal',
            'admin_fee' => 'required|decimal',
        ];

        if (!$this->validate($rules)) {
            return null;
        }

        $data = [
            'code' => strtoupper(trim((string) $this->request->getPost('code'))),
            'name' => trim((string) $this->request->getPost('name')),
            'description' => trim((string) ($this->request->getPost('description') ?? '')),
            'min_amount' => (string) $this->request->getPost('min_amount'),
            'max_amount' => (string) $this->request->getPost('max_amount'),
            'interest_rate' => (string) $this->request->getPost('interest_rate'),
            'interest_method' => (string) $this->request->getPost('interest_method'),
            'min_term_months' => (int) $this->request->getPost('min_term_months'),
            'max_term_months' => (int) $this->request->getPost('max_term_months'),
            'fine_rate_daily' => (string) $this->request->getPost('fine_rate_daily'),
            'fine_grace_days' => (int) $this->request->getPost('fine_grace_days'),
            'fine_cap_percent' => (string) $this->request->getPost('fine_cap_percent'),
            'admin_fee' => (string) $this->request->getPost('admin_fee'),
        ];

        foreach ([
            'min_amount',
            'max_amount',
            'interest_rate',
            'fine_rate_daily',
            'fine_cap_percent',
            'admin_fee',
        ] as $field) {
            if (!preg_match('/^\d+(\.\d{1,6})?$/', $data[$field])) {
                $this->validator->setError($field, 'Format angka tidak valid.');
                return null;
            }
        }

        return $data;
    }

    private function codeExists(string $code, ?int $exceptId = null): bool
    {
        $builder = $this->products->builder()
            ->where('code', $code);

        if ($exceptId !== null) {
            $builder->where('id !=', $exceptId);
        }

        return $builder->countAllResults() > 0;
    }

    private function compareDecimal(string $left, string $right): int
    {
        [$leftWhole, $leftFraction] = array_pad(explode('.', $left, 2), 2, '');
        [$rightWhole, $rightFraction] = array_pad(explode('.', $right, 2), 2, '');

        $leftWhole = ltrim($leftWhole, '0') ?: '0';
        $rightWhole = ltrim($rightWhole, '0') ?: '0';

        if (strlen($leftWhole) !== strlen($rightWhole)) {
            return strlen($leftWhole) <=> strlen($rightWhole);
        }

        $wholeComparison = strcmp($leftWhole, $rightWhole);

        if ($wholeComparison !== 0) {
            return $wholeComparison <=> 0;
        }

        $precision = max(strlen($leftFraction), strlen($rightFraction));

        $leftFraction = str_pad($leftFraction, $precision, '0');
        $rightFraction = str_pad($rightFraction, $precision, '0');

        return strcmp($leftFraction, $rightFraction) <=> 0;
    }
}
