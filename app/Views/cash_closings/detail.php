<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card" style="max-width: 720px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
                <h5 class="fw-bold mb-1">Rekap Tutup Kas Toko Felisya</h5>
                <div class="small text-muted">
                    Tanggal: <strong><?= esc(tgl_indo($closing['tanggal'])) ?></strong> &bull; Petugas: <?= esc($closing['user_name'] ?? '-') ?>
                </div>
            </div>
            <div class="d-flex gap-2 no-print">
                <button type="button" onclick="window.print()" class="btn btn-sm btn-primary"><i class="bi bi-printer me-1"></i> Cetak</button>
                <a href="<?= site_url('cash-closings') ?>" class="btn btn-sm btn-outline-secondary">Kembali</a>
            </div>
        </div>

        <table class="table table-bordered align-middle mb-3">
            <tbody>
                <tr>
                    <td>Modal Awal</td>
                    <td class="text-end num fw-semibold"><?= rupiah($closing['modal_awal']) ?></td>
                </tr>
                <tr>
                    <td>(+) Penjualan Tunai (status selesai)</td>
                    <td class="text-end num text-success">+ <?= rupiah($summary['penjualan_tunai']) ?></td>
                </tr>
                <tr>
                    <td>(−) Pembayaran Tunai ke Sales (tgl lunas)</td>
                    <td class="text-end num text-danger">− <?= rupiah($summary['bayar_sales_tunai']) ?></td>
                </tr>
                <tr>
                    <td>(−) Pengeluaran Operasional</td>
                    <td class="text-end num text-danger">− <?= rupiah($summary['pengeluaran']) ?></td>
                </tr>
                <tr class="table-light fw-bold">
                    <td>Kas Seharusnya</td>
                    <td class="text-end num text-primary"><?= rupiah($closing['kas_seharusnya']) ?></td>
                </tr>
                <tr>
                    <td>Uang Fisik di Laci</td>
                    <td class="text-end num fw-semibold"><?= rupiah($closing['uang_fisik']) ?></td>
                </tr>
                <tr class="fw-bold">
                    <td>Selisih (Uang Fisik − Kas Seharusnya)</td>
                    <td class="text-end num <?= (int) $closing['selisih'] < 0 ? 'text-danger' : ((int) $closing['selisih'] > 0 ? 'text-primary' : 'text-success') ?>">
                        <?= rupiah($closing['selisih']) ?>
                    </td>
                </tr>
                <tr>
                    <td>Disetor ke Pemilik</td>
                    <td class="text-end num fw-semibold"><?= rupiah($closing['disetor']) ?></td>
                </tr>
                <tr>
                    <td>Sisa Uang di Laci</td>
                    <td class="text-end num"><?= rupiah((int) $closing['uang_fisik'] - (int) $closing['disetor']) ?></td>
                </tr>
            </tbody>
        </table>

        <div class="bg-light rounded-3 p-3 small mb-2">
            <strong>Informasi Non-Tunai (tidak masuk laci):</strong>
            Transfer: <?= rupiah($summary['penjualan_transfer']) ?> &bull;
            DANA/E-Wallet: <?= rupiah($summary['penjualan_ewallet']) ?> &bull;
            Total Non-Tunai: <strong><?= rupiah($summary['penjualan_non_tunai']) ?></strong>
        </div>

        <?php if (! empty($closing['catatan'])): ?>
            <div class="small text-muted">
                <strong>Catatan:</strong> <?= esc($closing['catatan']) ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
