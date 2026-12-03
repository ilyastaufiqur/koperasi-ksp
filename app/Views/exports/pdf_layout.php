<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title><?= esc($title) ?></title>
    <style>
        @page {
            size: A4;
            margin: 15mm;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #1e293b;
        }

        .header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 16px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }

        .coop-name {
            font-size: 18px;
            font-weight: bold;
            margin: 0;
        }

        .coop-meta {
            font-size: 11px;
            color: #475569;
            margin: 2px 0 0 0;
        }

        .report-title {
            font-size: 15px;
            font-weight: bold;
            margin: 0 0 4px 0;
        }

        .report-period {
            font-size: 11px;
            color: #475569;
            margin: 0 0 14px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }

        th,
        td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
        }

        th {
            background-color: #f1f5f9;
            text-align: left;
        }

        .footer {
            margin-top: 18px;
            font-size: 10px;
            color: #64748b;
            display: flex;
            justify-content: space-between;
        }

        .no-print {
            margin-bottom: 14px;
            text-align: right;
        }

        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding:8px 16px;background:#2563eb;color:#fff;border:none;border-radius:4px;cursor:pointer;">
            Cetak / Simpan sebagai PDF
        </button>
    </div>

    <div class="header">
        <div>
            <p class="coop-name"><?= esc($coop['cooperative_name']) ?></p>
            <?php if (!empty($coop['cooperative_address']) || !empty($coop['cooperative_phone'])) : ?>
                <p class="coop-meta"><?= esc($coop['cooperative_address']) ?> <?= esc($coop['cooperative_phone']) ?></p>
            <?php endif; ?>
        </div>
        <div style="text-align:right;font-size:11px;color:#475569;">
            Dicetak: <?= esc($printedAt) ?>
        </div>
    </div>

    <p class="report-title"><?= esc($title) ?></p>
    <p class="report-period"><?= esc($periodText) ?></p>

    <?= $tableHtml ?>

    <div class="footer">
        <span>Dokumen Resmi Sistem Informasi Koperasi Simpan Pinjam</span>
        <span>Halaman 1</span>
    </div>

    <script>
        window.addEventListener('load', function() {
            window.print();
        });
    </script>
</body>

</html>