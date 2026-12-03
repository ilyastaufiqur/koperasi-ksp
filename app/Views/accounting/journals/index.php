<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="container-fluid py-4">
    <h4 class="mb-3">Jurnal Umum</h4>

    <form method="get" class="row g-2 mb-3">
        <div class="col-md-3">
            <input type="date" name="start_date" value="<?= esc($startDate) ?>" class="form-control">
        </div>
        <div class="col-md-3">
            <input type="date" name="end_date" value="<?= esc($endDate) ?>" class="form-control">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                <option value="posted" <?= $status === 'posted' ? 'selected' : '' ?>>Posted</option>
                <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="reversed" <?= $status === 'reversed' ? 'selected' : '' ?>>Reversed</option>
            </select>
        </div>
        <div class="col-md-3">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary text-nowrap">Filter Jurnal</button>
                <a href="<?= site_url('exports/journals/excel?start_date=' . $startDate . '&end_date=' . $endDate . '&status=' . $status) ?>" class="btn btn-success">Excel</a>
                <a href="<?= site_url('exports/journals/pdf?start_date=' . $startDate . '&end_date=' . $endDate . '&status=' . $status) ?>" target="_blank" class="btn btn-danger">PDF</a>
            </div>
        </div>

    </form>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No. Jurnal</th>
                        <th>Tanggal</th>
                        <th>Sumber</th>
                        <th>Keterangan</th>
                        <th class="text-end">Total Debit</th>
                        <th class="text-end">Total Kredit</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($journals)) : ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Tidak ada jurnal pada periode ini.</td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($journals as $j) : ?>
                            <tr>
                                <td><strong><?= esc($j['entry_no']) ?></strong></td>
                                <td><?= esc($j['entry_date']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= esc($j['source_type'] ?? 'MANUAL') ?></span></td>
                                <td><?= esc($j['description']) ?></td>
                                <td class="text-end">Rp <?= number_format((float)$j['total_debit'], 2, ',', '.') ?></td>
                                <td class="text-end">Rp <?= number_format((float)$j['total_credit'], 2, ',', '.') ?></td>
                                <td><span class="badge bg-success"><?= strtoupper(esc($j['status'])) ?></span></td>
                                <td>
                                    <a href="<?= site_url('accounting/journals/' . $j['id']) ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>