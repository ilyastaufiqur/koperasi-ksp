<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<div class="container-fluid py-3">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h4 class="mb-1">Manajemen Pengguna</h4>
            <p class="text-muted mb-0">
                Pengelolaan akun dan hak akses sistem koperasi.
            </p>
        </div>

        <a href="<?= site_url('users/create') ?>" class="btn btn-primary">
            <i class="bi bi-person-plus me-1"></i>
            Tambah Pengguna
        </a>
    </div>

    <?php if ($success = session()->getFlashdata('success')) : ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= esc($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif ?>

    <?php if ($error = session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= esc($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <form method="get" action="<?= site_url('users') ?>" class="row g-2 mb-4">
                <div class="col-md-5">
                    <input type="text" name="q" class="form-control" placeholder="Cari username, email, atau nama anggota..." value="<?= esc($keyword) ?>">
                </div>

                <div class="col-auto">
                    <button class="btn btn-outline-primary">
                        <i class="bi bi-search me-1"></i> Cari
                    </button>
                </div>

                <div class="col-auto">
                    <a href="<?= site_url('users') ?>" class="btn btn-light">
                        Reset
                    </a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 25%">Pengguna</th>
                            <th>Anggota</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($users)) : ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="bi bi-people fs-2 d-block mb-2"></i>
                                    Belum ada data pengguna.
                                </td>
                            </tr>
                        <?php endif ?>

                        <?php foreach ($users as $item) : ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold">
                                        <?= esc($item['username']) ?>
                                    </div>
                                    <small class="text-muted">
                                        <?= esc($item['email']) ?>
                                    </small>
                                </td>

                                <td>
                                    <?= esc($item['member_name'] ?? '—') ?>
                                </td>

                                <td>
                                    <?php foreach ($item['roles'] as $role) : ?>
                                        <span class="badge bg-light text-dark border me-1">
                                            <?= esc($role['name']) ?>
                                        </span>
                                    <?php endforeach ?>
                                </td>

                                <td>
                                    <?php if ((int) $item['is_active'] === 1) : ?>
                                        <span class="badge bg-success-subtle text-success">
                                            Aktif
                                        </span>
                                    <?php else : ?>
                                        <span class="badge bg-secondary-subtle text-secondary">
                                            Nonaktif
                                        </span>
                                    <?php endif ?>
                                </td>

                                <td class="text-end">
                                    <a href="<?= site_url('users/' . $item['id'] . '/edit') ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil-square me-1"></i>
                                        Edit
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

<?= $this->endSection() ?>