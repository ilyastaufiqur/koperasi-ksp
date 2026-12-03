<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="container-fluid py-4">
    <h4 class="mb-3">Buku Besar (General Ledger)</h4>

    <form method="get" class="row g-2 mb-4">
        <div class="col-md-4">
            <label class="form-label small text-muted">Pilih Akun</label>
            <select name="account_id" class="form-select" required>
                <?php foreach ($accounts as $acc) : ?>
                    <option value="<?= $acc['id'] ?>" <?= (int)$acc['id'] === $selectedAccountId ? 'selected' : '' ?>>
                        <?= esc($acc['code'] . ' - ' . $acc['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted">Dari Tanggal</label>
            <input type="date" name="start_date" value="<?= esc($startDate) ?>" class="form-control">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted">Sampai Tanggal</label>
            <input type="date" name="end_date" value="<?= esc($endDate) ?>" class="form-control">
        </div>
        <div class="col-md-4 d-flex align-items-end gap-2">
            <button type="submit" class="btn btn-primary text-nowrap small-btn">Tampilkan</button>
            <a href="<?= site_url('exports/ledger/excel?account_id=' . $selectedAccountId . '&start_date=' . $startDate . '&end_date=' . $endDate) ?>" class="btn btn-success small-btn">Excel</a>
            <a href="<?= site_url('exports/ledger/pdf?account_id=' . $selectedAccountId . '&start_date=' . $startDate . '&end_date=' . $endDate) ?>" target="_blank" class="btn btn-danger small-btn">PDF</a>
        </div>

    </form>

    <?php if ($ledger !== null && $ledger['account'] !== null) : ?>
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between">
                <span>
                    <strong><?= esc($ledger['account']['code'] . ' - ' . $ledger['account']['name']) ?></strong>
                    (Saldo Normal: <?= strtoupper(esc($ledger['account']['normal_balance'])) ?>)
                </span>
                <span>Saldo Awal: <strong>Rp <?= number_format((float)$ledger['opening_balance'], 2, ',', '.') ?></strong></span>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>No. Jurnal</th>
                            <th>Keterangan</th>
                            <th class="text-end">Debit</th>
                            <th class="text-end">Kredit</th>
                            <th class="text-end">Saldo Berjalan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="table-secondary">
                            <td colspan="5"><em>Saldo Awal Periode</em></td>
                            <td class="text-end fw-bold">Rp <?= number_format((float)$ledger['opening_balance'], 2, ',', '.') ?></td>
                        </tr>
                        <?php foreach ($ledger['mutations'] as $m) : ?>
                            <tr>
                                <td><?= esc($m['entry_date']) ?></td>
                                <td>
                                    <a href="<?= site_url('accounting/journals/' . $m['journal_entry_id']) ?>">
                                        <?= esc($m['entry_no']) ?>
                                    </a>
                                </td>
                                <td><?= esc($m['line_description'] ?: $m['journal_description']) ?></td>
                                <td class="text-end">Rp <?= number_format((float)$m['debit'], 2, ',', '.') ?></td>
                                <td class="text-end">Rp <?= number_format((float)$m['credit'], 2, ',', '.') ?></td>
                                <td class="text-end fw-semibold">Rp <?= number_format((float)$m['running_balance'], 2, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="3" class="text-end">Total Mutasi & Saldo Akhir</td>
                            <td class="text-end">Rp <?= number_format((float)$ledger['total_debit'], 2, ',', '.') ?></td>
                            <td class="text-end">Rp <?= number_format((float)$ledger['total_credit'], 2, ',', '.') ?></td>
                            <td class="text-end text-primary">Rp <?= number_format((float)$ledger['closing_balance'], 2, ',', '.') ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>