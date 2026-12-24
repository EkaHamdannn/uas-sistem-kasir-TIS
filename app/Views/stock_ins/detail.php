<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-3">
            <div>
                <h5 class="fw-bold mb-1">Faktur Stok Masuk #<?= $stockIn['id'] ?></h5>
                <div class="small text-muted">Dicatat oleh <?= esc($stockIn['user_name'] ?? '-') ?> pada <?= esc(tgl_indo($stockIn['tanggal'], true)) ?></div>
            </div>
            <div class="d-flex align-items-start gap-2">
                <?php if ($stockIn['status_bayar'] === 'lunas'): ?>
                    <span class="badge bg-success fs-6">LUNAS</span>
                <?php else: ?>
                    <span class="badge bg-warning text-dark fs-6">TEMPO</span>
                <?php endif; ?>
                <a href="<?= site_url('stock-ins') ?>" class="btn btn-sm btn-outline-secondary">Kembali</a>
            </div>
        </div>

        <div class="row g-3 small border-top pt-3">
            <div class="col-md-3">
                <div class="text-muted">Pemasok / Sales</div>
                <div class="fw-semibold"><?= esc($stockIn['supplier_name'] ?: 'Tanpa pemasok') ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted">Metode Pembayaran</div>
                <div class="fw-semibold"><?= $stockIn['metode_bayar'] ? esc(label_metode_bayar($stockIn['metode_bayar'])) : 'Belum dibayar' ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted">Jatuh Tempo</div>
                <div class="fw-semibold"><?= $stockIn['jatuh_tempo'] ? esc(tgl_indo($stockIn['jatuh_tempo'])) : '-' ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted">Tanggal Lunas</div>
                <div class="fw-semibold"><?= $stockIn['tanggal_lunas'] ? esc(tgl_indo($stockIn['tanggal_lunas'], true)) : '-' ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Produk</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Harga Beli</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($details as $d): ?>
                        <tr>
                            <td class="small"><?= esc($d['product_code']) ?></td>
                            <td class="fw-medium"><?= esc($d['product_name']) ?></td>
                            <td class="text-center num"><?= (int) $d['qty'] ?> <?= esc($d['satuan']) ?></td>
                            <td class="text-end num"><?= rupiah($d['harga_beli']) ?></td>
                            <td class="text-end num fw-semibold"><?= rupiah($d['subtotal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <th colspan="4" class="text-end">Total</th>
                        <th class="text-end num fs-5 text-primary"><?= rupiah($stockIn['total']) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php if ($stockIn['status_bayar'] === 'tempo'): ?>
    <div class="card mt-3 border-success">
        <div class="card-body">
            <h6 class="fw-bold mb-3"><i class="bi bi-check2-circle text-success me-1"></i> Lunasi Tagihan Ini</h6>
            <form action="<?= site_url('stock-ins/settle/' . $stockIn['id']) ?>" method="post" class="row g-2 align-items-end">
                <?= csrf_field() ?>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Metode Pelunasan</label>
                    <select name="metode_bayar" class="form-select" required>
                        <option value="tunai">Tunai</option>
                        <option value="transfer">Transfer</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Tanggal Pelunasan</label>
                    <input type="date" name="tanggal_lunas" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-success w-100">Lunasi Penuh (<?= rupiah($stockIn['total']) ?>)</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
