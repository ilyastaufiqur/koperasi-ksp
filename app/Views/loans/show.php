<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<?php

$formatRupiah = static function ($amount): string {
    return 'Rp ' . number_format((float) ($amount ?? 0), 2, ',', '.');
};

$status = (string) ($loan['status'] ?? 'draft');

$permissions = session()->get('permissions') ?? [];
$roles = session()->get('roles') ?? [];

if (!is_array($permissions)) {
    $permissions = [];
}

if (!is_array($roles)) {
    $roles = [$roles];
}

$userId = (int) session()->get('user_id');
$createdBy = (int) ($loan['created_by'] ?? 0);

$isManager = in_array('manager', $roles, true);

$canApprove = $isManager
    && in_array('loans.approve', $permissions, true);

$canSubmit = $status === 'draft'
    && $createdBy === $userId;

$canDecide = $status === 'submitted'
    && $canApprove
    && $createdBy !== $userId;

$statusColor = match ($status) {
    'approved' => 'success',
    'rejected' => 'danger',
    'submitted' => 'warning',
    default => 'secondary',
};

$approval = is_array($approval ?? null) ? $approval : [];

?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Detail Pengajuan Pinjaman</h4>
            <p class="text-muted mb-0">
                Nomor pengajuan #<?= (int) ($loan['id'] ?? 0) ?>
            </p>
        </div>

        <a href="<?= site_url('loans') ?>" class="btn btn-outline-secondary">
            Kembali
        </a>
    </div>

    <?php if ($success = session()->getFlashdata('success')) : ?>
        <div class="alert alert-success"><?= esc($success) ?></div>
    <?php endif ?>

    <?php if ($error = session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger"><?= esc($error) ?></div>
    <?php endif ?>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h5 class="mb-3">Informasi Pinjaman</h5>

                    <table class="table">
                        <tbody>
                            <tr>
                                <th width="35%">Anggota</th>
                                <td><?= esc($loan['member_name'] ?? '-') ?></td>
                            </tr>

                            <tr>
                                <th>Produk</th>
                                <td><?= esc($loan['product_name'] ?? '-') ?></td>
                            </tr>

                            <tr>
                                <th>Nominal</th>
                                <td><?= esc($formatRupiah($loan['applied_amount'] ?? 0)) ?></td>
                            </tr>

                            <tr>
                                <th>Suku Bunga</th>
                                <td><?= esc($loan['interest_rate'] ?? '0') ?>% per bulan</td>
                            </tr>

                            <tr>
                                <th>Metode Bunga</th>
                                <td><?= esc(ucfirst((string) ($loan['interest_method'] ?? '-'))) ?></td>
                            </tr>

                            <tr>
                                <th>Tenor</th>
                                <td><?= (int) ($loan['term_months'] ?? 0) ?> bulan</td>
                            </tr>

                            <tr>
                                <th>Tanggal Pengajuan</th>
                                <td><?= esc($loan['application_date'] ?? '-') ?></td>
                            </tr>

                            <tr>
                                <th>Tujuan</th>
                                <td><?= nl2br(esc($loan['purpose'] ?? '-')) ?></td>
                            </tr>

                            <tr>
                                <th>Diajukan Oleh</th>
                                <td><?= esc($loan['applicant_username'] ?? '-') ?></td>
                            </tr>

                            <tr>
                                <th>Status</th>
                                <td>
                                    <span class="badge text-bg-<?= esc($statusColor) ?>">
                                        <?= esc(ucfirst($status)) ?>
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <?php if ($approval !== []) : ?>
                        <hr>

                        <h6>Riwayat Keputusan Manager</h6>

                        <p class="mb-1">
                            Keputusan:
                            <strong>
                                <?= esc(ucfirst((string) ($approval['decision'] ?? '-'))) ?>
                            </strong>
                        </p>

                        <p class="mb-1">
                            Diputuskan oleh:
                            <?= esc($approval['reviewer_username'] ?? '-') ?>
                        </p>

                        <p class="mb-1">
                            Catatan:
                            <?= esc($approval['notes'] ?? '-') ?>
                        </p>

                        <p class="text-muted mb-0">
                            Waktu:
                            <?= esc($approval['reviewed_at'] ?? '-') ?>
                        </p>
                    <?php endif ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h5 class="mb-3">Tindakan</h5>

                    <?php if ($canSubmit) : ?>

                        <form method="post" action="<?= site_url('loans/' . (int) $loan['id'] . '/submit') ?>" onsubmit="return confirm('Kirim pengajuan ini untuk persetujuan Manager?')">
                            <?= csrf_field() ?>

                            <button type="submit" class="btn btn-primary w-100">
                                Ajukan untuk Persetujuan
                            </button>
                        </form>

                    <?php elseif ($canDecide) : ?>

                        <form method="post" action="<?= site_url('loans/' . (int) $loan['id'] . '/decision') ?>" id="decisionForm">
                            <?= csrf_field() ?>

                            <div class="mb-3">
                                <label for="decisionNotes" class="form-label">
                                    Catatan / Alasan
                                </label>

                                <textarea name="notes" id="decisionNotes" class="form-control" rows="4" maxlength="1000" placeholder="Alasan penolakan wajib diisi jika menolak"></textarea>
                            </div>

                            <button type="submit" name="decision" value="approved" class="btn btn-success w-100 mb-2" onclick="return confirm('Setujui pengajuan pinjaman ini?')">
                                Setujui Pinjaman
                            </button>

                            <button type="submit" name="decision" value="rejected" class="btn btn-danger w-100" onclick="
                                    const notes = document.getElementById('decisionNotes');

                                    if (!notes.value.trim()) {
                                        alert('Alasan penolakan wajib diisi.');
                                        notes.focus();
                                        return false;
                                    }

                                    return confirm('Tolak pengajuan pinjaman ini?');
                                ">
                                Tolak Pinjaman
                            </button>
                        </form>

                    <?php else : ?>

                        <p class="text-muted mb-0">
                            Tidak ada tindakan yang tersedia untuk akun atau status pengajuan ini.
                        </p>

                    <?php endif ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>