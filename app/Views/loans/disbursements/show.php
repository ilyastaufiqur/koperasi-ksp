<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<?php

$formatRupiah = static function ($amount): string {
    return 'Rp ' . number_format((float) ($amount ?? 0), 2, ',', '.');
};

$disbursement = is_array($disbursement ?? null) ? $disbursement : [];
$installments = is_array($installments ?? null) ? $installments : [];
$journalLines = is_array($journalLines ?? null) ? $journalLines : [];

$totalDebit = '0.00';
$totalCredit = '0.00';

foreach ($journalLines as $line) {
    $totalDebit = bcadd($totalDebit, (string) $line['debit'], 2);
    $totalCredit = bcadd($totalCredit, (string) $line['credit'], 2);
}

?>

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Detail Pencairan Pinjaman</h4>
            <p class="text-muted mb-0">
                <?= esc($disbursement['disbursement_no']) ?>
            </p>
        </div>

        <a href="<?= site_url('loan-disbursements') ?>" class="btn btn-light">
            Kembali
        </a>
    </div>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success">
            <?= esc(session()->getFlashdata('success')) ?>
        </div>
    <?php endif ?>

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Pokok Pinjaman</div>
                    <h4 class="mb-0">
                        <?= esc($formatRupiah($disbursement['amount'])) ?>
                    </h4>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Biaya Administrasi</div>
                    <h4 class="mb-0">
                        <?= esc($formatRupiah($disbursement['admin_fee'])) ?>
                    </h4>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Dana Bersih Dicairkan</div>
                    <h4 class="mb-0 text-success">
                        <?= esc($formatRupiah($disbursement['net_amount'])) ?>
                    </h4>
                </div>
            </div>
        </div>

    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="mb-0">Informasi Pencairan</h6>
        </div>

        <div class="card-body">
            <div class="row g-3">

                <div class="col-md-6">
                    <div class="text-muted small">Nomor Pencairan</div>
                    <strong><?= esc($disbursement['disbursement_no']) ?></strong>
                </div>

                <div class="col-md-6">
                    <div class="text-muted small">Nomor Pinjaman</div>
                    <strong><?= esc($disbursement['loan_no']) ?></strong>
                </div>

                <div class="col-md-6">
                    <div class="text-muted small">Nama Anggota</div>
                    <strong><?= esc($disbursement['full_name']) ?></strong>
                </div>

                <div class="col-md-6">
                    <div class="text-muted small">Tanggal Pencairan</div>
                    <strong><?= esc($disbursement['disbursed_at']) ?></strong>
                </div>

                <div class="col-md-6">
                    <div class="text-muted small">Status</div>
                    <span class="badge bg-success">
                        <?= esc($disbursement['status']) ?>
                    </span>
                </div>

                <div class="col-md-6">
                    <div class="text-muted small">Nomor Jurnal</div>
                    <strong>
                        <?= esc($disbursement['entry_no'] ?? '-') ?>
                    </strong>
                </div>

            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="mb-0">Jadwal Angsuran</h6>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Angsuran</th>
                            <th>Jatuh Tempo</th>
                            <th class="text-end">Pokok</th>
                            <th class="text-end">Bunga</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Sisa Pokok</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($installments as $item) : ?>

                            <tr>
                                <td><?= esc($item['installment_number']) ?></td>
                                <td><?= esc($item['due_date']) ?></td>

                                <td class="text-end">
                                    <?= esc($formatRupiah($item['principal_amount'])) ?>
                                </td>

                                <td class="text-end">
                                    <?= esc($formatRupiah($item['interest_amount'])) ?>
                                </td>

                                <td class="text-end">
                                    <?= esc($formatRupiah($item['total_amount'])) ?>
                                </td>

                                <td class="text-end">
                                    <?= esc($formatRupiah($item['remaining_principal'])) ?>
                                </td>

                                <td>
                                    <?php if ($item['status'] === 'paid') : ?>
                                        <span class="badge bg-success">Lunas</span>
                                    <?php else : ?>
                                        <span class="badge bg-warning text-dark">
                                            <?= esc($item['status']) ?>
                                        </span>
                                    <?php endif ?>
                                </td>
                            </tr>

                        <?php endforeach ?>

                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h6 class="mb-0">Jurnal Pencairan</h6>
        </div>

        <div class="card-body">

            <?php if ($journalLines === []) : ?>

                <div class="alert alert-warning mb-0">
                    Detail jurnal belum tersedia.
                </div>

            <?php else : ?>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Akun</th>
                                <th>Keterangan</th>
                                <th class="text-end">Debit</th>
                                <th class="text-end">Kredit</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($journalLines as $line) : ?>

                                <tr>
                                    <td>
                                        <strong><?= esc($line['account_code']) ?></strong>
                                        <div class="small text-muted">
                                            <?= esc($line['account_name']) ?>
                                        </div>
                                    </td>

                                    <td><?= esc($line['description'] ?? '-') ?></td>

                                    <td class="text-end">
                                        <?= esc($formatRupiah($line['debit'])) ?>
                                    </td>

                                    <td class="text-end">
                                        <?= esc($formatRupiah($line['credit'])) ?>
                                    </td>
                                </tr>

                            <?php endforeach ?>

                        </tbody>

                        <tfoot class="table-light">
                            <tr>
                                <th colspan="2">Total</th>
                                <th class="text-end">
                                    <?= esc($formatRupiah($totalDebit)) ?>
                                </th>
                                <th class="text-end">
                                    <?= esc($formatRupiah($totalCredit)) ?>
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <?php if (bccomp($totalDebit, $totalCredit, 2) === 0) : ?>
                    <div class="alert alert-success mb-0">
                        Debit dan kredit seimbang.
                    </div>
                <?php else : ?>
                    <div class="alert alert-danger mb-0">
                        Peringatan: jurnal tidak seimbang. Segera lakukan pemeriksaan.
                    </div>
                <?php endif ?>

            <?php endif ?>

        </div>
    </div>

</div>

<?= $this->endSection() ?>