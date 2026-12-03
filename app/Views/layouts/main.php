<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= esc($title ?? 'Koperasi') ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f4f7f6;
            font-family: Arial, sans-serif;
        }

        .sidebar {
            min-height: 100vh;
            background-color: #123b35;
        }

        .sidebar .nav-link {
            color: #e5eeeb;
            padding: 12px 16px;
            border-radius: 8px;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background-color: #24564e;
            color: #ffffff;
        }

        .brand {
            color: #ffffff;
            font-weight: 700;
            font-size: 18px;
        }

        .content-wrapper {
            min-height: 100vh;
        }

        .pagination {
            gap: 5px;
        }

        .pagination .page-link {
            border-radius: 7px;
            border: 1px solid #e5eaf1;
            color: #475569;
            font-size: 12px;
        }

        .pagination .page-item.active .page-link {
            background: #2563eb;
            border-color: #2563eb;
        }
    </style>
</head>

<body>

    <div class="container-fluid">
        <div class="row">

            <aside class="col-md-2 sidebar p-3">
                <div class="brand mb-4">
                    KOPERASI
                </div>

                <nav class="nav flex-column gap-2">
                    <a href="<?= site_url('dashboard') ?>" class="nav-link active">
                        Dashboard
                    </a>

                    <a href="#" class="nav-link">
                        Data Anggota
                    </a>

                    <a href="#" class="nav-link">
                        Simpanan
                    </a>

                    <a href="#" class="nav-link">
                        Pinjaman
                    </a>

                    <a href="#" class="nav-link">
                        Akuntansi
                    </a>

                    <a href="#" class="nav-link">
                        Laporan
                    </a>
                </nav>
            </aside>

            <main class="col-md-10 content-wrapper p-4">

                <header class="bg-white rounded shadow-sm p-3 mb-4">
                    <h5 class="mb-0">
                        <?= esc($pageTitle ?? 'Dashboard') ?>
                    </h5>
                </header>

                <?= $this->renderSection('content') ?>

            </main>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>