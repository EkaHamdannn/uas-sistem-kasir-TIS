<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-bold py-3">
                <i class="bi bi-plus-circle text-primary me-1"></i> Catat Pengeluaran
            </div>
            <div class="card-body">
                <form action="<?= site_url('expenses/store') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" value="<?= esc(old('tanggal', date('Y-m-d'))) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kategori</label>
                        <select name="kategori" class="form-select" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= esc($cat) ?>" <?= old('kategori') === $cat ? 'selected' : '' ?>><?= esc($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Keterangan</label>
                        <input type="text" name="keterangan" class="form-control" value="<?= esc(old('keterangan')) ?>" placeholder="Contoh: Beli kantong plastik kresek" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Jumlah (Rp)</label>
                        <input type="number" name="jumlah" class="form-control num" min="1" step="1" value="<?= esc(old('jumlah')) ?>" placeholder="0" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Simpan Pengeluaran</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <form method="get" action="<?= site_url('expenses') ?>" class="row g-2 mb-3 align-items-end">
                    <div class="col-6 col-md-3">
                        <label class="form-label small text-muted mb-1">Dari</label>
                        <input type="date" name="start" class="form-control form-control-sm" value="<?= esc($start) ?>">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small text-muted mb-1">Sampai</label>
                        <input type="date" name="end" class="form-control form-control-sm" value="<?= esc($end) ?>">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small text-muted mb-1">Kategori</label>
                        <select name="kategori" class="form-select form-select-sm">
                            <option value="">Semua kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= esc($cat) ?>" <?= $kategori === $cat ? 'selected' : '' ?>><?= esc($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-3 d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-outline-primary flex-fill">Filter</button>
                        <a href="<?= site_url('expenses') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    </div>
                </form>

                <div class="alert alert-light border py-2 px-3 small d-flex justify-content-between align-items-center mb-3">
                    <span>Total pengeluaran sesuai filter:</span>
                    <strong class="text-danger fs-6 num"><?= rupiah($totalFiltered) ?></strong>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Kategori</th>
                                <th>Keterangan</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($expenses)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data pengeluaran.</td></tr>
                            <?php else: ?>
                                <?php foreach ($expenses as $e): ?>
                                    <?php $locked = isset($closedDates[date('Y-m-d', strtotime($e['tanggal']))]); ?>
                                    <tr>
                                        <td class="small">
                                            <?= esc(tgl_indo($e['tanggal'])) ?>
                                            <?php if ($locked): ?>
                                                <i class="bi bi-lock-fill text-muted ms-1" title="Kas sudah ditutup"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?= esc($e['kategori']) ?></span></td>
                                        <td>
                                            <div class="fw-medium small"><?= esc($e['keterangan']) ?></div>
                                            <div class="text-muted" style="font-size:0.74rem;">Oleh: <?= esc($e['user_name'] ?? '-') ?></div>
                                        </td>
                                        <td class="text-end num fw-semibold text-danger"><?= rupiah($e['jumlah']) ?></td>
                                        <td class="text-end text-nowrap">
                                            <?php if ($locked): ?>
                                                <span class="badge bg-secondary-subtle text-secondary">Terkunci</span>
                                            <?php else: ?>
                                                <a href="<?= site_url('expenses/edit/' . $e['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                                <form action="<?= site_url('expenses/delete/' . $e['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus pengeluaran ini?')">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                                </form>
                                            <?php endif; ?>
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
    </div>
</div>
<?= $this->endSection() ?>
