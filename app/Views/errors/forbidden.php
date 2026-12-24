<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex align-items-center justify-content-center py-5">
    <div class="card border-0 shadow-sm text-center p-4 p-md-5" style="max-width: 480px;">
        <div class="mb-3 text-danger">
            <i class="bi bi-shield-lock-fill" style="font-size: 3.5rem;"></i>
        </div>
        <h2 class="h4 fw-bold mb-2">403 - Akses Ditolak</h2>
        <p class="text-muted mb-4"><?= esc($message ?? 'Anda tidak memiliki hak akses untuk membuka halaman ini.') ?></p>
        <div class="d-flex justify-content-center gap-2">
            <?php if (session()->get('role') === 'pemilik'): ?>
                <a href="<?= site_url('dashboard') ?>" class="btn btn-primary"><i class="bi bi-house me-1"></i> Ke Dashboard</a>
            <?php else: ?>
                <a href="<?= site_url('sales/pos') ?>" class="btn btn-primary"><i class="bi bi-cart3 me-1"></i> Ke Transaksi Kasir</a>
            <?php endif; ?>
            <button type="button" onclick="history.back()" class="btn btn-outline-secondary">Kembali</button>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
