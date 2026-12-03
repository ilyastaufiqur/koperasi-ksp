<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<?php
$transaction = $transaction;
$isDeposit = $transaction['transaction_type'] === 'deposit';

$statusClass = match ($transaction['status']) {
    'posted' => 'success',
    'draft' => 'warning',
    'reversed' => 'danger',
    default => 'secondary',
};
?>

<div class="container-fluid">
    <div class="mb-4">
        <a href="<?= site_url('savings') ?>" class="text-decoration-none">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke transaksi
        </a>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
            <div>
                <h4 class="mb-1">Detail Transaksi Simpanan</h4>
                <p class="text-muted mb-0">
                    <?= esc($transaction['transaction_no']) ?>
                </p>
            </div>

            <span class="badge bg-<?= esc($statusClass) ?> fs-6">
                <?= esc(ucfirst($transaction['status'])) ?>
            </span>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success">
            <?= esc(session()->getFlashdata('success')) ?>
        </div>
    <?php endif ?>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="mb-4">Informasi Transaksi</h5>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="text-muted small">Nomor Transaksi</div>
                            <div class="fw-semibold">
                                <?= esc($transaction['transaction_no']) ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="text-muted small">Tanggal Transaksi</div>
                            <div class="fw-semibold">
                                <?= esc(date(
                                    'd/m/Y H:i',
                                    strtotime($transaction['transaction_date'])
                                )) ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="text-muted small">Anggota</div>
                            <div class="fw-semibold">
                                <?= esc($transaction['full_name']) ?>
                            </div>
                            <div class="small text-muted">
                                <?= esc($transaction['member_no']) ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="text-muted small">Rekening Simpanan</div>
                            <div class="fw-semibold">
                                <?= esc($transaction['account_no']) ?>
                            </div>
                            <div class="small text-muted">
                                <?= esc($transaction['savings_name']) ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="text-muted small">Jenis Transaksi</div>
                            <div class="fw-semibold">
                                <?= $isDeposit ? 'Setoran' : 'Penarikan' ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="text-muted small">Metode Pembayaran</div>
                            <div class="fw-semibold">
                                <?= $transaction['payment_method'] === 'bank'
                                    ? 'Transfer / Bank'
                                    : 'Tunai / Kas' ?>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="text-muted small">Keterangan</div>
                            <div>
                                <?= esc($transaction['description'] ?: '-') ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mt-3">
                <div class="card-body p-4">
                    <h5 class="mb-3">Mutasi Saldo</h5>

                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <tbody>
                                <tr>
                                    <th width="45%">Saldo Sebelum</th>
                                    <td class="text-end">
                                        Rp <?= number_format(
                                                (float) $transaction['balance_before'],
                                                2,
                                                ',',
                                                '.'
                                            ) ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        <?= $isDeposit ? 'Setoran' : 'Penarikan' ?>
                                    </th>
                                    <td class="text-end fw-semibold">
                                        <?= $isDeposit ? '+' : '-' ?>
                                        Rp <?= number_format(
                                                (float) $transaction['amount'],
                                                2,
                                                ',',
                                                '.'
                                            ) ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Saldo Sesudah</th>
                                    <td class="text-end fw-bold">
                                        Rp <?= number_format(
                                                (float) $transaction['balance_after'],
                                                2,
                                                ',',
                                                '.'
                                            ) ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="mb-3">Informasi Jurnal</h5>

                    <?php if (!empty($transaction['journal_entry_id'])) : ?>
                        <div class="text-muted small">ID Jurnal</div>
                        <div class="fw-semibold mb-3">
                            <?= esc((string) $transaction['journal_entry_id']) ?>
                        </div>
                        <span class="badge bg-success">
                            Jurnal berhasil diposting
                        </span>
                    <?php else : ?>
                        <span class="badge bg-warning text-dark">
                            Belum memiliki jurnal
                        </span>
                    <?php endif ?>

                    <hr>

                    <div class="text-muted small">Dibuat oleh</div>
                    <div class="fw-semibold">
                        <?= esc($transaction['created_by_name'] ?? '-') ?>
                    </div>

                    <div class="text-muted small mt-3">Waktu Posting</div>
                    <div class="fw-semibold">
                        <?= !empty($transaction['posted_at'])
                            ? esc(date(
                                'd/m/Y H:i',
                                strtotime($transaction['posted_at'])
                            ))
                            : '-' ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>