<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Neraca Saldo (Trial Balance)</h4>
        <?php if ($report['is_balanced']) : ?>
            <span class="badge bg-success fs-6">STATUS: SEIMBANG (BALANCED)</span>
        <?php else : ?>
            <span class="badge bg-danger fs-6">PERINGATAN: TIDAK SEIMBANG!</span>
        <?php endif; ?>
    </div>

    <form method="get" class="row g-2 mb-4">
        <div class="col-md-3">
            <input type="date" name="start_date" value="<?= esc($startDate) ?>" class="form-control">
        </div>
        <div class="col-md-3">
            <input type="date" name="end_date" value="<?= esc($endDate) ?>" class="form-control">
        </div>
        <div class="col-md-4">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Tampilkan</button>
                <a href="<?= site_url('exports/trial-balance/excel?start_date=' . $startDate . '&end_date=' . $endDate) ?>" class="btn btn-success">Excel</a>
                <a href="<?= site_url('exports/trial-balance/pdf?start_date=' . $startDate . '&end_date=' . $endDate) ?>" target="_blank" class="btn btn-danger">PDF</a>
            </div>
        </div>


    </form>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light text-center">
                    <tr>
                        <th rowspan="2" class="align-middle">Kode</th>
                        <th rowspan="2" class="align-middle">Nama Akun</th>
                        <th colspan="2">Saldo Awal</th>
                        <th colspan="2">Mutasi Periode</th>
                        <th colspan="2">Saldo Akhir</th>
                    </tr>
                    <tr>
                        <th>Debit</th>
                        <th>Kredit</th>
                        <th>Debit</th>
                        <th>Kredit</th>
                        <th>Debit</th>
                        <th>Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($report['rows'])) : ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Tidak ada saldo akun pada periode ini.</td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($report['rows'] as $r) : ?>
                            <tr>
                                <td><strong><?= esc($r['code']) ?></strong></td>
                                <td><?= esc($r['name']) ?></td>
                                <td class="text-end"><?= number_format((float)$r['opening_debit'], 2, ',', '.') ?></td>
                                <td class="text-end"><?= number_format((float)$r['opening_credit'], 2, ',', '.') ?></td>
                                <td class="text-end"><?= number_format((float)$r['mutation_debit'], 2, ',', '.') ?></td>
                                <td class="text-end"><?= number_format((float)$r['mutation_credit'], 2, ',', '.') ?></td>
                                <td class="text-end fw-semibold"><?= number_format((float)$r['ending_debit'], 2, ',', '.') ?></td>
                                <td class="text-end fw-semibold"><?= number_format((float)$r['ending_credit'], 2, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="2" class="text-end">TOTAL</td>
                        <td class="text-end"><?= number_format((float)$report['totals']['opening_debit'], 2, ',', '.') ?></td>
                        <td class="text-end"><?= number_format((float)$report['totals']['opening_credit'], 2, ',', '.') ?></td>
                        <td class="text-end"><?= number_format((float)$report['totals']['mutation_debit'], 2, ',', '.') ?></td>
                        <td class="text-end"><?= number_format((float)$report['totals']['mutation_credit'], 2, ',', '.') ?></td>
                        <td class="text-end"><?= number_format((float)$report['totals']['ending_debit'], 2, ',', '.') ?></td>
                        <td class="text-end"><?= number_format((float)$report['totals']['ending_credit'], 2, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>