<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-3">
            <div>
                <h5 class="fw-bold mb-1"><?= esc($sale['no_faktur']) ?></h5>
                <div class="small text-muted">
                    <?= esc(tgl_indo($sale['tanggal'], true)) ?> &bull; Kasir: <?= esc($sale['cashier_name'] ?? '-') ?>
                </div>
            </div>
            <div class="d-flex align-items-start gap-2">
                <?php if ($sale['status'] === 'selesai'): ?>
                    <span class="badge bg-success fs-6">SELESAI</span>
                <?php else: ?>
                    <span class="badge bg-danger fs-6">BATAL</span>
                <?php endif; ?>
                <a href="<?= site_url('sales/receipt/' . $sale['id']) ?>" target="_blank" class="btn btn-sm btn-primary">
                    <i class="bi bi-printer me-1"></i> Cetak Struk
                </a>
                <a href="<?= site_url('sales') ?>" class="btn btn-sm btn-outline-secondary">Kembali</a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Satuan</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Harga Satuan</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($details as $d): ?>
                        <tr>
                            <td>
                                <div class="fw-medium"><?= esc($d['product_name']) ?></div>
                                <div class="small text-muted"><?= esc($d['product_code']) ?></div>
                            </td>
                            <td>
                                <?= esc($d['satuan']) ?>
                                <?php if ((int) $d['isi'] > 1): ?>
                                    <span class="text-muted small">(isi <?= (int) $d['isi'] ?>)</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center num"><?= (int) $d['qty'] ?></td>
                            <td class="text-end num"><?= rupiah($d['harga_satuan']) ?></td>
                            <td class="text-end num fw-semibold"><?= rupiah($d['subtotal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <th colspan="4" class="text-end">Total</th>
                        <th class="text-end num fs-5 text-primary"><?= rupiah($sale['total']) ?></th>
                    </tr>
                    <tr>
                        <td colspan="4" class="text-end">Metode Bayar</td>
                        <td class="text-end fw-semibold"><?= esc(label_metode_bayar($sale['metode_bayar'])) ?></td>
                    </tr>
                    <tr>
                        <td colspan="4" class="text-end">Bayar</td>
                        <td class="text-end num"><?= rupiah($sale['bayar']) ?></td>
                    </tr>
                    <tr>
                        <td colspan="4" class="text-end">Kembalian</td>
                        <td class="text-end num fw-semibold"><?= rupiah($sale['kembalian']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <?php if (session()->get('role') === 'pemilik' && $sale['status'] === 'selesai'): ?>
            <div class="border-top mt-3 pt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <?php if ($isClosed): ?>
                    <span class="small text-muted"><i class="bi bi-lock-fill me-1"></i> Kas tanggal transaksi sudah ditutup; pembatalan tidak diperbolehkan.</span>
                <?php else: ?>
                    <span class="small text-muted">Pembatalan akan mengubah status menjadi <strong>Batal</strong> dan mengembalikan stok produk.</span>
                    <form action="<?= site_url('sales/cancel/' . $sale['id']) ?>" method="post" onsubmit="return confirm('Yakin batalkan transaksi <?= esc($sale['no_faktur']) ?>? Stok produk akan dikembalikan.')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-danger btn-sm">
                            <i class="bi bi-x-octagon me-1"></i> Batalkan Transaksi
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
