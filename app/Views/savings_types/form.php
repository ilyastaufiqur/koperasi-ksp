<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<?php
$isEdit = is_array($type);
$old = static function (string $field, mixed $default = '') use ($type): mixed {
    return old($field, $type[$field] ?? $default);
};
?>

<div class="container-fluid">
    <div class="mb-4">
        <a href="<?= site_url('savings-types') ?>" class="text-decoration-none">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
        <h4 class="mt-3 mb-1"><?= $isEdit ? 'Edit Jenis Simpanan' : 'Tambah Jenis Simpanan' ?></h4>
        <p class="text-muted mb-0">Lengkapi informasi jenis simpanan koperasi.</p>
    </div>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger">
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif ?>

    <?php if (session()->getFlashdata('errors')) : ?>
        <div class="alert alert-danger">
            <strong>Periksa kembali data berikut:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach (session()->getFlashdata('errors') as $error) : ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endif ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form method="post" action="<?= $isEdit
                                            ? site_url('savings-types/update/' . $type['id'])
                                            : site_url('savings-types/store') ?>">
                <?= csrf_field() ?>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Kode Simpanan <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control" maxlength="30" required value="<?= esc((string) $old('code')) ?>" placeholder="Contoh: SUKARELA">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Nama Simpanan <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" maxlength="100" required value="<?= esc((string) $old('name')) ?>" placeholder="Contoh: Simpanan Sukarela">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Keterangan jenis simpanan..."><?= esc((string) $old('description')) ?></textarea>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Simpanan Wajib?</label>
                        <select name="is_mandatory" class="form-select" required>
                            <option value="0" <?= (string) $old('is_mandatory', 0) === '0' ? 'selected' : '' ?>>
                                Tidak
                            </option>
                            <option value="1" <?= (string) $old('is_mandatory', 0) === '1' ? 'selected' : '' ?>>
                                Ya
                            </option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Dapat Ditarik?</label>
                        <select name="is_withdrawable" class="form-select" required>
                            <option value="0" <?= (string) $old('is_withdrawable', 0) === '0' ? 'selected' : '' ?>>
                                Tidak
                            </option>
                            <option value="1" <?= (string) $old('is_withdrawable', 0) === '1' ? 'selected' : '' ?>>
                                Ya
                            </option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="is_active" class="form-select" required>
                            <option value="1" <?= (string) $old('is_active', 1) === '1' ? 'selected' : '' ?>>
                                Aktif
                            </option>
                            <option value="0" <?= (string) $old('is_active', 1) === '0' ? 'selected' : '' ?>>
                                Nonaktif
                            </option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Urutan Tampilan</label>
                        <input type="number" name="sort_order" class="form-control" min="0" value="<?= esc((string) $old('sort_order', 0)) ?>">
                    </div>
                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">
                    <a href="<?= site_url('savings-types') ?>" class="btn btn-light">
                        Batal
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Jenis Simpanan' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>