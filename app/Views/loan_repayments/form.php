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

$remainingAmount = static function ($total, $paid): string {
    $remaining = bcsub(
        (string) $total,
        (string) $paid,
        2
    );

    return bccomp($remaining, '0.00', 2) > 0
        ? $remaining
        : '0.00';
};

$totalFine = '0.00';
$totalInterest = '0.00';
$totalPrincipal = '0.00';

foreach ($fines as $fine) {
    $remainingFine = $remainingAmount(
        $fine['assessed_amount'],
        $fine['paid_amount']
    );

    $totalFine = bcadd($totalFine, $remainingFine, 2);
}

foreach ($installments as $item) {
    $remainingInterest = $remainingAmount(
        $item['interest_amount'],
        $item['paid_interest']
    );

    $remainingPrincipal = $remainingAmount(
        $item['principal_amount'],
        $item['paid_principal']
    );

    $totalInterest = bcadd(
        $totalInterest,
        $remainingInterest,
        2
    );

    $totalPrincipal = bcadd(
        $totalPrincipal,
        $remainingPrincipal,
        2
    );
}

$totalObligation = bcadd(
    bcadd($totalFine, $totalInterest, 2),
    $totalPrincipal,
    2
);
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Catat Pembayaran Angsuran</h4>
            <div class="text-muted">
                Pembayaran akan dialokasikan otomatis berdasarkan prioritas kewajiban.
            </div>
        </div>
        <a href="<?= site_url('loan-repayments') ?>" class="btn btn-outline-secondary">
            Kembali
        </a>
    </div>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger">
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('errors')) : ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach (session()->getFlashdata('errors') as $error) : ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <strong>Informasi Pinjaman</strong>
                </div>

                <div class="card-body">
                    <div class="mb-3">
                        <div class="small text-muted">Nomor Pinjaman</div>
                        <strong><?= esc($loan['loan_no']) ?></strong>
                    </div>

                    <div class="mb-3">
                        <div class="small text-muted">Anggota</div>
                        <strong><?= esc($loan['full_name']) ?></strong>
                        <div class="small text-muted">
                            <?= esc($loan['member_no']) ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="small text-muted">Produk</div>
                        <strong><?= esc($loan['product_name']) ?></strong>
                    </div>

                    <div class="mb-3">
                        <div class="small text-muted">Plafon Disetujui</div>
                        <strong>
                            <?= esc($money($loan['approved_amount'])) ?>
                        </strong>
                    </div>

                    <div>
                        <div class="small text-muted">Sisa Pokok Pinjaman</div>
                        <h4 class="text-primary mb-0">
                            <?= esc($money($loan['outstanding_principal'])) ?>
                        </h4>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-white py-3">
                    <strong>Kewajiban Jatuh Tempo</strong>
                </div>

                <div class="card-body">
                    <div class="small text-muted mb-2">
                        Angsuran yang sudah jatuh tempo
                    </div>

                    <?php if ($installments === []) : ?>
                        <p class="text-muted mb-3">
                            Tidak ada angsuran jatuh tempo yang belum lunas.
                        </p>
                    <?php else : ?>
                        <div class="table-responsive mb-3">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Ke</th>
                                        <th>Jatuh Tempo</th>
                                        <th class="text-end">Sisa Bunga</th>
                                        <th class="text-end">Pokok</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php foreach ($installments as $item) : ?>
                                        <?php
                                        $remainingInterest = $remainingAmount(
                                            $item['interest_amount'],
                                            $item['paid_interest']
                                        );

                                        $remainingPrincipal = $remainingAmount(
                                            $item['principal_amount'],
                                            $item['paid_principal']
                                        );
                                        ?>

                                        <tr>
                                            <td>
                                                <?= esc($item['installment_number']) ?>
                                            </td>

                                            <td>
                                                <?= esc(date(
                                                    'd-m-Y',
                                                    strtotime($item['due_date'])
                                                )) ?>
                                            </td>

                                            <td class="text-end">
                                                <?= esc($money($remainingInterest)) ?>
                                            </td>

                                            <td class="text-end">
                                                <?= esc($money($remainingPrincipal)) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <div class="small text-muted mb-2">
                        Denda yang telah dinilai
                    </div>

                    <?php if ($fines === []) : ?>
                        <p class="text-muted mb-0">
                            Tidak ada denda tertagih.
                        </p>
                    <?php else : ?>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Jatuh Tempo</th>
                                        <th class="text-end">Sisa Denda</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php foreach ($fines as $fine) : ?>
                                        <?php
                                        $remainingFine = $remainingAmount(
                                            $fine['assessed_amount'],
                                            $fine['paid_amount']
                                        );
                                        ?>

                                        <tr>
                                            <td>
                                                <?= esc(date(
                                                    'd-m-Y',
                                                    strtotime($fine['due_date'])
                                                )) ?>
                                            </td>

                                            <td class="text-end">
                                                <?= esc($money($remainingFine)) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <!-- Ringkasan tagihan otomatis -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <strong>
                        <i class="bi bi-calculator me-1"></i>
                        Ringkasan Tagihan Otomatis
                    </strong>
                </div>

                <div class="card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <div class="small text-muted">Sisa Denda</div>
                            <strong id="summary-fine">
                                <?= esc($money($totalFine)) ?>
                            </strong>
                        </div>

                        <div class="col-6">
                            <div class="small text-muted">Sisa Bunga</div>
                            <strong id="summary-interest">
                                <?= esc($money($totalInterest)) ?>
                            </strong>
                        </div>

                        <div class="col-6">
                            <div class="small text-muted">Sisa Pokok Angsuran</div>
                            <strong id="summary-principal">
                                <?= esc($money($totalPrincipal)) ?>
                            </strong>
                        </div>

                        <div class="col-6">
                            <div class="small text-muted">Jumlah Angsuran</div>
                            <strong>
                                <?= esc((string) count($installments)) ?>
                                angsuran
                            </strong>
                        </div>
                    </div>

                    <div class="rounded-3 bg-light p-3">
                        <div class="small text-muted mb-1">
                            TOTAL KEWAJIBAN JATUH TEMPO
                        </div>

                        <h3 class="text-primary mb-0" id="total-obligation" data-total="<?= esc($totalObligation) ?>">
                            <?= esc($money($totalObligation)) ?>
                        </h3>

                        <div class="small text-muted mt-2">
                            Sistem menghitung sisa kewajiban yang tersedia
                            untuk pembayaran.
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <strong>Form Pembayaran</strong>
                </div>

                <div class="card-body">
                    <div class="alert alert-info">
                        Prioritas alokasi:
                        <strong>Denda → Bunga → Pokok</strong>.
                        Pembayaran melebihi kewajiban yang tersedia akan ditolak.
                    </div>

                    <form action="<?= site_url('loan-repayments') ?>" method="post" id="repayment-form">
                        <?= csrf_field() ?>

                        <input type="hidden" name="loan_id" value="<?= esc($loan['id']) ?>">

                        <input type="hidden" name="idempotency_key" value="<?= esc($idempotencyKey) ?>">

                        <div class="mb-3">
                            <label for="amount" class="form-label">
                                Nominal Pembayaran
                            </label>

                            <div class="input-group">
                                <span class="input-group-text">Rp</span>

                                <input type="text" inputmode="decimal" class="form-control" id="amount" name="amount" value="<?= esc(old('amount')) ?>" placeholder="Contoh: 250000" autocomplete="off" required>

                                <button type="button" class="btn btn-success" id="btn-pay-full" <?= bccomp($totalObligation, '0.00', 2) <= 0 ? 'disabled' : '' ?>>
                                    <i class="bi bi-check-circle me-1"></i>
                                    Bayar Penuh
                                </button>
                            </div>

                            <div class="form-text">
                                Masukkan angka tanpa pemisah ribuan.
                                Desimal maksimal dua digit.
                            </div>
                        </div>

                        <!-- Pratinjau alokasi -->
                        <div class="border rounded-3 p-3 mb-3" id="allocation-preview">
                            <strong class="d-block mb-3">
                                Pratinjau Alokasi Pembayaran
                            </strong>

                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Pembayaran ke denda</span>
                                <strong id="preview-fine">Rp 0,00</strong>
                            </div>

                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Pembayaran ke bunga</span>
                                <strong id="preview-interest">Rp 0,00</strong>
                            </div>

                            <div class="d-flex justify-content-between mb-3">
                                <span class="text-muted">Pembayaran ke pokok</span>
                                <strong id="preview-principal">Rp 0,00</strong>
                            </div>

                            <hr>

                            <div class="d-flex justify-content-between">
                                <strong>Sisa tagihan setelah pembayaran</strong>
                                <strong class="text-primary" id="preview-remaining">
                                    <?= esc($money($totalObligation)) ?>
                                </strong>
                            </div>

                            <div class="small mt-2" id="preview-message" aria-live="polite">
                                Masukkan nominal pembayaran untuk melihat alokasi.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="payment_date" class="form-label">
                                Tanggal Pembayaran
                            </label>

                            <input type="date" class="form-control" id="payment_date" name="payment_date" value="<?= esc(old('payment_date', $paymentDate)) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="payment_method" class="form-label">
                                Metode Pembayaran
                            </label>

                            <select class="form-select" id="payment_method" name="payment_method" required>
                                <option value="cash" <?= old('payment_method') === 'cash' ? 'selected' : '' ?>>
                                    Tunai / Kas
                                </option>

                                <option value="bank" <?= old('payment_method') === 'bank' ? 'selected' : '' ?>>
                                    Transfer / Bank
                                </option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="reference_no" class="form-label">
                                Nomor Referensi
                            </label>

                            <input type="text" class="form-control" id="reference_no" name="reference_no" maxlength="100" value="<?= esc(old('reference_no')) ?>" placeholder="Nomor bukti transfer (opsional)">
                        </div>

                        <div class="mb-4">
                            <label for="description" class="form-label">
                                Keterangan
                            </label>

                            <textarea class="form-control" id="description" name="description" rows="3" maxlength="1000"><?= esc(old('description')) ?></textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="<?= site_url('loan-repayments') ?>" class="btn btn-light">
                                Batal
                            </a>

                            <button type="submit" class="btn btn-primary" id="btn-submit-payment" <?= bccomp($totalObligation, '0.00', 2) <= 0 ? 'disabled' : '' ?>>
                                <i class="bi bi-send me-1"></i>
                                Posting Pembayaran
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        'use strict';

        const amountInput = document.getElementById('amount');
        const fullPaymentButton = document.getElementById('btn-pay-full');
        const submitButton = document.getElementById('btn-submit-payment');
        const form = document.getElementById('repayment-form');

        const totalFine = <?= json_encode($totalFine) ?>;
        const totalInterest = <?= json_encode($totalInterest) ?>;
        const totalPrincipal = <?= json_encode($totalPrincipal) ?>;

        const totalObligation = toCents(
            <?= json_encode($totalObligation) ?>
        );

        const zero = 0n;

        function toCents(value) {
            const normalized = String(value);

            if (!/^\d{1,17}(?:\.\d{1,2})?$/.test(normalized)) {
                return 0n;
            }

            const parts = normalized.split('.');
            const integer = parts[0];
            const decimal = (parts[1] || '').padEnd(2, '0');

            return BigInt(integer) * 100n + BigInt(decimal);
        }

        function formatRupiah(cents) {
            if (cents < 0n) {
                cents = 0n;
            }

            const integer = (cents / 100n).toString();
            const decimal = (cents % 100n).toString().padStart(2, '0');

            const formattedInteger = integer.replace(
                /\B(?=(\d{3})+(?!\d))/g,
                '.'
            );

            return 'Rp ' + formattedInteger + ',' + decimal;
        }

        function setText(id, value) {
            document.getElementById(id).textContent = value;
        }

        function updatePreview() {
            const rawAmount = amountInput.value.trim();

            const fineAvailable = toCents(totalFine);
            const interestAvailable = toCents(totalInterest);
            const principalAvailable = toCents(totalPrincipal);

            let payment = zero;

            if (rawAmount !== '') {
                if (!/^\d{1,17}(?:\.\d{1,2})?$/.test(rawAmount)) {
                    setText(
                        'preview-message',
                        'Format nominal tidak valid. Gunakan angka tanpa pemisah ribuan.'
                    );

                    submitButton.disabled = true;
                    return;
                }

                payment = toCents(rawAmount);
            }

            const isOverpayment = payment > totalObligation;

            let remaining = payment > totalObligation ?
                totalObligation :
                payment;

            const fineAllocation = remaining < fineAvailable ?
                remaining :
                fineAvailable;

            remaining -= fineAllocation;

            const interestAllocation = remaining < interestAvailable ?
                remaining :
                interestAvailable;

            remaining -= interestAllocation;

            const principalAllocation = remaining < principalAvailable ?
                remaining :
                principalAvailable;

            const remainingBill = totalObligation - (
                fineAllocation + interestAllocation + principalAllocation
            );

            setText('preview-fine', formatRupiah(fineAllocation));
            setText('preview-interest', formatRupiah(interestAllocation));
            setText('preview-principal', formatRupiah(principalAllocation));
            setText(
                'preview-remaining',
                formatRupiah(remainingBill)
            );

            if (rawAmount === '' || payment === zero) {
                setText(
                    'preview-message',
                    'Masukkan nominal pembayaran untuk melihat alokasi.'
                );

                submitButton.disabled = totalObligation === zero;
                return;
            }

            if (isOverpayment) {
                setText(
                    'preview-message',
                    'Nominal melebihi total kewajiban. Pembayaran tidak dapat diproses.'
                );

                submitButton.disabled = true;
                return;
            }

            setText(
                'preview-message',
                'Pratinjau berdasarkan urutan Denda → Bunga → Pokok.'
            );

            submitButton.disabled = false;
        }

        fullPaymentButton.addEventListener('click', function() {
            if (totalObligation <= zero) {
                return;
            }

            const integer = (totalObligation / 100n).toString();
            const decimal = (totalObligation % 100n).toString().padStart(2, '0');

            amountInput.value = integer + '.' + decimal;

            updatePreview();
            amountInput.focus();
        });

        amountInput.addEventListener('input', updatePreview);

        form.addEventListener('submit', function(event) {
            updatePreview();

            if (
                amountInput.value.trim() === '' ||
                !/^\d{1,17}(?:\.\d{1,2})?$/.test(amountInput.value.trim()) ||
                toCents(amountInput.value) <= zero ||
                toCents(amountInput.value) > totalObligation
            ) {
                event.preventDefault();

                amountInput.focus();

                updatePreview();
            }
        });

        updatePreview();
    });
</script>

<?= $this->endSection() ?>