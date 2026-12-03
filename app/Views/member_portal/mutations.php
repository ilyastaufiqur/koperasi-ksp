<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<?php $money = static fn ($val): string => 'Rp ' . number_format((float) $val, 2, ',', '.'); ?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-0">Mutasi Simpanan Pribadi</h4>
            <small class="text-muted"><?= esc($member['member_no'] . ' - ' . $member['full_name']) ?></small>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-primary btn-sm">
                <i class="bi bi-printer me-1"></i> Cetak Mutasi
            </button>
            <a href="<?= site_url('member-portal') ?>" class="btn btn-secondary btn-sm">Kembali</a>
        </div>
    </div>

    <form method="get" class="row g-2 mb-3 d-print-none">
        <div class="col-md-3">
            <input type="date" name="start_date" value="<?= esc($startDate) ?>" class="form-control">
        </div>
        <div class="col-md-3">
            <input type="date" name="end_date" value="<?= esc($endDate) ?>" class="form-control">
        </div>

        <div class="col-md-4">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Tampilkan</button>
                <a href="<?= site_url('exports/member-mutations/excel?start_date=' . $startDate . '&end_date=' . $endDate) ?>" class="btn btn-success btn-sm">Export Excel</a>
                <a href="<?= site_url('exports/member-mutations/pdf?start_date=' . $startDate . '&end_date=' . $endDate) ?>" target="_blank" class="btn btn-danger btn-sm">Export PDF</a>
            </div>
        </div>


    </form>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>No. Transaksi</th>
                        <th>Rekening</th>
                        <th>Jenis Simpanan</th>
                        <th>Tipe</th>
                        <th class="text-end">Nominal</th>
                        <th>Keterangan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($mutations)) : ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Tidak ada mutasi pada rentang tanggal ini.</td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($mutations as $m) : ?>
                            <tr>
                                <td><?= esc($m['transaction_date']) ?></td>
                                <td><?= esc($m['transaction_no']) ?></td>
                                <td><?= esc($m['account_no']) ?></td>
                                <td><?= esc($m['savings_type_name']) ?></td>
                                <td><?= $m['transaction_type'] === 'deposit' ? 'Setoran' : 'Penarikan' ?></td>
                                <td class="text-end fw-semibold"><?= esc($money($m['amount'])) ?></td>
                                <td><?= esc($m['description'] ?? '-') ?></td>
                                <td><?= strtoupper(esc($m['status'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>