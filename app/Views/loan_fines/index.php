<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<?php
$formatRupiah = static function ($value): string {
    $parts = explode('.', (string) ($value ?? '0.00'));
    $whole = number_format((int) ($parts[0] ?? 0), 0, ',', '.');
    $decimal = str_pad(substr($parts[1] ?? '00', 0, 2), 2, '0');

    return 'Rp ' . $whole . ',' . $decimal;
};
?>

<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="mb-1">Denda Pinjaman</h4>
            <p class="text-muted mb-0">
                Pemantauan dan penilaian denda angsuran terlambat.
            </p>
        </div>

        <form action="<?= site_url('loan-fines/assess') ?>" method="post" class="d-flex flex-wrap gap-2" onsubmit="return confirm('Jalankan penilaian denda untuk tanggal ini?')">
            <?= csrf_field() ?>

            <input type="date" name="assessment_date" class="form-control" value="<?= esc(date('Y-m-d')) ?>" required>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-calculator me-1"></i>
                Proses Penilaian
            </button>
        </form>
    </div>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Penilaian</div>
                    <h5 class="mb-0 mt-2">
                        <?= $formatRupiah($summary['total_assessed'] ?? '0') ?>
                    </h5>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Terbayar</div>
                    <h5 class="mb-0 mt-2 text-success">
                        <?= $formatRupiah($summary['total_paid'] ?? '0') ?>
                    </h5>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Sisa Denda</div>
                    <h5 class="mb-0 mt-2 text-danger">
                        <?= $formatRupiah($summary['total_outstanding'] ?? '0') ?>
                    </h5>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Jumlah Data</div>
                    <h5 class="mb-0 mt-2">
                        <?= esc((string) ($summary['total_records'] ?? 0)) ?>
                    </h5>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <form method="get" action="<?= site_url('loan-fines') ?>">
                <div class="row g-2">
                    <div class="col-md-6">
                        <input type="text" name="keyword" class="form-control" placeholder="Cari nomor pinjaman atau anggota..." value="<?= esc($keyword ?? '') ?>">
                    </div>

                    <div class="col-md-3">
                        <select name="status" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="unpaid" <?= ($selectedStatus ?? '') === 'unpaid' ? 'selected' : '' ?>>
                                Belum Dibayar
                            </option>
                            <option value="partial" <?= ($selectedStatus ?? '') === 'partial' ? 'selected' : '' ?>>
                                Dibayar Sebagian
                            </option>
                            <option value="paid" <?= ($selectedStatus ?? '') === 'paid' ? 'selected' : '' ?>>
                                Lunas
                            </option>
                        </select>
                    </div>

                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-outline-primary flex-fill">
                            Cari
                        </button>
                        <a href="<?= site_url('loan-fines') ?>" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Pinjaman</th>
                            <th>Anggota</th>
                            <th>Angsuran</th>
                            <th>Jatuh Tempo</th>
                            <th>Tanggal Penilaian</th>
                            <th class="text-end">Dasar Denda</th>
                            <th class="text-end">Denda</th>
                            <th class="text-end">Terbayar</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if ($fines === []) : ?>
                            <tr>
                                <td colspan="11" class="text-center py-5 text-muted">
                                    Belum ada data penilaian denda.
                                </td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($fines as $index => $fine) : ?>
                                <?php
                                $statusClass = match ($fine['status']) {
                                    'paid' => 'success',
                                    'partial' => 'warning',
                                    default => 'danger',
                                };

                                $statusLabel = match ($fine['status']) {
                                    'paid' => 'Lunas',
                                    'partial' => 'Sebagian',
                                    default => 'Belum Dibayar',
                                };
                                ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <strong><?= esc($fine['loan_no']) ?></strong>
                                    </td>
                                    <td>
                                        <div><?= esc($fine['full_name']) ?></div>
                                        <small class="text-muted">
                                            <?= esc($fine['member_no']) ?>
                                        </small>
                                    </td>
                                    <td>
                                        Ke-<?= esc((string) $fine['installment_number']) ?>
                                    </td>
                                    <td><?= esc($fine['due_date']) ?></td>
                                    <td><?= esc($fine['assessment_date']) ?></td>
                                    <td class="text-end">
                                        <?= $formatRupiah($fine['fine_base_amount']) ?>
                                    </td>
                                    <td class="text-end fw-semibold">
                                        <?= $formatRupiah($fine['assessed_amount']) ?>
                                    </td>
                                    <td class="text-end text-success">
                                        <?= $formatRupiah($fine['paid_amount']) ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $statusClass ?>">
                                            <?= esc($statusLabel) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="<?= site_url('loan-fines/detail/' . $fine['id']) ?>" class="btn btn-sm btn-outline-primary">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>