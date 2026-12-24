<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $isOwner = session()->get('role') === 'pemilik'; ?>

<div class="card">
    <div class="card-body">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
            <form method="get" action="<?= site_url('products') ?>" class="row g-2 flex-grow-1">
                <div class="col-12 col-sm-5 col-md-4">
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama, kode, atau barcode..." value="<?= esc($keyword) ?>">
                </div>
                <div class="col-6 col-sm-4 col-md-3">
                    <select name="category_id" class="form-select form-select-sm">
                        <option value="">Semua kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= (int) $categoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                                <?= esc($cat['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($isOwner): ?>
                    <div class="col-6 col-sm-3 col-md-2">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">Semua status</option>
                            <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-12 col-md-auto d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i> Cari</button>
                    <?php if ($keyword !== '' || $categoryId > 0 || $status !== ''): ?>
                        <a href="<?= site_url('products') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
            <?php if ($isOwner): ?>
                <a href="<?= site_url('products/create') ?>" class="btn btn-primary btn-sm text-nowrap">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Produk
                </a>
            <?php endif; ?>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-2">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th class="text-end">Harga Eceran</th>
                        <th class="text-end">Harga Grosir</th>
                        <th class="text-center">Stok</th>
                        <?php if ($isOwner): ?>
                            <th class="text-center">Status</th>
                            <th class="text-end">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="<?= $isOwner ? 8 : 6 ?>" class="text-center text-muted py-4">
                                Belum ada produk yang sesuai.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $p): ?>
                            <?php $isLow = (int) $p['stok'] <= (int) $p['stok_minimum']; ?>
                            <tr class="<?= (int) $p['is_active'] === 0 ? 'table-light text-muted' : '' ?>">
                                <td>
                                    <span class="fw-semibold small"><?= esc($p['kode']) ?></span>
                                    <?php if (! empty($p['barcode'])): ?>
                                        <div class="text-muted" style="font-size:0.74rem;"><i class="bi bi-upc"></i> <?= esc($p['barcode']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-medium"><?= esc($p['nama']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= esc($p['category_name'] ?? '-') ?></span></td>
                                <td class="text-end num">
                                    <div class="fw-semibold"><?= rupiah($p['harga_jual']) ?></div>
                                    <div class="text-muted" style="font-size:0.75rem;">/ <?= esc($p['satuan']) ?></div>
                                </td>
                                <td class="text-end num">
                                    <?php if (! empty($p['harga_grosir'])): ?>
                                        <div class="fw-semibold text-primary"><?= rupiah($p['harga_grosir']) ?></div>
                                        <div class="text-muted" style="font-size:0.75rem;">/ <?= esc($p['satuan_grosir']) ?> (isi <?= (int) $p['isi_grosir'] ?>)</div>
                                        <?php if (! empty($p['barcode_grosir'])): ?>
                                            <div class="text-muted" style="font-size:0.72rem;"><i class="bi bi-upc"></i> <?= esc($p['barcode_grosir']) ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center num">
                                    <span class="badge <?= $isLow ? 'bg-danger' : 'bg-success-subtle text-success' ?>">
                                        <?= (int) $p['stok'] ?> <?= esc($p['satuan']) ?>
                                    </span>
                                    <?php if ($isLow): ?>
                                        <div class="text-danger" style="font-size:0.72rem;">Min: <?= (int) $p['stok_minimum'] ?></div>
                                    <?php endif; ?>
                                </td>
                                <?php if ($isOwner): ?>
                                    <td class="text-center">
                                        <?php if ((int) $p['is_active'] === 1): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= site_url('products/edit/' . $p['id']) ?>" class="btn btn-sm btn-outline-primary" title="Ubah">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="<?= site_url('products/toggle/' . $p['id']) ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm <?= (int) $p['is_active'] === 1 ? 'btn-outline-warning' : 'btn-outline-success' ?>" title="<?= (int) $p['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                                <i class="bi <?= (int) $p['is_active'] === 1 ? 'bi-pause-circle' : 'bi-check-circle' ?>"></i>
                                            </button>
                                        </form>
                                        <?php if (empty($usedMap[$p['id']])): ?>
                                            <form action="<?= site_url('products/delete/' . $p['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus produk <?= esc(addslashes($p['nama'])) ?>?')">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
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
