const savedTheme = localStorage.getItem('simba-theme');
        if (savedTheme) {
            document.documentElement.dataset.theme = savedTheme;
        }

        document.getElementById('theme-toggle')?.addEventListener('click', function () {
            const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
            document.documentElement.dataset.theme = nextTheme;
            localStorage.setItem('simba-theme', nextTheme);
        });

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/service-worker.js').catch(function () {});
            });
        }

        document.addEventListener('submit', function (event) {
            const button = event.target.querySelector('button[type="submit"]');
            if (!button || button.dataset.keepText) {
                return;
            }
            button.dataset.originalText = button.textContent;
            button.textContent = 'Memproses...';
            button.disabled = true;
        });

        document.addEventListener('click', function (event) {
            const sessionSummaryClose = event.target.closest('[data-session-summary-close]');
            const sessionSummaryBackdrop = event.target.matches('[data-session-summary]');
            if (sessionSummaryClose || sessionSummaryBackdrop) {
                document.querySelector('[data-session-summary]')?.remove();
                return;
            }

            const activeDropdown = event.target.closest('details.nav-dropdown, details.profile-dropdown');
            document.querySelectorAll('details.nav-dropdown[open], details.profile-dropdown[open]').forEach(function (dropdown) {
                if (dropdown !== activeDropdown) {
                    dropdown.open = false;
                }
            });

            const tab = event.target.closest('[data-chart-target]');
            if (!tab) {
                return;
            }

            const target = tab.dataset.chartTarget;
            document.querySelectorAll('[data-chart-target]').forEach(function (button) {
                button.classList.toggle('active', button === tab);
            });
            document.querySelectorAll('[data-chart-panel]').forEach(function (panel) {
                panel.classList.toggle('active', panel.dataset.chartPanel === target);
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                document.querySelector('[data-session-summary]')?.remove();
            }
        });

        document.addEventListener('toggle', function (event) {
            const dropdown = event.target;
            if (!dropdown.matches?.('details.nav-dropdown, details.profile-dropdown') || !dropdown.open) {
                return;
            }

            document.querySelectorAll('details.nav-dropdown[open], details.profile-dropdown[open]').forEach(function (otherDropdown) {
                if (otherDropdown !== dropdown) {
                    otherDropdown.open = false;
                }
            });
        }, true);

        document.querySelectorAll('[data-qr-scanner]').forEach(function (scanner) {
            const video = scanner.querySelector('[data-qr-video]');
            const status = scanner.querySelector('[data-qr-status]');
            const startButton = scanner.querySelector('[data-qr-start]');
            const stopButton = scanner.querySelector('[data-qr-stop]');
            const cameraSelect = scanner.querySelector('[data-qr-camera]');
            const form = document.querySelector('[data-qr-form]');
            const input = document.querySelector('[data-qr-input]');
            let stream = null;
            let detector = null;
            let scanning = false;

            function setStatus(message) {
                if (status) {
                    status.textContent = message;
                }
            }

            async function loadCameras() {
                if (!navigator.mediaDevices?.enumerateDevices || !cameraSelect) {
                    return;
                }

                try {
                    const devices = await navigator.mediaDevices.enumerateDevices();
                    const cameras = devices.filter(function (device) {
                        return device.kind === 'videoinput';
                    });

                    cameraSelect.innerHTML = '<option value="">Kamera default</option>';
                    cameras.forEach(function (camera, index) {
                        const option = document.createElement('option');
                        option.value = camera.deviceId;
                        option.textContent = camera.label || 'Kamera ' + (index + 1);
                        cameraSelect.appendChild(option);
                    });
                } catch (error) {
                    setStatus('Daftar kamera belum bisa dibaca. Klik mulai scan lalu izinkan akses kamera.');
                }
            }

            async function openCamera() {
                const selectedCamera = cameraSelect?.value;
                const constraints = selectedCamera
                    ? { video: { deviceId: { exact: selectedCamera } }, audio: false }
                    : { video: { facingMode: { ideal: 'environment' } }, audio: false };

                try {
                    return await navigator.mediaDevices.getUserMedia(constraints);
                } catch (error) {
                    if (!selectedCamera) {
                        return await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                    }

                    throw error;
                }
            }

            function stopScanner() {
                scanning = false;
                if (stream) {
                    stream.getTracks().forEach(function (track) {
                        track.stop();
                    });
                    stream = null;
                }
                if (video) {
                    video.srcObject = null;
                }
                setStatus('Scanner berhenti.');
            }

            async function scanFrame() {
                if (!scanning || !detector || !video) {
                    return;
                }

                try {
                    const codes = await detector.detect(video);
                    if (codes.length > 0) {
                        const value = codes[0].rawValue;
                        input.value = value;
                        setStatus('QR terbaca. Memverifikasi otomatis...');
                        stopScanner();
                        form.submit();
                        return;
                    }
                } catch (error) {
                    setStatus('Scanner belum siap membaca QR. Coba arahkan ulang kamera.');
                }

                window.requestAnimationFrame(scanFrame);
            }

            startButton?.addEventListener('click', async function () {
                if (!('BarcodeDetector' in window)) {
                    setStatus('Browser perangkat ini belum mendukung scan otomatis. Tempel link QR pada kolom manual.');
                    return;
                }

                if (!navigator.mediaDevices?.getUserMedia) {
                    setStatus('Kamera hanya bisa dipakai dari HTTPS atau localhost. Gunakan HTTPS di hosting atau input manual.');
                    return;
                }

                try {
                    detector = new BarcodeDetector({ formats: ['qr_code'] });
                    stopScanner();
                    stream = await openCamera();
                    video.srcObject = stream;
                    await video.play();
                    await loadCameras();
                    scanning = true;
                    setStatus('Scanner aktif. Arahkan QR ke tengah kotak.');
                    scanFrame();
                } catch (error) {
                    if (error.name === 'NotAllowedError') {
                        setStatus('Akses kamera ditolak. Izinkan kamera di browser lalu coba lagi.');
                    } else if (error.name === 'NotFoundError') {
                        setStatus('Kamera tidak ditemukan di perangkat ini.');
                    } else if (location.protocol !== 'https:' && !['localhost', '127.0.0.1'].includes(location.hostname)) {
                        setStatus('Browser memblokir kamera karena situs belum HTTPS. Aktifkan HTTPS di hosting.');
                    } else {
                        setStatus('Kamera tidak dapat diakses. Pilih kamera lain atau gunakan input manual.');
                    }
                }
            });

            stopButton?.addEventListener('click', stopScanner);
            window.addEventListener('beforeunload', stopScanner);
            loadCameras();
        });
