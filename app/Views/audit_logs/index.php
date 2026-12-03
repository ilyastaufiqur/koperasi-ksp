<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">Audit Trail & Activity Log</h4>
            <p class="text-secondary small mb-0">
                Rekam jejak seluruh aktivitas sistem dan transaksi keuangan (bersifat <strong>read-only</strong> dan tidak dapat diubah).
            </p>
        </div>
    </div>

    <form method="get" class="row g-2 mb-4">
        <div class="col-md-2">
            <select name="module" class="form-select">
                <option value="">Semua Modul</option>
                <?php foreach ($modules as $mod) : ?>
                    <option value="<?= esc($mod) ?>" <?= $module === $mod ? 'selected' : '' ?>>
                        <?= esc(strtoupper($mod)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <input type="date" name="start_date" value="<?= esc($startDate) ?>" class="form-control" title="Dari Tanggal">
        </div>
        <div class="col-md-2">
            <input type="date" name="end_date" value="<?= esc($endDate) ?>" class="form-control" title="Sampai Tanggal">
        </div>
        <div class="col-md-4">
            <input type="text" name="q" value="<?= esc($keyword) ?>" class="form-control" placeholder="Cari deskripsi, jenis aktivitas, atau pengguna...">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Filter Log</button>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Modul</th>
                        <th>Aktivitas</th>
                        <th>Deskripsi</th>
                        <th>Referensi</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)) : ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Tidak ada rekaman aktivitas yang sesuai filter.
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($logs as $log) : ?>
                            <tr>
                                <td class="text-nowrap small"><?= esc($log['created_at']) ?></td>
                                <td>
                                    <strong><?= esc($log['user_name'] ?? 'Sistem') ?></strong>
                                    <?php if (!empty($log['username'])) : ?>
                                        <div class="small text-muted">@<?= esc($log['username']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-secondary"><?= esc(strtoupper($log['module'])) ?></span></td>
                                <td><code><?= esc($log['activity_type']) ?></code></td>
                                <td class="small"><?= esc($log['description']) ?></td>
                                <td class="small text-nowrap">
                                    <?php if (!empty($log['reference_type'])) : ?>
                                        <?= esc($log['reference_type']) ?> #<?= esc((string)$log['reference_id']) ?>
                                    <?php else : ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= esc($log['ip_address'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>