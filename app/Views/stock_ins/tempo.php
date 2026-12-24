<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row g-3 mb-3">
    <div class="col-sm-4">
        <div class="card border-start border-4 border-primary">
            <div class="card-body py-3">
                <div class="text-muted small">Total Tagihan Belum Lunas</div>
                <div class="h4 fw-bold num mb-0"><?= rupiah($totalDebt) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card border-start border-4 border-danger">
            <div class="card-body py-3">
                <div class="text-muted small">Lewat Jatuh Tempo</div>
                <div class="h4 fw-bold text-danger num mb-0"><?= $tempoAlert['overdue'] ?> faktur</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card border-start border-4 border-warning">
            <div class="card-body py-3">
                <div class="text-muted small">Jatuh Tempo ≤ 3 Hari</div>
                <div class="h4 fw-bold text-warning num mb-0"><?= $tempoAlert['due_soon'] ?> faktur</div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <span class="fw-bold"><i class="bi bi-clock-history me-1 text-warning"></i> Daftar Pembelian Tempo</span>
        <a href="<?= site_url('stock-ins') ?>" class="btn btn-sm btn-outline-secondary">Kembali ke Stok Masuk</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Tgl Masuk</th>
                        <th>Pemasok / Sales</th>
                        <th>Jatuh Tempo</th>
                        <th>Peringatan</th>
                        <th class="text-end">Total Tagihan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bills)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="bi bi-check-circle text-success fs-4 d-block mb-1"></i>
                                Tidak ada tagihan tempo yang belum lunas.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $today = date('Y-m-d'); ?>
                        <?php foreach ($bills as $b): ?>
                            <?php
                            $diffDays = (int) floor((strtotime($b['jatuh_tempo']) - strtotime($today)) / 86400);
                            if ($diffDays < 0) {
                                $badge = '<span class="badge bg-danger">Lewat ' . abs($diffDays) . ' hari</span>';
                            } elseif ($diffDays === 0) {
                                $badge = '<span class="badge bg-danger">Hari ini!</span>';
                            } elseif ($diffDays <= 3) {
                                $badge = '<span class="badge bg-warning text-dark">' . $diffDays . ' hari lagi</span>';
                            } else {
                                $badge = '<span class="badge bg-info text-dark">' . $diffDays . ' hari lagi</span>';
                            }
                            ?>
                            <tr>
                                <td class="fw-semibold">#<?= $b['id'] ?></td>
                                <td class="small"><?= esc(tgl_indo($b['tanggal'])) ?></td>
                                <td>
                                    <div class="fw-medium"><?= esc($b['supplier_name'] ?: 'Tanpa pemasok') ?></div>
                                    <?php if (! empty($b['supplier_phone'])): ?>
                                        <div class="small text-muted"><?= esc($b['supplier_phone']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="small fw-semibold"><?= esc(tgl_indo($b['jatuh_tempo'])) ?></td>
                                <td><?= $badge ?></td>
                                <td class="text-end num fw-bold"><?= rupiah($b['total']) ?></td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= site_url('stock-ins/detail/' . $b['id']) ?>" class="btn btn-sm btn-outline-secondary">Detail</a>
                                    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#settleModal<?= $b['id'] ?>">
                                        <i class="bi bi-check2-circle me-1"></i> Lunasi
                                    </button>
                                </td>
                            </tr>

                            <div class="modal fade" id="settleModal<?= $b['id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <form action="<?= site_url('stock-ins/settle/' . $b['id']) ?>" method="post">
                                            <?= csrf_field() ?>
                                            <div class="modal-header">
                                                <h5 class="modal-title fs-6 fw-bold">Pelunasan Tagihan #<?= $b['id'] ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="alert alert-light border small mb-3">
                                                    <div>Pemasok: <strong><?= esc($b['supplier_name'] ?: '-') ?></strong></div>
                                                    <div>Total Pelunasan Penuh: <strong class="text-primary num"><?= rupiah($b['total']) ?></strong></div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-semibold">Metode Pembayaran</label>
                                                    <select name="metode_bayar" class="form-select" required>
                                                        <option value="tunai">Tunai (mengurangi kas laci hari pelunasan)</option>
                                                        <option value="transfer">Transfer (tidak mengurangi uang di laci)</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="form-label small fw-semibold">Tanggal Pelunasan</label>
                                                    <input type="date" name="tanggal_lunas" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-sm btn-success">Konfirmasi Lunas</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
