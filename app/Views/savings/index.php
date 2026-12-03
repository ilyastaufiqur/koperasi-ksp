<?php
$request = service('request');

$keyword = (string) $request->getGet('keyword');
$transactionType = (string) $request->getGet('transaction_type');
$status = (string) $request->getGet('status');
?>

<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h4 class="mb-1">Transaksi Simpanan</h4>
            <p class="text-muted mb-0">
                Riwayat setoran dan penarikan simpanan anggota.
            </p>
        </div>

        <?php if (!$isMember) : ?>
            <div class="d-flex gap-2">
                <a href="<?= site_url('savings/deposit') ?>" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i> Setoran
                </a>
                <a href="<?= site_url('savings/withdrawal') ?>" class="btn btn-outline-primary">
                    <i class="bi bi-arrow-up-circle me-1"></i> Penarikan
                </a>
            </div>
        <?php endif ?>
    </div>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success">
            <?= esc(session()->getFlashdata('success')) ?>
        </div>
    <?php endif ?>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger">
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif ?>

    <?php if (!$isMember) : ?>
        <div class="row g-3 mb-4">
            <?php foreach ($accounts as $account) : ?>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="text-muted small">
                                <?= esc($account['savings_name']) ?>
                            </div>

                            <div class="fw-semibold">
                                <?= esc($account['full_name'] ?? '-') ?>
                            </div>

                            <div class="small text-muted">
                                <?= esc($account['account_no']) ?>
                            </div>

                            <h5 class="mt-3 mb-0">
                                Rp <?= number_format((float) $account['balance'], 2, ',', '.') ?>
                            </h5>
                        </div>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
    <?php endif ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="get" class="row g-3 mb-4">
                <div class="col-md-5">
                    <input type="text" name="keyword" class="form-control" placeholder="Cari nomor transaksi, rekening, anggota..." value="<?= esc($keyword) ?>">
                </div>

                <div class="col-md-3">
                    <select name="transaction_type" class="form-select">
                        <option value="">Semua Transaksi</option>
                        <option value="deposit" <?= $transactionType === 'deposit' ? 'selected' : '' ?>>
                            Setoran
                        </option>
                        <option value="withdrawal" <?= $transactionType === 'withdrawal' ? 'selected' : '' ?>>
                            Penarikan
                        </option>
                    </select>
                </div>

                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="posted" <?= $status === 'posted' ? 'selected' : '' ?>>
                            Posted
                        </option>
                        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>
                            Draft
                        </option>
                        <option value="reversed" <?= $status === 'reversed' ? 'selected' : '' ?>>
                            Reversed
                        </option>
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary" type="submit" title="Cari">
                        <i class="bi bi-search"></i>
                    </button>

                    <a href="<?= site_url('savings') ?>" class="btn btn-light">
                        Reset
                    </a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No. Transaksi</th>
                            <th>Tanggal</th>
                            <th>Anggota</th>
                            <th>Jenis Simpanan</th>
                            <th>Transaksi</th>
                            <th class="text-end">Nominal</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if ($transactions === []) : ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    Belum ada transaksi simpanan.
                                </td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($transactions as $row) : ?>
                                <tr>
                                    <td class="fw-semibold">
                                        <?= esc($row['transaction_no']) ?>
                                    </td>

                                    <td>
                                        <?= esc(date(
                                            'd/m/Y H:i',
                                            strtotime($row['transaction_date'])
                                        )) ?>
                                    </td>

                                    <td>
                                        <?= esc($row['full_name'] ?? '-') ?>
                                        <div class="small text-muted">
                                            <?= esc($row['member_no'] ?? '-') ?>
                                        </div>
                                    </td>

                                    <td>
                                        <?= esc($row['savings_name'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?php if ($row['transaction_type'] === 'deposit') : ?>
                                            <span class="badge bg-success-subtle text-success">
                                                Setoran
                                            </span>
                                        <?php elseif ($row['transaction_type'] === 'withdrawal') : ?>
                                            <span class="badge bg-warning-subtle text-warning">
                                                Penarikan
                                            </span>
                                        <?php else : ?>
                                            <span class="badge bg-secondary">
                                                <?= esc(ucfirst($row['transaction_type'])) ?>
                                            </span>
                                        <?php endif ?>
                                    </td>

                                    <td class="text-end fw-semibold">
                                        Rp <?= number_format((float) $row['amount'], 2, ',', '.') ?>
                                    </td>

                                    <td>
                                        <?php
                                        $statusClass = match ($row['status']) {
                                            'posted' => 'bg-success',
                                            'draft' => 'bg-warning text-dark',
                                            'reversed' => 'bg-danger',
                                            default => 'bg-secondary',
                                        };
                                        ?>

                                        <span class="badge <?= esc($statusClass) ?>">
                                            <?= esc(ucfirst($row['status'])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <a href="<?= site_url('savings/detail/' . $row['id']) ?>" class="btn btn-sm btn-outline-primary">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>