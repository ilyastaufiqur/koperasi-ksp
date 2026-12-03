<?php
$title = 'Detail Anggota';
$member = $member ?? [];

$statusConfig = [
    'active' => ['Aktif', 'success'],
    'inactive' => ['Nonaktif', 'secondary'],
    'suspended' => ['Ditangguhkan', 'warning'],
];

$status = $member['status'] ?? 'inactive';
[$statusLabel, $statusColor] = $statusConfig[$status]
    ?? ['Tidak diketahui', 'secondary'];

$statusHistories = $statusHistories ?? [];
?>

<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Detail Anggota</h1>
        <p class="text-secondary small mb-0">
            Informasi lengkap dan riwayat keanggotaan koperasi.
        </p>
    </div>

    <div class="d-flex gap-2">
        <a href="<?= site_url('members') ?>" class="btn btn-light border">
            <i class="bi bi-arrow-left me-2"></i>Kembali
        </a>
        <a href="<?= site_url('members/' . $member['id'] . '/edit') ?>" class="btn btn-primary">
            <i class="bi bi-pencil me-2"></i>Edit Anggota
        </a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="rounded-circle bg-primary bg-opacity-10 text-primary
                        d-flex align-items-center justify-content-center" style="width:70px;height:70px;font-size:28px;font-weight:700">
                <?= esc(strtoupper(substr($member['full_name'] ?? 'A', 0, 1))) ?>
            </div>

            <div class="flex-grow-1">
                <h2 class="h5 fw-bold mb-1">
                    <?= esc($member['full_name'] ?? '-') ?>
                </h2>
                <div class="text-secondary small">
                    <?= esc($member['member_no'] ?? '-') ?>
                </div>
                <div class="mt-2">
                    <span class="badge rounded-pill text-bg-<?= esc($statusColor) ?>">
                        <?= esc($statusLabel) ?>
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-xl-8">
        <div class="card mb-4">
            <div class="card-header">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-person-vcard text-primary me-2"></i>
                    Informasi Identitas
                </h2>
            </div>

            <div class="card-body p-4">
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="text-secondary small mb-1">Nomor Anggota</div>
                        <div class="fw-semibold"><?= esc($member['member_no'] ?? '-') ?></div>
                    </div>

                    <div class="col-md-6">
                        <div class="text-secondary small mb-1">NIK</div>
                        <div class="fw-semibold"><?= esc($member['nik'] ?? '-') ?></div>
                    </div>

                    <div class="col-md-6">
                        <div class="text-secondary small mb-1">Nama Lengkap</div>
                        <div class="fw-semibold"><?= esc($member['full_name'] ?? '-') ?></div>
                    </div>

                    <div class="col-md-6">
                        <div class="text-secondary small mb-1">Jenis Kelamin</div>
                        <div class="fw-semibold">
                            <?php
                            $gender = $member['gender'] ?? '';
                            echo esc(match ($gender) {
                                'L' => 'Laki-laki',
                                'P' => 'Perempuan',
                                default => '-',
                            });
                            ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="text-secondary small mb-1">Tempat Lahir</div>
                        <div class="fw-semibold"><?= esc($member['birth_place'] ?? '-') ?></div>
                    </div>

                    <div class="col-md-6">
                        <div class="text-secondary small mb-1">Tanggal Lahir</div>
                        <div class="fw-semibold">
                            <?= !empty($member['birth_date'])
                                ? esc(date('d F Y', strtotime($member['birth_date'])))
                                : '-' ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="text-secondary small mb-1">Pekerjaan</div>
                        <div class="fw-semibold"><?= esc($member['occupation'] ?? '-') ?></div>
                    </div>

                    <div class="col-md-6">
                        <div class="text-secondary small mb-1">Tanggal Bergabung</div>
                        <div class="fw-semibold">
                            <?= !empty($member['joined_at'])
                                ? esc(date('d F Y', strtotime($member['joined_at'])))
                                : '-' ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-telephone text-primary me-2"></i>
                    Informasi Kontak
                </h2>
            </div>

            <div class="card-body p-4">
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="text-secondary small mb-1">Nomor Telepon</div>
                        <div class="fw-semibold"><?= esc($member['phone'] ?? '-') ?></div>
                    </div>

                    <div class="col-md-6">
                        <div class="text-secondary small mb-1">Email</div>
                        <div class="fw-semibold"><?= esc($member['email'] ?? '-') ?></div>
                    </div>

                    <div class="col-12">
                        <div class="text-secondary small mb-1">Alamat</div>
                        <div class="fw-semibold" style="white-space:pre-line"><?= esc($member['address'] ?? '-') ?></div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($member['notes'])) : ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="h6 fw-bold mb-0">
                        <i class="bi bi-sticky text-primary me-2"></i>
                        Catatan
                    </h2>
                </div>
                <div class="card-body p-4">
                    <div style="white-space:pre-line"><?= esc($member['notes']) ?></div>
                </div>
            </div>
        <?php endif; ?>

    </div>

    <div class="col-12 col-xl-4">
        <div class="card mb-4">
            <div class="card-header">
                <h2 class="h6 fw-bold mb-0">Informasi Sistem</h2>
            </div>

            <div class="card-body p-4">
                <div class="mb-3">
                    <div class="text-secondary small mb-1">ID Anggota</div>
                    <div class="fw-semibold">#<?= esc($member['id'] ?? '-') ?></div>
                </div>

                <div class="mb-3">
                    <div class="text-secondary small mb-1">Dibuat Pada</div>
                    <div class="fw-semibold">
                        <?= !empty($member['created_at'])
                            ? esc(date('d/m/Y H:i', strtotime($member['created_at'])))
                            : '-' ?>
                    </div>
                </div>

                <div>
                    <div class="text-secondary small mb-1">Terakhir Diperbarui</div>
                    <div class="fw-semibold">
                        <?= !empty($member['updated_at'])
                            ? esc(date('d/m/Y H:i', strtotime($member['updated_at'])))
                            : '-' ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->include('members/partials/status-history') ?>

<?= $this->endSection() ?>