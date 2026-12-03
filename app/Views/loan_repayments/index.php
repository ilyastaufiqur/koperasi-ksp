<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<?php
$money = static function ($value): string {
    $value = (string) $value;

    if (!preg_match('/^\d{1,17}(?:\.\d{1,2})?$/', $value)) {
        return 'Rp 0,00';
    }

    [$integer, $decimal] = array_pad(
        explode('.', $value, 2),
        2,
        '00'
    );

    $decimal = str_pad($decimal, 2, '0');

    $integer = preg_replace(
        '/\B(?=(\d{3})+(?!\d))/',
        '.',
        $integer
    );

    return 'Rp ' . $integer . ',' . $decimal;
};
?>

<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="mb-1">Pembayaran Angsuran</h4>
            <div class="text-muted">Daftar pinjaman yang masih memiliki kewajiban pembayaran.</div>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <strong>Pinjaman Berjalan</strong>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. Pinjaman</th>
                            <th>Anggota</th>
                            <th>Produk</th>
                            <th class="text-end">Plafon</th>
                            <th class="text-end">Sisa Pokok</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($loans === []) : ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Tidak ada pinjaman yang dapat menerima pembayaran.
                                </td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($loans as $loan) : ?>
                                <tr>
                                    <td>
                                        <strong><?= esc($loan['loan_no']) ?></strong>
                                    </td>
                                    <td>
                                        <?= esc($loan['full_name']) ?>
                                        <div class="small text-muted"><?= esc($loan['member_no']) ?></div>
                                    </td>
                                    <td><?= esc($loan['product_name']) ?></td>
                                    <td class="text-end"><?= esc($money($loan['approved_amount'])) ?></td>
                                    <td class="text-end fw-semibold"><?= esc($money($loan['outstanding_principal'])) ?></td>
                                    <td class="text-center">
                                        <a href="<?= site_url('loan-repayments/new/' . $loan['id']) ?>" class="btn btn-sm btn-primary">
                                            Catat Pembayaran
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <strong>Riwayat Pembayaran Terakhir</strong>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. Pembayaran</th>
                            <th>Tanggal</th>
                            <th>No. Pinjaman</th>
                            <th>Anggota</th>
                            <th>Metode</th>
                            <th class="text-end">Nominal</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($history === []) : ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    Belum ada pembayaran yang diposting.
                                </td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($history as $item) : ?>
                                <tr>
                                    <td><?= esc($item['payment_no']) ?></td>
                                    <td><?= esc(date('d-m-Y', strtotime($item['payment_date']))) ?></td>
                                    <td><?= esc($item['loan_no']) ?></td>
                                    <td><?= esc($item['full_name']) ?></td>
                                    <td><?= esc(strtoupper($item['payment_method'])) ?></td>
                                    <td class="text-end"><?= esc($money($item['total_amount'])) ?></td>
                                    <td class="text-end">
                                        <a href="<?= site_url('loan-repayments/' . $item['id']) ?>" class="btn btn-sm btn-outline-primary">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>