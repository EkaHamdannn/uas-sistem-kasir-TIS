<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<style>
    .pos-product-grid {
        max-height: 230px;
        overflow-y: auto;
    }
    .product-tile {
        border: 1px solid #e2e8f0;
        border-radius: 0.6rem;
        padding: 0.55rem 0.7rem;
        cursor: pointer;
        background: #fff;
        transition: all 0.12s;
        text-align: left;
        width: 100%;
    }
    .product-tile:hover {
        border-color: #2563eb;
        background: #eff6ff;
    }
    .product-tile:disabled {
        opacity: 0.55;
        cursor: not-allowed;
        background: #f8fafc;
    }
    .payment-panel-card {
        border: 1px solid #cbd5e1;
        box-shadow: 0 6px 20px rgba(15, 23, 42, 0.06);
    }
    .total-hero {
        background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        border: 1.5px solid #bfdbfe;
        border-radius: 0.85rem;
        padding: 1.15rem 1.35rem;
    }
    .total-display {
        font-size: 2.65rem;
        font-weight: 800;
        letter-spacing: -0.025em;
        line-height: 1.1;
    }
    #bayarInput {
        font-size: 1.6rem;
        min-height: 58px;
        border-width: 1.5px;
    }
    #changeBox {
        padding: 0.9rem 1.15rem;
        background: #f8fafc;
    }
    #kembalianDisplay {
        font-size: 1.55rem;
    }
    #quickCash .btn {
        min-height: 40px;
        font-weight: 600;
    }
    #btnSubmitSale {
        min-height: 56px;
        font-size: 1.12rem;
    }
    #cameraScannerCard {
        border: 2px solid #2563eb;
        background: #0f172a;
        color: #fff;
        overflow: hidden;
    }
    .cam-reader-wrap {
        position: relative;
        border-radius: 0.5rem;
        overflow: hidden;
        background: #000;
    }
    #cameraReader {
        width: 100%;
    }
    #cameraReader video {
        width: 100% !important;
        height: auto !important;
        display: block;
    }
    .cam-guide-overlay {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    }
    .cam-guide-box {
        width: 78%;
        height: 44%;
        max-width: 420px;
        max-height: 180px;
        border: 2px dashed rgba(255, 255, 255, 0.85);
        border-radius: 0.5rem;
        box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.18);
    }
    .scan-control-btn {
        min-height: 44px;
    }
    @media (max-width: 575.98px) {
        .total-display {
            font-size: 2rem;
        }
        #bayarInput {
            font-size: 1.35rem;
            min-height: 50px;
        }
        #kembalianDisplay {
            font-size: 1.3rem;
        }
        .pos-product-grid {
            max-height: 220px;
        }
        #searchInput {
            font-size: 1rem;
        }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if ($isClosed): ?>
    <div class="alert alert-danger d-flex align-items-center gap-2">
        <i class="bi bi-lock-fill fs-5"></i>
        <div>
            <strong>Kas hari ini sudah ditutup!</strong> Transaksi penjualan baru tidak dapat disimpan untuk tanggal <?= esc(tgl_indo(date('Y-m-d'))) ?>.
        </div>
    </div>
<?php endif; ?>

