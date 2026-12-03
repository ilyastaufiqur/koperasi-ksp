<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AccountingService;
use App\Services\FinancialReportService;
use App\Services\GeneralLedgerService;
use App\Services\MemberPortalService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Throwable;

final class ReportExportController extends BaseController
{
    private readonly BaseConnection $db;
    private readonly AccountingService $accountingService;
    private readonly GeneralLedgerService $ledgerService;
    private readonly FinancialReportService $reportService;
    private readonly MemberPortalService $portalService;

    public function __construct()
    {
        $this->db = Database::connect();
        $this->accountingService = new AccountingService($this->db);
        $this->ledgerService = new GeneralLedgerService($this->db);
        $this->reportService = new FinancialReportService($this->db);
        $this->portalService = new MemberPortalService($this->db);
    }

    private function getCooperativeHeader(): array
    {
        $rows = $this->db->table('cooperative_settings')
            ->whereIn('setting_key', ['cooperative_name', 'cooperative_address', 'cooperative_phone'])
            ->get()
            ->getResultArray();

        $settings = [
            'cooperative_name'    => 'Koperasi Simpan Pinjam',
            'cooperative_address' => '',
            'cooperative_phone'   => '',
        ];

        foreach ($rows as $row) {
            $settings[$row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }

        return $settings;
    }

    private function renderExcel(string $filename, string $title, string $periodText, string $tableHtml): ResponseInterface
    {
        $coop = $this->getCooperativeHeader();
        $printedAt = date('d/m/Y H:i:s');

        $html = '
        <html xmlns:x="urn:schemas-microsoft-com:office:excel">
        <head><meta charset="utf-8"></head>
        <body>
            <h3>' . esc($coop['cooperative_name']) . '</h3>
            <p>' . esc($coop['cooperative_address']) . ' ' . esc($coop['cooperative_phone']) . '</p>
            <h4>' . esc($title) . '</h4>
            <p>Periode: ' . esc($periodText) . ' | Dicetak pada: ' . esc($printedAt) . '</p>
            ' . $tableHtml . '
        </body>
        </html>';

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.ms-excel; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '.xls"')
            ->setBody($html);
    }

    private function renderPdfPrint(string $title, string $periodText, string $tableHtml): string
    {
        return view('exports/pdf_layout', [
            'coop'       => $this->getCooperativeHeader(),
            'title'      => $title,
            'periodText' => $periodText,
            'tableHtml'  => $tableHtml,
            'printedAt'  => date('d/m/Y H:i:s'),
        ]);
    }

    // ==================== 1. JURNAL UMUM ====================
    public function journals(string $format = 'pdf'): ResponseInterface|string
    {
        $startDate = (string) ($this->request->getGet('start_date') ?? date('Y-m-01'));
        $endDate = (string) ($this->request->getGet('end_date') ?? date('Y-m-t'));
        $status = (string) ($this->request->getGet('status') ?? '');

        $journals = $this->accountingService->getJournals($startDate, $endDate, $status);

        $rowsHtml = '';
        $sumDebit = 0.0;
        $sumCredit = 0.0;

        foreach ($journals as $j) {
            $sumDebit += (float) $j['total_debit'];
            $sumCredit += (float) $j['total_credit'];
            $rowsHtml .= '<tr>
                <td>' . esc($j['entry_no']) . '</td>
                <td>' . esc($j['entry_date']) . '</td>
                <td>' . esc($j['source_type'] ?? 'MANUAL') . '</td>
                <td>' . esc($j['description']) . '</td>
                <td style="text-align:right;">Rp ' . number_format((float)$j['total_debit'], 2, ',', '.') . '</td>
                <td style="text-align:right;">Rp ' . number_format((float)$j['total_credit'], 2, ',', '.') . '</td>
                <td>' . strtoupper(esc($j['status'])) . '</td>
            </tr>';
        }

        $table = '<table border="1" cellspacing="0" cellpadding="6" width="100%">
            <thead>
                <tr style="background:#f1f5f9;">
                    <th>No. Jurnal</th><th>Tanggal</th><th>Sumber</th><th>Keterangan</th>
                    <th>Total Debit</th><th>Total Kredit</th><th>Status</th>
                </tr>
            </thead>
            <tbody>' . $rowsHtml . '</tbody>
            <tfoot>
                <tr style="font-weight:bold;background:#f8fafc;">
                    <td colspan="4" style="text-align:right;">TOTAL</td>
                    <td style="text-align:right;">Rp ' . number_format($sumDebit, 2, ',', '.') . '</td>
                    <td style="text-align:right;">Rp ' . number_format($sumCredit, 2, ',', '.') . '</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>';

        $period = $startDate . ' s/d ' . $endDate;
        return $format === 'excel'
            ? $this->renderExcel('Jurnal_Umum_' . $startDate, 'Laporan Jurnal Umum', $period, $table)
            : $this->renderPdfPrint('Laporan Jurnal Umum', $period, $table);
    }

