<?php
$isEdit = isset($member) && !empty($member['id']);
$title = $isEdit ? 'Edit Anggota' : 'Tambah Anggota';
$member = $member ?? [];

$field = static function (string $name, mixed $default = '') use ($member): string {
    return (string) old($name, $member[$name] ?? $default);
};

$errors = session()->getFlashdata('errors') ?? [];
?>

<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1"><?= esc($title) ?></h1>
        <p class="text-secondary small mb-0">
            <?= $isEdit
                ? 'Perbarui informasi anggota koperasi.'
                : 'Lengkapi formulir untuk mendaftarkan anggota baru.' ?>
        </p>
    </div>

    <a href="<?= site_url('members') ?>" class="btn btn-light border">
        <i class="bi bi-arrow-left me-2"></i>Kembali
    </a>
</div>

<?php if (isset($validation) && $validation->getErrors()) : ?>
    <div class="alert alert-danger">
        <div class="fw-semibold mb-1">
            <i class="bi bi-exclamation-circle me-2"></i>Periksa kembali data berikut:
        </div>
        <ul class="mb-0 ps-4">
            <?php foreach ($validation->getErrors() as $error) : ?>
                <li><?= esc($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (is_array($errors) && $errors !== []) : ?>
    <div class="alert alert-danger">
        <div class="fw-semibold mb-1">Periksa kembali data berikut:</div>
        <ul class="mb-0 ps-4">
            <?php foreach ($errors as $error) : ?>
                <li><?= esc($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form action="<?= $isEdit
                    ? site_url('members/' . $member['id'])
                    : site_url('members') ?>" method="post">
    <?= csrf_field() ?>

    <?php if ($isEdit) : ?>
        <input type="hidden" name="_method" value="PUT">
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-12 col-xl-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="h6 fw-bold mb-0">
                        <i class="bi bi-person-vcard me-2 text-primary"></i>
                        Informasi Identitas
                    </h2>
                </div>

                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">
                                Nomor Anggota
                            </label>
                            <?php if ($isEdit) : ?>
                                <input type="text" class="form-control" value="<?= esc($member['member_no'] ?? '') ?>" readonly>
                            <?php else : ?>
                                <input type="text" class="form-control" value="Dibuat otomatis oleh sistem" readonly>
                            <?php endif; ?>
                            <div class="form-text">
                                Nomor anggota dibuat otomatis oleh sistem.
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="nik" class="form-label fw-semibold">NIK</label>
                            <input type="text" name="nik" id="nik" class="form-control" maxlength="30" value="<?= esc($field('nik')) ?>" placeholder="Masukkan NIK">
                        </div>

                        <div class="col-12">
                            <label for="full_name" class="form-label fw-semibold">
                                Nama Lengkap <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="full_name" id="full_name" class="form-control" required maxlength="150" value="<?= esc($field('full_name')) ?>" placeholder="Masukkan nama lengkap">
                        </div>

                        <div class="col-md-6">
                            <label for="gender" class="form-label fw-semibold">
                                Jenis Kelamin <span class="text-danger">*</span>
                            </label>
                            <select name="gender" id="gender" class="form-select" required>
                                <option value="">Pilih jenis kelamin</option>
                                <option value="L" <?= $field('gender') === 'L' ? 'selected' : '' ?>>
                                    Laki-laki
                                </option>
                                <option value="P" <?= $field('gender') === 'P' ? 'selected' : '' ?>>
                                    Perempuan
                                </option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="birth_place" class="form-label fw-semibold">
                                Tempat Lahir
                            </label>
                            <input type="text" name="birth_place" id="birth_place" class="form-control" value="<?= esc($field('birth_place')) ?>" placeholder="Kota kelahiran">
                        </div>

                        <div class="col-md-6">
                            <label for="birth_date" class="form-label fw-semibold">
                                Tanggal Lahir
                            </label>
                            <input type="date" name="birth_date" id="birth_date" class="form-control" value="<?= esc($field('birth_date')) ?>">
                        </div>

                        <div class="col-md-6">
                            <label for="occupation" class="form-label fw-semibold">
                                Pekerjaan
                            </label>
                            <input type="text" name="occupation" id="occupation" class="form-control" value="<?= esc($field('occupation')) ?>" placeholder="Pekerjaan anggota">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="h6 fw-bold mb-0">
                        <i class="bi bi-telephone me-2 text-primary"></i>
                        Informasi Kontak
                    </h2>
                </div>

                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="phone" class="form-label fw-semibold">
                                Nomor Telepon
                            </label>
                            <input type="text" name="phone" id="phone" class="form-control" maxlength="30" value="<?= esc($field('phone')) ?>" placeholder="08xxxxxxxxxx">
                        </div>

                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold">
                                Email
                            </label>
                            <input type="email" name="email" id="email" class="form-control" maxlength="150" value="<?= esc($field('email')) ?>" placeholder="nama@email.com">
                        </div>

                        <div class="col-12">
                            <label for="address" class="form-label fw-semibold">
                                Alamat Lengkap
                            </label>
                            <textarea name="address" id="address" class="form-control" rows="3" placeholder="Masukkan alamat lengkap"><?= esc($field('address')) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="h6 fw-bold mb-0">
                        <i class="bi bi-gear me-2 text-primary"></i>
                        Informasi Keanggotaan
                    </h2>
                </div>

                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="joined_at" class="form-label fw-semibold">
                                Tanggal Bergabung <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="joined_at" id="joined_at" class="form-control" required value="<?= esc($field('joined_at', date('Y-m-d'))) ?>">
                        </div>

                        <div class="col-md-6">
                            <label for="status" class="form-label fw-semibold">
                                Status Anggota <span class="text-danger">*</span>
                            </label>
                            <select name="status" id="status" class="form-select" required>
                                <?php
                                $currentStatus = $field('status', 'active');
                                ?>
                                <option value="active" <?= $currentStatus === 'active' ? 'selected' : '' ?>>
                                    Aktif
                                </option>
                                <option value="inactive" <?= $currentStatus === 'inactive' ? 'selected' : '' ?>>
                                    Nonaktif
                                </option>
                                <option value="suspended" <?= $currentStatus === 'suspended' ? 'selected' : '' ?>>
                                    Ditangguhkan
                                </option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="notes" class="form-label fw-semibold">
                                Catatan
                            </label>
                            <textarea name="notes" id="notes" class="form-control" rows="3" placeholder="Catatan tambahan (opsional)"><?= esc($field('notes')) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mb-4">
                <a href="<?= site_url('members') ?>" class="btn btn-light border px-4">
                    Batal
                </a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check2-circle me-2"></i>
                    <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Anggota' ?>
                </button>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="card">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-info-circle text-primary fs-5"></i>
                        <h2 class="h6 fw-bold mb-0">Petunjuk Pengisian</h2>
                    </div>

                    <p class="text-secondary small">
                        Lengkapi informasi anggota dengan data yang benar dan sesuai
                        dokumen identitas.
                    </p>

                    <hr>

                    <div class="small mb-3">
                        <div class="fw-semibold mb-1">Data wajib diisi</div>
                        <div class="text-secondary">
                            Nama lengkap, jenis kelamin, dan tanggal bergabung.
                        </div>
                    </div>

                    <div class="small mb-3">
                        <div class="fw-semibold mb-1">Nomor anggota</div>
                        <div class="text-secondary">
                            Nomor anggota dibuat otomatis dan tidak dapat diubah
                            melalui formulir.
                        </div>
                    </div>

                    <div class="small">
                        <div class="fw-semibold mb-1">Status anggota</div>
                        <div class="text-secondary">
                            Perubahan status akan dicatat dalam riwayat keanggotaan
                            apabila pencatatan riwayat tersedia pada layanan aplikasi.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?= $this->endSection() ?>