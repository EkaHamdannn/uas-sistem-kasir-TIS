<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-bold py-3">
                <i class="bi bi-plus-circle me-1 text-primary"></i> Tambah Pemasok
            </div>
            <div class="card-body">
                <form action="<?= site_url('suppliers/store') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Pemasok / Sales <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control" value="<?= esc(old('nama')) ?>" placeholder="Contoh: Sales Wings Food" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">No. Telepon (Opsional)</label>
                        <input type="text" name="telepon" class="form-control" value="<?= esc(old('telepon')) ?>" placeholder="08xxxxxxxxxx">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Simpan Pemasok</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <form method="get" action="<?= site_url('suppliers') ?>" class="d-flex gap-2 mb-3">
                    <input type="text" name="q" class="form-control form-control-sm" style="max-width:280px;" placeholder="Cari pemasok atau telepon..." value="<?= esc($keyword) ?>">
                    <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
                    <?php if ($keyword !== ''): ?>
                        <a href="<?= site_url('suppliers') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th width="50">#</th>
                                <th>Nama Pemasok</th>
                                <th>Telepon</th>
                                <th class="text-center">Riwayat Masuk</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($suppliers)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data pemasok.</td></tr>
                            <?php else: ?>
                                <?php foreach ($suppliers as $idx => $sup): ?>
                                    <tr>
                                        <td><?= $idx + 1 ?></td>
                                        <td class="fw-medium"><?= esc($sup['nama']) ?></td>
                                        <td><?= esc($sup['telepon'] ?: '-') ?></td>
                                        <td class="text-center"><span class="badge bg-light text-dark border"><?= (int) $sup['stock_in_count'] ?></span></td>
                                        <td class="text-end text-nowrap">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editSup<?= $sup['id'] ?>">
                                                <i class="bi bi-pencil"></i> Ubah
                                            </button>
                                            <form action="<?= site_url('suppliers/delete/' . $sup['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus pemasok ini?')">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>

                                    <div class="modal fade" id="editSup<?= $sup['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog modal-sm modal-dialog-centered">
                                            <div class="modal-content">
                                                <form action="<?= site_url('suppliers/update/' . $sup['id']) ?>" method="post">
                                                    <?= csrf_field() ?>
                                                    <div class="modal-header">
                                                        <h5 class="modal-title fs-6 fw-bold">Ubah Pemasok</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="mb-3">
                                                            <label class="form-label small fw-semibold">Nama Pemasok</label>
                                                            <input type="text" name="nama" class="form-control" value="<?= esc($sup['nama']) ?>" required>
                                                        </div>
                                                        <div>
                                                            <label class="form-label small fw-semibold">Telepon</label>
                                                            <input type="text" name="telepon" class="form-control" value="<?= esc($sup['telepon']) ?>">
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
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

                <div class="d-flex justify-content-end mt-3">
                    <?= $pager->links('default', 'bootstrap_bs5') ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
