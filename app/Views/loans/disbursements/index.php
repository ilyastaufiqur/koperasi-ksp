<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<?php

$formatRupiah = static function (mixed $amount): string {
    $value = bcadd((string) ($amount ?? '0'), '0', 2);
    [$integer, $decimal] = explode('.', $value, 2);

    $grouped = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $integer);

    return 'Rp ' . $grouped . ',' . $decimal;
};

$loans = is_array($loans ?? null) ? $loans : [];
$history = is_array($history ?? null) ? $history : [];
$errors = session()->getFlashdata('errors') ?? [];

$roles = session()->get('roles') ?? [];
$permissions = session()->get('permissions') ?? [];

$roles = is_array($roles) ? $roles : [];
$permissions = is_array($permissions) ? $permissions : [];

$canDisburseLoans = in_array('teller', $roles, true)
    && in_array('loans.disburse', $permissions, true);

?>

<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Pencairan Pinjaman</h4>
            <p class="text-muted mb-0">
                Pencairan pinjaman yang telah mendapatkan persetujuan.
            </p>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif ?>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif ?>

    <?php if (!empty($errors)) : ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error) : ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endif ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="mb-0">Pinjaman Menunggu Pencairan</h6>
        </div>

        <div class="card-body">

            <?php if ($loans === []) : ?>

                <div class="text-center py-5">
                    <h6 class="text-muted">
                        Tidak ada pinjaman yang menunggu pencairan.
                    </h6>
                </div>

            <?php else : ?>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>No. Pinjaman</th>
                                <th>Anggota</th>
                                <th>Produk</th>
                                <th class="text-end">Nominal Disetujui</th>
                                <th class="text-end">Biaya Admin</th>
                                <th>Tenor</th>

                                <?php if ($canDisburseLoans) : ?>
                                    <th>Aksi</th>
                                <?php endif ?>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($loans as $loan) : ?>
                                <?php
                                $loanId = (int) $loan['id'];
                                $principal = (string) ($loan['approved_amount']
                                    ?? $loan['applied_amount']
                                );
                                $adminFee = (string) ($loan['admin_fee'] ?? '0.00');
                                $netAmount = bcsub($principal, $adminFee, 2);
                                ?>

                                <tr>
                                    <td>
                                        <strong><?= esc($loan['loan_no']) ?></strong>
                                    </td>

                                    <td><?= esc($loan['full_name']) ?></td>
                                    <td><?= esc($loan['product_name']) ?></td>

                                    <td class="text-end">
                                        <?= esc($formatRupiah($principal)) ?>
                                    </td>

                                    <td class="text-end">
                                        <?= esc($formatRupiah($adminFee)) ?>
                                    </td>

                                    <td>
                                        <?= esc($loan['term_months']) ?> bulan
                                    </td>

                                    <?php if ($canDisburseLoans) : ?>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#disburseModal<?= $loanId ?>">
                                                <i class="bi bi-cash-stack me-1"></i>
                                                Cairkan
                                            </button>
                                        </td>
                                    <?php endif ?>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>

            <?php endif ?>

        </div>
    </div>

    <?php if ($canDisburseLoans) : ?>

        <?php foreach ($loans as $loan) : ?>
            <?php
            $loanId = (int) $loan['id'];
            $principal = (string) ($loan['approved_amount']
                ?? $loan['applied_amount']
            );
            $adminFee = (string) ($loan['admin_fee'] ?? '0.00');
            $netAmount = bcsub($principal, $adminFee, 2);
            ?>

            <div class="modal fade" id="disburseModal<?= $loanId ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">

                        <form method="post" action="<?= site_url('loan-disbursements/' . $loanId) ?>">
                            <?= csrf_field() ?>

                            <div class="modal-header">
                                <h5 class="modal-title">Konfirmasi Pencairan</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>

                            <div class="modal-body">

                                <div class="mb-3">
                                    <label class="form-label">Nomor Pinjaman</label>
                                    <input type="text" class="form-control" value="<?= esc($loan['loan_no']) ?>" readonly>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Anggota</label>
                                    <input type="text" class="form-control" value="<?= esc($loan['full_name']) ?>" readonly>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Pokok Pinjaman</label>
                                    <input type="text" class="form-control" value="<?= esc($formatRupiah($principal)) ?>" readonly>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Biaya Administrasi</label>
                                    <input type="text" class="form-control" value="<?= esc($formatRupiah($adminFee)) ?>" readonly>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Dana Bersih Diterima Anggota</label>
                                    <input type="text" class="form-control fw-bold text-success" value="<?= esc($formatRupiah($netAmount)) ?>" readonly>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Sumber Dana</label>
                                    <select name="funding_account" class="form-select" required>
                                        <option value="">Pilih sumber dana</option>
                                        <option value="CASH_DEFAULT">Kas (1101)</option>
                                        <option value="BANK_DEFAULT">Bank (1102)</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Tanggal dan Waktu Pencairan</label>
                                    <input type="datetime-local" name="disbursed_at" class="form-control">
                                    <small class="text-muted">
                                        Kosongkan untuk menggunakan waktu server.
                                    </small>
                                </div>

                                <div class="alert alert-warning mb-0">
                                    Setelah dicairkan, pinjaman tidak dapat
                                    dicairkan kembali. Jadwal angsuran dan
                                    jurnal akan dibuat otomatis.
                                </div>

                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                                    Batal
                                </button>

                                <button type="submit" class="btn btn-primary">
                                    Konfirmasi Pencairan
                                </button>
                            </div>

                        </form>

                    </div>
                </div>
            </div>

        <?php endforeach ?>

    <?php endif ?>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h6 class="mb-0">Riwayat Pencairan Terbaru</h6>
        </div>

        <div class="card-body">

            <?php if ($history === []) : ?>

                <div class="text-center text-muted py-4">
                    Belum ada riwayat pencairan.
                </div>

            <?php else : ?>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>No. Pencairan</th>
                                <th>No. Pinjaman</th>
                                <th>Anggota</th>
                                <th class="text-end">Pokok</th>
                                <th class="text-end">Biaya Admin</th>
                                <th class="text-end">Dana Cair</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($history as $item) : ?>
                                <tr>
                                    <td><?= esc($item['disbursement_no']) ?></td>
                                    <td><?= esc($item['loan_no']) ?></td>
                                    <td><?= esc($item['full_name']) ?></td>

                                    <td class="text-end">
                                        <?= esc($formatRupiah($item['amount'])) ?>
                                    </td>

                                    <td class="text-end">
                                        <?= esc($formatRupiah($item['admin_fee'])) ?>
                                    </td>

                                    <td class="text-end">
                                        <?= esc($formatRupiah($item['net_amount'])) ?>
                                    </td>

                                    <td><?= esc($item['disbursed_at']) ?></td>

                                    <td>
                                        <span class="badge bg-success">
                                            <?= esc($item['status']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <a href="<?= site_url('loan-disbursements/' . (int) $item['id']) ?>" class="btn btn-sm btn-outline-primary">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>

            <?php endif ?>

        </div>
    </div>

</div>

<?= $this->endSection() ?>