<div class="row g-3 g-xl-4">
    <!-- Left column: Scanner + Cart + Product Picker -->
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-body p-3">
                <!-- Mode & Camera Controls -->
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2 mb-2">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Mode input kasir">
                        <input type="radio" class="btn-check" name="input_mode" id="modeScan" value="scan" checked>
                        <label class="btn btn-outline-primary d-flex align-items-center justify-content-center gap-1" for="modeScan">
                            <i class="bi bi-upc-scan"></i> Mode Scan
                        </label>

                        <input type="radio" class="btn-check" name="input_mode" id="modeKeyboard" value="keyboard">
                        <label class="btn btn-outline-primary d-flex align-items-center justify-content-center gap-1" for="modeKeyboard">
                            <i class="bi bi-keyboard"></i> Mode Keyboard
                        </label>
                    </div>

                    <button type="button" id="btnToggleCamera" class="btn btn-sm btn-outline-dark scan-control-btn d-flex align-items-center justify-content-center gap-2" <?= $isClosed ? 'disabled' : '' ?>>
                        <i class="bi bi-camera-fill"></i>
                        <span id="btnCameraLabel">Scan Kamera</span>
                    </button>
                </div>

                <!-- Scan Input Box -->
                <div class="input-group input-group-lg mb-2">
                    <span class="input-group-text bg-white" id="searchIcon"><i class="bi bi-upc-scan text-primary"></i></span>
                    <input type="text" id="searchInput" class="form-control" autocomplete="off" inputmode="text" placeholder="Scan barcode produk lalu tekan Enter..." autofocus <?= $isClosed ? 'disabled' : '' ?>>
                    <button type="button" class="btn btn-outline-secondary" id="btnClearSearch" title="Hapus pencarian">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="small text-muted d-flex flex-wrap justify-content-between gap-1">
                    <span id="modeHint">Mode Scan aktif: kursor otomatis di kotak scan. Enter tidak menyimpan transaksi.</span>
                    <span class="d-none d-xl-inline text-secondary"><code>F2</code> Scan &bull; <code>F4</code> Bayar &bull; <code>F8</code> Kamera</span>
                </div>

                <!-- Live Scan Feedback Alert (selalu dekat kotak scan / kamera agar nyaman di HP) -->
                <div id="scanAlert" class="alert py-2 px-3 small mt-2 mb-0 d-none" role="alert"></div>

                <!-- Camera Barcode Scanner Panel -->
                <div id="cameraScannerCard" class="card mt-3 mb-0 d-none">
                    <div class="card-header bg-transparent border-secondary d-flex justify-content-between align-items-center py-2 px-3">
                        <div class="small fw-semibold d-flex align-items-center gap-2">
                            <i class="bi bi-camera-video-fill text-info"></i>
                            <span>Arahkan kamera belakang ke barcode</span>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-light" id="btnCloseCamera" aria-label="Tutup kamera">
                            <i class="bi bi-x-lg"></i> Tutup
                        </button>
                    </div>
                    <div class="card-body p-2 p-sm-3">
                        <div class="cam-reader-wrap">
                            <div id="cameraReader"></div>
                            <div class="cam-guide-overlay"><div class="cam-guide-box"></div></div>
                        </div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mt-2 small text-light opacity-75">
                            <span>Arahkan barcode lurus di tengah, jarak ±15–20 cm</span>
                            <span id="cameraStatus">Siap</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-cart3 text-primary me-1"></i> Keranjang Belanja (<span id="cartCount">0</span> item)</span>
                <button type="button" class="btn btn-sm btn-outline-danger" id="btnClearCart">
                    <i class="bi bi-trash me-1"></i> Kosongkan
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0" style="min-width: 520px;">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th width="140">Satuan</th>
                                <th width="122" class="text-center">Qty</th>
                                <th class="text-end">Harga</th>
                                <th class="text-end">Subtotal</th>
                                <th width="42"></th>
                            </tr>
                        </thead>
                        <tbody id="cartBody">
                            <tr id="emptyCartRow">
                                <td colspan="6" class="text-center text-muted py-4">
                                    <i class="bi bi-cart-x fs-2 d-block mb-1 opacity-50"></i>
                                    Keranjang masih kosong. Pilih atau scan produk terlebih dahulu.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white py-2 px-3 small fw-semibold text-muted">
                <i class="bi bi-grid me-1"></i> Pilih Produk Cepat
            </div>
            <div class="card-body p-2 p-sm-3">
                <div class="row g-2 pos-product-grid" id="productList"></div>
            </div>
        </div>
    </div>

    <!-- Right column: Primary Payment Panel -->
    <div class="col-lg-5">
        <div class="card payment-panel-card sticky-lg-top" style="top: 76px;" id="paymentPanel">
            <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold fs-6"><i class="bi bi-cash-coin text-primary me-2"></i>Pembayaran</span>
                <span class="badge bg-primary-subtle text-primary">Kasir Utama</span>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="total-hero mb-4 text-end">
                    <div class="text-primary small fw-bold text-uppercase mb-1">Total Belanja</div>
                    <div class="total-display text-primary num" id="totalDisplay">Rp 0</div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold mb-2">Metode Pembayaran</label>
                    <div class="btn-group w-100" role="group">
                        <input type="radio" class="btn-check" name="metode_bayar" id="mTunai" value="tunai" checked>
                        <label class="btn btn-outline-primary py-2 px-3 fw-semibold" for="mTunai">
                            <i class="bi bi-cash me-1 d-none d-sm-inline"></i>Tunai
                        </label>

                        <input type="radio" class="btn-check" name="metode_bayar" id="mTransfer" value="transfer">
                        <label class="btn btn-outline-primary py-2 px-3 fw-semibold" for="mTransfer">
                            <i class="bi bi-bank me-1 d-none d-sm-inline"></i>Transfer
                        </label>

                        <input type="radio" class="btn-check" name="metode_bayar" id="mEwallet" value="ewallet">
                        <label class="btn btn-outline-primary py-2 px-3 fw-semibold" for="mEwallet">
                            <i class="bi bi-wallet2 me-1 d-none d-sm-inline"></i>DANA/E-Wallet
                        </label>
                    </div>
                </div>

                <div class="mb-2">
                    <label for="bayarInput" class="form-label fw-bold mb-2">Jumlah Bayar (Rp)</label>
                    <input type="number" id="bayarInput" class="form-control form-control-lg num text-end fw-bold" min="0" step="1" placeholder="0" <?= $isClosed ? 'disabled' : '' ?>>
                </div>

                <div class="d-flex flex-wrap gap-2 mb-4" id="quickCash">
                    <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" data-cash="exact">Uang Pas</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" data-cash="10000">10rb</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" data-cash="20000">20rb</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" data-cash="50000">50rb</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" data-cash="100000">100rb</button>
                </div>

                <div class="d-flex justify-content-between align-items-center rounded-3 border mb-4" id="changeBox">
                    <span class="fw-bold">Kembalian</span>
                    <span class="mb-0 fw-bold num" id="kembalianDisplay">Rp 0</span>
                </div>

                <div id="posError" class="alert alert-danger py-2 px-3 small mb-3 d-none"></div>

                <button type="button" id="btnSubmitSale" class="btn btn-primary btn-lg w-100 fw-bold" <?= $isClosed ? 'disabled' : '' ?>>
                    <i class="bi bi-printer me-2"></i> Simpan &amp; Cetak Struk
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Success Modal -->
<div class="modal fade" id="saleSuccessModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content text-center">
            <div class="modal-body p-4">
                <i class="bi bi-check-circle-fill text-success" style="font-size: 3rem;"></i>
                <h5 class="fw-bold mt-2 mb-1">Transaksi Tersimpan!</h5>
                <div class="small text-muted mb-3" id="modalInvoice">-</div>
                <div class="bg-light rounded-3 p-2 small mb-3 text-start">
                    <div class="d-flex justify-content-between"><span>Total</span><strong class="num" id="modalTotal">Rp 0</strong></div>
                    <div class="d-flex justify-content-between"><span>Bayar</span><strong class="num" id="modalBayar">Rp 0</strong></div>
                    <div class="d-flex justify-content-between text-success"><span>Kembalian</span><strong class="num" id="modalKembali">Rp 0</strong></div>
                </div>
                <div class="d-grid gap-2">
                    <a href="#" id="btnPrintReceipt" target="_blank" class="btn btn-primary">
                        <i class="bi bi-printer me-1"></i> Cetak Struk (58 mm)
                    </a>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" id="btnNewSale">
                        Transaksi Baru
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@ericblade/quagga2/dist/quagga.min.js"></script>
<script src="<?= base_url('assets/js/barcode-helper.js?v=4') ?>"></script>
<script>
(() => {
    const initialProducts = <?= json_encode($products, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const isClosed        = <?= $isClosed ? 'true' : 'false' ?>;
    const storeUrl        = <?= json_encode(site_url('sales/store')) ?>;
    const searchUrl       = <?= json_encode(site_url('sales/search-products')) ?>;
    const csrfName        = document.querySelector('meta[name="csrf-token-name"]').content;
    const csrfHash        = document.querySelector('meta[name="csrf-hash"]').content;

    const searchInput     = document.getElementById('searchInput');
    const searchIcon      = document.getElementById('searchIcon');
    const modeHint        = document.getElementById('modeHint');
    const modeScanRadio   = document.getElementById('modeScan');
    const modeKeyRadio    = document.getElementById('modeKeyboard');
    const scanAlert       = document.getElementById('scanAlert');

    const btnToggleCamera = document.getElementById('btnToggleCamera');
    const btnCameraLabel  = document.getElementById('btnCameraLabel');
    const btnCloseCamera  = document.getElementById('btnCloseCamera');
    const cameraCard      = document.getElementById('cameraScannerCard');
    const cameraStatus    = document.getElementById('cameraStatus');

    const productList     = document.getElementById('productList');
    const cartBody        = document.getElementById('cartBody');
    const cartCount       = document.getElementById('cartCount');
    const totalDisplay    = document.getElementById('totalDisplay');
    const bayarInput      = document.getElementById('bayarInput');
    const kembalianDisp   = document.getElementById('kembalianDisplay');
    const changeBox       = document.getElementById('changeBox');
    const posError        = document.getElementById('posError');
    const btnSubmit       = document.getElementById('btnSubmitSale');
    const successModalEl  = document.getElementById('saleSuccessModal');
    const successModal    = new bootstrap.Modal(successModalEl);

    let productsCache = initialProducts;
    let cart = []; // [{product, tipe_satuan, qty}]
    let scanAlertTimer = null;

    // Camera scanner state
    let html5QrCode = null;
    let cameraRunning = false;
    let lastCameraCode = '';
    let lastCameraTime = 0;
    const CAMERA_COOLDOWN_MS = 2000;

    const formatRp = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    const escHtml = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

    function getInputMode() {
        return modeKeyRadio.checked ? 'keyboard' : 'scan';
    }

    function applyInputMode(mode, shouldFocus = true) {
        if (mode === 'keyboard') {
            modeKeyRadio.checked = true;
            searchInput.placeholder = 'Ketik nama, kode, atau barcode produk...';
            searchIcon.innerHTML = '<i class="bi bi-keyboard text-primary"></i>';
            modeHint.textContent = 'Mode Keyboard aktif: ketik nama produk untuk mencari atau tekan Enter pada kode/barcode.';
        } else {
            modeScanRadio.checked = true;
            searchInput.placeholder = 'Scan barcode produk lalu tekan Enter...';
            searchIcon.innerHTML = '<i class="bi bi-upc-scan text-primary"></i>';
            modeHint.textContent = 'Mode Scan aktif: kursor otomatis di kotak scan. Enter tidak menyimpan transaksi.';
        }
        try {
            localStorage.setItem('felisya_pos_mode', mode);
        } catch (_) {}
        if (shouldFocus) focusScanBox();
    }

    function focusScanBox() {
        if (isClosed) return;
        // Jangan ganggu jika kamera sedang terbuka di layar HP (agar keyboard virtual tidak muncul menutupi kamera)
        if (cameraRunning && window.innerWidth < 768) return;
        if (!successModalEl.classList.contains('show')) {
            searchInput.focus();
        }
    }

    function getMetode() {
        return document.querySelector('input[name="metode_bayar"]:checked').value;
    }

    function hasGrosir(p) {
        return Boolean(p.satuan_grosir && Number(p.isi_grosir) > 0 && Number(p.harga_grosir) > 0);
    }

    function getLinePrice(item) {
        return item.tipe_satuan === 'grosir' ? Number(item.product.harga_grosir) : Number(item.product.harga_jual);
    }

    function getLineIsi(item) {
        return item.tipe_satuan === 'grosir' ? Number(item.product.isi_grosir) : 1;
    }

    function getTotal() {
        return cart.reduce((sum, it) => sum + (getLinePrice(it) * it.qty), 0);
    }

    function getUsedStockForProduct(productId) {
        return cart.reduce((sum, it) => {
            return it.product.id == productId ? sum + (it.qty * getLineIsi(it)) : sum;
        }, 0);
    }

    function showError(msg) {
        posError.textContent = msg;
        posError.classList.remove('d-none');
    }

    function clearError() {
        posError.classList.add('d-none');
        posError.textContent = '';
    }

    function showScanAlert(type, msg, autoHideMs = 3500) {
        clearTimeout(scanAlertTimer);
        scanAlert.className = 'alert py-2 px-3 small mb-2 d-flex align-items-center gap-2';
        const icon = type === 'success'
            ? 'bi-check-circle-fill'
            : (type === 'warning' ? 'bi-exclamation-circle-fill' : 'bi-x-octagon-fill');
        scanAlert.classList.add(
            type === 'success' ? 'alert-success' : (type === 'warning' ? 'alert-warning' : 'alert-danger')
        );
        scanAlert.innerHTML = `<i class="bi ${icon}"></i><span>${escHtml(msg)}</span>`;
        if (autoHideMs > 0) {
            scanAlertTimer = setTimeout(() => {
                scanAlert.classList.add('d-none');
            }, autoHideMs);
        }
    }

    function playBeep(success = true) {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ctx = new AudioCtx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = success ? 880 : 300;
            gain.gain.value = 0.08;
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + (success ? 0.09 : 0.18));
        } catch (_) {}
    }

    function renderProducts(list) {
        productList.innerHTML = '';
        if (!list.length) {
            productList.innerHTML = '<div class="col-12 text-center text-muted small py-3">Produk tidak ditemukan.</div>';
            return;
        }
        list.forEach(p => {
            const col = document.createElement('div');
            col.className = 'col-6 col-md-4 col-xl-3';
            const disabled = isClosed || Number(p.stok) <= 0 ? 'disabled' : '';
            const grosirInfo = hasGrosir(p)
                ? `<div class="text-primary" style="font-size:0.71rem;">Grosir: ${formatRp(p.harga_grosir)}/${escHtml(p.satuan_grosir)}</div>`
                : '';
            col.innerHTML = `
                <button type="button" class="product-tile h-100" ${disabled} data-id="${p.id}">
                    <div class="fw-semibold small text-truncate" title="${escHtml(p.nama)}">${escHtml(p.nama)}</div>
                    <div class="d-flex justify-content-between align-items-center mt-1">
                        <span class="fw-bold small num">${formatRp(p.harga_jual)}</span>
                        <span class="badge ${Number(p.stok) > 0 ? 'bg-light text-dark border' : 'bg-danger'}" style="font-size:0.68rem;">
                            Stok: ${p.stok}
                        </span>
                    </div>
                    ${grosirInfo}
                </button>
            `;
            col.querySelector('button').addEventListener('click', () => {
                addToCart(p, 'klik');
                if (getInputMode() === 'scan') {
                    focusScanBox();
                }
            });
            productList.appendChild(col);
        });
    }

    function addToCart(product, source = 'klik', tipeSatuan = 'eceran') {
        clearError();
        if (isClosed) return false;

        const useGrosir = tipeSatuan === 'grosir' && hasGrosir(product);
        const unitType  = useGrosir ? 'grosir' : 'eceran';
        const isi       = useGrosir ? Number(product.isi_grosir) : 1;
        const unitLabel = useGrosir ? product.satuan_grosir : product.satuan;
        const stok      = Number(product.stok);

        if (stok <= 0) {
            const msg = `Stok "${product.nama}" sudah habis.`;
            showError(msg);
            showScanAlert('danger', msg);
            if (source === 'kamera') playBeep(false);
            return false;
        }
        const existing = cart.find(it => it.product.id == product.id && it.tipe_satuan === unitType);
        const used = getUsedStockForProduct(product.id);
        if (used + isi > stok) {
            const msg = `Stok "${product.nama}" tidak cukup untuk 1 ${unitLabel} (tersedia ${stok} ${product.satuan}, butuh ${used + isi} ${product.satuan}).`;
            showError(msg);
            showScanAlert('danger', msg);
            if (source === 'kamera') playBeep(false);
            return false;
        }
        let newQty = 1;
        if (existing) {
            existing.qty += 1;
            newQty = existing.qty;
        } else {
            cart.push({ product, tipe_satuan: unitType, qty: 1 });
        }
        renderCart();
        if (source === 'usb' || source === 'kamera') {
            const tag = useGrosir ? ` (GROSIR / ${unitLabel})` : ` (${unitLabel})`;
            showScanAlert('success', `${product.nama}${tag} ditambahkan (qty: ${newQty}).`, 2800);
            if (source === 'kamera') playBeep(true);
        }
        return true;
    }

    // Proses scan barcode persis sama untuk USB scanner maupun kamera HP
    async function processBarcodeScan(rawCode, source = 'usb') {
        const code = String(rawCode ?? '').trim();
        if (!code || isClosed) return;

        try {
            // 1. Cari exact barcode di server (eceran atau grosir, agar selalu memakai harga & stok terbaru)
            const res = await fetch(searchUrl + '?barcode=' + encodeURIComponent(code));
            const json = await res.json();
            const exactBarcodeList = json.data || [];

            if (exactBarcodeList.length > 0) {
                const matchType = json.match_type === 'grosir' ? 'grosir' : 'eceran';
                addToCart(exactBarcodeList[0], source, matchType);
                searchInput.value = '';
                renderProducts(initialProducts);
                if (source === 'usb') focusScanBox();
                return;
            }

            // 2. Fallback untuk mode keyboard: boleh cocokkan exact kode produk / 1 hasil pencarian nama
            if (source === 'usb' && getInputMode() === 'keyboard') {
                const resQ = await fetch(searchUrl + '?q=' + encodeURIComponent(code));
                const jsonQ = await resQ.json();
                const listQ = jsonQ.data || [];
                const exactKode = listQ.find(p => p.kode.toLowerCase() === code.toLowerCase());
                if (exactKode) {
                    addToCart(exactKode, 'usb');
                    searchInput.value = '';
                    renderProducts(initialProducts);
                    return;
                }
                if (listQ.length === 1) {
                    addToCart(listQ[0], 'usb');
                    searchInput.value = '';
                    renderProducts(initialProducts);
                    return;
                }
                if (listQ.length > 1) {
                    renderProducts(listQ);
                    showScanAlert('warning', `Ditemukan ${listQ.length} produk untuk "${code}". Pilih salah satu di daftar.`);
                    return;
                }
            }

            // 3. Tidak ditemukan
            const msg = `Barcode "${code}" tidak ditemukan.`;
            showScanAlert('danger', msg, 4000);
            if (source === 'kamera') playBeep(false);
            if (source === 'usb') {
                searchInput.value = '';
                renderProducts(initialProducts);
                focusScanBox();
            }
        } catch (err) {
            showScanAlert('danger', 'Gagal memeriksa barcode ke server. Cek koneksi.');
            if (source === 'usb') focusScanBox();
        }
    }

    function renderCart() {
        cartBody.innerHTML = '';
        cartCount.textContent = cart.reduce((s, it) => s + it.qty, 0);

        if (!cart.length) {
            cartBody.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center text-muted py-5">
                        <i class="bi bi-cart-x fs-2 d-block mb-1 opacity-50"></i>
                        Keranjang masih kosong. Pilih atau scan produk terlebih dahulu.
                    </td>
                </tr>`;
            updateTotals();
            return;
        }

        cart.forEach((item, idx) => {
            const p = item.product;
            const price = getLinePrice(item);
            const sub = price * item.qty;
            const tr = document.createElement('tr');

            let unitOptions = `<option value="eceran" ${item.tipe_satuan === 'eceran' ? 'selected' : ''}>${escHtml(p.satuan)} (1)</option>`;
            if (hasGrosir(p)) {
                unitOptions += `<option value="grosir" ${item.tipe_satuan === 'grosir' ? 'selected' : ''}>${escHtml(p.satuan_grosir)} (${p.isi_grosir})</option>`;
            }

            tr.innerHTML = `
                <td>
                    <div class="fw-semibold small">${escHtml(p.nama)}</div>
                    <div class="text-muted" style="font-size:0.74rem;">Stok: ${p.stok} ${escHtml(p.satuan)}</div>
                </td>
                <td>
                    <select class="form-select form-select-sm unit-select">${unitOptions}</select>
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <button type="button" class="btn btn-outline-secondary btn-dec">-</button>
                        <input type="number" class="form-control text-center num qty-input" min="1" value="${item.qty}">
                        <button type="button" class="btn btn-outline-secondary btn-inc">+</button>
                    </div>
                </td>
                <td class="text-end num small">${formatRp(price)}</td>
                <td class="text-end num fw-bold">${formatRp(sub)}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-link text-danger p-0 btn-del" title="Hapus">
                        <i class="bi bi-x-circle"></i>
                    </button>
                </td>
            `;

            tr.querySelector('.unit-select').addEventListener('change', (e) => {
                item.tipe_satuan = e.target.value;
                clearError();
                if (getUsedStockForProduct(p.id) > Number(p.stok)) {
                    showError(`Peringatan: Stok "${p.nama}" tidak cukup (${p.stok} ${p.satuan}). Kurangi jumlah sebelum simpan.`);
                }
                renderCart();
            });

            tr.querySelector('.btn-dec').addEventListener('click', () => {
                if (item.qty > 1) {
                    item.qty -= 1;
                } else {
                    cart.splice(idx, 1);
                }
                clearError();
                renderCart();
                if (getInputMode() === 'scan') focusScanBox();
            });

            tr.querySelector('.btn-inc').addEventListener('click', () => {
                const isi = getLineIsi(item);
                if (getUsedStockForProduct(p.id) + isi > Number(p.stok)) {
                    showError(`Stok "${p.nama}" tidak cukup (tersedia ${p.stok} ${p.satuan}).`);
                    return;
                }
                item.qty += 1;
                clearError();
                renderCart();
                if (getInputMode() === 'scan') focusScanBox();
            });

            tr.querySelector('.qty-input').addEventListener('change', (e) => {
                const val = parseInt(e.target.value || '1', 10);
                item.qty = Math.max(1, val);
                clearError();
                if (getUsedStockForProduct(p.id) > Number(p.stok)) {
                    showError(`Stok "${p.nama}" tidak cukup (tersedia ${p.stok} ${p.satuan}).`);
                }
                renderCart();
            });

            tr.querySelector('.qty-input').addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    e.target.blur();
                    focusScanBox();
                }
            });

            tr.querySelector('.btn-del').addEventListener('click', () => {
                cart.splice(idx, 1);
                clearError();
                renderCart();
                if (getInputMode() === 'scan') focusScanBox();
            });

            cartBody.appendChild(tr);
        });

        updateTotals();
    }

    function updateTotals() {
        const total = getTotal();
        totalDisplay.textContent = formatRp(total);

        if (getMetode() !== 'tunai' && total > 0) {
            bayarInput.value = total;
        }

        const bayarRaw = bayarInput.value.trim();
        const hasBayar = bayarRaw !== '';
        const bayar = hasBayar ? parseInt(bayarRaw, 10) : 0;
        const kembali = hasBayar ? (bayar - total) : 0;
        kembalianDisp.textContent = formatRp(kembali);

        changeBox.classList.remove('border-success', 'bg-success-subtle', 'text-success', 'border-danger', 'bg-danger-subtle', 'text-danger');
        if (total > 0 && hasBayar && kembali < 0) {
            changeBox.classList.add('border-danger', 'bg-danger-subtle', 'text-danger');
        } else if (total > 0 && hasBayar && kembali >= 0) {
            changeBox.classList.add('border-success', 'bg-success-subtle', 'text-success');
        }
    }

    // === Camera Scanner (html5-qrcode) ===
    function setCameraButtonUI(running) {
        cameraRunning = running;
        cameraCard.classList.toggle('d-none', !running);
        btnToggleCamera.classList.toggle('btn-danger', running);
        btnToggleCamera.classList.toggle('btn-outline-dark', !running);
        btnCameraLabel.textContent = running ? 'Tutup Kamera' : 'Scan Kamera';
        btnToggleCamera.querySelector('i').className = running ? 'bi bi-camera-video-off-fill' : 'bi bi-camera-fill';
    }

    async function stopCameraScanner() {
        if (window.FelisyaBarcodeAssist) {
            window.FelisyaBarcodeAssist.stop();
        }
        if (!html5QrCode) {
            setCameraButtonUI(false);
            return;
        }
        try {
            if (html5QrCode.isScanning) {
                await html5QrCode.stop();
            }
            html5QrCode.clear();
        } catch (_) {}
        setCameraButtonUI(false);
        cameraStatus.textContent = 'Mati';
        focusScanBox();
    }

    async function startCameraScanner() {
        if (isClosed) return;

        if (typeof Html5Qrcode === 'undefined') {
            showScanAlert('danger', 'Library scanner kamera (html5-qrcode) gagal dimuat. Periksa koneksi internet.', 6000);
            return;
        }

        const isLocal = location.hostname === 'localhost' || location.hostname === '127.0.0.1';
        if (!window.isSecureContext && !isLocal) {
            showScanAlert('danger', 'Kamera HP hanya dapat dibuka melalui koneksi HTTPS atau localhost.', 6000);
            return;
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showScanAlert('danger', 'Browser ini tidak mendukung akses kamera.', 6000);
            return;
        }

        setCameraButtonUI(true);
        cameraStatus.textContent = 'Membuka kamera...';

        const formats = [
            Html5QrcodeSupportedFormats.EAN_13,
            Html5QrcodeSupportedFormats.EAN_8,
            Html5QrcodeSupportedFormats.UPC_A,
            Html5QrcodeSupportedFormats.CODE_128,
        ];

        try {
            html5QrCode = new Html5Qrcode('cameraReader', {
                formatsToSupport: formats,
                experimentalFeatures: {
                    useBarCodeDetectorIfSupported: true,
                },
                verbose: false,
            });

            const onSuccess = async (decodedText) => {
                const code = String(decodedText || '').trim();
                const now = Date.now();
                // Jeda 2 detik agar barcode yang sama tidak terhitung berkali-kali
                if (code === lastCameraCode && (now - lastCameraTime) < CAMERA_COOLDOWN_MS) {
                    cameraStatus.textContent = 'Jeda 2 dtk...';
                    return;
                }
                lastCameraCode = code;
                lastCameraTime = now;
                cameraStatus.textContent = 'Terbaca: ' + code;

                await processBarcodeScan(code, 'kamera');

                setTimeout(() => {
                    if (cameraRunning) cameraStatus.textContent = 'Memindai...';
                }, CAMERA_COOLDOWN_MS);
            };

            const scanConfig = {
                fps: 15,
                videoConstraints: {
                    facingMode: 'environment',
                    width: { ideal: 1280 },
                    height: { ideal: 720 },
                },
            };

            try {
                await html5QrCode.start(
                    { facingMode: 'environment' },
                    scanConfig,
                    onSuccess,
                    () => {}
                );
            } catch (constraintErr) {
                const msg = String(constraintErr?.name || constraintErr || '');
                if (msg.includes('NotAllowed') || msg.includes('Permission') || msg.includes('NotFound') || msg.includes('NotReadable')) {
                    throw constraintErr;
                }
                await html5QrCode.start(
                    { facingMode: 'environment' },
                    { fps: 15 },
                    onSuccess,
                    () => {}
                );
            }

            cameraStatus.textContent = 'Memindai...';

            if (window.FelisyaBarcodeAssist) {
                window.FelisyaBarcodeAssist.start(
                    'cameraReader',
                    (code) => onSuccess(code),
                    (statusMsg) => {
                        if (cameraRunning) cameraStatus.textContent = statusMsg;
                    }
                );
            }
        } catch (err) {
            setCameraButtonUI(false);
            const errStr = String(err?.name || err?.message || err || '');
            if (errStr.includes('NotAllowed') || errStr.includes('Permission')) {
                showScanAlert('danger', 'Izin kamera ditolak. Izinkan akses kamera di pengaturan browser lalu coba lagi.', 7000);
            } else if (errStr.includes('NotFound') || errStr.includes('DevicesNotFound')) {
                showScanAlert('danger', 'Kamera belakang tidak ditemukan pada perangkat ini.', 6000);
            } else if (errStr.includes('NotReadable') || errStr.includes('TrackStart')) {
                showScanAlert('danger', 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.', 6000);
            } else {
                showScanAlert('danger', 'Gagal membuka kamera: ' + errStr, 6000);
            }
        }
    }

    btnToggleCamera.addEventListener('click', () => {
        if (cameraRunning) {
            stopCameraScanner();
        } else {
            startCameraScanner();
        }
    });

    btnCloseCamera.addEventListener('click', stopCameraScanner);
    window.addEventListener('pagehide', () => {
        if (window.FelisyaBarcodeAssist) window.FelisyaBarcodeAssist.stop();
        if (html5QrCode && html5QrCode.isScanning) {
            html5QrCode.stop().catch(() => {});
        }
    });

    // === Mode switcher ===
    modeScanRadio.addEventListener('change', () => applyInputMode('scan', true));
    modeKeyRadio.addEventListener('change', () => applyInputMode('keyboard', true));

    // === Live typing search ===
    let searchTimer = null;
    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        const q = searchInput.value.trim();
        searchTimer = setTimeout(async () => {
            if (q === '') {
                renderProducts(initialProducts);
                return;
            }
            const res = await fetch(searchUrl + '?q=' + encodeURIComponent(q));
            const json = await res.json();
            productsCache = json.data || [];
            renderProducts(productsCache);
        }, 180);
    });

    // === Enter on scan/search box: NEVER submits transaction! ===
    searchInput.addEventListener('keydown', async (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        e.stopPropagation();
        clearTimeout(searchTimer);
        const q = searchInput.value.trim();
        if (!q) {
            focusScanBox();
            return;
        }
        await processBarcodeScan(q, 'usb');
    });

    // Cegah Enter di input bayar menyimpan transaksi secara tidak sengaja dari scanner
    bayarInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
        }
    });

    // Keyboard shortcuts praktis
    document.addEventListener('keydown', (e) => {
        if (e.key === 'F2') {
            e.preventDefault();
            searchInput.focus();
            searchInput.select();
        } else if (e.key === 'F4') {
            e.preventDefault();
            bayarInput.focus();
            bayarInput.select();
        } else if (e.key === 'F8') {
            e.preventDefault();
            btnToggleCamera.click();
        }
    });

    document.getElementById('btnClearSearch').addEventListener('click', () => {
        searchInput.value = '';
        renderProducts(initialProducts);
        focusScanBox();
    });

    document.getElementById('btnClearCart').addEventListener('click', () => {
        if (!cart.length) {
            focusScanBox();
            return;
        }
        if (confirm('Kosongkan keranjang?')) {
            cart = [];
            bayarInput.value = '';
            clearError();
            renderCart();
            focusScanBox();
        }
    });

    document.querySelectorAll('input[name="metode_bayar"]').forEach(r => {
        r.addEventListener('change', () => {
            if (getMetode() !== 'tunai') {
                bayarInput.value = getTotal() || '';
            }
            updateTotals();
        });
    });

    document.querySelectorAll('#quickCash button').forEach(btn => {
        btn.addEventListener('click', () => {
            const val = btn.dataset.cash;
            bayarInput.value = val === 'exact' ? getTotal() : val;
            updateTotals();
        });
    });

    bayarInput.addEventListener('input', updateTotals);

    btnSubmit.addEventListener('click', async () => {
        clearError();
        if (!cart.length) {
            showError('Keranjang belanja masih kosong.');
            focusScanBox();
            return;
        }
        const metode = getMetode();
        const total = getTotal();
        const bayar = bayarInput.value === '' ? (metode !== 'tunai' ? total : 0) : parseInt(bayarInput.value, 10);

        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...';

        try {
            const body = {
                items: cart.map(it => ({
                    product_id: it.product.id,
                    tipe_satuan: it.tipe_satuan,
                    qty: it.qty,
                })),
                metode_bayar: metode,
                bayar: bayar,
                [csrfName]: csrfHash,
            };

            const res = await fetch(storeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfHash,
                },
                body: JSON.stringify(body),
            });

            const json = await res.json();
            if (!res.ok || !json.success) {
                showError(json.message || 'Gagal menyimpan transaksi.');
                return;
            }

            // Perbarui stok lokal
            cart.forEach(it => {
                const used = it.qty * getLineIsi(it);
                const p = initialProducts.find(x => x.id == it.product.id);
                if (p) p.stok = Math.max(0, Number(p.stok) - used);
            });

            document.getElementById('modalInvoice').textContent = json.no_faktur;
            document.getElementById('modalTotal').textContent = formatRp(json.total);
            document.getElementById('modalBayar').textContent = formatRp(json.bayar);
            document.getElementById('modalKembali').textContent = formatRp(json.kembalian);
            document.getElementById('btnPrintReceipt').href = json.receipt_url;

            cart = [];
            bayarInput.value = '';
            document.getElementById('mTunai').checked = true;
            renderCart();
            renderProducts(initialProducts);
            successModal.show();
        } catch (err) {
            showError('Terjadi gangguan koneksi. Coba lagi.');
        } finally {
            btnSubmit.disabled = isClosed;
            btnSubmit.innerHTML = '<i class="bi bi-printer me-1"></i> Simpan &amp; Cetak Struk';
        }
    });

    successModalEl.addEventListener('hidden.bs.modal', () => {
        focusScanBox();
    });

    // Inisialisasi mode dari localStorage (default: scan) & auto-fokus kotak scan
    let savedMode = 'scan';
    try {
        const stored = localStorage.getItem('felisya_pos_mode');
        if (stored === 'keyboard' || stored === 'scan') savedMode = stored;
    } catch (_) {}

    renderProducts(initialProducts);
    applyInputMode(savedMode, true);
    setTimeout(focusScanBox, 100);
})();
</script>
<?= $this->endSection() ?>
