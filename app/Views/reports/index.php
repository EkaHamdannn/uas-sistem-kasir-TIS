<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- Print Header -->
<div class="d-none d-print-block text-center mb-4">
    <h3 class="fw-bold mb-0">TOKO FELISYA</h3>
    <div class="small">Jl. Raya Bandar Krajan, Bandar, Pacitan</div>
    <h5 class="fw-bold mt-2 mb-0">Laporan Penjualan &amp; Keuangan</h5>
    <div class="small">Periode: <?= esc(tgl_indo($start)) ?> s.d. <?= esc(tgl_indo($end)) ?></div>
    <hr>
</div>

<!-- Filter Bar -->
<div class="card mb-3 no-print">
    <div class="card-body">
        <form method="get" action="<?= site_url('reports') ?>" class="row g-2 align-items-end" id="reportFilterForm">
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Mode</label>
                <select name="mode" id="reportMode" class="form-select form-select-sm">
                    <option value="harian" <?= $mode === 'harian' ? 'selected' : '' ?>>Harian</option>
                    <option value="bulanan" <?= $mode === 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
                </select>
            </div>
            <div class="col-6 col-md-2 mode-harian <?= $mode === 'bulanan' ? 'd-none' : '' ?>">
                <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" name="start" class="form-control form-control-sm" value="<?= esc($start) ?>">
            </div>
            <div class="col-6 col-md-2 mode-harian <?= $mode === 'bulanan' ? 'd-none' : '' ?>">
                <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" name="end" class="form-control form-control-sm" value="<?= esc($end) ?>">
            </div>
            <div class="col-6 col-md-3 mode-bulanan <?= $mode === 'harian' ? 'd-none' : '' ?>">
                <label class="form-label small fw-semibold mb-1">Pilih Bulan</label>
                <input type="month" name="month" class="form-control form-control-sm" value="<?= esc($month) ?>">
            </div>
            <div class="col-12 col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i> Tampilkan</button>
                <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-dark"><i class="bi bi-printer me-1"></i> Cetak</button>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card h-100 border-start border-4 border-primary">
            <div class="card-body py-3">
                <div class="small text-muted">Total Omzet</div>
                <div class="h5 fw-bold text-primary num mb-0"><?= rupiah($totalOmzet) ?></div>
                <div class="small text-muted"><?= $totalTrx ?> transaksi selesai</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card h-100 border-start border-4 border-success">
            <div class="card-body py-3">
                <div class="small text-muted">Laba Kotor</div>
                <div class="h5 fw-bold text-success num mb-0"><?= rupiah($totalLabaKotor) ?></div>
                <div class="small text-muted">Omzet − HPP (eceran)</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card h-100 border-start border-4 border-warning">
            <div class="card-body py-3">
                <div class="small text-muted">Bayar ke Sales</div>
                <div class="h5 fw-bold text-dark num mb-0"><?= rupiah($totalBayarSales) ?></div>
                <div class="small text-muted">Tunai: <?= rupiah($totalBayarSalesTunai) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card h-100 border-start border-4 border-danger">
            <div class="card-body py-3">
                <div class="small text-muted">Pengeluaran Operasional</div>
                <div class="h5 fw-bold text-danger num mb-0"><?= rupiah($totalPengeluaran) ?></div>
                <div class="small text-muted">Periode terpilih</div>
            </div>
        </div>
    </div>
</div>

