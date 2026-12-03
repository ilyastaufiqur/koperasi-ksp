<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<?php
$isEdit = $user !== null;
$selectedRole = old(
    'role_id',
    $isEdit ? ($user['roles'][0]['id'] ?? '') : ''
);
$selectedMember = old(
    'member_id',
    $isEdit ? ($user['member_id'] ?? '') : ''
);
?>

<div class="container-fluid py-3">

    <div class="mb-4">
        <a href="<?= site_url('users') ?>" class="text-decoration-none">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>

        <h4 class="mt-3 mb-1"><?= esc($title) ?></h4>
        <p class="text-muted mb-0">
            Lengkapi informasi akun dan hak akses pengguna.
        </p>
    </div>

    <?php if ($errors = session()->getFlashdata('errors')) : ?>
        <div class="alert alert-danger">
            <strong>Periksa kembali data berikut:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($errors as $message) : ?>
                    <li><?= esc($message) ?></li>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endif ?>

    <?php if ($error = session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger">
            <?= esc($error) ?>
        </div>
    <?php endif ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form method="post" action="<?= $isEdit
                                            ? site_url('users/' . $user['id'])
                                            : site_url('users') ?>">
                <?= csrf_field() ?>

                <?php if ($isEdit) : ?>
                    <input type="hidden" name="_method" value="PUT">
                <?php endif ?>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">
                            Username <span class="text-danger">*</span>
                        </label>

                        <input type="text" name="username" class="form-control" maxlength="50" required value="<?= esc(old('username', $user['username'] ?? '')) ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            Email <span class="text-danger">*</span>
                        </label>

                        <input type="email" name="email" class="form-control" maxlength="150" required value="<?= esc(old('email', $user['email'] ?? '')) ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            <?= $isEdit ? 'Password Baru' : 'Password' ?>

                            <?php if (!$isEdit) : ?>
                                <span class="text-danger">*</span>
                            <?php endif ?>
                        </label>

                        <input type="password" name="password" class="form-control" minlength="10" maxlength="72" autocomplete="new-password" <?= $isEdit ? '' : 'required' ?>>

                        <small class="text-muted">
                            <?= $isEdit
                                ? 'Kosongkan jika password tidak ingin diubah.'
                                : 'Minimal 10 karakter.' ?>
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            Role <span class="text-danger">*</span>
                        </label>

                        <select name="role_id" class="form-select" required>
                            <option value="">Pilih Role</option>

                            <?php foreach ($roles as $role) : ?>
                                <option value="<?= esc($role['id']) ?>" <?= (string) $selectedRole === (string) $role['id']
                                                                            ? 'selected'
                                                                            : '' ?>>
                                    <?= esc($role['name']) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            Hubungkan dengan Anggota
                        </label>

                        <select name="member_id" class="form-select">
                            <option value="">Tidak terhubung</option>

                            <?php foreach ($members as $member) : ?>
                                <option value="<?= esc($member['id']) ?>" <?= (string) $selectedMember === (string) $member['id']
                                                                                ? 'selected'
                                                                                : '' ?>>
                                    <?= esc(
                                        $member['member_no']
                                            ?? $member['member_number']
                                            ?? $member['id']
                                    ) ?>
                                    -
                                    <?= esc($member['full_name']) ?>
                                </option>
                            <?php endforeach ?>
                        </select>

                        <small class="text-muted">
                            Wajib diisi untuk role Member.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Status Akun</label>

                        <select name="is_active" class="form-select">
                            <option value="1" <?= (string) old(
                                                    'is_active',
                                                    $user['is_active'] ?? '1'
                                                ) === '1' ? 'selected' : '' ?>>
                                Aktif
                            </option>

                            <option value="0" <?= (string) old(
                                                    'is_active',
                                                    $user['is_active'] ?? '1'
                                                ) === '0' ? 'selected' : '' ?>>
                                Nonaktif
                            </option>
                        </select>
                    </div>

                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">
                    <a href="<?= site_url('users') ?>" class="btn btn-light">
                        Batal
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        Simpan Pengguna
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>