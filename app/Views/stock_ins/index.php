<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php if ($tempoAlert['overdue'] > 0 || $tempoAlert['due_soon'] > 0): ?>
    <div class="alert <?= $tempoAlert['overdue'] > 0 ? 'alert-danger' : 'alert-warning' ?> d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
        <div>
            <i class="bi bi-bell-fill me-1"></i>
            <strong>Peringatan Tagihan Tempo:</strong>
            <?= $tempoAlert['overdue'] ?> jatuh tempo / lewat, <?= $tempoAlert['due_soon'] ?> segera jatuh tempo (3 hari ke depan).
        </div>
        <a href="<?= site_url('stock-ins/tempo') ?>" class="btn btn-sm <?= $tempoAlert['overdue'] > 0 ? 'btn-danger' : 'btn-warning' ?> text-nowrap">
            Lihat Tagihan Tempo
        </a>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2 mb-3">
            <form method="get" action="<?= site_url('stock-ins') ?>" class="row g-2 flex-grow-1">
                <div class="col-6 col-sm-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Semua status</option>
                        <option value="lunas" <?= $status === 'lunas' ? 'selected' : '' ?>>Lunas</option>
                        <option value="tempo" <?= $status === 'tempo' ? 'selected' : '' ?>>Tempo</option>
                    </select>
                </div>
                <div class="col-6 col-sm-3">
                    <input type="date" name="start" class="form-control form-control-sm" value="<?= esc($start) ?>" placeholder="Dari">
                </div>
                <div class="col-6 col-sm-3">
                    <input type="date" name="end" class="form-control form-control-sm" value="<?= esc($end) ?>" placeholder="Sampai">
                </div>
                <div class="col-6 col-sm-auto d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i> Filter</button>
                    <a href="<?= site_url('stock-ins') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
            <div class="d-flex gap-2">
                <a href="<?= site_url('stock-ins/tempo') ?>" class="btn btn-outline-warning text-dark btn-sm text-nowrap">
                    <i class="bi bi-clock-history me-1"></i> Tagihan Tempo
                    <?php if ($tempoAlert['total_unpaid'] > 0): ?>
                        <span class="badge bg-danger ms-1"><?= $tempoAlert['total_unpaid'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= site_url('stock-ins/create') ?>" class="btn btn-primary btn-sm text-nowrap">
                    <i class="bi bi-plus-lg me-1"></i> Catat Stok Masuk
                </a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Tanggal</th>
                        <th>Pemasok / Sales</th>
                        <th>Status Bayar</th>
                        <th>Metode</th>
                        <th>Jatuh Tempo</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($stockIns)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada riwayat stok masuk.</td></tr>
                    <?php else: ?>
                        <?php $today = date('Y-m-d'); ?>
                        <?php foreach ($stockIns as $si): ?>
                            <?php
                            $isOverdue = $si['status_bayar'] === 'tempo' && $si['jatuh_tempo'] < $today;
                            $isSoon    = $si['status_bayar'] === 'tempo' && $si['jatuh_tempo'] >= $today && $si['jatuh_tempo'] <= date('Y-m-d', strtotime('+3 days'));
                            ?>
                            <tr>
                                <td class="fw-semibold">#<?= $si['id'] ?></td>
                                <td class="small"><?= esc(tgl_indo($si['tanggal'], true)) ?></td>
                                <td><?= esc($si['supplier_name'] ?: 'Tanpa pemasok') ?></td>
                                <td>
                                    <?php if ($si['status_bayar'] === 'lunas'): ?>
                                        <span class="badge bg-success">Lunas</span>
                                    <?php elseif ($isOverdue): ?>
                                        <span class="badge bg-danger">Tempo (Lewat)</span>
                                    <?php elseif ($isSoon): ?>
                                        <span class="badge bg-warning text-dark">Tempo (Segera)</span>
                                    <?php else: ?>
                                        <span class="badge bg-info text-dark">Tempo</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $si['metode_bayar'] ? esc(label_metode_bayar($si['metode_bayar'])) : '-' ?></td>
                                <td class="small"><?= $si['jatuh_tempo'] ? esc(tgl_indo($si['jatuh_tempo'])) : '-' ?></td>
                                <td class="text-end num fw-semibold"><?= rupiah($si['total']) ?></td>
                                <td class="text-end">
                                    <a href="<?= site_url('stock-ins/detail/' . $si['id']) ?>" class="btn btn-sm btn-outline-primary">
                                        Detail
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
