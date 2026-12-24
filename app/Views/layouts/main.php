<?php
$role       = (string) session()->get('role');
$nama       = (string) session()->get('nama');
$currentUri = trim(uri_string(), '/');
$isActive   = static function (array $prefixes) use ($currentUri): string {
    foreach ($prefixes as $prefix) {
        if ($currentUri === $prefix || str_starts_with($currentUri, $prefix . '/')) {
            return 'active';
        }
    }
    return '';
};
$tempoAlert = (new \App\Models\StockInModel())->countOverdueAndSoon(3);
$hasTempoAlert = ($tempoAlert['overdue'] > 0 || $tempoAlert['due_soon'] > 0);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token-name" content="<?= csrf_token() ?>">
    <meta name="csrf-hash" content="<?= csrf_hash() ?>">
    <title><?= esc($title ?? 'Toko Felisya') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 245px;
            --brand-primary: #2563eb;
            --sidebar-bg: #ffffff;
            --page-bg: #f4f6f9;
        }
        body {
            background-color: var(--page-bg);
            color: #1e293b;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            overflow-x: hidden;
        }
        .sidebar {
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            border-right: 1px solid #e2e8f0;
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1030;
            display: flex;
            flex-direction: column;
        }
        .sidebar .brand {
            padding: 1.1rem 1.25rem;
            border-bottom: 1px solid #e2e8f0;
        }
        .sidebar .nav-section {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #94a3b8;
            font-weight: 700;
            padding: 0.85rem 1.25rem 0.3rem;
        }
        .sidebar .nav-link {
            color: #334155;
            font-weight: 500;
            font-size: 0.92rem;
            padding: 0.55rem 1rem;
            margin: 0.1rem 0.65rem;
            border-radius: 0.55rem;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            transition: background-color 0.15s, color 0.15s;
        }
        .sidebar .nav-link i {
            font-size: 1.05rem;
            width: 1.25rem;
            text-align: center;
        }
        .sidebar .nav-link:hover {
            background-color: #f1f5f9;
            color: var(--brand-primary);
        }
        .sidebar .nav-link.active {
            background-color: #eff6ff;
            color: var(--brand-primary);
            font-weight: 600;
        }
        .main-wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .topbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 0.75rem 1.5rem;
            position: sticky;
            top: 0;
            z-index: 1020;
        }
        .content-area {
            padding: 1.25rem 1.5rem;
            flex: 1;
        }
        .num {
            font-variant-numeric: tabular-nums;
        }
        .card {
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        }
        .table th {
            font-size: 0.82rem;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            color: #475569;
            background-color: #f8fafc;
            border-bottom-width: 1px;
        }
        @media (max-width: 991.98px) {
            .sidebar {
                display: none;
            }
            .main-wrapper {
                margin-left: 0;
            }
            .content-area {
                padding: 1rem;
            }
            .topbar {
                padding: 0.65rem 1rem;
            }
        }
        @media print {
            .sidebar, .topbar, .no-print {
                display: none !important;
            }
            .main-wrapper {
                margin-left: 0 !important;
            }
            .content-area {
                padding: 0 !important;
            }
            body {
                background: #fff !important;
            }
            .card {
                border: none !important;
                box-shadow: none !important;
            }
        }
    </style>
    <?= $this->renderSection('styles') ?>
</head>
<body>
<?php ob_start(); ?>
<div class="brand d-flex align-items-center gap-2">
    <div class="rounded-3 bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;">
        <i class="bi bi-shop"></i>
    </div>
    <div class="lh-sm">
        <div class="fw-bold text-dark">Toko Felisya</div>
        <div class="small text-muted" style="font-size:0.75rem;">Kasir &amp; Penjualan</div>
    </div>
