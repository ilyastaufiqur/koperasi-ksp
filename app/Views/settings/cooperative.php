<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="container-fluid py-4">
    <div class="mb-3">
        <h4 class="mb-1">Pengaturan Sistem & Identitas Koperasi</h4>
        <p class="text-secondary small mb-0">
            Data identitas di bawah ini digunakan secara otomatis sebagai kop surat resmi pada dokumen cetakan PDF dan Excel.
        </p>
    </div>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body p-4">
            <form action="<?= site_url('settings/cooperative') ?>" method="post">
                <?= csrf_field() ?>

                <div class="row g-3">
                    <?php foreach ($settings as $item) : ?>
                        <?php
                        $key = (string) $item['setting_key'];
                        $label = ucwords(str_replace('_', ' ', $key));
                        $desc = (string) ($item['description'] ?? '');
                        $val = (string) ($item['setting_value'] ?? '');
                        ?>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="set_<?= esc($key) ?>">
                                <?= esc($label) ?>
                            </label>
                            <?php if (str_contains($key, 'address')) : ?>
                                <textarea name="settings[<?= esc($key) ?>]" id="set_<?= esc($key) ?>" class="form-control" rows="2"><?= esc($val) ?></textarea>
                            <?php else : ?>
                                <input type="text" name="settings[<?= esc($key) ?>]" id="set_<?= esc($key) ?>" value="<?= esc($val) ?>" class="form-control">
                            <?php endif; ?>
                            <?php if ($desc !== '') : ?>
                                <div class="form-text"><?= esc($desc) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-4 pt-3 border-top text-end">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-save me-1"></i> Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>