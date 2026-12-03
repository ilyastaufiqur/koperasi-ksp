<?php

declare(strict_types=1);

$permissions = session()->get('permissions') ?? [];
$roles = session()->get('roles') ?? [];

if (!is_array($permissions)) {
    $permissions = [];
}

if (!is_array($roles)) {
    $roles = [$roles];
}

$isAdmin = in_array('admin', $roles, true);

$hasPermission = static fn (string $permission): bool =>
$isAdmin || in_array($permission, $permissions, true);

$canViewMembers = $hasPermission('members.view');
$canManageUsers = $hasPermission('admin.users');

$canViewLoanProducts = $hasPermission('loans.manage_products');
$canManageSettings = $hasPermission('settings.manage');

$canViewLoans = $hasPermission('loans.view');
$canApplyLoans = $hasPermission('loans.apply');
$canApproveLoans = $hasPermission('loans.approve');
$canDisburseLoans = $hasPermission('loans.disburse');
$canViewRepayments = $hasPermission('payments.view');
$canCreateRepayments = $hasPermission('payments.create');

$canManageCoa = $hasPermission('accounting.coa.manage');
$canViewJournals = $hasPermission('accounting.journals.view');
$canViewLedger = $hasPermission('accounting.ledger.view');
$canViewTrialBalance = $hasPermission('accounting.trial_balance.view');
$canViewReports = $hasPermission('reports.financial.view');
$canClosePeriod = $hasPermission('accounting.period.close');

$currentPath = trim(uri_string(), '/');
$currentLoanStatus = (string) service('request')->getGet('status');

$isDashboardActive = in_array($currentPath, ['', 'dashboard'], true);
$isMembersActive = $currentPath === 'members' || str_starts_with($currentPath, 'members/');
$isUsersActive = $currentPath === 'users' || str_starts_with($currentPath, 'users/');
$isLoanProductsActive = $currentPath === 'loan-products' || str_starts_with($currentPath, 'loan-products/');
$isSettingsActive = $currentPath === 'settings/cooperative' || str_starts_with($currentPath, 'settings/');

$isLoansActive = $currentPath === 'loans' || str_starts_with($currentPath, 'loans/');
$isLoanApprovalsActive = $currentPath === 'loans' && $currentLoanStatus === 'submitted';
$isLoanDisbursementsActive = $currentPath === 'loan-disbursements' || str_starts_with($currentPath, 'loan-disbursements/');
$isLoanRepaymentsActive = $currentPath === 'loan-repayments' || str_starts_with($currentPath, 'loan-repayments/');
$isLoanFinesActive = $currentPath === 'loan-fines' || str_starts_with($currentPath, 'loan-fines/');

$isSavingsActive = $currentPath === 'savings' || str_starts_with($currentPath, 'savings/');
$isSavingsTypesActive = $currentPath === 'savings-types' || str_starts_with($currentPath, 'savings-types/');

$isReversalsActive = $currentPath === 'reversals' || str_starts_with($currentPath, 'reversals/');
$isCoaActive = $currentPath === 'accounting/coa' || str_starts_with($currentPath, 'accounting/coa/');
$isJournalsActive = $currentPath === 'accounting/journals' || str_starts_with($currentPath, 'accounting/journals/');
$isLedgerActive = $currentPath === 'accounting/ledger' || str_starts_with($currentPath, 'accounting/ledger/');
$isTrialBalanceActive = $currentPath === 'reports/trial-balance' || str_starts_with($currentPath, 'reports/trial-balance/');
$isShuActive = $currentPath === 'reports/shu' || str_starts_with($currentPath, 'reports/shu/');
$isPeriodsActive = $currentPath === 'accounting/periods' || str_starts_with($currentPath, 'accounting/periods/');

// Status grup terbuka otomatis jika salah satu sub-menu di dalamnya aktif
$isMasterOpen = $isMembersActive || $isUsersActive || $isLoanProductsActive || $isSettingsActive;
$isSavingsOpen = $isSavingsActive || $isSavingsTypesActive;
$isLoansOpen = $isLoansActive || $isLoanDisbursementsActive || $isLoanRepaymentsActive || $isLoanFinesActive;
$isAccountingOpen = $isCoaActive || $isJournalsActive || $isReversalsActive || $isLedgerActive || $isTrialBalanceActive || $isShuActive || $isPeriodsActive;
?>

