<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card mb-3">
    <div class="card-body">
        <form method="get" action="<?= site_url('cash-closings') ?>" class="d-flex flex-wrap align-items-center gap-2">
            <label class="small fw-semibold">Pilih Tanggal Tutup Kas:</label>
            <input type="date" name="tanggal" class="form-control form-control-sm" style="width:auto;" value="<?= esc($selectedDate) ?>">
            <button type="submit" class="btn btn-sm btn-outline-primary">Tampilkan</button>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="small text-muted">Penjualan Tunai (Selesai)</div>
                <div class="h5 fw-bold text-success num mb-1"><?= rupiah($summary['penjualan_tunai']) ?></div>
                <div class="small text-muted"><?= $summary['trx_count'] ?> total transaksi</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="small text-muted">Bayar Tunai ke Sales</div>
                <div class="h5 fw-bold text-danger num mb-1"><?= rupiah($summary['bayar_sales_tunai']) ?></div>
                <div class="small text-muted">Berdasarkan tgl lunas</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="small text-muted">Pengeluaran Toko</div>
                <div class="h5 fw-bold text-danger num mb-1"><?= rupiah($summary['pengeluaran']) ?></div>
                <div class="small text-muted">Keluar dari laci</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100 bg-light">
            <div class="card-body">
                <div class="small text-muted">Non-Tunai (Transfer + DANA)</div>
                <div class="h5 fw-bold text-primary num mb-1"><?= rupiah($summary['penjualan_non_tunai']) ?></div>
                <div class="small text-muted">TF: <?= rupiah($summary['penjualan_transfer']) ?> | DANA: <?= rupiah($summary['penjualan_ewallet']) ?></div>
            </div>
        </div>
    </div>
</div>

<?php if ($existing): ?>
    <div class="alert alert-success d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
        <div>
            <i class="bi bi-lock-fill me-1"></i>
            <strong>Kas tanggal <?= esc(tgl_indo($selectedDate)) ?> sudah ditutup</strong> oleh <?= esc($existing['user_name'] ?? '-') ?>.
            Data transaksi, stok masuk, pelunasan, dan pengeluaran tanggal ini telah dikunci.
        </div>
        <a href="<?= site_url('cash-closings/detail/' . $existing['id']) ?>" class="btn btn-sm btn-success text-nowrap">Lihat Rekap</a>
    </div>