    // ==================== 2. BUKU BESAR ====================
    public function ledger(string $format = 'pdf'): ResponseInterface|string
    {
        $accountId = (int) ($this->request->getGet('account_id') ?? 0);
        $startDate = (string) ($this->request->getGet('start_date') ?? date('Y-m-01'));
        $endDate = (string) ($this->request->getGet('end_date') ?? date('Y-m-t'));

        $ledger = $this->ledgerService->getLedger($accountId, $startDate, $endDate);
        $accName = $ledger['account'] ? ($ledger['account']['code'] . ' - ' . $ledger['account']['name']) : '-';

        $rowsHtml = '<tr>
            <td colspan="5"><em>Saldo Awal Periode</em></td>
            <td style="text-align:right;font-weight:bold;">Rp ' . number_format((float)$ledger['opening_balance'], 2, ',', '.') . '</td>
        </tr>';

        foreach ($ledger['mutations'] as $m) {
            $rowsHtml .= '<tr>
                <td>' . esc($m['entry_date']) . '</td>
                <td>' . esc($m['entry_no']) . '</td>
                <td>' . esc($m['line_description'] ?: $m['journal_description']) . '</td>
                <td style="text-align:right;">Rp ' . number_format((float)$m['debit'], 2, ',', '.') . '</td>
                <td style="text-align:right;">Rp ' . number_format((float)$m['credit'], 2, ',', '.') . '</td>
                <td style="text-align:right;font-weight:bold;">Rp ' . number_format((float)$m['running_balance'], 2, ',', '.') . '</td>
            </tr>';
        }

        $table = '<table border="1" cellspacing="0" cellpadding="6" width="100%">
            <thead>
                <tr style="background:#f1f5f9;">
                    <th>Tanggal</th><th>No. Jurnal</th><th>Keterangan</th>
                    <th>Debit</th><th>Kredit</th><th>Saldo Berjalan</th>
                </tr>
            </thead>
            <tbody>' . $rowsHtml . '</tbody>
            <tfoot>
                <tr style="font-weight:bold;background:#f8fafc;">
                    <td colspan="3" style="text-align:right;">Total Mutasi & Saldo Akhir</td>
                    <td style="text-align:right;">Rp ' . number_format((float)$ledger['total_debit'], 2, ',', '.') . '</td>
                    <td style="text-align:right;">Rp ' . number_format((float)$ledger['total_credit'], 2, ',', '.') . '</td>
                    <td style="text-align:right;">Rp ' . number_format((float)$ledger['closing_balance'], 2, ',', '.') . '</td>
                </tr>
            </tfoot>
        </table>';

        $period = 'Akun: ' . $accName . ' | ' . $startDate . ' s/d ' . $endDate;
        return $format === 'excel'
            ? $this->renderExcel('Buku_Besar_' . $accountId, 'Laporan Buku Besar', $period, $table)
            : $this->renderPdfPrint('Laporan Buku Besar', $period, $table);
    }

