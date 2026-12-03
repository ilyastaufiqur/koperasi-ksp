<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<?php
$money = static fn ($value): string =>
'Rp ' . number_format((float) $value, 2, ',', '.');

$statistics = $statistics ?? [];
$permissions = $permissions ?? [];
$savingsChart = $savingsChart ?? [];
$cashSummary = $cashSummary ?? [];

$members = (int) ($statistics['members'] ?? 0);
$activeMembers = (int) ($statistics['activeMembers'] ?? 0);

$principal = $statistics['principalSavings'] ?? '0.00';
$mandatory = $statistics['mandatorySavings'] ?? '0.00';
$voluntary = $statistics['voluntarySavings'] ?? '0.00';
$totalSavings = $statistics['totalSavings'] ?? '0.00';

$loanOutstanding = $statistics['loanOutstanding'] ?? '0.00';
$borrowers = (int) ($statistics['borrowers'] ?? 0);
$activeLoans = (int) ($statistics['activeLoans'] ?? 0);

$mandatoryPaid = (int) ($statistics['mandatoryPaid'] ?? 0);
$mandatoryUnpaid = (int) ($statistics['mandatoryUnpaid'] ?? 0);
?>

<div class="mb-4">
    <h5 class="fw-bold mb-1">
        Selamat datang, <?= esc($userName) ?>!
    </h5>
    <p class="text-secondary mb-0">
        Ringkasan keuangan dan operasional koperasi.
    </p>
</div>

<!-- METRIK KEUANGAN -->
<div class="row g-3 mb-4">

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="text-secondary small">
                            Akumulasi Simpanan Pokok + Wajib
                        </div>
                        <h4 class="fw-bold mt-3 mb-2 text-break">
                            <?= esc($money(bcadd($principal, $mandatory, 2))) ?>
                        </h4>
                        <small class="text-secondary">
                            Pokok: <?= esc($money($principal)) ?>
                        </small>
                        <br>
                        <small class="text-secondary">
                            Wajib: <?= esc($money($mandatory)) ?>
                        </small>
                    </div>
                    <div class="stat-icon bg-primary-subtle text-primary">
                        <i class="bi bi-piggy-bank"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="text-secondary small">
                            Simpanan Sukarela
                        </div>
                        <h4 class="fw-bold mt-3 mb-2 text-break">
                            <?= esc($money($voluntary)) ?>
                        </h4>
                        <small class="text-secondary">
                            Saldo sukarela anggota yang dapat ditarik
                        </small>
                    </div>
                    <div class="stat-icon bg-success-subtle text-success">
                        <i class="bi bi-wallet2"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="text-secondary small">
                            Portofolio Pinjaman Aktif
                        </div>
                        <h4 class="fw-bold mt-3 mb-2 text-break">
                            <?= esc($money($loanOutstanding)) ?>
                        </h4>
                        <small class="text-secondary">
                            <?= number_format($borrowers, 0, ',', '.') ?>
                            peminjam ·
                            <?= number_format($activeLoans, 0, ',', '.') ?>
                            pinjaman
                        </small>
                    </div>
                    <div class="stat-icon bg-warning-subtle text-warning">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="text-secondary small">
                            Kepatuhan Simpanan Wajib
                        </div>
                        <h4 class="fw-bold mt-3 mb-2">
                            <?= number_format($activeMembers, 0, ',', '.') ?>
                        </h4>
                        <small class="text-secondary">
                            Anggota aktif
                        </small>
                        <br>
                        <small class="text-success">
                            <?= number_format($mandatoryPaid, 0, ',', '.') ?>
                            anggota telah menyetor bulan ini
                        </small>
                    </div>
                    <div class="stat-icon bg-info-subtle text-info">
                        <i class="bi bi-people"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- GRAFIK DAN KAS -->
