<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<?php
$formatRupiah = static function ($value): string {
    $parts = explode('.', (string) ($value ?? '0.00'));
    $whole = number_format((int) ($parts[0] ?? 0), 0, ',', '.');
    $decimal = str_pad(substr($parts[1] ?? '00', 0, 2), 2, '0');

    return 'Rp ' . $whole . ',' . $decimal;
};

$remainingFine = bcsub(
    (string) $fine['assessed_amount'],
    (string) $fine['paid_amount'],
    2
);
?>

<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Detail Denda</h4>
            <p class="text-muted mb-0">
                <?= esc($fine['loan_no']) ?>
            </p>
        </div>

        <a href="<?= site_url('loan-fines') ?>" class="btn btn-outline-secondary">
            Kembali
        </a>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white">
            <strong>Informasi Anggota dan Pinjaman</strong>
        </div>

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <small class="text-muted">Nama Anggota</small>
                    <div class="fw-semibold"><?= esc($fine['full_name']) ?></div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Nomor Anggota</small>
                    <div class="fw-semibold"><?= esc($fine['member_no']) ?></div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Nomor Pinjaman</small>
                    <div class="fw-semibold"><?= esc($fine['loan_no']) ?></div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Angsuran Ke</small>
                    <div><?= esc((string) $fine['installment_number']) ?></div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Jatuh Tempo</small>
                    <div><?= esc($fine['due_date']) ?></div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Tanggal Penilaian</small>
                    <div><?= esc($fine['assessment_date']) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <small class="text-muted">Dasar Denda</small>
                    <h5 class="mt-2">
                        <?= $formatRupiah($fine['fine_base_amount']) ?>
                    </h5>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <small class="text-muted">Denda Dinilai</small>
                    <h5 class="mt-2">
                        <?= $formatRupiah($fine['assessed_amount']) ?>
                    </h5>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <small class="text-muted">Sudah Dibayar</small>
                    <h5 class="mt-2 text-success">
                        <?= $formatRupiah($fine['paid_amount']) ?>
                    </h5>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <small class="text-muted">Sisa Denda</small>
                    <h5 class="mt-2 text-danger">
                        <?= $formatRupiah($remainingFine) ?>
                    </h5>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white">
            <strong>Rincian Perhitungan</strong>
        </div>

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <small class="text-muted">Metode Denda</small>
                    <div><?= esc($fine['fine_method']) ?></div>
                </div>

                <div class="col-md-3">
                    <small class="text-muted">Tarif</small>
                    <div><?= esc($fine['fine_rate_percent']) ?>%</div>
                </div>

                <div class="col-md-3">
                    <small class="text-muted">Hari Terlambat</small>
                    <div><?= esc((string) $fine['overdue_days']) ?> hari</div>
                </div>

                <div class="col-md-3">
                    <small class="text-muted">Status</small>
                    <div><?= esc(ucfirst($fine['status'])) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white">
            <strong>Riwayat Alokasi Pembayaran Denda</strong>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No. Pembayaran</th>
                        <th>Tanggal</th>
                        <th>Status Pembayaran</th>
                        <th class="text-end">Nominal Alokasi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($allocations === []) : ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                Belum ada pembayaran denda.
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($allocations as $allocation) : ?>
                            <tr>
                                <td><?= esc($allocation['payment_no']) ?></td>
                                <td><?= esc($allocation['payment_date']) ?></td>
                                <td><?= esc($allocation['payment_status']) ?></td>
                                <td class="text-end">
                                    <?= $formatRupiah($allocation['amount']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>