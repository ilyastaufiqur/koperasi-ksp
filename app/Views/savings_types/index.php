<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="mb-1">Jenis Simpanan</h4>
            <p class="text-muted mb-0">Kelola jenis simpanan koperasi.</p>
        </div>

        <?php if (
            in_array('savings.manage', session()->get('permissions') ?? [], true)
            || in_array('admin', session()->get('roles') ?? [], true)
        ) : ?>
            <a href="<?= site_url('savings-types/create') ?>" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Tambah Jenis Simpanan
            </a>
        <?php endif ?>
    </div>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif ?>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="get" action="<?= site_url('savings-types') ?>" class="row g-3 mb-4">
                <div class="col-md-6">
                    <input type="text" name="keyword" class="form-control" placeholder="Cari kode atau nama simpanan..." value="<?= esc($filters['keyword']) ?>">
                </div>

                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="1" <?= $filters['status'] === '1' ? 'selected' : '' ?>>
                            Aktif
                        </option>
                        <option value="0" <?= $filters['status'] === '0' ? 'selected' : '' ?>>
                            Nonaktif
                        </option>
                    </select>
                </div>

                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search me-1"></i> Cari
                    </button>
                    <a href="<?= site_url('savings-types') ?>" class="btn btn-light">
                        Reset
                    </a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th width="60">No.</th>
                            <th>Kode</th>
                            <th>Nama Simpanan</th>
                            <th>Karakteristik</th>
                            <th>Urutan</th>
                            <th>Status</th>
                            <th width="160">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($types === []) : ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    Belum ada data jenis simpanan.
                                </td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($types as $index => $type) : ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <span class="fw-semibold">
                                            <?= esc($type['code']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= esc($type['name']) ?></div>
                                        <small class="text-muted">
                                            <?= esc($type['description'] ?? '-') ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?php if ((int) $type['is_mandatory'] === 1) : ?>
                                            <span class="badge bg-info-subtle text-info">
                                                Wajib
                                            </span>
                                        <?php else : ?>
                                            <span class="badge bg-light text-dark">
                                                Tidak wajib
                                            </span>
                                        <?php endif ?>

                                        <?php if ((int) $type['is_withdrawable'] === 1) : ?>
                                            <span class="badge bg-success-subtle text-success">
                                                Dapat ditarik
                                            </span>
                                        <?php else : ?>
                                            <span class="badge bg-warning-subtle text-warning">
                                                Tidak dapat ditarik
                                            </span>
                                        <?php endif ?>
                                    </td>
                                    <td><?= esc((string) $type['sort_order']) ?></td>
                                    <td>
                                        <?php if ((int) $type['is_active'] === 1) : ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else : ?>
                                            <span class="badge bg-secondary">Nonaktif</span>
                                        <?php endif ?>
                                    </td>
                                    <td>
                                        <?php if (
                                            in_array('savings.manage', session()->get('permissions') ?? [], true)
                                            || in_array('admin', session()->get('roles') ?? [], true)
                                        ) : ?>
                                            <div class="d-flex gap-2">
                                                <a href="<?= site_url('savings-types/edit/' . $type['id']) ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>

                                                <form method="post" action="<?= site_url('savings-types/toggle-status/' . $type['id']) ?>" onsubmit="return confirm('Yakin ingin mengubah status jenis simpanan ini?')">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Ubah status">
                                                        <i class="bi bi-power"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        <?php else : ?>
                                            <span class="text-muted">-</span>
                                        <?php endif ?>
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