<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="container-fluid py-4">
    <h4 class="mb-3">Periode Akuntansi (Tutup Buku Bulanan)</h4>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Periode</th>
                        <th>Rentang Tanggal</th>
                        <th>Status</th>
                        <th>Info Penutupan / Pembukaan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($periods as $p) : ?>
                        <tr>
                            <td><strong><?= esc($p['period_name']) ?></strong></td>
                            <td><?= esc($p['start_date'] . ' s/d ' . $p['end_date']) ?></td>
                            <td>
                                <?php if ($p['status'] === 'open') : ?>
                                    <span class="badge bg-success">OPEN</span>
                                <?php else : ?>
                                    <span class="badge bg-secondary">CLOSED</span>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <?php if ($p['status'] === 'closed') : ?>
                                    Ditutup oleh <?= esc($p['closed_by_name'] ?? '-') ?> pada <?= esc($p['closed_at'] ?? '-') ?>
                                <?php elseif (!empty($p['reopen_reason'])) : ?>
                                    Dibuka ulang oleh <?= esc($p['reopened_by_name'] ?? '-') ?> (Alasan: <?= esc($p['reopen_reason']) ?>)
                                <?php else : ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="text-end" style="min-width: 280px;">
                                <?php if ($p['status'] === 'open') : ?>
                                    <form action="<?= site_url('accounting/periods/' . $p['id'] . '/close') ?>" method="post" onsubmit="return confirm('Tutup periode <?= esc($p['period_name']) ?>? Transaksi jurnal tidak bisa diposting setelah ditutup.');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-warning">Tutup Periode</button>
                                    </form>
                                <?php else : ?>
                                    <form action="<?= site_url('accounting/periods/' . $p['id'] . '/reopen') ?>" method="post" class="d-flex gap-2 justify-content-end">
                                        <?= csrf_field() ?>
                                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="Alasan buka ulang..." required>
                                        <button type="submit" class="btn btn-sm btn-outline-danger text-nowrap">Reopen</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>