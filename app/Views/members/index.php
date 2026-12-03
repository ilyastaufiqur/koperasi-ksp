<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>Data Anggota<?= $this->endSection() ?>
<?= $this->section('page_title') ?>Data Anggota<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Data Anggota</h4>
        <p class="text-secondary mb-0">Kelola data dan status keanggotaan koperasi.</p>
    </div>
    <a href="<?= site_url('members/new') ?>" class="btn btn-primary px-3">
        <i class="bi bi-plus-lg me-1"></i> Tambah Anggota
    </a>
</div>

<div class="card content-card mb-4">
    <div class="card-body p-3">
        <form action="<?= site_url('members') ?>" method="get">
            <div class="row g-2 align-items-end">
                <div class="col-lg-7">
                    <label class="form-label fw-semibold small">Cari Anggota</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white">
                            <i class="bi bi-search text-secondary"></i>
                        </span>
                        <input type="search" name="q" class="form-control" placeholder="Nomor anggota, nama, NIK, atau telepon..." value="<?= esc($keyword ?? '') ?>">
                    </div>
                </div>

                <div class="col-lg-3">
                    <label class="form-label fw-semibold small">Status Anggota</label>
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="active" <?= ($statusFilter ?? '') === 'active' ? 'selected' : '' ?>>Aktif</option>
                        <option value="inactive" <?= ($statusFilter ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                        <option value="suspended" <?= ($statusFilter ?? '') === 'suspended' ? 'selected' : '' ?>>Ditangguhkan</option>
                    </select>
                </div>

                <div class="col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                    <a href="<?= site_url('members') ?>" class="btn btn-light border" title="Reset">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card content-card">
    <div class="card-header bg-white border-0 p-4 pb-2">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h6 class="fw-bold mb-1">Daftar Anggota</h6>
                <p class="text-secondary small mb-0">
                    <?= count($members) ?> data pada halaman ini
                </p>
            </div>
            <span class="badge bg-primary-subtle text-primary px-3 py-2">
                Data Anggota
            </span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th class="ps-4">No.</th>
                    <th>Nomor Anggota</th>
                    <th>Nama Anggota</th>
                    <th>Telepon</th>
                    <th>Tanggal Bergabung</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($members)) : ?>
                    <?php foreach ($members as $index => $member) : ?>
                        <tr>
                            <td class="ps-4"><?= esc((string) ($index + 1)) ?></td>
                            <td class="fw-semibold text-primary">
                                <?= esc($member['member_no']) ?>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">
                                    <?= esc($member['full_name']) ?>
                                </div>
                                <small class="text-secondary">
                                    <?= esc($member['email'] ?? '-') ?>
                                </small>
                            </td>
                            <td><?= esc($member['phone'] ?: '-') ?></td>
                            <td>
                                <?= !empty($member['joined_at'])
                                    ? esc(date('d/m/Y', strtotime($member['joined_at'])))
                                    : '-' ?>
                            </td>
                            <td>
                                <?php
                                $status = $member['status'] ?? '';
                                $badgeClass = match ($status) {
                                    'active' => 'bg-success-subtle text-success',
                                    'inactive' => 'bg-secondary-subtle text-secondary',
                                    'suspended' => 'bg-warning-subtle text-warning-emphasis',
                                    default => 'bg-light text-dark',
                                };
                                $statusLabel = match ($status) {
                                    'active' => 'Aktif',
                                    'inactive' => 'Nonaktif',
                                    'suspended' => 'Ditangguhkan',
                                    default => ucfirst($status),
                                };
                                ?>
                                <span class="badge <?= esc($badgeClass) ?> px-2 py-2">
                                    <?= esc($statusLabel) ?>
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= site_url('members/' . $member['id']) ?>" class="btn btn-sm btn-light border" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="<?= site_url('members/' . $member['id'] . '/edit') ?>" class="btn btn-sm btn-light border" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <i class="bi bi-people text-secondary fs-2"></i>
                            <p class="fw-semibold mt-2 mb-1">Data anggota tidak ditemukan</p>
                            <small class="text-secondary">Ubah kata kunci atau filter pencarian.</small>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-secondary">Menampilkan hasil pencarian anggota</small>
        <?= $pager->links('members', 'default_full') ?>
    </div>
</div>

<?= $this->endSection() ?>