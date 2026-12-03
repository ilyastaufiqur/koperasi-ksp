<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<?php
$members = is_array($members ?? null) ? $members : [];
$products = is_array($products ?? null) ? $products : [];
$errors = session()->getFlashdata('errors') ?? [];
?>

<div class="container-fluid">
    <div class="mb-4">
        <h4 class="mb-1">Pengajuan Pinjaman Baru</h4>
        <p class="text-muted mb-0">Buat simulasi sebelum mengirim pengajuan kepada Manager.</p>
    </div>

    <?php if ($error = session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger"><?= esc($error) ?></div>
    <?php endif ?>

    <?php if ($errors !== []) : ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $message) : ?>
                    <li><?= esc($message) ?></li>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endif ?>

    <form method="post" action="<?= site_url('loans') ?>" id="loanForm">
        <?= csrf_field() ?>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h5 class="mb-3">Data Pengajuan</h5>

                        <div class="mb-3">
                            <label class="form-label">Anggota</label>
                            <select name="member_id" class="form-select" required>
                                <option value="">Pilih anggota</option>
                                <?php foreach ($members as $member) : ?>
                                    <option value="<?= (int) $member['id'] ?>" <?= (string) old('member_id') === (string) $member['id'] ? 'selected' : '' ?>>
                                        <?= esc($member['full_name'] ?? '') ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Produk Pinjaman</label>
                            <select name="loan_product_id" id="loanProduct" class="form-select" required>
                                <option value="">Pilih produk</option>
                                <?php foreach ($products as $product) : ?>
                                    <?php $rateClean = rtrim(rtrim((string) ($product['interest_rate'] ?? '0'), '0'), '.'); ?>
                                    <option value="<?= (int) $product['id'] ?>" <?= (string) old('loan_product_id') === (string) $product['id'] ? 'selected' : '' ?>>
                                        <?= esc($product['name'] ?? '') ?>
                                        - <?= esc(ucfirst((string) ($product['interest_method'] ?? ''))) ?>
                                        - <?= esc($rateClean) ?>%/bulan
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>


                        <div class="mb-3">
                            <label class="form-label">Nominal Pinjaman (Rp)</label>
                            <input type="text" name="principal_amount" id="principalAmount" class="form-control" inputmode="numeric" value="<?= esc(old('principal_amount')) ?>" placeholder="Contoh: 5.000.000" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Tenor</label>
                            <div class="input-group">
                                <input type="number" name="term_months" id="termMonths" class="form-control" min="1" max="120" value="<?= esc(old('term_months')) ?>" required>
                                <span class="input-group-text">Bulan</span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Tanggal Pengajuan</label>
                            <input type="date" name="application_date" id="applicationDate" class="form-control" value="<?= esc(old('application_date') ?: date('Y-m-d')) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Tujuan Pinjaman</label>
                            <textarea name="purpose" class="form-control" rows="3" maxlength="500" required><?= esc(old('purpose')) ?></textarea>
                        </div>

                        <button type="button" id="simulateButton" class="btn btn-outline-primary">
                            <i class="bi bi-calculator me-1"></i> Simulasi Pinjaman
                        </button>

                        <button type="submit" class="btn btn-primary">
                            Simpan Draft
                        </button>

                        <a href="<?= site_url('loans') ?>" class="btn btn-light">Kembali</a>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h5 class="mb-3">Hasil Simulasi</h5>

                        <div id="simulationMessage" class="text-muted">
                            Lengkapi data lalu klik Simulasi Pinjaman.
                        </div>

                        <div id="simulationResult" class="d-none">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Pokok pinjaman</span>
                                <strong id="resultPrincipal">-</strong>
                            </div>

                            <div class="d-flex justify-content-between mb-2">
                                <span>Total bunga</span>
                                <strong id="resultInterest">-</strong>
                            </div>

                            <div class="d-flex justify-content-between mb-3">
                                <span>Total pembayaran</span>
                                <strong id="resultTotal">-</strong>
                            </div>

                            <hr>

                            <h6>Jadwal Angsuran</h6>

                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Ke</th>
                                            <th>Jatuh Tempo</th>
                                            <th class="text-end">Angsuran</th>
                                        </tr>
                                    </thead>
                                    <tbody id="scheduleBody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="alert alert-info mt-3">
                    Simulasi dan penyimpanan draft tidak mengubah saldo kas,
                    piutang, simpanan, atau jurnal koperasi.
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    (() => {
        'use strict';

        const form = document.getElementById('loanForm');
        const amountInput = document.getElementById('principalAmount');
        const simulateButton = document.getElementById('simulateButton');

        const rupiah = value => {
            const amount = Number(value);

            if (!Number.isFinite(amount)) {
                throw new Error('Nominal simulasi dari server tidak valid.');
            }

            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(amount);
        };

        const normalizeAmount = value => value.replace(/[^\d]/g, '');

        const updateCsrfToken = payload => {
            if (!payload || !payload.csrf) {
                return;
            }

            const tokenInput = form.querySelector(
                'input[name="<?= csrf_token() ?>"]'
            );

            if (tokenInput) {
                tokenInput.value = payload.csrf;
            }
        };

        amountInput.addEventListener('input', () => {
            const digits = normalizeAmount(amountInput.value);

            amountInput.value = digits ?
                new Intl.NumberFormat('id-ID').format(Number(digits)) :
                '';
        });

        form.addEventListener('submit', () => {
            amountInput.value = normalizeAmount(amountInput.value);
        });

        simulateButton.addEventListener('click', async () => {
            const data = new FormData(form);

            data.set('principal_amount', normalizeAmount(amountInput.value));

            const message = document.getElementById('simulationMessage');
            const result = document.getElementById('simulationResult');

            message.textContent = 'Menghitung simulasi...';
            result.classList.add('d-none');
            simulateButton.disabled = true;

            try {
                const response = await fetch(
                    '<?= site_url('loans/simulate') ?>', {
                        method: 'POST',
                        body: data,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin'
                    }
                );

                const payload = await response.json();

                updateCsrfToken(payload);

                if (!response.ok || !payload.success) {
                    throw new Error(
                        payload.message ||
                        Object.values(payload.errors || {}).join(' ') ||
                        'Simulasi gagal diproses.'
                    );
                }

                const simulation = payload.data;

                document.getElementById('resultPrincipal').textContent =
                    rupiah(simulation.principal_amount);

                document.getElementById('resultInterest').textContent =
                    rupiah(simulation.total_interest);

                document.getElementById('resultTotal').textContent =
                    rupiah(simulation.total_payment);

                const scheduleBody = document.getElementById('scheduleBody');
                scheduleBody.replaceChildren();

                simulation.schedule.forEach(item => {
                    const row = document.createElement('tr');

                    const numberCell = document.createElement('td');
                    numberCell.textContent = item.installment_number;

                    const dateCell = document.createElement('td');
                    dateCell.textContent = item.due_date;

                    const amountCell = document.createElement('td');
                    amountCell.className = 'text-end';
                    amountCell.textContent = rupiah(item.total_amount);

                    row.append(numberCell, dateCell, amountCell);
                    scheduleBody.appendChild(row);
                });

                result.classList.remove('d-none');
                message.textContent = 'Simulasi berhasil dihitung.';
            } catch (error) {
                message.textContent = error.message;
            } finally {
                simulateButton.disabled = false;
            }
        });
    })();
</script>

<?= $this->endSection() ?>