<?php else: ?>
    <div class="card mb-4">
        <div class="card-header bg-white fw-bold py-3">
            <i class="bi bi-calculator text-primary me-1"></i> Form Tutup Kas — <?= esc(tgl_indo($selectedDate)) ?>
        </div>
        <div class="card-body p-4">
            <form action="<?= site_url('cash-closings/store') ?>" method="post" id="closingForm" onsubmit="return confirm('Tutup kas tanggal <?= esc(tgl_indo($selectedDate)) ?>? Setelah ditutup, data tanggal ini tidak dapat ditambah atau diubah.')">
                <?= csrf_field() ?>
                <input type="hidden" name="tanggal" value="<?= esc($selectedDate) ?>">

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Modal Awal di Laci (Rp)</label>
                        <input type="number" name="modal_awal" id="modalAwal" class="form-control num" min="0" step="1" value="<?= esc(old('modal_awal', 0)) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Uang Fisik di Laci (Rp)</label>
                        <input type="number" name="uang_fisik" id="uangFisik" class="form-control num" min="0" step="1" value="<?= esc(old('uang_fisik', 0)) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Disetor ke Pemilik (Rp)</label>
                        <input type="number" name="disetor" id="disetor" class="form-control num" min="0" step="1" value="<?= esc(old('disetor', 0)) ?>" required>
                        <div class="form-text">Tidak boleh melebihi uang fisik.</div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 rounded-3 bg-light border">
                            <div class="small text-muted">Kas Seharusnya (otomatis)</div>
                            <div class="h4 fw-bold text-primary num mb-1" id="kasSeharusnyaDisp">Rp 0</div>
                            <div class="small text-muted">Modal Awal + Tunai − Bayar Sales Tunai − Pengeluaran</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 bg-light border" id="selisihBox">
                            <div class="small text-muted">Selisih (Uang Fisik − Kas Seharusnya)</div>
                            <div class="h4 fw-bold num mb-1" id="selisihDisp">Rp 0</div>
                            <div class="small text-muted" id="selisihNote">Pas</div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold">Catatan (Opsional)</label>
                        <input type="text" name="catatan" class="form-control" value="<?= esc(old('catatan')) ?>" placeholder="Contoh: Uang sesuai, ada selisih receh, dll.">
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary btn-lg px-4">
                        <i class="bi bi-lock me-1"></i> Tutup Kas &amp; Kunci Tanggal Ini
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-white fw-bold py-3">
        <i class="bi bi-clock-history me-1 text-secondary"></i> Riwayat Tutup Kas
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Petugas</th>
                        <th class="text-end">Kas Seharusnya</th>
                        <th class="text-end">Uang Fisik</th>
                        <th class="text-end">Selisih</th>
                        <th class="text-end">Disetor</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($history)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada riwayat tutup kas.</td></tr>
                    <?php else: ?>
                        <?php foreach ($history as $h): ?>
                            <tr>
                                <td class="fw-semibold small"><?= esc(tgl_indo($h['tanggal'])) ?></td>
                                <td><?= esc($h['user_name'] ?? '-') ?></td>
                                <td class="text-end num"><?= rupiah($h['kas_seharusnya']) ?></td>
                                <td class="text-end num"><?= rupiah($h['uang_fisik']) ?></td>
                                <td class="text-end num fw-bold <?= (int) $h['selisih'] < 0 ? 'text-danger' : ((int) $h['selisih'] > 0 ? 'text-primary' : 'text-success') ?>">
                                    <?= rupiah($h['selisih']) ?>
                                </td>
                                <td class="text-end num"><?= rupiah($h['disetor']) ?></td>
                                <td class="text-end">
                                    <a href="<?= site_url('cash-closings/detail/' . $h['id']) ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pager->getPageCount() > 1): ?>
            <div class="d-flex justify-content-end p-3">
                <?= $pager->links('default', 'bootstrap_bs5') ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>

<?php if (! $existing): ?>
<?= $this->section('scripts') ?>
<script>
(() => {
    const penjualanTunai  = <?= (int) $summary['penjualan_tunai'] ?>;
    const bayarSalesTunai = <?= (int) $summary['bayar_sales_tunai'] ?>;
    const pengeluaran     = <?= (int) $summary['pengeluaran'] ?>;

    const modalAwalEl   = document.getElementById('modalAwal');
    const uangFisikEl   = document.getElementById('uangFisik');
    const kasDisp       = document.getElementById('kasSeharusnyaDisp');
    const selisihDisp   = document.getElementById('selisihDisp');
    const selisihNote   = document.getElementById('selisihNote');

    const formatRp = (n) => (n < 0 ? '-' : '') + 'Rp ' + Math.abs(Number(n || 0)).toLocaleString('id-ID');

    function recalc() {
        const modal   = parseInt(modalAwalEl.value || '0', 10);
        const fisik   = parseInt(uangFisikEl.value || '0', 10);
        const kas     = modal + penjualanTunai - bayarSalesTunai - pengeluaran;
        const selisih = fisik - kas;

        kasDisp.textContent = formatRp(kas);
        selisihDisp.textContent = formatRp(selisih);
        selisihDisp.classList.remove('text-danger', 'text-success', 'text-primary');

        if (selisih < 0) {
            selisihDisp.classList.add('text-danger');
            selisihNote.textContent = 'Kurang (tekor)';
        } else if (selisih > 0) {
            selisihDisp.classList.add('text-primary');
            selisihNote.textContent = 'Lebih';
        } else {
            selisihDisp.classList.add('text-success');
            selisihNote.textContent = 'Pas (sesuai)';
        }
    }

    modalAwalEl.addEventListener('input', recalc);
    uangFisikEl.addEventListener('input', recalc);
    recalc();
})();
</script>
<?= $this->endSection() ?>
<?php endif; ?>
