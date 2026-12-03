<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<?php

$formatRupiah = static function ($value): string {
    $amount = number_format((float) $value, 2, ',', '.');
    $amount = preg_replace('/,00$/', '', $amount);

    return 'Rp ' . $amount;
};

$formatPercent = static function ($value): string {
    $formatted = number_format((float) $value, 6, ',', '.');
    $formatted = rtrim(rtrim($formatted, '0'), ',');

    return $formatted . '%';
};

?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Produk Pinjaman</h4>
            <p class="text-muted mb-0">Kelola plafon, bunga, tenor, dan denda pinjaman.</p>
        </div>

        <a href="<?= site_url('loan-products/new') ?>" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Tambah Produk
        </a>
    </div>

    <?php if ($success = session()->getFlashdata('success')) : ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= esc($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error = session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= esc($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Produk</th>
                            <th>Plafon</th>
                            <th>Bunga</th>
                            <th>Metode</th>
                            <th>Tenor</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)) : ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    Belum ada produk pinjaman.
                                </td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($products as $product) : ?>
                                <tr>
                                    <td>
                                        <strong><?= esc($product['code']) ?></strong>
                                    </td>
                                    <td>
                                        <?= esc($product['name']) ?>
                                        <?php if (!empty($product['description'])) : ?>
                                            <div class="small text-muted">
                                                <?= esc($product['description']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div>Min: <?= esc($formatRupiah($product['min_amount'])) ?></div>
                                        <div>Max: <?= esc($formatRupiah($product['max_amount'])) ?></div>
                                    </td>
                                    <td>
                                        <?= esc($formatPercent($product['interest_rate'])) ?>
                                    </td>
                                    <td>
                                        <?= esc($product['interest_method'] === 'flat'
                                            ? 'Flat'
                                            : 'Efektif/Anuitas') ?>
                                    </td>
                                    <td>
                                        <?= esc($product['min_term_months']) ?>
                                        –
                                        <?= esc($product['max_term_months']) ?> bulan
                                    </td>
                                    <td>
                                        <?php if ((int) $product['is_active'] === 1) : ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else : ?>
                                            <span class="badge bg-secondary">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="<?= site_url('loan-products/' . $product['id'] . '/edit') ?>" class="btn btn-sm btn-outline-primary">
                                            Edit
                                        </a>

                                        <form action="<?= site_url('loan-products/' . $product['id'] . '/toggle') ?>" method="post" class="d-inline" onsubmit="return confirm('Ubah status produk pinjaman ini?')">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                <?= (int) $product['is_active'] === 1
                                                    ? 'Nonaktifkan'
                                                    : 'Aktifkan' ?>
                                            </button>
                                        </form>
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