</div>
<nav class="flex-grow-1 overflow-auto py-2">
    <?php if ($role === 'pemilik'): ?>
        <a href="<?= site_url('dashboard') ?>" class="nav-link <?= $isActive(['dashboard']) ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
    <?php endif; ?>

    <div class="nav-section">Operasional</div>
    <a href="<?= site_url('sales/pos') ?>" class="nav-link <?= $isActive(['sales/pos']) ?>">
        <i class="bi bi-cart3"></i> Transaksi Kasir
    </a>
    <a href="<?= site_url('sales') ?>" class="nav-link <?= $currentUri === 'sales' || str_starts_with($currentUri, 'sales/detail') ? 'active' : '' ?>">
        <i class="bi bi-receipt"></i> Riwayat Transaksi
    </a>
    <a href="<?= site_url('stock-ins') ?>" class="nav-link <?= $isActive(['stock-ins']) ?> justify-content-between">
        <span class="d-flex align-items-center gap-2"><i class="bi bi-box-arrow-in-down"></i> Stok Masuk</span>
        <?php if ($hasTempoAlert): ?>
            <span class="badge rounded-pill <?= $tempoAlert['overdue'] > 0 ? 'bg-danger' : 'bg-warning text-dark' ?>">
                <?= $tempoAlert['overdue'] + $tempoAlert['due_soon'] ?>
            </span>
        <?php endif; ?>
    </a>
    <a href="<?= site_url('expenses') ?>" class="nav-link <?= $isActive(['expenses']) ?>">
        <i class="bi bi-wallet2"></i> Pengeluaran
    </a>
    <a href="<?= site_url('cash-closings') ?>" class="nav-link <?= $isActive(['cash-closings']) ?>">
        <i class="bi bi-calculator"></i> Tutup Kas
    </a>

    <div class="nav-section">Data &amp; Master</div>
    <a href="<?= site_url('products') ?>" class="nav-link <?= $isActive(['products']) ?>">
        <i class="bi bi-box-seam"></i> <?= $role === 'pemilik' ? 'Produk' : 'Lihat Produk' ?>
    </a>
    <?php if ($role === 'pemilik'): ?>
        <a href="<?= site_url('categories') ?>" class="nav-link <?= $isActive(['categories']) ?>">
            <i class="bi bi-tags"></i> Kategori
        </a>
        <a href="<?= site_url('suppliers') ?>" class="nav-link <?= $isActive(['suppliers']) ?>">
            <i class="bi bi-truck"></i> Pemasok
        </a>

        <div class="nav-section">Pemilik</div>
        <a href="<?= site_url('reports') ?>" class="nav-link <?= $isActive(['reports']) ?>">
            <i class="bi bi-bar-chart-line"></i> Laporan
        </a>
        <a href="<?= site_url('users') ?>" class="nav-link <?= $isActive(['users']) ?>">
            <i class="bi bi-people"></i> Pengguna
        </a>
    <?php endif; ?>
</nav>
<div class="border-top p-3">
    <div class="d-flex align-items-center justify-content-between mb-2">
        <div class="text-truncate me-2">
            <div class="fw-semibold small text-truncate"><?= esc($nama) ?></div>
            <span class="badge <?= $role === 'pemilik' ? 'bg-primary-subtle text-primary' : 'bg-success-subtle text-success' ?> text-uppercase" style="font-size:0.68rem;">
                <?= esc($role) ?>
            </span>
        </div>
    </div>
    <form action="<?= site_url('logout') ?>" method="post">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
            <i class="bi bi-box-arrow-left me-1"></i> Keluar
        </button>
    </form>
</div>
<?php $sidebarHtml = ob_get_clean(); ?>

<!-- Desktop Sidebar -->
<aside class="sidebar">
    <?= $sidebarHtml ?>
</aside>

<!-- Mobile Offcanvas Sidebar -->
<div class="offcanvas offcanvas-start" tabindex="-1" id="mobileSidebar" style="width: 260px;">
    <div class="offcanvas-body p-0 d-flex flex-column">
        <?= $sidebarHtml ?>
    </div>
</div>

<!-- Main Wrapper -->
<div class="main-wrapper">
    <header class="topbar d-flex align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Menu">
                <i class="bi bi-list fs-5"></i>
            </button>
            <h1 class="h5 mb-0 fw-bold text-dark"><?= esc($pageTitle ?? $title ?? 'Toko Felisya') ?></h1>
        </div>
        <div class="small text-muted d-none d-sm-flex align-items-center gap-2">
            <i class="bi bi-calendar3"></i>
            <span><?= esc(tgl_indo(date('Y-m-d'))) ?></span>
        </div>
    </header>

    <main class="content-area">
        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 no-print" role="alert">
                <i class="bi bi-check-circle-fill"></i>
                <div><?= esc(session()->getFlashdata('success')) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 no-print" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div><?= esc(session()->getFlashdata('error')) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($errors = session()->getFlashdata('errors')): ?>
            <div class="alert alert-danger alert-dismissible fade show no-print" role="alert">
                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Periksa kembali input Anda:</div>
                <ul class="mb-0 small">
                    <?php foreach ((array) $errors as $err): ?>
                        <li><?= esc($err) ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
