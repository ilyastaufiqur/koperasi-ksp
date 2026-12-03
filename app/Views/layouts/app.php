<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= esc($title ?? 'Koperasi Simpan Pinjam') ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --app-primary: #2563eb;
            --app-sidebar-width: 260px;
            --app-background: #f8fafc;
            --app-border: #e8edf3;
            --app-text: #1e293b;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            background: var(--app-background);
            color: var(--app-text);
            font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont,
                "Segoe UI", sans-serif;
            font-size: 14px;
        }

        .app-shell {
            display: flex;
            min-height: 100vh;
        }

        .app-sidebar {
            --bs-offcanvas-width: var(--app-sidebar-width);
            width: var(--app-sidebar-width);
            min-height: 100vh;
            background: #fff;
            border-right: 1px solid var(--app-border);
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            min-height: 76px;
            padding: 18px 22px;
            border-bottom: 1px solid var(--app-border);
        }

        .sidebar-brand-icon {
            display: flex;
            width: 40px;
            height: 40px;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: #dbeafe;
            color: var(--app-primary);
            font-size: 20px;
        }

        .sidebar-brand-title {
            color: #0f172a;
            font-size: 15px;
            font-weight: 750;
            line-height: 1.3;
        }

        .sidebar-brand-subtitle {
            color: #64748b;
            font-size: 11px;
        }

        .sidebar-content {
            padding: 20px 14px;
        }

        .sidebar-label {
            margin: 16px 10px 9px;
            color: #94a3b8;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 5px;
            padding: 11px 13px;
            border-radius: 9px;
            color: #64748b;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            transition: background .2s ease, color .2s ease;
        }

        .sidebar-link i {
            width: 19px;
            font-size: 17px;
            text-align: center;
        }

        .sidebar-link:hover {
            background: #f1f5f9;
            color: var(--app-primary);
        }

        .sidebar-link.active {
            background: #eff6ff;
            color: var(--app-primary);
            font-weight: 650;
        }

        .app-main {
            flex: 1;
            min-width: 0;
        }

        .app-topbar {
            display: flex;
            min-height: 76px;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 12px 28px;
            background: #fff;
            border-bottom: 1px solid var(--app-border);
        }

        .app-content {
            width: 100%;
            max-width: 1600px;
            margin: 0 auto;
            padding: 28px;
        }

        .app-user-avatar {
            display: flex;
            width: 38px;
            height: 38px;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #dbeafe;
            color: var(--app-primary);
            font-size: 16px;
            font-weight: 700;
        }

        .stat-card,
        .content-card {
            height: 100%;
            overflow: hidden;
            border: 1px solid var(--app-border);
            border-radius: 13px;
            background: #fff;
            box-shadow: 0 2px 8px rgba(15, 23, 42, .025);
        }

        .stat-icon {
            display: flex;
            width: 44px;
            height: 44px;
            flex-shrink: 0;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            font-size: 20px;
        }

        .table {
            font-size: 13px;
            vertical-align: middle;
        }

        .table> :not(caption)>*>* {
            padding: 13px 16px;
        }

        .table thead th {
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .3px;
            white-space: nowrap;
        }

        .form-label {
            color: #334155;
            font-size: 13px;
            font-weight: 600;
        }

        .form-control,
        .form-select {
            min-height: 42px;
            border-color: #dbe2ea;
            border-radius: 8px;
            font-size: 13px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #93c5fd;
            box-shadow: 0 0 0 .2rem rgba(37, 99, 235, .1);
        }

        .btn {
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
        }

        .btn-primary {
            background: var(--app-primary);
            border-color: var(--app-primary);
        }

        .btn-primary:hover {
            background: #1d4ed8;
            border-color: #1d4ed8;
        }

        @media (max-width: 991.98px) {
            .app-content {
                padding: 20px 16px;
            }

            .app-topbar {
                min-height: 65px;
                padding: 10px 16px;
            }
        }

        @media (max-width: 575.98px) {
            .app-content {
                padding: 16px 12px;
            }
        }
    </style>
</head>

<body>
    <div class="app-shell">

        <?= $this->include('layouts/partials/sidebar') ?>

        <div class="app-main">

            <?= $this->include('layouts/partials/header') ?>

            <main class="app-content">
                <?= $this->renderSection('content') ?>
            </main>

            <?= $this->include('layouts/partials/footer') ?>

        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const kataKunciUang = [
                'amount', 'principal', 'mandatory', 'voluntary',
                'saving', 'income', 'balance', 'nominal'
            ];

            const isInputUang = (input) => {
                if (window.location.pathname.includes('loan-repayments')) {
                    return false;
                }

                const nama = (input.name || '').toLowerCase();
                if (
                    nama.includes('rate') || nama.includes('percent') || nama.includes('day') ||
                    nama.includes('month') || nama.includes('tenor') || nama.includes('fee') ||
                    nama.includes('fine') || nama.includes('payment') || input.id === 'paymentAmount'
                ) {
                    return false;
                }
                return kataKunciUang.some((kata) => nama.includes(kata));
            };

            const formatTitik = (angka) => {
                let str = angka.replace(/[^,\d]/g, '').toString(),
                    split = str.split(','),
                    sisa = split[0].length % 3,
                    rupiah = split[0].substr(0, sisa),
                    ribuan = split[0].substr(sisa).match(/\d{3}/gi);

                if (ribuan) {
                    rupiah += (sisa ? '.' : '') + ribuan.join('.');
                }
                return split[1] !== undefined ? rupiah + ',' + split[1] : rupiah;
            };

            document.querySelectorAll('input').forEach(function(input) {
                if (input.type === 'text' || input.type === 'number') {
                    if (isInputUang(input)) {
                        input.type = 'text';
                        input.setAttribute('inputmode', 'numeric');

                        if (input.value) {
                            input.value = formatTitik(input.value.replace(/\.00+$/, ''));
                        }

                        input.addEventListener('keyup', function() {
                            this.value = formatTitik(this.value);
                        });
                    } else if (input.value && /^\d+\.\d+0+$/.test(input.value.trim())) {
                        input.value = parseFloat(input.value).toString();
                    }
                }
            });

            document.addEventListener('submit', function(e) {
                const form = e.target;
                if (form && form.querySelectorAll) {
                    form.querySelectorAll('input').forEach(function(input) {
                        if (isInputUang(input) && input.value) {
                            input.value = input.value.replace(/\./g, '').replace(',', '.');
                        }
                    });
                }
            }, true);
        });
    </script>





</body>

</html>