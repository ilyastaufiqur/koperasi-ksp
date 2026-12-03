<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="container-fluid py-4">
    <h4 class="mb-3">Bagan Akun (Chart of Accounts) & Pemetaan</h4>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">Tambah Akun Baru</div>
        <div class="card-body">
            <form action="<?= site_url('accounting/coa') ?>" method="post" class="row g-3">
                <?= csrf_field() ?>
                <div class="col-md-2">
                    <label class="form-label">Kode Akun</label>
                    <input type="text" name="code" class="form-control" placeholder="1103" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Nama Akun</label>
                    <input type="text" name="name" class="form-control" placeholder="Kas Kecil" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Kategori</label>
                    <select name="category_id" class="form-select" required>
                        <?php foreach ($categories as $cat) : ?>
                            <option value="<?= $cat['id'] ?>"><?= esc($cat['code'] . ' - ' . $cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Saldo Normal</label>
                    <select name="normal_balance" class="form-select" required>
                        <option value="debit">Debit</option>
                        <option value="credit">Credit</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <input type="text" name="description" class="form-control" placeholder="Keterangan akun (opsional)">
                </div>
                <div class="col-md-2 d-flex align-items-center gap-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_postable" value="1" checked id="chkPost">
                        <label class="form-check-label" for="chkPost">Postable</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" checked id="chkAct">
                        <label class="form-check-label" for="chkAct">Aktif</label>
                    </div>
                </div>
                <div class="col-md-2 text-end">
                    <button type="submit" class="btn btn-primary w-100">Simpan Akun</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">Daftar Bagan Akun (COA)</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Kode</th>
                        <th>Nama Akun</th>
                        <th>Kategori</th>
                        <th>Saldo Normal</th>
                        <th>Status</th>
                        <th>Ubah Nama / Saldo Normal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($accounts as $acc) : ?>
                        <tr>
                            <td><strong><?= esc($acc['code']) ?></strong></td>
                            <td><?= esc($acc['name']) ?></td>
                            <td><?= esc($acc['category_name']) ?></td>
                            <td>
                                <span class="badge <?= $acc['normal_balance'] === 'debit' ? 'bg-primary' : 'bg-warning text-dark' ?>">
                                    <?= strtoupper(esc($acc['normal_balance'])) ?>
                                </span>
                            </td>
                            <td><?= $acc['is_active'] ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' ?></td>
                            <td>
                                <form action="<?= site_url('accounting/coa/' . $acc['id']) ?>" method="post" class="d-flex gap-2">
                                    <?= csrf_field() ?>
                                    <input type="text" name="name" value="<?= esc($acc['name']) ?>" class="form-control form-control-sm" required>
                                    <select name="normal_balance" class="form-select form-select-sm" style="width: 110px;">
                                        <option value="debit" <?= $acc['normal_balance'] === 'debit' ? 'selected' : '' ?>>Debit</option>
                                        <option value="credit" <?= $acc['normal_balance'] === 'credit' ? 'selected' : '' ?>>Credit</option>
                                    </select>
                                    <input type="hidden" name="is_postable" value="<?= $acc['is_postable'] ?>">
                                    <div class="form-check d-flex align-items-center mb-0">
                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" <?= $acc['is_active'] ? 'checked' : '' ?>>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white fw-semibold">Konfigurasi Pemetaan Akun Otomatis (Auto-Journal)</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Kunci Pemetaan</th>
                        <th>Deskripsi</th>
                        <th>Akun Terpasang</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mappings as $map) : ?>
                        <tr>
                            <td><code><?= esc($map['mapping_key']) ?></code></td>
                            <td><?= esc($map['description']) ?></td>
                            <td>
                                <form action="<?= site_url('accounting/coa/mappings/' . $map['id']) ?>" method="post" class="d-flex gap-2">
                                    <?= csrf_field() ?>
                                    <select name="account_id" class="form-select form-select-sm">
                                        <?php foreach ($accounts as $acc) : ?>
                                            <?php if ($acc['is_active'] && $acc['is_postable']) : ?>
                                                <option value="<?= $acc['id'] ?>" <?= (int)$acc['id'] === (int)$map['account_id'] ? 'selected' : '' ?>>
                                                    <?= esc($acc['code'] . ' - ' . $acc['name']) ?>
                                                </option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>