<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-bold py-3">
                <i class="bi bi-person-plus me-1 text-primary"></i> Tambah Pengguna
            </div>
            <div class="card-body">
                <form action="<?= site_url('users/store') ?>" method="post" autocomplete="off">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" value="<?= esc(old('nama')) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Username</label>
                        <input type="text" name="username" class="form-control" value="<?= esc(old('username')) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Password (min. 6 karakter)</label>
                        <input type="password" name="password" class="form-control" minlength="6" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Peran</label>
                        <select name="role" class="form-select" required>
                            <option value="kasir">Kasir</option>
                            <option value="pemilik">Pemilik</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Simpan Pengguna</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <form method="get" action="<?= site_url('users') ?>" class="d-flex gap-2 mb-3">
                    <input type="text" name="q" class="form-control form-control-sm" style="max-width:280px;" placeholder="Cari nama atau username..." value="<?= esc($keyword) ?>">
                    <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
                    <?php if ($keyword !== ''): ?>
                        <a href="<?= site_url('users') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Username</th>
                                <th class="text-center">Peran</th>
                                <th class="text-center">Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td class="fw-medium"><?= esc($u['nama']) ?></td>
                                    <td><code><?= esc($u['username']) ?></code></td>
                                    <td class="text-center">
                                        <span class="badge <?= $u['role'] === 'pemilik' ? 'bg-primary' : 'bg-info text-dark' ?>">
                                            <?= ucfirst($u['role']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= (int) $u['is_active'] === 1 ? 'bg-success' : 'bg-secondary' ?>">
                                            <?= (int) $u['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUser<?= $u['id'] ?>">
                                            <i class="bi bi-pencil"></i> Ubah
                                        </button>
                                        <?php if ((int) $u['id'] !== (int) session()->get('user_id')): ?>
                                            <form action="<?= site_url('users/toggle/' . $u['id']) ?>" method="post" class="d-inline">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm <?= (int) $u['is_active'] === 1 ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                                                    <?= (int) $u['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                                <div class="modal fade" id="editUser<?= $u['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form action="<?= site_url('users/update/' . $u['id']) ?>" method="post" autocomplete="off">
                                                <?= csrf_field() ?>
                                                <div class="modal-header">
                                                    <h5 class="modal-title fs-6 fw-bold">Ubah Pengguna</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                                                        <input type="text" name="nama" class="form-control" value="<?= esc($u['nama']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Username</label>
                                                        <input type="text" name="username" class="form-control" value="<?= esc($u['username']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Peran</label>
                                                        <select name="role" class="form-select" required>
                                                            <option value="kasir" <?= $u['role'] === 'kasir' ? 'selected' : '' ?>>Kasir</option>
                                                            <option value="pemilik" <?= $u['role'] === 'pemilik' ? 'selected' : '' ?>>Pemilik</option>
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="form-label small fw-semibold">Password Baru (kosongkan jika tidak diubah)</label>
                                                        <input type="password" name="password" class="form-control" minlength="6" placeholder="Min. 6 karakter">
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