<div class="row g-3 mb-4">

    <div class="col-12 col-xl-8">
        <div class="card content-card h-100">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <div>
                        <h6 class="fw-bold mb-1">
                            Perkembangan Simpanan
                        </h6>
                        <small class="text-secondary">
                            Setoran, penarikan, dan pertumbuhan bersih enam bulan terakhir
                        </small>
                    </div>

                    <span class="badge bg-primary-subtle text-primary">
                        6 Bulan
                    </span>
                </div>

                <div style="height:310px">
                    <canvas id="savingsChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card content-card h-100">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-1">
                    Ringkasan Kas Hari Ini
                </h6>
                <small class="text-secondary">
                    Berdasarkan pencatatan akun kas dan bank
                </small>

                <?php if (!empty($cashSummary['available'])) : ?>
                    <div class="mt-4">
                        <div class="d-flex justify-content-between py-3 border-bottom">
                            <span class="text-secondary">Saldo awal</span>
                            <strong><?= esc($money($cashSummary['opening'])) ?></strong>
                        </div>

                        <div class="d-flex justify-content-between py-3 border-bottom">
                            <span class="text-secondary">Uang masuk</span>
                            <strong class="text-success">
                                <?= esc($money($cashSummary['incoming'])) ?>
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between py-3 border-bottom">
                            <span class="text-secondary">Uang keluar</span>
                            <strong class="text-danger">
                                <?= esc($money($cashSummary['outgoing'])) ?>
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between py-3">
                            <span class="fw-semibold">Saldo akhir</span>
                            <strong class="text-primary">
                                <?= esc($money($cashSummary['closing'])) ?>
                            </strong>
                        </div>
                    </div>
                <?php else : ?>
                    <div class="text-center py-5">
                        <i class="bi bi-bank fs-2 text-secondary"></i>
                        <p class="text-secondary mt-3 mb-1">
                            Data kas belum tersedia.
                        </p>
                        <small class="text-secondary">
                            Ringkasan akan ditampilkan setelah akun kas dan bank terintegrasi dengan buku besar.
                        </small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<!-- TRANSAKSI DAN TINDAKAN -->
<div class="row g-3 mb-4">

    <div class="col-12 col-xl-7">
        <div class="card content-card h-100">
            <div class="card-body p-0">
                <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-1">
                            Transaksi Simpanan Terbaru
                        </h6>
                        <small class="text-secondary">
                            Transaksi yang sudah diposting
                        </small>
                    </div>

                    <?php if (in_array('savings.deposit', $permissions, true)) : ?>
                        <a href="<?= site_url('savings/deposit') ?>" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-lg me-1"></i>
                            Catat Transaksi
                        </a>
                    <?php endif; ?>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>Anggota</th>
                                <th>Jenis</th>
                                <th>Petugas</th>
                                <th class="text-end">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentSavings)) : ?>
                                <tr>
                                    <td colspan="5" class="text-center text-secondary py-4">
                                        Belum ada transaksi simpanan.
                                    </td>
                                </tr>
                            <?php else : ?>
                                <?php foreach ($recentSavings as $transaction) : ?>
                                    <?php
                                    $isWithdrawal = in_array(
                                        $transaction['transaction_type'] ?? '',
                                        ['withdrawal', 'penarikan'],
                                        true
                                    );
                                    ?>
                                    <tr>
                                        <td>
                                            <?= esc($transaction['transaction_date'] ?? '-') ?>
                                        </td>
                                        <td>
                                            <?= esc($transaction['member_name'] ?? '-') ?>
                                        </td>
                                        <td>
                                            <?php if ($isWithdrawal) : ?>
                                                <span class="badge bg-danger-subtle text-danger">
                                                    Penarikan
                                                </span>
                                            <?php else : ?>
                                                <span class="badge bg-success-subtle text-success">
                                                    Setoran
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= esc($transaction['teller_name'] ?? '-') ?>
                                        </td>
                                        <td class="text-end fw-semibold <?= $isWithdrawal ? 'text-danger' : 'text-success' ?>">
                                            <?= $isWithdrawal ? '-' : '+' ?>
                                            <?= esc($money($transaction['amount'] ?? '0')) ?>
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

    <div class="col-12 col-xl-5">
        <div class="card content-card h-100">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">
                    Perlu Perhatian
                </h6>

                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#pendingLoans" type="button">
                            Pengajuan
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#activityTab" type="button">
                            Aktivitas
                        </button>
                    </li>
                </ul>

                <div class="tab-content pt-3">

                    <div class="tab-pane fade show active" id="pendingLoans">
                        <?php if (empty($pendingLoans)) : ?>
                            <div class="text-center text-secondary py-4">
                                <i class="bi bi-check-circle fs-3"></i>
                                <p class="mb-0 mt-2">
                                    Tidak ada pengajuan pinjaman menunggu.
                                </p>
                            </div>
                        <?php else : ?>
                            <?php foreach ($pendingLoans as $loan) : ?>
                                <div class="d-flex justify-content-between align-items-center py-3 border-bottom">
                                    <div>
                                        <div class="fw-semibold">
                                            <?= esc($loan['member_name'] ?? 'Anggota') ?>
                                        </div>
                                        <small class="text-secondary">
                                            Pengajuan #<?= esc((string) $loan['id']) ?>
                                        </small>
                                        <?php if (isset($loan['principal_amount'])) : ?>
                                            <div class="small text-secondary">
                                                <?= esc($money($loan['principal_amount'])) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <span class="badge bg-warning-subtle text-warning">
                                        Menunggu
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="tab-pane fade" id="activityTab">
                        <?php if (empty($recentActivities)) : ?>
                            <p class="text-secondary text-center py-4 mb-0">
                                Belum ada aktivitas tercatat.
                            </p>
                        <?php else : ?>
                            <?php foreach (array_slice($recentActivities, 0, 6) as $activity) : ?>
                                <div class="py-3 border-bottom">
                                    <div class="fw-semibold">
                                        <?= esc($activity['user_name'] ?? 'Sistem') ?>
                                    </div>
                                    <div class="small text-secondary">
                                        <?= esc($activity['module'] ?? '-') ?>
                                        ·
                                        <?= esc($activity['description'] ?? '-') ?>
                                    </div>
                                    <small class="text-secondary">
                                        <?= esc($activity['created_at'] ?? '-') ?>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        </div>
    </div>

