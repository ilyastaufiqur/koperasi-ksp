<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Detail Jurnal: <?= esc($journal['entry_no']) ?></h4>
        <a href="<?= site_url('accounting/journals') ?>" class="btn btn-secondary btn-sm">Kembali</a>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-1"><strong>Tanggal:</strong> <?= esc($journal['entry_date']) ?></p>
                    <p class="mb-1"><strong>Sumber:</strong> <?= esc($journal['source_type'] ?? '-') ?> (#<?= esc((string)($journal['source_id'] ?? '-')) ?>)</p>
                    <p class="mb-0"><strong>Keterangan:</strong> <?= esc($journal['description']) ?></p>
                </div>
                <div class="col-md-6">
                    <p class="mb-1"><strong>Status:</strong> <span class="badge bg-success"><?= strtoupper(esc($journal['status'])) ?></span></p>
                    <p class="mb-1"><strong>Dibuat Oleh:</strong> <?= esc($journal['created_by_name'] ?? '-') ?></p>
                    <p class="mb-0"><strong>Waktu Posting:</strong> <?= esc($journal['posted_at'] ?? '-') ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Kode Akun</th>
                        <th>Nama Akun</th>
                        <th>Keterangan Baris</th>
                        <th class="text-end">Debit</th>
                        <th class="text-end">Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $sumD = 0;
                    $sumC = 0; ?>
                    <?php foreach ($journal['lines'] as $line) : ?>
                        <?php $sumD += (float)$line['debit'];
                        $sumC += (float)$line['credit']; ?>
                        <tr>
                            <td><?= esc((string)$line['line_number']) ?></td>
                            <td><strong><?= esc($line['account_code']) ?></strong></td>
                            <td><?= esc($line['account_name']) ?></td>
                            <td><?= esc($line['description']) ?></td>
                            <td class="text-end">Rp <?= number_format((float)$line['debit'], 2, ',', '.') ?></td>
                            <td class="text-end">Rp <?= number_format((float)$line['credit'], 2, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="4" class="text-end">TOTAL</td>
                        <td class="text-end">Rp <?= number_format($sumD, 2, ',', '.') ?></td>
                        <td class="text-end">Rp <?= number_format($sumC, 2, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>