    // ==================== 3. NERACA SALDO ====================
    public function trialBalance(string $format = 'pdf'): ResponseInterface|string
    {
        $startDate = (string) ($this->request->getGet('start_date') ?? date('Y-m-01'));
        $endDate = (string) ($this->request->getGet('end_date') ?? date('Y-m-t'));
        $report = $this->reportService->getTrialBalance($startDate, $endDate);

        $rowsHtml = '';
        foreach ($report['rows'] as $r) {
            $rowsHtml .= '<tr>
                <td>' . esc($r['code']) . '</td>
                <td>' . esc($r['name']) . '</td>
                <td style="text-align:right;">' . number_format((float)$r['opening_debit'], 2, ',', '.') . '</td>
                <td style="text-align:right;">' . number_format((float)$r['opening_credit'], 2, ',', '.') . '</td>
                <td style="text-align:right;">' . number_format((float)$r['mutation_debit'], 2, ',', '.') . '</td>
                <td style="text-align:right;">' . number_format((float)$r['mutation_credit'], 2, ',', '.') . '</td>
                <td style="text-align:right;">' . number_format((float)$r['ending_debit'], 2, ',', '.') . '</td>
                <td style="text-align:right;">' . number_format((float)$r['ending_credit'], 2, ',', '.') . '</td>
            </tr>';
        }
        $t = $report['totals'];
        $table = '<table border="1" cellspacing="0" cellpadding="6" width="100%">
            <thead>
                <tr style="background:#f1f5f9;">
                    <th rowspan="2">Kode</th><th rowspan="2">Nama Akun</th>
                    <th colspan="2">Saldo Awal</th><th colspan="2">Mutasi</th><th colspan="2">Saldo Akhir</th>
                </tr>
                <tr style="background:#f1f5f9;">
                    <th>Debit</th><th>Kredit</th><th>Debit</th><th>Kredit</th><th>Debit</th><th>Kredit</th>
                </tr>
            </thead>
            <tbody>' . $rowsHtml . '</tbody>
            <tfoot>
                <tr style="font-weight:bold;background:#f8fafc;">
                    <td colspan="2" style="text-align:right;">TOTAL</td>
                    <td style="text-align:right;">' . number_format((float)$t['opening_debit'], 2, ',', '.') . '</td>
                    <td style="text-align:right;">' . number_format((float)$t['opening_credit'], 2, ',', '.') . '</td>
                    <td style="text-align:right;">' . number_format((float)$t['mutation_debit'], 2, ',', '.') . '</td>
                    <td style="text-align:right;">' . number_format((float)$t['mutation_credit'], 2, ',', '.') . '</td>
                    <td style="text-align:right;">' . number_format((float)$t['ending_debit'], 2, ',', '.') . '</td>
                    <td style="text-align:right;">' . number_format((float)$t['ending_credit'], 2, ',', '.') . '</td>
                </tr>
            </tfoot>
        </table>';

        $period = $startDate . ' s/d ' . $endDate;
        return $format === 'excel'
            ? $this->renderExcel('Neraca_Saldo_' . $startDate, 'Laporan Neraca Saldo', $period, $table)
            : $this->renderPdfPrint('Laporan Neraca Saldo', $period, $table);
    }

