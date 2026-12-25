<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php if ($isClosed): ?>
    <div class="alert alert-warning">
        <i class="bi bi-lock-fill me-1"></i> Kas hari ini sudah ditutup. Anda tidak dapat mencatat stok masuk bertanggal hari ini.
    </div>
<?php endif; ?>

<?php
$oldSupplierId  = (string) old('supplier_id', '');
$oldStatusBayar = (string) old('status_bayar', 'lunas');
$oldMetodeBayar = (string) old('metode_bayar', 'tunai');
$oldJatuhTempo  = (string) old('jatuh_tempo', date('Y-m-d', strtotime('+7 days')));
$oldProductIds  = (array) (old('product_id') ?? []);
$oldQtys        = (array) (old('qty') ?? []);
$oldHargaBelis  = (array) (old('harga_beli') ?? []);
$oldItems       = [];
foreach ($oldProductIds as $i => $pid) {
    $oldItems[] = [
        'product_id' => (string) $pid,
        'qty'        => (string) ($oldQtys[$i] ?? '1'),
        'harga_beli' => (string) ($oldHargaBelis[$i] ?? '0'),
    ];
}
?>
<form action="<?= site_url('stock-ins/store') ?>" method="post" id="stockInForm">
    <?= csrf_field() ?>
    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Tanggal</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= esc(old('tanggal', date('Y-m-d'))) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Pemasok / Sales</label>
                    <select name="supplier_id" class="form-select">
                        <option value="">-- Tanpa Pemasok --</option>
                        <?php foreach ($suppliers as $sup): ?>
                            <option value="<?= $sup['id'] ?>" <?= $oldSupplierId === (string) $sup['id'] ? 'selected' : '' ?>><?= esc($sup['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Status Bayar</label>
                    <select name="status_bayar" id="statusBayar" class="form-select" required>
                        <option value="lunas" <?= $oldStatusBayar === 'lunas' ? 'selected' : '' ?>>Lunas</option>
                        <option value="tempo" <?= $oldStatusBayar === 'tempo' ? 'selected' : '' ?>>Tempo</option>
                    </select>
                </div>
                <div class="col-md-2" id="wrapMetode">
                    <label class="form-label small fw-semibold">Metode Bayar</label>
                    <select name="metode_bayar" id="metodeBayar" class="form-select">
                        <option value="tunai" <?= $oldMetodeBayar === 'tunai' ? 'selected' : '' ?>>Tunai</option>
                        <option value="transfer" <?= $oldMetodeBayar === 'transfer' ? 'selected' : '' ?>>Transfer</option>
                    </select>
                </div>
                <div class="col-md-2 d-none" id="wrapJatuhTempo">
                    <label class="form-label small fw-semibold">Jatuh Tempo</label>
                    <input type="date" name="jatuh_tempo" id="jatuhTempo" class="form-control" value="<?= esc($oldJatuhTempo) ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <span class="fw-bold"><i class="bi bi-list-ul me-1 text-primary"></i> Rincian Barang Masuk</span>
            <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddRow">
                <i class="bi bi-plus-lg me-1"></i> Tambah Baris
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0" id="itemsTable">
                    <thead>
                        <tr>
                            <th style="min-width:240px;">Produk</th>
                            <th width="120">Qty (Eceran)</th>
                            <th width="170">Harga Beli / Eceran</th>
                            <th width="170" class="text-end">Subtotal</th>
                            <th width="60"></th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody"></tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 py-3">
            <div>
                <span class="text-muted small">Total Pembelian:</span>
                <span class="h4 fw-bold text-primary ms-2 num mb-0" id="grandTotal">Rp 0</span>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= site_url('stock-ins') ?>" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-1"></i> Simpan Stok Masuk
                </button>
            </div>
        </div>
    </div>
</form>

<template id="rowTemplate">
    <tr>
        <td>
            <select name="product_id[]" class="form-select form-select-sm product-select" required>
                <option value="">-- Pilih Produk --</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= $p['id'] ?>" data-harga="<?= (int) $p['harga_beli'] ?>" data-satuan="<?= esc($p['satuan']) ?>">
                        <?= esc($p['kode']) ?> - <?= esc($p['nama']) ?> (stok: <?= (int) $p['stok'] ?> <?= esc($p['satuan']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td>
            <input type="number" name="qty[]" class="form-control form-control-sm num row-qty" min="1" value="1" required>
        </td>
        <td>
            <input type="number" name="harga_beli[]" class="form-control form-control-sm num row-price" min="0" value="0" required>
        </td>
        <td class="text-end num fw-semibold row-subtotal">Rp 0</td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-outline-danger btn-remove-row" title="Hapus baris">
                <i class="bi bi-x-lg"></i>
            </button>
        </td>
    </tr>
</template>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(() => {
    const statusBayar    = document.getElementById('statusBayar');
    const wrapMetode     = document.getElementById('wrapMetode');
    const wrapJatuhTempo = document.getElementById('wrapJatuhTempo');
    const metodeBayar    = document.getElementById('metodeBayar');
    const jatuhTempo     = document.getElementById('jatuhTempo');
    const itemsBody      = document.getElementById('itemsBody');
    const rowTemplate    = document.getElementById('rowTemplate');
    const grandTotalEl   = document.getElementById('grandTotal');

    const oldItems       = <?= json_encode($oldItems, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const formatRp       = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

    function syncPaymentFields() {
        const isTempo = statusBayar.value === 'tempo';
        wrapMetode.classList.toggle('d-none', isTempo);
        wrapJatuhTempo.classList.toggle('d-none', !isTempo);
        metodeBayar.required = !isTempo;
        jatuhTempo.required  = isTempo;
    }

    function recalc() {
        let total = 0;
        itemsBody.querySelectorAll('tr').forEach(tr => {
            const qty   = parseInt(tr.querySelector('.row-qty').value || 0, 10);
            const price = parseInt(tr.querySelector('.row-price').value || 0, 10);
            const sub   = Math.max(0, qty) * Math.max(0, price);
            tr.querySelector('.row-subtotal').textContent = formatRp(sub);
            total += sub;
        });
        grandTotalEl.textContent = formatRp(total);
    }

    function addRow(initial = null) {
        const clone = rowTemplate.content.cloneNode(true);
        const tr = clone.querySelector('tr');
        const sel = tr.querySelector('.product-select');
        const qtyEl = tr.querySelector('.row-qty');
        const priceEl = tr.querySelector('.row-price');

        if (initial) {
            if (initial.product_id) sel.value = initial.product_id;
            if (initial.qty !== undefined) qtyEl.value = initial.qty;
            if (initial.harga_beli !== undefined) priceEl.value = initial.harga_beli;
        }

        sel.addEventListener('change', (e) => {
            const opt = e.target.selectedOptions[0];
            if (opt && opt.dataset.harga) {
                priceEl.value = opt.dataset.harga;
            }
            recalc();
        });
        qtyEl.addEventListener('input', recalc);
        priceEl.addEventListener('input', recalc);
        tr.querySelector('.btn-remove-row').addEventListener('click', () => {
            if (itemsBody.children.length > 1) {
                tr.remove();
                recalc();
            }
        });
        itemsBody.appendChild(tr);
        recalc();
    }

    statusBayar.addEventListener('change', syncPaymentFields);
    document.getElementById('btnAddRow').addEventListener('click', () => addRow());

    syncPaymentFields();
    if (Array.isArray(oldItems) && oldItems.length > 0) {
        oldItems.forEach(item => addRow(item));
    } else {
        addRow();
    }
})();
</script>
<?= $this->endSection() ?>
