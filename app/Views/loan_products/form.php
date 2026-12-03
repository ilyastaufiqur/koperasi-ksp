<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<?php

$isEdit = !empty($product);

$action = $isEdit
    ? site_url('loan-products/' . $product['id'])
    : site_url('loan-products');

$errors = session()->getFlashdata('errors') ?? [];

$formatMoneyInput = static function ($amount): string {
    $formatted = number_format((float) ($amount ?? 0), 2, ',', '.');

    return rtrim(rtrim($formatted, '0'), ',');
};

$formatPercentInput = static function ($rate): string {
    $formatted = number_format((float) ($rate ?? 0), 6, '.', '');

    return rtrim(rtrim($formatted, '0'), '.') ?: '0';
};

$value = static function (
    string $field,
    string $type = 'text',
    mixed $default = ''
) use ($product, $formatMoneyInput, $formatPercentInput): string {
    $rawValue = old($field, $product[$field] ?? $default);

    if ($rawValue === null || $rawValue === '') {
        return (string) $default;
    }

    return match ($type) {
        'money' => $formatMoneyInput($rawValue),
        'percent' => $formatPercentInput($rawValue),
        default => (string) $rawValue,
    };
};

?>

<div class="container-fluid">
    <div class="mb-4">
        <h4 class="mb-1">
            <?= esc($isEdit ? 'Edit Produk Pinjaman' : 'Tambah Produk Pinjaman') ?>
        </h4>
        <p class="text-muted mb-0">
            Atur ketentuan produk pinjaman koperasi.
        </p>
    </div>

    <?php if (!empty($errors)) : ?>
        <div class="alert alert-danger">
            <strong>Periksa kembali data berikut:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($errors as $message) : ?>
                    <li><?= esc($message) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="<?= esc($action) ?>" method="post" id="loanProductForm">
        <?= csrf_field() ?>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <strong>Informasi Produk</strong>
            </div>

            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Kode Produk *</label>
                        <input type="text" name="code" class="form-control" maxlength="30" value="<?= esc($value('code')) ?>" required>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label">Nama Produk *</label>
                        <input type="text" name="name" class="form-control" maxlength="100" value="<?= esc($value('name')) ?>" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" class="form-control" rows="3"><?= esc($value('description')) ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <strong>Ketentuan Pinjaman</strong>
            </div>

            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Plafon Minimum (Rp) *</label>
                        <input type="text" name="min_amount" class="form-control money-input" inputmode="decimal" data-money value="<?= esc($value('min_amount', 'money', '0')) ?>" placeholder="Contoh: 1.000.000" required>
                        <small class="text-muted">
                            Pemisah ribuan otomatis.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Plafon Maksimum (Rp) *</label>
                        <input type="text" name="max_amount" class="form-control money-input" inputmode="decimal" data-money value="<?= esc($value('max_amount', 'money')) ?>" placeholder="Contoh: 25.000.000" required>
                        <small class="text-muted">
                            Pemisah ribuan otomatis.
                        </small>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Suku Bunga (%) *</label>
                        <input type="number" name="interest_rate" class="form-control" min="0" step="0.000001" value="<?= esc($value('interest_rate', 'percent')) ?>" required>
                        <small class="text-muted">
                            Persentase per bulan. Contoh: 1.5
                        </small>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Metode Bunga *</label>
                        <select name="interest_method" class="form-select" required>
                            <option value="flat" <?= $value('interest_method') === 'flat' ? 'selected' : '' ?>>
                                Flat
                            </option>

                            <option value="effective" <?= $value('interest_method') === 'effective' ? 'selected' : '' ?>>
                                Efektif / Anuitas
                            </option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Biaya Administrasi (Rp) *</label>
                        <input type="text" name="admin_fee" class="form-control money-input" inputmode="decimal" data-money value="<?= esc($value('admin_fee', 'money', '0')) ?>" placeholder="Contoh: 25.000" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Tenor Minimum (Bulan) *</label>
                        <input type="number" name="min_term_months" class="form-control" min="1" max="120" value="<?= esc($value('min_term_months', 'text', '1')) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Tenor Maksimum (Bulan) *</label>
                        <input type="number" name="max_term_months" class="form-control" min="1" max="120" value="<?= esc($value('max_term_months')) ?>" required>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <strong>Ketentuan Denda Keterlambatan</strong>
            </div>

            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Denda Harian (%) *</label>
                        <input type="number" name="fine_rate_daily" class="form-control" min="0" step="0.000001" value="<?= esc($value('fine_rate_daily', 'percent', '0')) ?>" required>
                        <small class="text-muted">
                            Contoh: 0.1 berarti 0,1% per hari.
                        </small>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Masa Tenggang (Hari) *</label>
                        <input type="number" name="fine_grace_days" class="form-control" min="0" max="365" value="<?= esc($value('fine_grace_days', 'text', '0')) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Batas Maksimum Denda (%) *</label>
                        <input type="number" name="fine_cap_percent" class="form-control" min="0" step="0.000001" value="<?= esc($value('fine_cap_percent', 'percent', '0')) ?>" required>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="<?= site_url('loan-products') ?>" class="btn btn-light">
                Batal
            </a>

            <button type="submit" class="btn btn-primary">
                <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Produk' ?>
            </button>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('loanProductForm');
        const moneyInputs = document.querySelectorAll('[data-money]');

        function formatRupiahInput(value) {
            let raw = String(value).replace(/[^\d,]/g, '');

            const parts = raw.split(',');
            let integer = parts[0] || '';
            const decimal = parts.length > 1 ?
                ',' + parts[1].slice(0, 2) :
                '';

            integer = integer.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

            return integer + decimal;
        }

        moneyInputs.forEach(function(input) {
            input.value = formatRupiahInput(input.value);

            input.addEventListener('input', function() {
                input.value = formatRupiahInput(input.value);
            });
        });

        if (form) {
            form.addEventListener('submit', function() {
                moneyInputs.forEach(function(input) {
                    input.value = input.value
                        .replace(/\./g, '')
                        .replace(',', '.');
                });
            });
        }
    });
</script>

<?= $this->endSection() ?>