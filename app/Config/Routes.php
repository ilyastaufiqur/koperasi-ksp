<?php

declare(strict_types=1);

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ============================== AUTH ==============================

$routes->get('login', 'Auth\AuthController::index');
$routes->post('login', 'Auth\AuthController::authenticate');

$routes->post('login/demo/(:alpha)', 'Auth\AuthController::demoLogin/$1');


// ============================== DASHBOARD ==============================

$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->post('logout', 'Auth\AuthController::logout');

    $routes->get('/', 'DashboardController::index');
    $routes->get('dashboard', 'DashboardController::index');

    // ============================== ANGGOTA ==============================

    $routes->group('members', static function (RouteCollection $routes): void {
        $routes->get('/', 'MemberController::index', [
            'filter' => 'permission:members.view',
        ]);

        $routes->get('new', 'MemberController::create', [
            'filter' => 'permission:members.create',
        ]);

        $routes->post('/', 'MemberController::store', [
            'filter' => 'permission:members.create',
        ]);

        $routes->get('(:num)', 'MemberController::show/$1', [
            'filter' => 'permission:members.view',
        ]);

        $routes->get('(:num)/edit', 'MemberController::edit/$1', [
            'filter' => 'permission:members.update',
        ]);

        $routes->put('(:num)', 'MemberController::update/$1', [
            'filter' => 'permission:members.update',
        ]);
    });
});

// ============================== PENGGUNA ==============================

$routes->group('users', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'UserManagementController::index', [
        'filter' => 'permission:admin.users',
    ]);

    $routes->get('create', 'UserManagementController::create', [
        'filter' => 'permission:admin.users',
    ]);

    $routes->post('/', 'UserManagementController::store', [
        'filter' => 'permission:admin.users',
    ]);

    $routes->get('(:num)/edit', 'UserManagementController::edit/$1', [
        'filter' => 'permission:admin.users',
    ]);

    $routes->put('(:num)', 'UserManagementController::update/$1', [
        'filter' => 'permission:admin.users',
    ]);
});

// ============================== MASTER JENIS SIMPANAN ==============================

$routes->group('savings-types', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'SavingsTypeController::index', [
        'filter' => 'permission:savings.view',
    ]);

    $routes->get('create', 'SavingsTypeController::create', [
        'filter' => 'permission:savings.manage_types',
    ]);

    $routes->post('store', 'SavingsTypeController::store', [
        'filter' => 'permission:savings.manage_types',
    ]);

    $routes->get('edit/(:num)', 'SavingsTypeController::edit/$1', [
        'filter' => 'permission:savings.manage_types',
    ]);

    $routes->post('update/(:num)', 'SavingsTypeController::update/$1', [
        'filter' => 'permission:savings.manage_types',
    ]);

    $routes->post('toggle-status/(:num)', 'SavingsTypeController::toggleStatus/$1', [
        'filter' => 'permission:savings.manage_types',
    ]);
});

// ============================== TRANSAKSI SIMPANAN ==============================

$routes->group('savings', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'SavingsController::index', [
        'filter' => 'permission:savings.view',
    ]);

    $routes->get('deposit', 'SavingsController::createDeposit', [
        'filter' => 'permission:savings.deposit',
    ]);

    $routes->post('deposit', 'SavingsController::storeDeposit', [
        'filter' => 'permission:savings.deposit',
    ]);

    $routes->get('withdrawal', 'SavingsController::createWithdrawal', [
        'filter' => 'permission:savings.withdraw',
    ]);

    $routes->post('withdrawal', 'SavingsController::storeWithdrawal', [
        'filter' => 'permission:savings.withdraw',
    ]);

    $routes->get('detail/(:num)', 'SavingsController::show/$1', [
        'filter' => 'permission:savings.view',
    ]);
});

// ============================== MASTER PRODUK PINJAMAN ==============================

$routes->group('loan-products', ['filter' => 'auth'], static function ($routes): void {
    $routes->get('/', 'LoanProductController::index', [
        'filter' => 'permission:loans.manage_products',
    ]);

    $routes->get('new', 'LoanProductController::new', [
        'filter' => 'permission:loans.manage_products',
    ]);

    $routes->post('/', 'LoanProductController::create', [
        'filter' => 'permission:loans.manage_products',
    ]);

    $routes->get('(:num)/edit', 'LoanProductController::edit/$1', [
        'filter' => 'permission:loans.manage_products',
    ]);

    $routes->post('(:num)', 'LoanProductController::update/$1', [
        'filter' => 'permission:loans.manage_products',
    ]);

    $routes->post('(:num)/toggle', 'LoanProductController::toggle/$1', [
        'filter' => 'permission:loans.manage_products',
    ]);
});

// ============================== PENGAJUAN DAN PERSETUJUAN PINJAMAN ==============================

$routes->group('loans', ['filter' => 'auth'], static function ($routes): void {
    $routes->get('/', 'LoanApplicationController::index', [
        'filter' => 'permission:loans.view',
    ]);

    $routes->get('new', 'LoanApplicationController::create', [
        'filter' => 'permission:loans.apply',
    ]);

    $routes->post('/', 'LoanApplicationController::store', [
        'filter' => 'permission:loans.apply',
    ]);

    $routes->post('simulate', 'LoanApplicationController::simulate', [
        'filter' => 'permission:loans.apply',
    ]);

    $routes->get('(:num)', 'LoanApplicationController::show/$1', [
        'filter' => 'permission:loans.view',
    ]);

    $routes->post('(:num)/submit', 'LoanApplicationController::submit/$1', [
        'filter' => 'permission:loans.apply',
    ]);

    $routes->post('(:num)/decision', 'LoanApplicationController::decide/$1', [
        'filter' => 'permission:loans.approve',
    ]);
});

