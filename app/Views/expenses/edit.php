<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card" style="max-width: 520px;">
    <div class="card-body p-4">
        <form action="<?= site_url('expenses/update/' . $expense['id']) ?>" method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Tanggal</label>
                <input type="date" name="tanggal" class="form-control" value="<?= esc(old('tanggal', date('Y-m-d', strtotime($expense['tanggal'])))) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Kategori</label>
                <select name="kategori" class="form-select" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= esc($cat) ?>" <?= old('kategori', $expense['kategori']) === $cat ? 'selected' : '' ?>><?= esc($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Keterangan</label>
                <input type="text" name="keterangan" class="form-control" value="<?= esc(old('keterangan', $expense['keterangan'])) ?>" required>
            </div>
            <div class="mb-4">
                <label class="form-label small fw-semibold">Jumlah (Rp)</label>
                <input type="number" name="jumlah" class="form-control num" min="1" step="1" value="<?= esc(old('jumlah', $expense['jumlah'])) ?>" required>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">Simpan Perubahan</button>
                <a href="<?= site_url('expenses') ?>" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
