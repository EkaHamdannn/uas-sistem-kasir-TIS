<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-bold py-3">
                <i class="bi bi-plus-circle me-1 text-primary"></i> Tambah Kategori
            </div>
            <div class="card-body">
                <form action="<?= site_url('categories/store') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Kategori</label>
                        <input type="text" name="nama" class="form-control" value="<?= esc(old('nama')) ?>" placeholder="Contoh: Sembako" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Simpan Kategori</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <form method="get" action="<?= site_url('categories') ?>" class="d-flex gap-2 mb-3">
                    <input type="text" name="q" class="form-control form-control-sm" style="max-width:280px;" placeholder="Cari kategori..." value="<?= esc($keyword) ?>">
                    <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
                    <?php if ($keyword !== ''): ?>
                        <a href="<?= site_url('categories') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th width="50">#</th>
                                <th>Nama Kategori</th>
                                <th class="text-center">Jumlah Produk</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($categories)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada kategori.</td></tr>
                            <?php else: ?>
                                <?php foreach ($categories as $idx => $cat): ?>
                                    <tr>
                                        <td><?= $idx + 1 ?></td>
                                        <td class="fw-medium"><?= esc($cat['nama']) ?></td>
                                        <td class="text-center"><span class="badge bg-light text-dark border"><?= (int) $cat['product_count'] ?></span></td>
                                        <td class="text-end text-nowrap">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCat<?= $cat['id'] ?>">
                                                <i class="bi bi-pencil"></i> Ubah
                                            </button>
                                            <form action="<?= site_url('categories/delete/' . $cat['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus kategori ini?')">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>

                                    <div class="modal fade" id="editCat<?= $cat['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog modal-sm modal-dialog-centered">
                                            <div class="modal-content">
                                                <form action="<?= site_url('categories/update/' . $cat['id']) ?>" method="post">
                                                    <?= csrf_field() ?>
                                                    <div class="modal-header">
                                                        <h5 class="modal-title fs-6 fw-bold">Ubah Kategori</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <label class="form-label small fw-semibold">Nama Kategori</label>
                                                        <input type="text" name="nama" class="form-control" value="<?= esc($cat['nama']) ?>" required>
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
