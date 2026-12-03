<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>

<?php
$members = [];
$savingsTypes = [];
$accountMap = [];

foreach ($accounts as $account) {
    $memberId = (int) $account['member_id'];
    $typeId = (int) $account['savings_type_id'];

    $members[$memberId] = [
        'id' => $memberId,
        'member_no' => $account['member_no'],
        'full_name' => $account['full_name'],
    ];

    $savingsTypes[$typeId] = [
        'id' => $typeId,
        'name' => $account['savings_name'],
        'code' => $account['savings_code'],
    ];

    $accountMap[$memberId][$typeId] = [
        'id' => (int) $account['id'],
        'account_no' => $account['account_no'],
        'balance' => $account['balance'],
    ];
}

$oldAccountId = (int) old('savings_account_id', 0);

$oldMemberId = 0;
$oldTypeId = 0;

foreach ($accountMap as $memberId => $types) {
    foreach ($types as $typeId => $account) {
        if ($account['id'] === $oldAccountId) {
            $oldMemberId = (int) $memberId;
            $oldTypeId = (int) $typeId;
        }
    }
}
?>

<div class="container-fluid">
    <div class="mb-4">
        <a href="<?= site_url('savings') ?>" class="text-decoration-none">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>

        <h4 class="mt-3 mb-1"><?= esc($title) ?></h4>
        <p class="text-muted mb-0">
            Pilih anggota dan jenis simpanan untuk memproses transaksi.
        </p>
    </div>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger">
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif ?>

    <?php if (session()->getFlashdata('errors')) : ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach (session()->getFlashdata('errors') as $error) : ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endif ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <?php if ($accounts === []) : ?>
                <div class="alert alert-warning mb-0">
                    Tidak ada rekening aktif yang tersedia untuk transaksi ini.
                </div>
            <?php else : ?>

                <form method="post" action="<?= site_url(
                                                'savings/' . ($type === 'deposit' ? 'deposit' : 'withdrawal')
                                            ) ?>">
                    <?= csrf_field() ?>

                    <input type="hidden" name="idempotency_key" value="<?= esc(bin2hex(random_bytes(32))) ?>">

                    <input type="hidden" name="savings_account_id" id="savings_account_id" value="<?= esc((string) $oldAccountId) ?>">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">
                                Anggota <span class="text-danger">*</span>
                            </label>

                            <select id="member_id" class="form-select" required>
                                <option value="">Pilih anggota</option>

                                <?php foreach ($members as $member) : ?>
                                    <option value="<?= esc((string) $member['id']) ?>" <?= $oldMemberId === $member['id']
                                                                                            ? 'selected'
                                                                                            : '' ?>>
                                        <?= esc($member['member_no']) ?>
                                        - <?= esc($member['full_name']) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">
                                Jenis Simpanan <span class="text-danger">*</span>
                            </label>

                            <select id="savings_type_id" class="form-select" required disabled>
                                <option value="">Pilih jenis simpanan</option>

                                <?php foreach ($savingsTypes as $savingsType) : ?>
                                    <option value="<?= esc((string) $savingsType['id']) ?>" <?= $oldTypeId === $savingsType['id']
                                                                                                ? 'selected'
                                                                                                : '' ?>>
                                        <?= esc($savingsType['name']) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <div id="account_information" class="alert alert-light border d-none">
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <small class="text-muted">Nomor Rekening</small>
                                        <div class="fw-semibold" id="account_number">-</div>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-muted">Saldo Saat Ini</small>
                                        <div class="fw-semibold" id="account_balance">-</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">
                                Nominal <span class="text-danger">*</span>
                            </label>

                            <input type="number" name="amount" class="form-control" min="0.01" step="0.01" value="<?= esc(old('amount', '')) ?>" placeholder="0.00" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">
                                Tanggal Transaksi <span class="text-danger">*</span>
                            </label>

                            <input type="date" name="transaction_date" class="form-control" max="<?= esc(date('Y-m-d')) ?>" value="<?= esc(old('transaction_date', date('Y-m-d'))) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">
                                Metode Pembayaran <span class="text-danger">*</span>
                            </label>

                            <select name="payment_method" class="form-select" required>
                                <option value="cash" <?= old('payment_method', 'cash') === 'cash'
                                                            ? 'selected'
                                                            : '' ?>>
                                    Tunai / Kas
                                </option>

                                <option value="bank" <?= old('payment_method') === 'bank'
                                                            ? 'selected'
                                                            : '' ?>>
                                    Transfer / Bank
                                </option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Keterangan</label>

                            <textarea name="description" class="form-control" rows="3" maxlength="1000" placeholder="Keterangan transaksi..."><?= esc(old('description', '')) ?></textarea>
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="d-flex justify-content-end gap-2">
                        <a href="<?= site_url('savings') ?>" class="btn btn-light">
                            Batal
                        </a>

                        <button type="submit" class="btn btn-primary" id="submit_transaction" disabled>
                            <i class="bi bi-check-circle me-1"></i>
                            Proses Transaksi
                        </button>
                    </div>
                </form>
            <?php endif ?>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const accountMap = <?= json_encode(
                                $accountMap,
                                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                            ) ?>;

        const memberSelect = document.getElementById('member_id');
        const typeSelect = document.getElementById('savings_type_id');
        const accountInput = document.getElementById('savings_account_id');
        const accountInfo = document.getElementById('account_information');
        const accountNumber = document.getElementById('account_number');
        const accountBalance = document.getElementById('account_balance');
        const submitButton = document.getElementById('submit_transaction');

        const oldTypeId = '<?= esc((string) $oldTypeId) ?>';

        function resetAccount() {
            accountInput.value = '';
            accountInfo.classList.add('d-none');
            accountNumber.textContent = '-';
            accountBalance.textContent = '-';
            submitButton.disabled = true;
        }

        function updateAccount() {
            resetAccount();

            const memberId = memberSelect.value;
            const typeId = typeSelect.value;

            const account = accountMap[memberId]?.[typeId];

            if (!account) {
                return;
            }

            accountInput.value = account.id;
            accountNumber.textContent = account.account_no;

            accountBalance.textContent = new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 2
            }).format(Number(account.balance));

            accountInfo.classList.remove('d-none');
            submitButton.disabled = false;
        }

        function updateTypes() {
            const memberId = memberSelect.value;
            const availableTypes = accountMap[memberId] || {};

            typeSelect.value = '';
            typeSelect.disabled = !memberId;

            Array.from(typeSelect.options).forEach(function(option) {
                if (!option.value) {
                    option.hidden = false;
                    return;
                }

                option.hidden = !Object.prototype.hasOwnProperty.call(
                    availableTypes,
                    option.value
                );
            });

            resetAccount();
        }

        memberSelect.addEventListener('change', updateTypes);
        typeSelect.addEventListener('change', updateAccount);

        if (memberSelect.value) {
            updateTypes();

            if (oldTypeId && accountMap[memberSelect.value]?.[oldTypeId]) {
                typeSelect.value = oldTypeId;
                updateAccount();
            }
        }
    });
</script>

<?= $this->endSection() ?>