// ============================== PENCAIRAN PINJAMAN ==============================

$routes->group('loan-disbursements', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    // Daftar pencairan.
    $routes->get('/', 'LoanDisbursementController::index', [
        'filter' => 'permission:loans.view',
    ]);

    // Proses pencairan berdasarkan ID pinjaman.
    $routes->post('(:num)', 'LoanDisbursementController::store/$1', [
        'filter' => 'permission:loans.disburse',
    ]);

    // Detail pencairan.
    $routes->get('(:num)', 'LoanDisbursementController::show/$1', [
        'filter' => 'permission:loans.view',
    ]);
});

// ============================== PEMBAYARAN ANGSURAN ==============================

$routes->group('loan-repayments', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'LoanRepaymentController::index', [
        'filter' => 'permission:payments.view',
    ]);

    $routes->get('new/(:num)', 'LoanRepaymentController::create/$1', [
        'filter' => 'permission:payments.create',
    ]);

    $routes->post('/', 'LoanRepaymentController::store', [
        'filter' => 'permission:payments.create',
    ]);

    $routes->get('(:num)', 'LoanRepaymentController::show/$1', [
        'filter' => 'permission:payments.view',
    ]);
});

// ==================== DENDAAA ===================
$routes->group('loan-fines', [
    'filter' => 'auth',
], static function ($routes): void {
    $routes->get('/', 'LoanFineController::index', [
        'filter' => 'permission:fines.view',
    ]);

    $routes->get('detail/(:num)', 'LoanFineController::show/$1', [
        'filter' => 'permission:fines.view',
    ]);

    $routes->post('assess', 'LoanFineController::assess', [
        'filter' => 'permission:fines.assess',
    ]);
});


// ============================== REVERSAL / VOID TRANSAKSI ==============================
$routes->group('reversals', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'ReversalController::index', [
        'filter' => 'permission:accounting.journals.view',
    ]);

    $routes->post('(:num)', 'ReversalController::store/$1', [
        'filter' => 'permission:accounting.journals.view',
    ]);
});

// ============================== AKUNTANSI (COA, JURNAL, BUKU BESAR) ==============================
$routes->group('accounting', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('coa', 'CoaController::index', [
        'filter' => 'permission:accounting.coa.manage',
    ]);
    $routes->post('coa', 'CoaController::store', [
        'filter' => 'permission:accounting.coa.manage',
    ]);
    $routes->post('coa/(:num)', 'CoaController::update/$1', [
        'filter' => 'permission:accounting.coa.manage',
    ]);
    $routes->post('coa/mappings/(:num)', 'CoaController::updateMapping/$1', [
        'filter' => 'permission:accounting.coa.manage',
    ]);

    $routes->get('journals', 'JournalController::index', [
        'filter' => 'permission:accounting.journals.view',
    ]);
    $routes->get('journals/(:num)', 'JournalController::show/$1', [
        'filter' => 'permission:accounting.journals.view',
    ]);

    $routes->get('ledger', 'GeneralLedgerController::index', [
        'filter' => 'permission:accounting.ledger.view',
    ]);
});


// ============================== LAPORAN KEUANGAN & TUTUP PERIODE ==============================
$routes->group('reports', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('trial-balance', 'FinancialReportController::trialBalance', [
        'filter' => 'permission:accounting.trial_balance.view',
    ]);

    $routes->get('shu', 'FinancialReportController::incomeStatement', [
        'filter' => 'permission:reports.financial.view',
    ]);
});

$routes->group('accounting/periods', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'FinancialReportController::periods', [
        'filter' => 'permission:accounting.period.close',
    ]);
    $routes->post('(:num)/close', 'FinancialReportController::closePeriod/$1', [
        'filter' => 'permission:accounting.period.close',
    ]);
    $routes->post('(:num)/reopen', 'FinancialReportController::reopenPeriod/$1', [
        'filter' => 'permission:accounting.period.close',
    ]);
});


// ============================== PORTAL ANGGOTA (PRD 6.14) ==============================
$routes->group('member-portal', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'MemberPortalController::index', [
        'filter' => 'permission:member_portal.view',
    ]);
    $routes->get('mutations', 'MemberPortalController::mutations', [
        'filter' => 'permission:member_portal.savings.view',
    ]);
});

// ============================== AUDIT TRAIL / ACTIVITY LOG (PRD 6.15) ==============================
$routes->get('audit-logs', 'AuditLogController::index', [
    'filter' => ['auth', 'permission:audit.view'],
]);

// ============================== EKSPOR PDF & EXCEL (PRD 6.16) ==============================
$routes->group('exports', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('journals/(:alpha)', 'ReportExportController::journals/$1', [
        'filter' => 'permission:reports.export',
    ]);
    $routes->get('ledger/(:alpha)', 'ReportExportController::ledger/$1', [
        'filter' => 'permission:reports.export',
    ]);
    $routes->get('trial-balance/(:alpha)', 'ReportExportController::trialBalance/$1', [
        'filter' => 'permission:reports.export',
    ]);
    $routes->get('shu/(:alpha)', 'ReportExportController::shu/$1', [
        'filter' => 'permission:reports.export',
    ]);
    $routes->get('member-mutations/(:alpha)', 'ReportExportController::memberMutations/$1', [
        'filter' => 'permission:member_portal.savings.view',
    ]);
});


// ============================== PENGATURAN SISTEM & IDENTITAS KOPERASI ==============================
$routes->group('settings', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('cooperative', 'CooperativeSettingController::index', [
        'filter' => 'permission:settings.manage',
    ]);
    $routes->post('cooperative', 'CooperativeSettingController::update', [
        'filter' => 'permission:settings.manage',
    ]);
});
