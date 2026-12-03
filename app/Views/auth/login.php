<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>

<div class="card shadow-sm border-0 rounded-4" style="width:100%;max-width:420px">
    <div class="card-body p-4 p-md-5">
        <div class="text-center mb-4">
            <h3 class="fw-bold">Koperasi KSP</h3>
            <p class="text-secondary mb-0">
                Sistem Informasi Koperasi Simpan Pinjam
            </p>
        </div>

        <?php if (isset($error)) : ?>
            <div class="alert alert-danger"><?= esc($error) ?></div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('success')) : ?>
            <div class="alert alert-success">
                <?= esc(session()->getFlashdata('success')) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($validation)) : ?>
            <div class="alert alert-danger">
                <?= $validation->listErrors() ?>
            </div>
        <?php endif; ?>

        <form action="<?= site_url('login') ?>" method="post">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label">Username atau Email</label>
                <input type="text" name="identity" class="form-control form-control-lg" value="<?= esc(old('identity') ?? '') ?>" autocomplete="username" required autofocus>
            </div>

            <div class="mb-4">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control form-control-lg" autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-100">
                Masuk
            </button>
        </form>
        <?php if (filter_var(env('APP_DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN)) : ?>

            <div class="mt-4 pt-3 border-top">
                <div class="text-center text-secondary small mb-2">
                    <i class="bi bi-lightning-charge-fill text-warning"></i> Akses Cepat Mode Demo (1-Klik)
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <form action="<?= site_url('login/demo/admin') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-dark btn-sm w-100">
                                <i class="bi bi-shield-lock me-1"></i> Admin
                            </button>
                        </form>
                    </div>
                    <div class="col-6">
                        <form action="<?= site_url('login/demo/manager') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-primary btn-sm w-100">
                                <i class="bi bi-person-check me-1"></i> Ketua / Manajer
                            </button>
                        </form>
                    </div>
                    <div class="col-6">
                        <form action="<?= site_url('login/demo/teller') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-success btn-sm w-100">
                                <i class="bi bi-cash-coin me-1"></i> Teller / Kasir
                            </button>
                        </form>
                    </div>
                    <div class="col-6">
                        <form action="<?= site_url('login/demo/member') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-info btn-sm w-100">
                                <i class="bi bi-person-badge me-1"></i> Anggota
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="text-center mt-4">
            <small class="text-secondary">
                &copy; <?= date('Y') ?> Koperasi Simpan Pinjam
            </small>
        </div>
    </div>
</div>

<?= $this->endSection() ?>