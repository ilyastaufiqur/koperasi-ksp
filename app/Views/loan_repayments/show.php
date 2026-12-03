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

$allocationLabels = [
    'fine' => 'Denda',
    'interest' => 'Bunga',
    'principal' => 'Pokok Pinjaman',
];
?>

<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="mb-1">Detail Pembayaran</h4>
            <div class="text-muted"><?= esc($payment['payment_no']) ?></div>
        </div>
        <a href="<?= site_url('loan-repayments') ?>" class="btn btn-outline-secondary">
            Kembali ke Pembayaran
        </a>
    </div>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <strong>Informasi Pembayaran</strong>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="small text-muted">Nomor Pembayaran</div>
                        <strong><?= esc($payment['payment_no']) ?></strong>
                    </div>
                    <div class="mb-3">
                        <div class="small text-muted">Nomor Pinjaman</div>
                        <strong><?= esc($payment['loan_no']) ?></strong>
                    </div>
                    <div class="mb-3">
                        <div class="small text-muted">Anggota</div>
                        <strong><?= esc($payment['full_name']) ?></strong>
                        <div class="small text-muted"><?= esc($payment['member_no']) ?></div>
                    </div>
                    <div class="mb-3">
                        <div class="small text-muted">Tanggal Pembayaran</div>
                        <strong><?= esc(date('d-m-Y H:i', strtotime($payment['payment_date']))) ?></strong>
                    </div>
                    <div class="mb-3">
                        <div class="small text-muted">Metode</div>
                        <strong><?= esc(strtoupper($payment['payment_method'])) ?></strong>
                    </div>
                    <div class="mb-3">
                        <div class="small text-muted">Status</div>
                        <span class="badge bg-success"><?= esc(strtoupper($payment['status'])) ?></span>
                    </div>
                    <hr>
                    <div class="mb-2 d-flex justify-content-between">
                        <span>Alokasi Denda</span>
                        <strong><?= esc($money($payment['allocated_fine'])) ?></strong>
                    </div>
                    <div class="mb-2 d-flex justify-content-between">
                        <span>Alokasi Bunga</span>
                        <strong><?= esc($money($payment['allocated_interest'])) ?></strong>
                    </div>
                    <div class="mb-2 d-flex justify-content-between">
                        <span>Alokasi Pokok</span>
                        <strong><?= esc($money($payment['allocated_principal'])) ?></strong>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <strong>Total Pembayaran</strong>
                        <h4 class="text-primary mb-0"><?= esc($money($payment['total_amount'])) ?></h4>
                    </div>
                    <?php if (!empty($payment['reference_no'])) : ?>
                        <div class="mt-3">
                            <div class="small text-muted">Nomor Referensi</div>
                            <?= esc($payment['reference_no']) ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($payment['description'])) : ?>
                        <div class="mt-3">
                            <div class="small text-muted">Keterangan</div>
                            <?= nl2br(esc($payment['description'])) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <strong>Rincian Alokasi Pembayaran</strong>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Jenis</th>
                                    <th>Referensi Kewajiban</th>
                                    <th class="text-end">Nominal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($allocations === []) : ?>
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-3">
                                            Tidak ada rincian alokasi.
                                        </td>
                                    </tr>
                                <?php else : ?>
                                    <?php foreach ($allocations as $allocation) : ?>
                                        <tr>
                                            <td><?= esc($allocationLabels[$allocation['allocation_type']] ?? $allocation['allocation_type']) ?></td>
                                            <td>
                                                <?php if ($allocation['allocation_type'] === 'fine') : ?>
                                                    Denda jatuh tempo
                                                    <?= esc(date('d-m-Y', strtotime($allocation['fine_due_date']))) ?>
                                                <?php else : ?>
                                                    Angsuran ke-<?= esc($allocation['installment_number']) ?>
                                                    <div class="small text-muted">
                                                        Jatuh tempo <?= esc(date('d-m-Y', strtotime($allocation['installment_due_date']))) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end"><?= esc($money($allocation['amount'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <strong>Jurnal Pembayaran</strong>
                    <?php if ($journalBalanced) : ?>
                        <span class="badge bg-success">Seimbang</span>
                    <?php else : ?>
                        <span class="badge bg-danger">Tidak Seimbang</span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="small text-muted">Nomor Jurnal</div>
                        <strong><?= esc($payment['entry_no'] ?? '-') ?></strong>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Akun</th>
                                    <th class="text-end">Debit</th>
                                    <th class="text-end">Kredit</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($journalLines as $line) : ?>
                                    <tr>
                                        <td>
                                            <strong><?= esc($line['account_code']) ?></strong>
                                            <div class="small text-muted"><?= esc($line['account_name']) ?></div>
                                        </td>
                                        <td class="text-end"><?= esc($money($line['debit'])) ?></td>
                                        <td class="text-end"><?= esc($money($line['credit'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th>Total</th>
                                    <th class="text-end"><?= esc($money($totalDebit)) ?></th>
                                    <th class="text-end"><?= esc($money($totalCredit)) ?></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <?php if (!$journalBalanced) : ?>
                        <div class="alert alert-danger mb-0">
                            Total debit dan kredit tidak sama. Periksa jurnal sebelum transaksi digunakan.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>