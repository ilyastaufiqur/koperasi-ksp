<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">Reversal & Koreksi Transaksi</h4>
            <p class="text-muted small mb-0">
                Koreksi transaksi yang sudah berstatus <strong>posted</strong> menggunakan mekanisme jurnal pembalik tanpa menghapus data asli.
            </p>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No. Jurnal</th>
                        <th>Tanggal</th>
                        <th>Sumber Transaksi</th>
                        <th>Keterangan</th>
                        <th>Dibuat Oleh</th>
                        <th class="text-end">Aksi Reversal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($journals)) : ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Tidak ada transaksi posted yang tersedia untuk dibalik.
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($journals as $item) : ?>
                            <tr>
                                <td><strong><?= esc($item['entry_no']) ?></strong></td>
                                <td><?= esc($item['entry_date']) ?></td>
                                <td>
                                    <span class="badge bg-info text-dark">
                                        <?= esc($item['source_type']) ?> #<?= esc((string) $item['source_id']) ?>
                                    </span>
                                </td>
                                <td><?= esc($item['description']) ?></td>
                                <td><?= esc($item['created_by_name'] ?? '-') ?></td>
                                <td class="text-end" style="min-width: 320px;">
                                    <form action="<?= site_url('reversals/' . $item['id']) ?>" method="post" class="d-flex gap-2 justify-content-end" onsubmit="return confirm('Yakin ingin membalik transaksi <?= esc($item['entry_no']) ?>? Tindakan ini tidak dapat dibatalkan.');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="reversal_date" value="<?= date('Y-m-d') ?>">
                                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="Alasan wajib diisi..." required>
                                        <button type="submit" class="btn btn-sm btn-danger text-nowrap">
                                            Balik (Void)
                                        </button>
                                    </form>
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