<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<?php
$money = static fn ($val): string => 'Rp ' . number_format((float) $val, 2, ',', '.');
$nextInstallment = $summary['upcomingInstallments'][0] ?? null;
?>

<!-- Header Profil Anggota -->
<div class="card content-card mb-4">
    <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h4 class="fw-bold mb-1">Selamat Datang, <?= esc($member['full_name']) ?></h4>
            <p class="text-secondary mb-0">
                No. Anggota: <strong><?= esc($member['member_no']) ?></strong> ·
                NIK: <?= esc($member['nik'] ?? '-') ?> ·
                Status: <span class="badge bg-success"><?= strtoupper(esc($member['status'])) ?></span>
            </p>
        </div>
        <a href="<?= site_url('member-portal/mutations') ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-printer me-1"></i> Lihat & Cetak Mutasi Simpanan
        </a>
    </div>
</div>

<!-- 4 Kartu Ringkasan Pribadi -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body p-4">
                <div class="text-secondary small">Total Saldo Simpanan</div>
                <h4 class="fw-bold mt-2 mb-0 text-primary"><?= esc($money($summary['totalSavings'])) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body p-4">
                <div class="text-secondary small">Pinjaman Aktif</div>
                <h4 class="fw-bold mt-2 mb-0"><?= count($summary['activeLoans']) ?> Pinjaman</h4>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body p-4">
                <div class="text-secondary small">Sisa Pokok Pinjaman</div>
                <h4 class="fw-bold mt-2 mb-0 text-danger"><?= esc($money($summary['totalOutstanding'])) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body p-4">
                <div class="text-secondary small">Angsuran Berikutnya</div>
                <?php if ($nextInstallment) : ?>
                    <?php
                    $sisaTagihan = ((float)$nextInstallment['principal_amount'] - (float)$nextInstallment['paid_principal'])
                        + ((float)$nextInstallment['interest_amount'] - (float)$nextInstallment['paid_interest']);
                    ?>
                    <h5 class="fw-bold mt-2 mb-1"><?= esc($money($sisaTagihan)) ?></h5>
                    <small class="text-secondary">Jatuh tempo: <?= esc($nextInstallment['due_date']) ?></small>
                <?php else : ?>
                    <h5 class="fw-bold mt-2 mb-0 text-success">Tidak Ada Tagihan</h5>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Rincian Rekening Simpanan -->
<div class="card content-card mb-4">
    <div class="card-body p-0">
        <div class="p-4 border-bottom">
            <h6 class="fw-bold mb-0">Saldo Simpanan Saya</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No. Rekening</th>
                        <th>Jenis Simpanan</th>
                        <th>Sifat</th>
                        <th>Status</th>
                        <th class="text-end">Saldo Saat Ini</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($summary['savingsAccounts'] as $acc) : ?>
                        <tr>
                            <td><strong><?= esc($acc['account_no']) ?></strong></td>
                            <td><?= esc($acc['type_name']) ?></td>
                            <td><?= $acc['is_withdrawable'] ? 'Dapat Ditarik' : 'Tidak Dapat Ditarik' ?></td>
                            <td><span class="badge bg-success-subtle text-success"><?= strtoupper(esc($acc['status'])) ?></span></td>
                            <td class="text-end fw-bold"><?= esc($money($acc['balance'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Jadwal Angsuran & Histori Pembayaran -->
<div class="row g-3 mb-4">
    <div class="col-12 col-xl-6">
        <div class="card content-card h-100">
            <div class="card-body p-0">
                <div class="p-4 border-bottom">
                    <h6 class="fw-bold mb-0">Jadwal Angsuran Mendatang</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No. Pinjaman</th>
                                <th>Ke-</th>
                                <th>Jatuh Tempo</th>
                                <th class="text-end">Tagihan</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($summary['upcomingInstallments'])) : ?>
                                <tr>
                                    <td colspan="5" class="text-center text-secondary py-4">Tidak ada jadwal angsuran aktif.</td>
                                </tr>
                            <?php else : ?>
                                <?php foreach ($summary['upcomingInstallments'] as $inst) : ?>
                                    <tr>
                                        <td><?= esc($inst['loan_no']) ?></td>
                                        <td><?= esc((string)$inst['installment_number']) ?></td>
                                        <td><?= esc($inst['due_date']) ?></td>
                                        <td class="text-end"><?= esc($money($inst['total_amount'])) ?></td>
                                        <td><span class="badge bg-warning-subtle text-warning"><?= strtoupper(esc($inst['status'])) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-6">
        <div class="card content-card h-100">
            <div class="card-body p-0">
                <div class="p-4 border-bottom">
                    <h6 class="fw-bold mb-0">Histori Pembayaran Angsuran</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>No. Bayar</th>
                                <th>Pinjaman</th>
                                <th class="text-end">Nominal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($summary['recentPayments'])) : ?>
                                <tr>
                                    <td colspan="5" class="text-center text-secondary py-4">Belum ada riwayat pembayaran.</td>
                                </tr>
                            <?php else : ?>
                                <?php foreach ($summary['recentPayments'] as $pay) : ?>
                                    <tr>
                                        <td><?= esc(substr((string)$pay['payment_date'], 0, 10)) ?></td>
                                        <td><?= esc($pay['payment_no']) ?></td>
                                        <td><?= esc($pay['loan_no']) ?></td>
                                        <td class="text-end"><?= esc($money($pay['total_amount'])) ?></td>
                                        <td><span class="badge bg-success-subtle text-success"><?= strtoupper(esc($pay['status'])) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Mutasi Simpanan Terakhir -->
<div class="card content-card">
    <div class="card-body p-0">
        <div class="p-4 border-bottom">
            <h6 class="fw-bold mb-0">15 Mutasi Simpanan Terakhir</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>No. Transaksi</th>
                        <th>Jenis Simpanan</th>
                        <th>Tipe</th>
                        <th class="text-end">Nominal</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($summary['recentSavingsMutations'])) : ?>
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-4">Belum ada mutasi simpanan.</td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($summary['recentSavingsMutations'] as $mut) : ?>
                            <tr>
                                <td><?= esc($mut['transaction_date']) ?></td>
                                <td><?= esc($mut['transaction_no']) ?></td>
                                <td><?= esc($mut['savings_type_name']) ?></td>
                                <td><?= $mut['transaction_type'] === 'deposit' ? 'Setoran' : 'Penarikan' ?></td>
                                <td class="text-end fw-semibold"><?= esc($money($mut['amount'])) ?></td>
                                <td><span class="badge bg-secondary-subtle text-secondary"><?= strtoupper(esc($mut['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>