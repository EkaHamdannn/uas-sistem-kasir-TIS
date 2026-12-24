<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-body">
        <form method="get" action="<?= site_url('sales') ?>" class="row g-2 mb-3">
            <div class="col-12 col-sm-6 col-md-3">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari no. faktur..." value="<?= esc($keyword) ?>">
            </div>
            <div class="col-6 col-md-2">
                <input type="date" name="start" class="form-control form-control-sm" value="<?= esc($start) ?>">
            </div>
            <div class="col-6 col-md-2">
                <input type="date" name="end" class="form-control form-control-sm" value="<?= esc($end) ?>">
            </div>
            <div class="col-6 col-md-2">
                <select name="metode" class="form-select form-select-sm">
                    <option value="">Semua metode</option>
                    <option value="tunai" <?= $metode === 'tunai' ? 'selected' : '' ?>>Tunai</option>
                    <option value="transfer" <?= $metode === 'transfer' ? 'selected' : '' ?>>Transfer</option>
                    <option value="ewallet" <?= $metode === 'ewallet' ? 'selected' : '' ?>>DANA/E-Wallet</option>
                </select>
            </div>
            <div class="col-6 col-md-1">
                <select name="status" class="form-select form-select-sm">
                    <option value="">Status</option>
                    <option value="selesai" <?= $status === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                    <option value="batal" <?= $status === 'batal' ? 'selected' : '' ?>>Batal</option>
                </select>
            </div>
            <div class="col-12 col-md-auto d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i> Filter</button>
                <a href="<?= site_url('sales') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>No. Faktur</th>
                        <th>Tanggal</th>
                        <th>Kasir</th>
                        <th>Metode</th>
                        <th class="text-end">Total</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sales)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada transaksi penjualan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($sales as $s): ?>
                            <tr class="<?= $s['status'] === 'batal' ? 'table-light text-muted' : '' ?>">
                                <td class="fw-semibold small"><?= esc($s['no_faktur']) ?></td>
                                <td class="small"><?= esc(tgl_indo($s['tanggal'], true)) ?></td>
                                <td><?= esc($s['cashier_name'] ?? '-') ?></td>
                                <td><span class="badge bg-light text-dark border"><?= esc(label_metode_bayar($s['metode_bayar'])) ?></span></td>
                                <td class="text-end num fw-bold"><?= rupiah($s['total']) ?></td>
                                <td class="text-center">
                                    <?php if ($s['status'] === 'selesai'): ?>
                                        <span class="badge bg-success">Selesai</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Batal</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= site_url('sales/detail/' . $s['id']) ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                                    <a href="<?= site_url('sales/receipt/' . $s['id']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak Struk">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-end mt-3">
            <?= $pager->links('default', 'bootstrap_bs5') ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
