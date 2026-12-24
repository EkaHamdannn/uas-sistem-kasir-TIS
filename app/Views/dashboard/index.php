<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100 border-start border-4 border-primary">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Penjualan Hari Ini</div>
                <div class="h4 fw-bold text-primary num mb-1"><?= rupiah($todaySales) ?></div>
                <div class="small text-muted">Laba kotor: <strong class="text-success num"><?= rupiah($todayProfit) ?></strong></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100 border-start border-4 border-success">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Jumlah Transaksi</div>
                <div class="h4 fw-bold text-dark num mb-1"><?= $todayTrx ?></div>
                <div class="small text-muted">Transaksi selesai hari ini</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100 border-start border-4 border-danger">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Stok Menipis</div>
                <div class="h4 fw-bold text-danger num mb-1"><?= count($lowStock) ?> produk</div>
                <div class="small text-muted">Stok &le; batas minimum</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100 border-start border-4 border-warning">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Tagihan Tempo</div>
                <div class="h4 fw-bold text-warning num mb-1"><?= $tempoAlert['total_unpaid'] ?> faktur</div>
                <div class="small text-muted">
                    <?= $tempoAlert['overdue'] ?> lewat &bull; <?= $tempoAlert['due_soon'] ?> segera
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart + Quick Tempo -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-graph-up text-primary me-1"></i> Grafik Penjualan 7 Hari Terakhir</span>
                <a href="<?= site_url('reports') ?>" class="btn btn-sm btn-outline-primary">Laporan Lengkap</a>
            </div>
            <div class="card-body">
                <div style="position: relative; height: 260px;">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-clock-history text-warning me-1"></i> Tagihan Tempo Terdekat</span>
                <a href="<?= site_url('stock-ins/tempo') ?>" class="small text-decoration-none">Lihat semua</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($upcomingBills)): ?>
                    <div class="text-center text-muted small py-5">
                        <i class="bi bi-check-circle text-success fs-3 d-block mb-1"></i>
                        Tidak ada tagihan tempo aktif.
                    </div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php $today = date('Y-m-d'); ?>
                        <?php foreach ($upcomingBills as $b): ?>
                            <?php $overdue = $b['jatuh_tempo'] < $today; ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                                <div>
                                    <div class="fw-semibold small"><?= esc($b['supplier_name'] ?: 'Tanpa pemasok') ?></div>
                                    <div class="small <?= $overdue ? 'text-danger fw-semibold' : 'text-muted' ?>">
                                        JT: <?= esc(tgl_indo($b['jatuh_tempo'])) ?>
                                        <?= $overdue ? ' (Lewat!)' : '' ?>
                                    </div>
                                </div>
                                <span class="fw-bold small num"><?= rupiah($b['total']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Low Stock Table -->
<div class="card">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <span class="fw-bold"><i class="bi bi-exclamation-triangle text-danger me-1"></i> Produk Stok Menipis</span>
        <a href="<?= site_url('stock-ins/create') ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Catat Stok Masuk</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th class="text-center">Stok Saat Ini</th>
                        <th class="text-center">Stok Minimum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($lowStock)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                <i class="bi bi-check2-all text-success me-1"></i> Semua stok produk aman.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($lowStock as $p): ?>
                            <tr>
                                <td class="small fw-semibold"><?= esc($p['kode']) ?></td>
                                <td class="fw-medium"><?= esc($p['nama']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= esc($p['category_name'] ?? '-') ?></span></td>
                                <td class="text-center num">
                                    <span class="badge bg-danger"><?= (int) $p['stok'] ?> <?= esc($p['satuan']) ?></span>
                                </td>
                                <td class="text-center num"><?= (int) $p['stok_minimum'] ?> <?= esc($p['satuan']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(() => {
    const ctx = document.getElementById('salesChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                label: 'Omzet Penjualan (Rp)',
                data: <?= json_encode($chartData) ?>,
                backgroundColor: 'rgba(37, 99, 235, 0.8)',
                borderRadius: 6,
                maxBarThickness: 44,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (c) => 'Rp ' + Number(c.raw || 0).toLocaleString('id-ID')
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: (v) => 'Rp ' + Number(v).toLocaleString('id-ID')
                    }
                }
            }
        }
    });
})();
</script>
<?= $this->endSection() ?>