    // ==================== 4. LABA RUGI / SHU ====================
    public function shu(string $format = 'pdf'): ResponseInterface|string
    {
        $startDate = (string) ($this->request->getGet('start_date') ?? date('Y-m-01'));
        $endDate = (string) ($this->request->getGet('end_date') ?? date('Y-m-t'));
        $report = $this->reportService->getIncomeStatement($startDate, $endDate);

        $rowsHtml = '<tr><td colspan="3" style="font-weight:bold;background:#eef2ff;">PENDAPATAN USAHA</td></tr>';
        foreach ($report['revenues'] as $rev) {
            $rowsHtml .= '<tr><td>' . esc($rev['code']) . '</td><td>' . esc($rev['name']) . '</td>
                <td style="text-align:right;">Rp ' . number_format((float)$rev['amount'], 2, ',', '.') . '</td></tr>';
        }
        $rowsHtml .= '<tr style="font-weight:bold;"><td colspan="2" style="text-align:right;">Total Pendapatan</td>
            <td style="text-align:right;">Rp ' . number_format((float)$report['total_revenue'], 2, ',', '.') . '</td></tr>';

        $rowsHtml .= '<tr><td colspan="3" style="font-weight:bold;background:#fef2f2;">BEBAN OPERASIONAL</td></tr>';
        foreach ($report['expenses'] as $exp) {
            $rowsHtml .= '<tr><td>' . esc($exp['code']) . '</td><td>' . esc($exp['name']) . '</td>
                <td style="text-align:right;">Rp ' . number_format((float)$exp['amount'], 2, ',', '.') . '</td></tr>';
        }
        $rowsHtml .= '<tr style="font-weight:bold;"><td colspan="2" style="text-align:right;">Total Beban</td>
            <td style="text-align:right;">Rp ' . number_format((float)$report['total_expense'], 2, ',', '.') . '</td></tr>';

        $rowsHtml .= '<tr style="font-weight:bold;background:#ecfdf5;font-size:14px;">
            <td colspan="2" style="text-align:right;">SISA HASIL USAHA (SHU)</td>
            <td style="text-align:right;">Rp ' . number_format((float)$report['net_shu'], 2, ',', '.') . '</td></tr>';

        $table = '<table border="1" cellspacing="0" cellpadding="6" width="100%">
            <thead><tr style="background:#f1f5f9;"><th>Kode</th><th>Nama Akun</th><th>Jumlah</th></tr></thead>
            <tbody>' . $rowsHtml . '</tbody>
        </table>';

        $period = $startDate . ' s/d ' . $endDate;
        return $format === 'excel'
            ? $this->renderExcel('Laporan_SHU_' . $startDate, 'Laporan Laba Rugi / Sisa Hasil Usaha (SHU)', $period, $table)
            : $this->renderPdfPrint('Laporan Laba Rugi / Sisa Hasil Usaha (SHU)', $period, $table);
    }

    // ==================== 5. MUTASI SIMPANAN PRIBADI ANGGOTA ====================
    public function memberMutations(string $format = 'pdf'): ResponseInterface|RedirectResponse|string
    {
        try {
            $userId = (int) session()->get('user_id');
            $member = $this->portalService->getAuthenticatedMember($userId);

            $startDate = (string) ($this->request->getGet('start_date') ?? date('Y-m-01'));
            $endDate = (string) ($this->request->getGet('end_date') ?? date('Y-m-t'));
            $mutations = $this->portalService->getAllSavingsMutations((int) $member['id'], $startDate, $endDate);

            $rowsHtml = '';
            foreach ($mutations as $m) {
                $tipe = $m['transaction_type'] === 'deposit' ? 'Setoran' : 'Penarikan';
                $rowsHtml .= '<tr>
                    <td>' . esc($m['transaction_date']) . '</td>
                    <td>' . esc($m['transaction_no']) . '</td>
                    <td>' . esc($m['account_no']) . '</td>
                    <td>' . esc($m['savings_type_name']) . '</td>
                    <td>' . $tipe . '</td>
                    <td style="text-align:right;">Rp ' . number_format((float)$m['amount'], 2, ',', '.') . '</td>
                    <td>' . strtoupper(esc($m['status'])) . '</td>
                </tr>';
            }

            $table = '<table border="1" cellspacing="0" cellpadding="6" width="100%">
                <thead>
                    <tr style="background:#f1f5f9;">
                        <th>Tanggal</th><th>No. Transaksi</th><th>Rekening</th>
                        <th>Jenis Simpanan</th><th>Tipe</th><th>Nominal</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>' . $rowsHtml . '</tbody>
            </table>';

            $period = 'Anggota: ' . $member['member_no'] . ' - ' . $member['full_name'] . ' | ' . $startDate . ' s/d ' . $endDate;
            return $format === 'excel'
                ? $this->renderExcel('Mutasi_Simpanan_' . $member['member_no'], 'Kartu & Mutasi Simpanan Anggota', $period, $table)
                : $this->renderPdfPrint('Kartu & Mutasi Simpanan Anggota', $period, $table);
        } catch (Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