<aside class="app-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="appSidebar" aria-labelledby="appSidebarLabel">
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon">
            <i class="bi bi-bank2"></i>
        </div>
        <div>
            <div class="sidebar-brand-title" id="appSidebarLabel">Koperasi KSP</div>
            <div class="sidebar-brand-subtitle">Sistem Informasi Koperasi</div>
        </div>
        <button type="button" class="btn-close d-lg-none ms-auto" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
    </div>

    <div class="sidebar-content" id="sidebarAccordion">
        <?php if ($hasPermission('dashboard.view')) : ?>
            <a href="<?= site_url('dashboard') ?>" class="sidebar-link <?= $isDashboardActive ? 'active' : '' ?>">
                <i class="bi bi-grid-1x2"></i>
                <span>Dashboard</span>
            </a>
        <?php endif; ?>

        <?php if (!$isAdmin && $hasPermission('member_portal.view')) : ?>
            <a href="<?= site_url('member-portal') ?>" class="sidebar-link <?= $currentPath === 'member-portal' ? 'active' : '' ?>">
                <i class="bi bi-person-badge"></i>
                <span>Portal Anggota</span>
            </a>
            <a href="<?= site_url('member-portal/mutations') ?>" class="sidebar-link <?= $currentPath === 'member-portal/mutations' ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-text"></i>
                <span>Mutasi Simpanan Saya</span>
            </a>
        <?php endif; ?>

        <!-- GRUP 1: DATA MASTER -->
        <?php if ($canViewMembers || $canManageUsers || $canViewLoanProducts || $canManageSettings) : ?>
            <a class="sidebar-link d-flex justify-content-between align-items-center <?= $isMasterOpen ? '' : 'collapsed' ?>" data-bs-toggle="collapse" href="#menuMaster" role="button" aria-expanded="<?= $isMasterOpen ? 'true' : 'false' ?>">
                <span><i class="bi bi-folder2-open me-2"></i>Data Master</span>
                <i class="bi bi-chevron-down small"></i>
            </a>
            <div class="collapse ps-3 <?= $isMasterOpen ? 'show' : '' ?>" id="menuMaster" data-bs-parent="#sidebarAccordion">
                <?php if ($canViewMembers) : ?>
                    <a href="<?= site_url('members') ?>" class="sidebar-link <?= $isMembersActive ? 'active' : '' ?>">
                        <i class="bi bi-people"></i>
                        <span>Data Anggota</span>
                    </a>
                <?php endif; ?>
                <?php if ($canManageUsers) : ?>
                    <a href="<?= site_url('users') ?>" class="sidebar-link <?= $isUsersActive ? 'active' : '' ?>">
                        <i class="bi bi-person-gear"></i>
                        <span>Manajemen Pengguna</span>
                    </a>
                <?php endif; ?>
                <?php if ($canViewLoanProducts) : ?>
                    <a href="<?= site_url('loan-products') ?>" class="sidebar-link <?= $isLoanProductsActive ? 'active' : '' ?>">
                        <i class="bi bi-cash-stack"></i>
                        <span>Produk Pinjaman</span>
                    </a>
                <?php endif; ?>
                <?php if ($canManageSettings) : ?>
                    <a href="<?= site_url('settings/cooperative') ?>" class="sidebar-link <?= $isSettingsActive ? 'active' : '' ?>">
                        <i class="bi bi-gear"></i>
                        <span>Pengaturan Koperasi</span>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- GRUP 2: SIMPANAN -->
        <?php if ($hasPermission('savings.view') || $hasPermission('savings.deposit') || $hasPermission('savings.withdraw') || $hasPermission('savings.manage_types')) : ?>
            <a class="sidebar-link d-flex justify-content-between align-items-center <?= $isSavingsOpen ? '' : 'collapsed' ?>" data-bs-toggle="collapse" href="#menuSavings" role="button" aria-expanded="<?= $isSavingsOpen ? 'true' : 'false' ?>">
                <span><i class="bi bi-wallet2 me-2"></i>Simpanan</span>
                <i class="bi bi-chevron-down small"></i>
            </a>
            <div class="collapse ps-3 <?= $isSavingsOpen ? 'show' : '' ?>" id="menuSavings" data-bs-parent="#sidebarAccordion">
                <?php if ($hasPermission('savings.view')) : ?>
                    <a href="<?= site_url('savings') ?>" class="sidebar-link <?= $isSavingsActive ? 'active' : '' ?>">
                        <i class="bi bi-arrow-left-right"></i>
                        <span>Transaksi Simpanan</span>
                    </a>
                <?php endif; ?>
                <?php if ($hasPermission('savings.manage_types')) : ?>
                    <a href="<?= site_url('savings-types') ?>" class="sidebar-link <?= $isSavingsTypesActive ? 'active' : '' ?>">
                        <i class="bi bi-collection"></i>
                        <span>Jenis Simpanan</span>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- GRUP 3: PINJAMAN -->
        <?php if ($canViewLoans || $canApplyLoans || $canApproveLoans || $canViewRepayments || $canCreateRepayments) : ?>
            <a class="sidebar-link d-flex justify-content-between align-items-center <?= $isLoansOpen ? '' : 'collapsed' ?>" data-bs-toggle="collapse" href="#menuLoans" role="button" aria-expanded="<?= $isLoansOpen ? 'true' : 'false' ?>">
                <span><i class="bi bi-cash-coin me-2"></i>Pinjaman</span>
                <i class="bi bi-chevron-down small"></i>
            </a>
            <div class="collapse ps-3 <?= $isLoansOpen ? 'show' : '' ?>" id="menuLoans" data-bs-parent="#sidebarAccordion">
                <?php if ($canViewLoans || $canApplyLoans) : ?>
                    <a href="<?= site_url('loans') ?>" class="sidebar-link <?= ($isLoansActive && !$isLoanApprovalsActive) ? 'active' : '' ?>">
                        <i class="bi bi-file-earmark-plus"></i>
                        <span>Pengajuan Pinjaman</span>
                    </a>
                <?php endif; ?>
                <?php if ($canApproveLoans) : ?>
                    <a href="<?= site_url('loans?status=submitted') ?>" class="sidebar-link <?= $isLoanApprovalsActive ? 'active' : '' ?>">
                        <i class="bi bi-clipboard-check"></i>
                        <span>Persetujuan Pinjaman</span>
                    </a>
                <?php endif; ?>
                <?php if ($canViewLoans) : ?>
                    <a href="<?= site_url('loan-disbursements') ?>" class="sidebar-link <?= $isLoanDisbursementsActive ? 'active' : '' ?>">
                        <i class="bi bi-bank"></i>
                        <span>Pencairan Pinjaman</span>
                    </a>
                <?php endif; ?>
                <?php if ($canViewRepayments || $canCreateRepayments) : ?>
                    <a href="<?= site_url('loan-repayments') ?>" class="sidebar-link <?= $isLoanRepaymentsActive ? 'active' : '' ?>">
                        <i class="bi bi-receipt"></i>
                        <span>Pembayaran Angsuran</span>
                    </a>
                <?php endif; ?>
                <a href="<?= site_url('loan-fines') ?>" class="sidebar-link <?= $isLoanFinesActive ? 'active' : '' ?>">
                    <i class="bi bi-exclamation-triangle"></i>
                    <span>Denda Pinjaman</span>
                </a>
            </div>
        <?php endif; ?>

        <!-- GRUP 4: AKUNTANSI & LAPORAN -->
        <?php if ($canManageCoa || $canViewJournals || $canViewLedger || $canViewTrialBalance || $canViewReports || $canClosePeriod) : ?>
            <a class="sidebar-link d-flex justify-content-between align-items-center <?= $isAccountingOpen ? '' : 'collapsed' ?>" data-bs-toggle="collapse" href="#menuAccounting" role="button" aria-expanded="<?= $isAccountingOpen ? 'true' : 'false' ?>">
                <span><i class="bi bi-journal-bookmark me-2"></i>Akuntansi & Laporan</span>
                <i class="bi bi-chevron-down small"></i>
            </a>
            <div class="collapse ps-3 <?= $isAccountingOpen ? 'show' : '' ?>" id="menuAccounting" data-bs-parent="#sidebarAccordion">
                <?php if ($canManageCoa) : ?>
                    <a href="<?= site_url('accounting/coa') ?>" class="sidebar-link <?= $isCoaActive ? 'active' : '' ?>">
                        <i class="bi bi-list-columns-reverse"></i>
                        <span>Bagan Akun (COA)</span>
                    </a>
                <?php endif; ?>
                <?php if ($canViewJournals) : ?>
                    <a href="<?= site_url('accounting/journals') ?>" class="sidebar-link <?= $isJournalsActive ? 'active' : '' ?>">
                        <i class="bi bi-journal-text"></i>
                        <span>Jurnal Umum</span>
                    </a>
                    <a href="<?= site_url('reversals') ?>" class="sidebar-link <?= $isReversalsActive ? 'active' : '' ?>">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>Reversal / Void</span>
                    </a>
                <?php endif; ?>
                <?php if ($canViewLedger) : ?>
                    <a href="<?= site_url('accounting/ledger') ?>" class="sidebar-link <?= $isLedgerActive ? 'active' : '' ?>">
                        <i class="bi bi-book"></i>
                        <span>Buku Besar</span>
                    </a>
                <?php endif; ?>
                <?php if ($canViewTrialBalance) : ?>
                    <a href="<?= site_url('reports/trial-balance') ?>" class="sidebar-link <?= $isTrialBalanceActive ? 'active' : '' ?>">
                        <i class="bi bi-calculator"></i>
                        <span>Neraca Saldo</span>
                    </a>
                <?php endif; ?>
                <?php if ($canViewReports) : ?>
                    <a href="<?= site_url('reports/shu') ?>" class="sidebar-link <?= $isShuActive ? 'active' : '' ?>">
                        <i class="bi bi-bar-chart-line"></i>
                        <span>Laba Rugi / SHU</span>
                    </a>
                <?php endif; ?>
                <?php if ($canClosePeriod) : ?>
                    <a href="<?= site_url('accounting/periods') ?>" class="sidebar-link <?= $isPeriodsActive ? 'active' : '' ?>">
                        <i class="bi bi-calendar-check"></i>
                        <span>Periode Akuntansi</span>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($hasPermission('audit.view')) : ?>
            <a href="<?= site_url('audit-logs') ?>" class="sidebar-link <?= $currentPath === 'audit-logs' ? 'active' : '' ?>">
                <i class="bi bi-shield-check"></i>
                <span>Audit Trail / Log</span>
            </a>
        <?php endif; ?>
    </div>
</aside>