<!-- 1. Laporan Omzet -->
<div class="card mb-4">
    <div class="card-header bg-white fw-bold py-3">
        <i class="bi bi-cash-stack text-primary me-1"></i> Rincian Omzet (<?= esc(tgl_indo($start)) ?> s.d. <?= esc(tgl_indo($end)) ?>)
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th class="text-center">Transaksi</th>
                        <th class="text-end">Tunai</th>
                        <th class="text-end">Transfer</th>
                        <th class="text-end">DANA/E-Wallet</th>
                        <th class="text-end">Omzet</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($omzetRows)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada transaksi selesai pada periode ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($omzetRows as $r): ?>
                            <tr>
                                <td><?= esc(tgl_indo($r['tgl'])) ?></td>
                                <td class="text-center num"><?= (int) $r['jumlah_trx'] ?></td>
                                <td class="text-end num"><?= rupiah($r['tunai']) ?></td>
                                <td class="text-end num"><?= rupiah($r['transfer']) ?></td>
                                <td class="text-end num"><?= rupiah($r['ewallet']) ?></td>
                                <td class="text-end num fw-bold"><?= rupiah($r['omzet']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td>TOTAL</td>
                        <td class="text-center num"><?= $totalTrx ?></td>
                        <td class="text-end num"><?= rupiah($totalTunai) ?></td>
                        <td class="text-end num"><?= rupiah($totalTransfer) ?></td>
                        <td class="text-end num"><?= rupiah($totalEwallet) ?></td>
                        <td class="text-end num text-primary"><?= rupiah($totalOmzet) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- 2. Produk Terlaris -->
<div class="card mb-4">
    <div class="card-header bg-white fw-bold py-3">
        <i class="bi bi-trophy text-warning me-1"></i> Produk Terlaris
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th width="40">#</th>
                        <th>Kode</th>
                        <th>Produk</th>
                        <th class="text-center">Terjual (Eceran)</th>
                        <th class="text-end">Omzet</th>
                        <th class="text-end">Laba Kotor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($topProducts)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">Belum ada data penjualan produk.</td></tr>
                    <?php else: ?>
                        <?php foreach ($topProducts as $idx => $tp): ?>
                            <tr>
                                <td class="text-center"><?= $idx + 1 ?></td>
                                <td class="small"><?= esc($tp['kode']) ?></td>
                                <td class="fw-medium"><?= esc($tp['nama']) ?></td>
                                <td class="text-center num"><?= (int) $tp['total_eceran'] ?> <?= esc($tp['satuan']) ?></td>
                                <td class="text-end num"><?= rupiah($tp['total_omzet']) ?></td>
                                <td class="text-end num text-success fw-semibold"><?= rupiah($tp['laba_kotor']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- 3. Pembayaran ke Sales -->
<div class="card mb-4">
    <div class="card-header bg-white fw-bold py-3">
        <i class="bi bi-truck text-secondary me-1"></i> Pembayaran ke Sales (Berdasarkan Tanggal Lunas)
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Tgl Lunas</th>
                        <th>Pemasok / Sales</th>
                        <th>Metode</th>
                        <th>Petugas</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($supplierPayments)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada pembayaran ke sales pada periode ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($supplierPayments as $sp): ?>
                            <tr>
                                <td>#<?= $sp['id'] ?></td>
                                <td><?= esc(tgl_indo($sp['tanggal_lunas'], true)) ?></td>
                                <td><?= esc($sp['supplier_name']) ?></td>
                                <td><?= esc(label_metode_bayar($sp['metode_bayar'])) ?></td>
                                <td><?= esc($sp['user_name'] ?? '-') ?></td>
                                <td class="text-end num fw-semibold"><?= rupiah($sp['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="5" class="text-end">Total Pembayaran</td>
                        <td class="text-end num"><?= rupiah($totalBayarSales) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- 4. Rekap Tutup Kas -->
<div class="card">
    <div class="card-header bg-white fw-bold py-3">
        <i class="bi bi-calculator text-success me-1"></i> Rekap Tutup Kas Harian
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Petugas</th>
                        <th class="text-end">Modal Awal</th>
                        <th class="text-end">Kas Seharusnya</th>
                        <th class="text-end">Uang Fisik</th>
                        <th class="text-end">Selisih</th>
                        <th class="text-end">Disetor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($cashClosings)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">Belum ada rekap tutup kas pada periode ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($cashClosings as $cc): ?>
                            <tr>
                                <td><?= esc(tgl_indo($cc['tanggal'])) ?></td>
                                <td><?= esc($cc['user_name'] ?? '-') ?></td>
                                <td class="text-end num"><?= rupiah($cc['modal_awal']) ?></td>
                                <td class="text-end num"><?= rupiah($cc['kas_seharusnya']) ?></td>
                                <td class="text-end num"><?= rupiah($cc['uang_fisik']) ?></td>
                                <td class="text-end num fw-bold <?= (int) $cc['selisih'] < 0 ? 'text-danger' : ((int) $cc['selisih'] > 0 ? 'text-primary' : 'text-success') ?>">
                                    <?= rupiah($cc['selisih']) ?>
                                </td>
                                <td class="text-end num"><?= rupiah($cc['disetor']) ?></td>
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
<script>
(() => {
    const modeSelect = document.getElementById('reportMode');
    function syncMode() {
        const isBulanan = modeSelect.value === 'bulanan';
        document.querySelectorAll('.mode-harian').forEach(el => el.classList.toggle('d-none', isBulanan));
        document.querySelectorAll('.mode-bulanan').forEach(el => el.classList.toggle('d-none', !isBulanan));
    }
    modeSelect.addEventListener('change', syncMode);
})();
</script>
<?= $this->endSection() ?>
