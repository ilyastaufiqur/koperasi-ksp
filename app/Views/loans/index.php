<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<?php

$loans = is_array($loans ?? null) ? $loans : [];

$selectedStatus = is_string($selectedStatus ?? null)
    ? $selectedStatus
    : '';

$permissions = session()->get('permissions') ?? [];

if (!is_array($permissions)) {
    $permissions = [];
}

$canApply = in_array('loans.apply', $permissions, true);

$statusLabels = [
    'draft' => 'Draft',
    'submitted' => 'Menunggu Persetujuan',
    'approved' => 'Disetujui',
    'rejected' => 'Ditolak',
    'disbursed' => 'Sudah Dicairkan',
];

$statusColors = [
    'draft' => 'secondary',
    'submitted' => 'warning',
    'approved' => 'success',
    'rejected' => 'danger',
    'disbursed' => 'primary',
];

$formatRupiah = static function ($amount): string {
    $value = trim((string) ($amount ?? '0'));

    if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $value)) {
        return 'Rp 0,00';
    }

    [$whole, $fraction] = array_pad(
        explode('.', $value, 2),
        2,
        '00'
    );

    $whole = ltrim($whole, '0');
    $whole = $whole === '' ? '0' : $whole;

    $whole = preg_replace(
        '/\B(?=(\d{3})+(?!\d))/',
        '.',
        $whole
    );

    return 'Rp ' . $whole . ',' . str_pad($fraction, 2, '0');
};

?>

<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Pengajuan Pinjaman</h4>
            <p class="text-muted mb-0">
                Daftar pengajuan dan status proses persetujuan pinjaman anggota.
            </p>
        </div>

        <?php if ($canApply) : ?>
            <a href="<?= site_url('loans/new') ?>" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i>
                Buat Pengajuan
            </a>
        <?php endif ?>
    </div>

    <?php if ($success = session()->getFlashdata('success')) : ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= esc($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif ?>

    <?php if ($error = session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= esc($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif ?>

    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">
            <h6 class="mb-0">Daftar Pengajuan</h6>
        </div>

        <div class="card-body">

            <form method="get" action="<?= site_url('loans') ?>" class="row g-2 mb-4">

                <div class="col-md-4 col-lg-3">
                    <label for="status" class="form-label">Filter Status</label>

                    <select name="status" id="status" class="form-select">
                        <option value="">Semua Status</option>

                        <?php foreach ($statusLabels as $value => $label) : ?>
                            <option
                                value="<?= esc($value) ?>"
                                <?= $selectedStatus === $value ? 'selected' : '' ?>
                            >
                                <?= esc($label) ?>
                            </option>
                        <?php endforeach ?>
                    </select>
                </div>

                <div class="col-md-auto align-self-end">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-funnel me-1"></i>
                        Filter
                    </button>

                    <a href="<?= site_url('loans') ?>" class="btn btn-outline-secondary">
                        Reset
                    </a>
                </div>

            </form>

            <?php if ($loans === []) : ?>

                <div class="text-center py-5">
                    <i class="bi bi-inbox display-5 text-muted"></i>

                    <h6 class="mt-3 text-muted">
                        Belum ada pengajuan pinjaman.
                    </h6>

                    <p class="text-muted small mb-0">
                        Pengajuan yang dibuat akan ditampilkan di halaman ini.
                    </p>
                </div>

            <?php else : ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>No.</th>
                                <th>Nomor Pengajuan</th>
                                <th>Anggota</th>
                                <th>Produk</th>
                                <th class="text-end">Nominal</th>
                                <th class="text-center">Tenor</th>
                                <th>Tanggal Pengajuan</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($loans as $index => $loan) : ?>

                                <?php
                                $status = (string) ($loan['status'] ?? 'draft');

                                $statusLabel = $statusLabels[$status]
                                    ?? ucfirst($status);

                                $statusColor = $statusColors[$status]
                                    ?? 'secondary';

                                $amount = $loan['approved_amount']
                                    ?? $loan['applied_amount']
                                    ?? '0.00';
                                ?>

                                <tr>
                                    <td><?= $index + 1 ?></td>

                                    <td>
                                        <strong>
                                            <?= esc($loan['loan_no'] ?? '-') ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= esc($loan['member_name'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= esc($loan['product_name'] ?? '-') ?>
                                    </td>

                                    <td class="text-end">
                                        <?= esc($formatRupiah($amount)) ?>
                                    </td>

                                    <td class="text-center">
                                        <?= (int) ($loan['term_months'] ?? 0) ?> bulan
                                    </td>

                                    <td>
                                        <?= esc($loan['application_date'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <span class="badge text-bg-<?= esc($statusColor) ?>">
                                            <?= esc($statusLabel) ?>
                                        </span>
                                    </td>

                                    <td class="text-center">
                                        <a
                                            href="<?= site_url('loans/' . (int) ($loan['id'] ?? 0)) ?>"
                                            class="btn btn-sm btn-outline-primary"
                                        >
                                            <i class="bi bi-eye me-1"></i>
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
