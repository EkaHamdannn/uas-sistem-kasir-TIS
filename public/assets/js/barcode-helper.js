(() => {
    /**
     * Hybrid 1D barcode assist (Quagga2 + native BarcodeDetector)
     * Berjalan di atas elemen <video> yang sudah dibuka oleh html5-qrcode
     * sehingga tidak membuka kamera kedua kali dan jauh lebih andal untuk
     * barcode 1D (EAN-13, EAN-8, UPC-A, Code 128) di webcam laptop maupun HP.
     */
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

    function getAvgError(decodedCodes) {
        if (!Array.isArray(decodedCodes) || !decodedCodes.length) return 0;
        let sum = 0;
        let count = 0;
        for (const c of decodedCodes) {
            if (typeof c.error === 'number' && !Number.isNaN(c.error)) {
                sum += c.error;
                count++;
            }
        }
        return count > 0 ? sum / count : 0;
    }

    function createAssistant() {
        let timer = null;
        let running = false;
        let inFlight = false;
        let canvas = null;
        let ctx = null;
        let nativeDetector = null;
        let lastCandidate = '';
        let lastCandidateAt = 0;
        let hitCount = 0;

        async function initNativeDetector() {
            if (typeof window.BarcodeDetector === 'undefined') return null;
            try {
                const supported = await window.BarcodeDetector.getSupportedFormats();
                const wanted = ['ean_13', 'ean_8', 'upc_a', 'code_128'].filter(f => supported.includes(f));
                if (wanted.length) {
                    return new window.BarcodeDetector({ formats: wanted });
                }
            } catch (_) {}
            return null;
        }

        function confirmHit(code, onDetected, onProgress, requiredHits = 2) {
            const now = Date.now();
            if (code === lastCandidate && (now - lastCandidateAt) < 1800) {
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

        function runQuaggaOnDataUrl(dataUrl, onDetected, onProgress) {
            return new Promise((resolve) => {
                if (typeof window.Quagga === 'undefined') {
                    resolve();
                    return;
                }
                window.Quagga.decodeSingle({
                    src: dataUrl,
                    numOfWorkers: 0,
                    locate: true,
                    inputStream: {
                        size: 960,
                    },
                    locator: {
                        patchSize: 'medium',
                        halfSample: true,
                    },
                    decoder: {
                        readers: [
                            'ean_reader',
                            'ean_8_reader',
                            'upc_reader',
                            'code_128_reader',
                        ],
                    },
                }, (result) => {
                    try {
                        if (running && result && result.codeResult && result.codeResult.code) {
                            const code = String(result.codeResult.code).trim();
                            const format = String(result.codeResult.format || '').toLowerCase();
                            const avgErr = getAvgError(result.codeResult.decodedCodes);

                            if (avgErr <= 0.25 && passesCheckDigit(code, format)) {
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
                // 1. Coba native BarcodeDetector jika tersedia (sangat cepat)
                if (nativeDetector) {
                    const barcodes = await nativeDetector.detect(video);
                    if (running && barcodes && barcodes.length > 0) {
                        const raw = String(barcodes[0].rawValue || '').trim();
                        if (raw) {
                            confirmHit(raw, onDetected, onProgress, 1);
                            return;
                        }
                    }
                }

                // 2. Fallback & penguat 1D: Quagga2 pada snapshot frame video
                if (typeof window.Quagga !== 'undefined') {
                    if (!canvas) {
                        canvas = document.createElement('canvas');
                        ctx = canvas.getContext('2d', { willReadFrequently: true });
                    }
                    const maxW = 960;
                    const scale = video.videoWidth > maxW ? (maxW / video.videoWidth) : 1;
                    canvas.width = Math.round(video.videoWidth * scale);
                    canvas.height = Math.round(video.videoHeight * scale);
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

                    const dataUrl = canvas.toDataURL('image/jpeg', 0.9);
                    await runQuaggaOnDataUrl(dataUrl, onDetected, onProgress);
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
                nativeDetector = await initNativeDetector();

                timer = setInterval(() => {
                    tick(containerEl, onDetected, onProgress);
                }, 260);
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
