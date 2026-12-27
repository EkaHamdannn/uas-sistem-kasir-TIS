<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<style>
    #barcodeCamPanel {
        border: 2px solid #2563eb;
        background: #0f172a;
        color: #fff;
        border-radius: 0.6rem;
        overflow: hidden;
    }
    .cam-reader-wrap {
        position: relative;
        border-radius: 0.45rem;
        overflow: hidden;
        background: #000;
    }
    #barcodeCamReader {
        width: 100%;
    }
    #barcodeCamReader video {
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
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$isEdit = $product !== null;
$val    = static fn (string $field, $default = '') => old($field, $product[$field] ?? $default);
?>
<div class="card" style="max-width: 820px;">
    <div class="card-body p-4">
        <form action="<?= $action ?>" method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Kode Produk <span class="text-danger">*</span></label>
                    <input type="text" name="kode" class="form-control" value="<?= esc($val('kode')) ?>" placeholder="Contoh: MNM-005" required>
                </div>
                <div class="col-md-4">
                    <label for="barcodeInput" class="form-label fw-semibold small">Barcode Eceran (Opsional)</label>
                    <div class="input-group">
                        <input type="text" id="barcodeInput" name="barcode" class="form-control" value="<?= esc($val('barcode')) ?>" placeholder="Scan / ketik barcode eceran" autocomplete="off">
                        <button type="button" id="btnToggleBarcodeCam" class="btn btn-outline-dark" title="Scan barcode eceran dengan kamera">
                            <i class="bi bi-camera-fill"></i> <span id="btnBarcodeCamLabel" class="d-inline d-md-none d-xl-inline">Scan</span>
                        </button>
                    </div>
                    <div class="form-text" style="font-size:0.75rem;">Kode di kemasan satuan (pcs/bks). Enter tidak menyimpan form.</div>
                </div>
                <div class="col-12 d-none" id="barcodeScanAlertWrap">
                    <div id="barcodeScanAlert" class="alert py-2 px-3 small mb-0" role="alert"></div>
                </div>
                <div class="col-12 d-none" id="barcodeCamWrap">
                    <div id="barcodeCamPanel">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom border-secondary">
                            <span class="small fw-semibold"><i class="bi bi-camera-video-fill text-info me-1"></i> Arahkan kamera belakang ke barcode produk</span>
                            <button type="button" class="btn btn-sm btn-outline-light" id="btnCloseBarcodeCam">
                                <i class="bi bi-x-lg"></i> Tutup
                            </button>
                        </div>
                        <div class="p-2 p-sm-3">
                            <div class="cam-reader-wrap">
                                <div id="barcodeCamReader"></div>
                                <div class="cam-guide-overlay"><div class="cam-guide-box"></div></div>
                            </div>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mt-2 small text-light opacity-75">
                                <span>Arahkan barcode lurus di tengah, jarak ±15–20 cm</span>
                                <span id="barcodeCamStatus">Siap</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Kategori <span class="text-danger">*</span></label>
                    <select name="category_id" class="form-select" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= (int) $val('category_id') === (int) $cat['id'] ? 'selected' : '' ?>>
                                <?= esc($cat['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-8">
                    <label class="form-label fw-semibold small">Nama Produk <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" value="<?= esc($val('nama')) ?>" placeholder="Contoh: Good Day Cappuccino" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Satuan Eceran <span class="text-danger">*</span></label>
                    <input type="text" name="satuan" class="form-control" value="<?= esc($val('satuan', 'pcs')) ?>" placeholder="pcs / bks / sachet" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Harga Beli / Eceran <span class="text-danger">*</span></label>
                    <input type="number" name="harga_beli" min="0" step="1" class="form-control num" value="<?= esc($val('harga_beli', 0)) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Harga Jual Eceran <span class="text-danger">*</span></label>
                    <input type="number" name="harga_jual" min="1" step="1" class="form-control num" value="<?= esc($val('harga_jual')) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Stok (Eceran) <span class="text-danger">*</span></label>
                    <input type="number" name="stok" min="0" step="1" class="form-control num" value="<?= esc($val('stok', 0)) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Stok Minimum <span class="text-danger">*</span></label>
                    <input type="number" name="stok_minimum" min="0" step="1" class="form-control num" value="<?= esc($val('stok_minimum', 5)) ?>" required>
                </div>

                <div class="col-12">
                    <hr class="my-2">
                    <h6 class="fw-bold mb-1">Harga Grosir (Opsional)</h6>
                    <p class="small text-muted mb-2">Isi lengkap jika produk bisa dijual per renceng/dus/pak dengan harga grosir lebih hemat.</p>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Satuan Grosir</label>
                    <input type="text" name="satuan_grosir" class="form-control" value="<?= esc($val('satuan_grosir')) ?>" placeholder="renceng / dus / pak">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Isi per Satuan Grosir</label>
                    <input type="number" name="isi_grosir" min="1" step="1" class="form-control num" value="<?= esc($val('isi_grosir')) ?>" placeholder="Contoh: 10">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Harga per Satuan Grosir</label>
                    <input type="number" name="harga_grosir" min="1" step="1" class="form-control num" value="<?= esc($val('harga_grosir')) ?>" placeholder="Contoh: 18500">
                </div>
                <div class="col-md-6">
                    <label for="barcodeGrosirInput" class="form-label fw-semibold small">Barcode Grosir (Opsional)</label>
                    <div class="input-group">
                        <input type="text" id="barcodeGrosirInput" name="barcode_grosir" class="form-control" value="<?= esc($val('barcode_grosir')) ?>" placeholder="Scan / ketik barcode pak / renceng / dus" autocomplete="off">
                        <button type="button" id="btnToggleBarcodeGrosirCam" class="btn btn-outline-dark" title="Scan barcode grosir dengan kamera">
                            <i class="bi bi-camera-fill"></i> <span id="btnBarcodeGrosirCamLabel" class="d-inline">Scan</span>
                        </button>
                    </div>
                    <div class="form-text" style="font-size:0.75rem;">Saat discan di kasir, otomatis masuk sebagai <strong>grosir</strong> dengan harga grosir.</div>
                </div>

                <?php if ($isEdit): ?>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Status</label>
                        <select name="is_active" class="form-select">
                            <option value="1" <?= (int) $val('is_active', 1) === 1 ? 'selected' : '' ?>>Aktif</option>
                            <option value="0" <?= (int) $val('is_active', 1) === 0 ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                <?php endif; ?>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-1"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Produk' ?>
                </button>
                <a href="<?= site_url('products') ?>" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@ericblade/quagga2/dist/quagga.min.js"></script>
<script src="<?= base_url('assets/js/barcode-helper.js?v=4') ?>"></script>
<script>
(() => {
    const barcodeInput       = document.getElementById('barcodeInput');
    const barcodeGrosirInput = document.getElementById('barcodeGrosirInput');
    const namaInput          = document.querySelector('input[name="nama"]');
    const form               = barcodeInput ? barcodeInput.closest('form') : null;
    const btnToggleCam       = document.getElementById('btnToggleBarcodeCam');
    const btnCamLabel        = document.getElementById('btnBarcodeCamLabel');
    const btnToggleGrosirCam = document.getElementById('btnToggleBarcodeGrosirCam');
    const btnGrosirCamLabel  = document.getElementById('btnBarcodeGrosirCamLabel');
    const btnCloseCam        = document.getElementById('btnCloseBarcodeCam');
    const camWrap            = document.getElementById('barcodeCamWrap');
    const camStatus          = document.getElementById('barcodeCamStatus');
    const alertWrap          = document.getElementById('barcodeScanAlertWrap');
    const alertBox           = document.getElementById('barcodeScanAlert');
    const searchUrl          = <?= json_encode(site_url('sales/search-products')) ?>;
    const currentProductId   = <?= $isEdit ? (int) $product['id'] : 0 ?>;

    if (!barcodeInput) return;

    let html5QrCode  = null;
    let camRunning   = false;
    let activeTarget = 'eceran'; // 'eceran' | 'grosir'
    let alertTimer   = null;

    const escHtml = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

    function showAlert(type, msg, autoHideMs = 4500) {
        clearTimeout(alertTimer);
        alertWrap.classList.remove('d-none');
        alertBox.className = 'alert py-2 px-3 small mb-0 d-flex align-items-center gap-2';
        alertBox.classList.add(
            type === 'success' ? 'alert-success' : (type === 'warning' ? 'alert-warning' : 'alert-danger')
        );
        const icon = type === 'success'
            ? 'bi-check-circle-fill'
            : (type === 'warning' ? 'bi-exclamation-triangle-fill' : 'bi-x-octagon-fill');
        alertBox.innerHTML = `<i class="bi ${icon}"></i><span>${escHtml(msg)}</span>`;
        if (autoHideMs > 0) {
            alertTimer = setTimeout(() => {
                alertWrap.classList.add('d-none');
            }, autoHideMs);
        }
    }

    function playBeep() {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ctx = new AudioCtx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = 880;
            gain.gain.value = 0.08;
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.09);
        } catch (_) {}
    }

    async function checkDuplicateBarcode(code, target = 'eceran') {
        if (!code) return;
        const label = target === 'grosir' ? 'Barcode grosir' : 'Barcode eceran';
        const otherInput = target === 'grosir' ? barcodeInput : barcodeGrosirInput;
        if (otherInput && otherInput.value.trim() === code) {
            showAlert('warning', `${label} "${code}" tidak boleh sama dengan barcode ${target === 'grosir' ? 'eceran' : 'grosir'} pada produk yang sama.`, 7000);
            return;
        }
        try {
            const res = await fetch(searchUrl + '?barcode=' + encodeURIComponent(code));
            const json = await res.json();
            const list = json.data || [];
            if (list.length > 0 && Number(list[0].id) !== currentProductId) {
                const usedAs = json.match_type === 'grosir' ? 'barcode grosir' : 'barcode eceran';
                showAlert('warning', `${label} "${code}" sudah terdaftar sebagai ${usedAs} pada produk "${list[0].nama}".`, 7000);
            } else {
                showAlert('success', `${label} "${code}" berhasil diisi. Lanjutkan simpan produk.`, 4000);
            }
        } catch (_) {
            showAlert('success', `${label} "${code}" berhasil diisi.`, 3500);
        }
    }

    function setCamUI(running, target = activeTarget) {
        camRunning = running;
        activeTarget = target;
        camWrap.classList.toggle('d-none', !running);

        const eceranActive = running && target === 'eceran';
        btnToggleCam.classList.toggle('btn-danger', eceranActive);
        btnToggleCam.classList.toggle('btn-outline-dark', !eceranActive);
        btnToggleCam.querySelector('i').className = eceranActive ? 'bi bi-camera-video-off-fill' : 'bi bi-camera-fill';
        if (btnCamLabel) btnCamLabel.textContent = eceranActive ? 'Tutup' : 'Scan';

        if (btnToggleGrosirCam) {
            const grosirActive = running && target === 'grosir';
            btnToggleGrosirCam.classList.toggle('btn-danger', grosirActive);
            btnToggleGrosirCam.classList.toggle('btn-outline-dark', !grosirActive);
            btnToggleGrosirCam.querySelector('i').className = grosirActive ? 'bi bi-camera-video-off-fill' : 'bi bi-camera-fill';
            if (btnGrosirCamLabel) btnGrosirCamLabel.textContent = grosirActive ? 'Tutup' : 'Scan';
        }
    }

    async function stopCamera() {
        if (window.FelisyaBarcodeAssist) {
            window.FelisyaBarcodeAssist.stop();
        }
        if (!html5QrCode) {
            setCamUI(false);
            return;
        }
        try {
            if (html5QrCode.isScanning) {
                await html5QrCode.stop();
            }
            html5QrCode.clear();
        } catch (_) {}
        setCamUI(false);
        camStatus.textContent = 'Mati';
    }

    async function startCamera(target = 'eceran') {
        if (typeof Html5Qrcode === 'undefined') {
            showAlert('danger', 'Library scanner kamera (html5-qrcode) gagal dimuat. Periksa koneksi internet.', 6000);
            return;
        }

        const isLocal = location.hostname === 'localhost' || location.hostname === '127.0.0.1';
        if (!window.isSecureContext && !isLocal) {
            showAlert('danger', 'Kamera HP hanya dapat dibuka melalui koneksi HTTPS atau localhost.', 6000);
            return;
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showAlert('danger', 'Browser ini tidak mendukung akses kamera.', 6000);
            return;
        }

        setCamUI(true, target);
        camStatus.textContent = 'Membuka kamera...';
        camWrap.scrollIntoView({ behavior: 'smooth', block: 'center' });

        const formats = [
            Html5QrcodeSupportedFormats.EAN_13,
            Html5QrcodeSupportedFormats.EAN_8,
            Html5QrcodeSupportedFormats.UPC_A,
            Html5QrcodeSupportedFormats.CODE_128,
        ];

        try {
            html5QrCode = new Html5Qrcode('barcodeCamReader', {
                formatsToSupport: formats,
                experimentalFeatures: {
                    useBarCodeDetectorIfSupported: true,
                },
                verbose: false,
            });

            let handled = false;
            const onSuccess = async (decodedText) => {
                if (handled) return;
                handled = true;

                const code = String(decodedText || '').trim();
                const targetInput = activeTarget === 'grosir' ? barcodeGrosirInput : barcodeInput;
                const doneTarget = activeTarget;
                if (targetInput) {
                    targetInput.value = code;
                }
                playBeep();
                await stopCamera();
                await checkDuplicateBarcode(code, doneTarget);

                if (doneTarget === 'eceran' && namaInput && namaInput.value.trim() === '') {
                    namaInput.focus();
                }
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
                // Fallback jika perangkat tidak mendukung resolusi HD yang diminta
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

            camStatus.textContent = 'Memindai...';

            if (window.FelisyaBarcodeAssist) {
                window.FelisyaBarcodeAssist.start(
                    'barcodeCamReader',
                    (code) => onSuccess(code),
                    (statusMsg) => {
                        if (camRunning) camStatus.textContent = statusMsg;
                    }
                );
            }
        } catch (err) {
            setCamUI(false);
            const errStr = String(err?.name || err?.message || err || '');
            if (errStr.includes('NotAllowed') || errStr.includes('Permission')) {
                showAlert('danger', 'Izin kamera ditolak. Izinkan akses kamera di pengaturan browser lalu coba lagi.', 7000);
            } else if (errStr.includes('NotFound') || errStr.includes('DevicesNotFound')) {
                showAlert('danger', 'Kamera belakang tidak ditemukan pada perangkat ini.', 6000);
            } else if (errStr.includes('NotReadable') || errStr.includes('TrackStart')) {
                showAlert('danger', 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.', 6000);
            } else {
                showAlert('danger', 'Gagal membuka kamera: ' + errStr, 6000);
            }
        }
    }

    // USB scanner: cegah Enter langsung menyimpan form pada kedua kolom barcode
    barcodeInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            const code = barcodeInput.value.trim();
            barcodeInput.value = code;
            if (code) {
                checkDuplicateBarcode(code, 'eceran');
            }
            if (namaInput && namaInput.value.trim() === '') {
                namaInput.focus();
            }
        }
    });

    if (barcodeGrosirInput) {
        barcodeGrosirInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                const code = barcodeGrosirInput.value.trim();
                barcodeGrosirInput.value = code;
                if (code) {
                    checkDuplicateBarcode(code, 'grosir');
                }
            }
        });
    }

    btnToggleCam.addEventListener('click', () => {
        if (camRunning && activeTarget === 'eceran') {
            stopCamera();
        } else if (camRunning) {
            setCamUI(true, 'eceran');
        } else {
            startCamera('eceran');
        }
    });

    if (btnToggleGrosirCam) {
        btnToggleGrosirCam.addEventListener('click', () => {
            if (camRunning && activeTarget === 'grosir') {
                stopCamera();
            } else if (camRunning) {
                setCamUI(true, 'grosir');
            } else {
                startCamera('grosir');
            }
        });
    }

    btnCloseCam.addEventListener('click', stopCamera);

    if (form) {
        form.addEventListener('submit', () => {
            if (window.FelisyaBarcodeAssist) window.FelisyaBarcodeAssist.stop();
            if (html5QrCode && html5QrCode.isScanning) {
                html5QrCode.stop().catch(() => {});
            }
        });
    }

    window.addEventListener('pagehide', () => {
        if (window.FelisyaBarcodeAssist) window.FelisyaBarcodeAssist.stop();
        if (html5QrCode && html5QrCode.isScanning) {
            html5QrCode.stop().catch(() => {});
        }
    });
})();
</script>
<?= $this->endSection() ?>
