<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="container-fluid py-4">
    <h4 class="mb-3">Laporan Laba Rugi / Sisa Hasil Usaha (SHU)</h4>

    <form method="get" class="row g-2 mb-4">
        <div class="col-md-3">
            <input type="date" name="start_date" value="<?= esc($startDate) ?>" class="form-control">
        </div>
        <div class="col-md-3">
            <input type="date" name="end_date" value="<?= esc($endDate) ?>" class="form-control">
        </div>
        <div class="col-md-4">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary text-nowrap">Tampilkan</button>
                <a href="<?= site_url('exports/shu/excel?start_date=' . $startDate . '&end_date=' . $endDate) ?>" class="btn btn-success">Excel</a>
                <a href="<?= site_url('exports/shu/pdf?start_date=' . $startDate . '&end_date=' . $endDate) ?>" target="_blank" class="btn btn-danger">PDF</a>
            </div>
        </div>

    </form>

    <div class="card shadow-sm">
        <div class="card-body">
            <h6 class="fw-bold text-primary mb-2">PENDAPATAN USAHA</h6>
            <table class="table table-sm table-bordered mb-4">
                <tbody>
                    <?php foreach ($report['revenues'] as $rev) : ?>
                        <tr>
                            <td style="width: 120px;"><strong><?= esc($rev['code']) ?></strong></td>
                            <td><?= esc($rev['name']) ?></td>
                            <td class="text-end" style="width: 220px;">Rp <?= number_format((float)$rev['amount'], 2, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="2" class="text-end">Total Pendapatan</td>
                        <td class="text-end">Rp <?= number_format((float)$report['total_revenue'], 2, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>

            <h6 class="fw-bold text-danger mb-2">BEBAN OPERASIONAL</h6>
            <table class="table table-sm table-bordered mb-4">
                <tbody>
                    <?php foreach ($report['expenses'] as $exp) : ?>
                        <tr>
                            <td style="width: 120px;"><strong><?= esc($exp['code']) ?></strong></td>
                            <td><?= esc($exp['name']) ?></td>
                            <td class="text-end" style="width: 220px;">Rp <?= number_format((float)$exp['amount'], 2, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="2" class="text-end">Total Beban</td>
                        <td class="text-end">Rp <?= number_format((float)$report['total_expense'], 2, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>

            <div class="alert <?= (float)$report['net_shu'] >= 0 ? 'alert-success' : 'alert-warning' ?> d-flex justify-content-between align-items-center mb-0">
                <span class="fw-bold fs-5">SISA HASIL USAHA (SHU) PERIODE BERJALAN</span>
                <span class="fw-bold fs-4">Rp <?= number_format((float)$report['net_shu'], 2, ',', '.') ?></span>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>