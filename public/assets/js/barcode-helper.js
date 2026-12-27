(() => {
    /**
     * Multi-engine 1D barcode assist untuk webcam laptop & kamera HP:
     * 1. Native BarcodeDetector API (jika didukung browser/OS)
     * 2. ZXing-C++ WebAssembly via barcode-detector ponyfill (sangat akurat untuk EAN-13/8, UPC-A, Code 128)
     * 3. Fallback Quagga2 (jika WASM gagal dimuat / offline)
     */
    const WANTED_FORMATS = ['ean_13', 'ean_8', 'upc_a', 'code_128'];
    const WASM_PONYFILL_URL = 'https://cdn.jsdelivr.net/npm/barcode-detector@3/dist/es/ponyfill.js';

    function isValidEan13(code) {
        if (!/^\d{13}$/.test(code)) return false;
        let sum = 0;
        for (let i = 0; i < 12; i++) {
            sum += Number(code[i]) * (i % 2 === 0 ? 1 : 3);
        }
        return ((10 - (sum % 10)) % 10) === Number(code[12]);
    }

    function isValidEan8(code) {
        if (!/^\d{8}$/.test(code)) return false;
        let sum = 0;
        for (let i = 0; i < 7; i++) {
            sum += Number(code[i]) * (i % 2 === 0 ? 3 : 1);
        }
        return ((10 - (sum % 10)) % 10) === Number(code[7]);
    }

    function isValidUpcA(code) {
        if (!/^\d{12}$/.test(code)) return false;
        let sum = 0;
        for (let i = 0; i < 11; i++) {
            sum += Number(code[i]) * (i % 2 === 0 ? 3 : 1);
        }
        return ((10 - (sum % 10)) % 10) === Number(code[11]);
    }

    function passesCheckDigit(code, format) {
        if (format === 'ean_13' || format === 'ean') return isValidEan13(code);
        if (format === 'ean_8') return isValidEan8(code);
        if (format === 'upc_a' || format === 'upc') return isValidUpcA(code);
        return code.length >= 2;
    }

    function getErrorStats(decodedCodes) {
        if (!Array.isArray(decodedCodes) || !decodedCodes.length) {
            return { avg: 0, max: 0 };
        }
        let sum = 0;
        let count = 0;
        let max = 0;
        for (const c of decodedCodes) {
            if (typeof c.error === 'number' && !Number.isNaN(c.error)) {
                sum += c.error;
                count++;
                if (c.error > max) max = c.error;
            }
        }
        return { avg: count > 0 ? sum / count : 0, max };
    }

    function createAssistant() {
        let timer = null;
        let running = false;
        let inFlight = false;
        let canvas = null;
        let ctx = null;
        let detector = null;
        let engineName = 'none';
        let wasmLoading = false;
        let lastCandidate = '';
        let lastCandidateAt = 0;
        let hitCount = 0;

        async function initDetector(onProgress) {
            // 1. Native BarcodeDetector
            if (typeof window.BarcodeDetector !== 'undefined') {
                try {
                    const supported = await window.BarcodeDetector.getSupportedFormats();
                    const usable = WANTED_FORMATS.filter(f => supported.includes(f));
                    if (usable.length === WANTED_FORMATS.length) {
                        engineName = 'native';
                        return new window.BarcodeDetector({ formats: usable });
                    }
                } catch (_) {}
            }

            // 2. ZXing-C++ WebAssembly ponyfill (jauh lebih akurat dari ZXing-JS / Quagga2)
            if (!wasmLoading) {
                wasmLoading = true;
                try {
                    if (typeof onProgress === 'function') {
                        onProgress('Memuat engine WASM...');
                    }
                    const mod = await import(WASM_PONYFILL_URL);
                    const WasmBD = mod.BarcodeDetector || mod.default;
                    if (WasmBD) {
                        engineName = 'zxing-wasm';
                        return new WasmBD({ formats: WANTED_FORMATS });
                    }
                } catch (err) {
                    console.warn('Gagal memuat zxing-wasm, fallback ke Quagga2:', err);
                } finally {
                    wasmLoading = false;
                }
            }

            engineName = 'quagga2';
            return null;
        }

        function confirmHit(code, onDetected, onProgress, requiredHits = 1) {
            const now = Date.now();
            if (requiredHits <= 1) {
                lastCandidate = '';
                hitCount = 0;
                onDetected(code);
                return;
            }
            if (code === lastCandidate && (now - lastCandidateAt) < 2500) {
                hitCount += 1;
            } else {
                lastCandidate = code;
                hitCount = 1;
            }
            lastCandidateAt = now;

            if (hitCount >= requiredHits) {
                lastCandidate = '';
                hitCount = 0;
                onDetected(code);
            } else if (typeof onProgress === 'function') {
                onProgress(`Mengunci ${code} (${hitCount}/${requiredHits})...`);
            }
        }

        function runQuaggaFallback(canvasEl, onDetected, onProgress) {
            return new Promise((resolve) => {
                if (typeof window.Quagga === 'undefined') {
                    resolve();
                    return;
                }
                window.Quagga.decodeSingle({
                    src: canvasEl.toDataURL('image/png'),
                    numOfWorkers: 0,
                    locate: true,
                    inputStream: { size: canvasEl.width },
                    locator: { patchSize: 'large', halfSample: false },
                    decoder: {
                        readers: ['ean_reader', 'ean_8_reader', 'upc_reader', 'code_128_reader'],
                    },
                }, (result) => {
                    try {
                        if (running && result && result.codeResult && result.codeResult.code) {
                            const code = String(result.codeResult.code).trim();
                            const format = String(result.codeResult.format || '').toLowerCase();
                            const stats = getErrorStats(result.codeResult.decodedCodes);
                            if (stats.avg <= 0.11 && stats.max <= 0.22 && passesCheckDigit(code, format)) {
                                confirmHit(code, onDetected, onProgress, 2);
                            }
                        }
                    } finally {
                        resolve();
                    }
                });
            });
        }

        async function tick(containerEl, onDetected, onProgress) {
            if (!running || inFlight) return;
            const video = containerEl.querySelector('video');
            if (!video || video.readyState < 2 || !video.videoWidth || !video.videoHeight) return;

            inFlight = true;
            try {
                // 1. Native / ZXing-C++ WASM BarcodeDetector
                if (detector) {
                    const barcodes = await detector.detect(video);
                    if (running && barcodes && barcodes.length > 0) {
                        for (const bc of barcodes) {
                            const code = String(bc.rawValue || '').trim();
                            const fmt = String(bc.format || '').toLowerCase();
                            if (code && passesCheckDigit(code, fmt)) {
                                confirmHit(code, onDetected, onProgress, 1);
                                return;
                            }
                        }
                    }
                    return;
                }

                // 2. Fallback Quagga2 jika WASM tidak tersedia
                if (typeof window.Quagga !== 'undefined') {
                    if (!canvas) {
                        canvas = document.createElement('canvas');
                        ctx = canvas.getContext('2d', { willReadFrequently: true });
                    }
                    const targetW = Math.min(video.videoWidth, 1024);
                    const scale = targetW / video.videoWidth;
                    canvas.width = targetW;
                    canvas.height = Math.round(video.videoHeight * scale);
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                    await runQuaggaFallback(canvas, onDetected, onProgress);
                }
            } catch (_) {
                // Abaikan error frame sementara
            } finally {
                inFlight = false;
            }
        }

        return {
            async start(containerId, onDetected, onProgress) {
                this.stop();
                const containerEl = document.getElementById(containerId);
                if (!containerEl) return;

                running = true;
                lastCandidate = '';
                hitCount = 0;

                if (!detector) {
                    detector = await initDetector(onProgress);
                }

                if (!running) return;
                if (typeof onProgress === 'function') {
                    onProgress(engineName === 'zxing-wasm' ? 'Memindai (WASM)...' : 'Memindai...');
                }

                timer = setInterval(() => {
                    tick(containerEl, onDetected, onProgress);
                }, detector ? 180 : 280);
            },
            stop() {
                running = false;
                if (timer) {
                    clearInterval(timer);
                    timer = null;
                }
                lastCandidate = '';
                hitCount = 0;
            },
        };
    }

    window.FelisyaBarcodeAssist = createAssistant();
})();