</div>

<!-- ANGGOTA TERBARU -->
<div class="card content-card">
    <div class="card-body p-0">
        <div class="p-4 border-bottom">
            <h6 class="fw-bold mb-1">Anggota Terbaru</h6>
            <small class="text-secondary">
                Lima anggota terakhir terdaftar
            </small>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nomor Anggota</th>
                        <th>Nama</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentMembers)) : ?>
                        <tr>
                            <td colspan="3" class="text-center text-secondary py-4">
                                Belum ada data anggota.
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($recentMembers as $member) : ?>
                            <tr>
                                <td><?= esc($member['member_no'] ?? '-') ?></td>
                                <td><?= esc($member['full_name'] ?? '-') ?></td>
                                <td>
                                    <?php if (($member['status'] ?? '') === 'active') : ?>
                                        <span class="badge bg-success-subtle text-success">
                                            Aktif
                                        </span>
                                    <?php else : ?>
                                        <span class="badge bg-secondary-subtle text-secondary">
                                            <?= esc(ucfirst((string) ($member['status'] ?? '-'))) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const element = document.getElementById('savingsChart');

        if (!element || typeof Chart === 'undefined') {
            return;
        }

        const labels = <?= json_encode(
                            $savingsChart['labels'] ?? [],
                            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                        ) ?>;

        const deposits = <?= json_encode(
                                $savingsChart['deposits'] ?? [],
                                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                            ) ?>;

        const withdrawals = <?= json_encode(
                                $savingsChart['withdrawals'] ?? [],
                                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                            ) ?>;

        const balances = <?= json_encode(
                                $savingsChart['balances'] ?? [],
                                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                            ) ?>;

        const rupiah = value => new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        }).format(value);

        new Chart(element, {
            data: {
                labels: labels,
                datasets: [{
                        type: 'bar',
                        label: 'Setoran',
                        data: deposits,
                        backgroundColor: '#16a34a',
                        borderRadius: 5
                    },
                    {
                        type: 'bar',
                        label: 'Penarikan',
                        data: withdrawals,
                        backgroundColor: '#dc2626',
                        borderRadius: 5
                    },
                    {
                        type: 'line',
                        label: 'Pertumbuhan bersih kumulatif',
                        data: balances,
                        borderColor: '#2563eb',
                        backgroundColor: '#2563eb',
                        tension: 0.3,
                        borderWidth: 3,
                        pointRadius: 4,
                        yAxisID: 'y'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            label: context =>
                                context.dataset.label + ': ' + rupiah(context.raw)
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: value =>
                                new Intl.NumberFormat('id-ID', {
                                    notation: 'compact'
                                }).format(value)
                        }
                    }
                }
            }
        });
    });
</script>

<?= $this->endSection() ?>