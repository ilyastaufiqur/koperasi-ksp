<?php

$userName = (string) (session()->get('user_name') ?? 'Pengguna');
$userRoles = session()->get('roles') ?? [];

if (!is_array($userRoles)) {
    $userRoles = [$userRoles];
}

$roleLabels = [
    'admin' => 'Administrator',
    'manager' => 'Ketua / Manajer',
    'teller' => 'Teller / Kasir',
    'credit_officer' => 'Bagian Kredit',
    'member' => 'Anggota',
];

$displayRoles = array_map(
    static fn ($role): string => $roleLabels[$role] ?? ucfirst((string) $role),
    $userRoles
);

$initial = function_exists('mb_substr')
    ? mb_strtoupper(mb_substr($userName, 0, 1))
    : strtoupper(substr($userName, 0, 1));

?>

<header class="app-topbar">

    <div class="d-flex align-items-center gap-3">
        <button type="button" class="btn btn-light border d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Buka navigasi">
            <i class="bi bi-list fs-5"></i>
        </button>

        <div>
            <div class="fw-semibold text-dark">
                Sistem Informasi Koperasi
            </div>
            <small class="text-secondary d-none d-sm-block">
                Koperasi Simpan Pinjam
            </small>
        </div>
    </div>

    <div class="d-flex align-items-center gap-3">

        <div class="text-end d-none d-sm-block">
            <div class="fw-semibold text-dark">
                <?= esc($userName) ?>
            </div>

            <small class="text-secondary">
                <?= esc(implode(', ', $displayRoles)) ?>
            </small>
        </div>

        <div class="app-user-avatar">
            <?= esc($initial) ?>
        </div>

        <form action="<?= site_url('logout') ?>" method="post" class="m-0">
            <?= csrf_field() ?>

            <button type="submit" class="btn btn-light border" title="Keluar">
                <i class="bi bi-box-arrow-right"></i>
                <span class="d-none d-md-inline ms-1">Keluar</span>
            </button>
        </form>

    </div>
</header>