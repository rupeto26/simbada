const savedTheme = localStorage.getItem('simba-theme');
        if (savedTheme) {
            document.documentElement.dataset.theme = savedTheme;
        }

        function initializeSearchableSelect(select) {
            if (select.dataset.searchableReady === 'true') {
                return;
            }

            select.dataset.searchableReady = 'true';

            const wrapper = document.createElement('div');
            wrapper.className = 'searchable-select';
            select.parentNode.insertBefore(wrapper, select);
            wrapper.appendChild(select);
            select.classList.add('searchable-select-native');

            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'searchable-select-trigger';
            trigger.setAttribute('aria-haspopup', 'listbox');
            trigger.setAttribute('aria-expanded', 'false');

            const panel = document.createElement('div');
            panel.className = 'searchable-select-panel';
            panel.hidden = true;

            const search = document.createElement('input');
            search.type = 'search';
            search.className = 'searchable-select-search';
            search.placeholder = 'Cari pilihan...';
            search.autocomplete = 'off';
            search.setAttribute('aria-label', 'Cari pilihan');

            const list = document.createElement('div');
            list.className = 'searchable-select-options';
            list.setAttribute('role', 'listbox');

            panel.append(search, list);
            wrapper.append(trigger, panel);

            function optionLabel(option) {
                return option.textContent.trim();
            }

            function renderOptions(query = '') {
                const normalizedQuery = query.trim().toLocaleLowerCase('id');
                const options = [...select.options].filter(function (option) {
                    return !option.hidden && optionLabel(option).toLocaleLowerCase('id').includes(normalizedQuery);
                });

                list.replaceChildren();

                options.forEach(function (option) {
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.className = 'searchable-select-option';
                    item.textContent = optionLabel(option);
                    item.disabled = option.disabled;
                    item.setAttribute('role', 'option');
                    item.setAttribute('aria-selected', option.selected ? 'true' : 'false');

                    if (option.selected) {
                        item.classList.add('selected');
                    }

                    item.addEventListener('click', function () {
                        select.value = option.value;
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                        closePanel();
                    });

                    list.appendChild(item);
                });

                if (options.length === 0) {
                    const empty = document.createElement('p');
                    empty.className = 'searchable-select-empty';
                    empty.textContent = 'Pilihan tidak ditemukan.';
                    list.appendChild(empty);
                }
            }

            function syncTrigger() {
                const selected = select.options[select.selectedIndex];
                trigger.textContent = selected ? optionLabel(selected) : 'Pilih...';
                trigger.disabled = select.disabled;
                trigger.classList.toggle('placeholder', !select.value);
                renderOptions(search.value);
            }

            function closePanel() {
                panel.hidden = true;
                wrapper.classList.remove('open');
                wrapper.closest('form')?.classList.remove('searchable-select-active');
                trigger.setAttribute('aria-expanded', 'false');
                search.value = '';
                syncTrigger();
            }

            function openPanel() {
                if (select.disabled) {
                    return;
                }

                document.querySelectorAll('.searchable-select.open').forEach(function (other) {
                    if (other !== wrapper) {
                        const otherPanel = other.querySelector('.searchable-select-panel');
                        if (otherPanel) {
                            otherPanel.hidden = true;
                        }
                        other.classList.remove('open');
                        other.closest('form')?.classList.remove('searchable-select-active');
                        other.querySelector('.searchable-select-trigger')?.setAttribute('aria-expanded', 'false');
                    }
                });

                panel.hidden = false;
                wrapper.classList.add('open');
                wrapper.closest('form')?.classList.add('searchable-select-active');
                trigger.setAttribute('aria-expanded', 'true');
                search.value = '';
                renderOptions();
                window.requestAnimationFrame(function () {
                    search.focus();
                });
            }

            trigger.addEventListener('click', function () {
                panel.hidden ? openPanel() : closePanel();
            });

            search.addEventListener('input', function () {
                renderOptions(search.value);
            });

            function handleOptionNavigation(event) {
                const choices = [...list.querySelectorAll('.searchable-select-option:not(:disabled)')];
                const currentIndex = choices.indexOf(document.activeElement);

                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    const nextIndex = event.key === 'ArrowDown' ? currentIndex + 1 : currentIndex - 1;
                    (choices[nextIndex] || (event.key === 'ArrowDown' ? choices[0] : search))?.focus();
                } else if (event.key === 'Escape') {
                    closePanel();
                    trigger.focus();
                }
            }

            search.addEventListener('keydown', handleOptionNavigation);
            list.addEventListener('keydown', handleOptionNavigation);
            select.addEventListener('change', syncTrigger);
            select.addEventListener('invalid', function () {
                openPanel();
                trigger.focus();
            });

            new MutationObserver(syncTrigger).observe(select, {
                attributes: true,
                childList: true,
                subtree: true,
            });

            syncTrigger();
        }

        document.querySelectorAll('select').forEach(initializeSearchableSelect);

        const globalTooltip = document.createElement('div');
        globalTooltip.className = 'global-tooltip';
        globalTooltip.setAttribute('role', 'tooltip');
        globalTooltip.hidden = true;
        document.body.appendChild(globalTooltip);
        let activeTooltipTrigger = null;

        function showGlobalTooltip(trigger) {
            const label = trigger.dataset.tooltip;
            if (!label) return;

            if (activeTooltipTrigger && activeTooltipTrigger !== trigger) {
                hideGlobalTooltip(activeTooltipTrigger);
            }
            activeTooltipTrigger = trigger;
            if (trigger.dataset.tooltipTitle === undefined) {
                trigger.dataset.tooltipTitle = trigger.getAttribute('title') || '';
            }
            trigger.removeAttribute('title');
            globalTooltip.textContent = label;
            globalTooltip.hidden = false;

            const triggerRect = trigger.getBoundingClientRect();
            const tooltipRect = globalTooltip.getBoundingClientRect();
            const viewportPadding = 8;
            let top = triggerRect.top - tooltipRect.height - 9;

            if (top < viewportPadding) {
                top = triggerRect.bottom + 9;
            }

            const centeredLeft = triggerRect.left + (triggerRect.width - tooltipRect.width) / 2;
            const left = Math.min(
                window.innerWidth - tooltipRect.width - viewportPadding,
                Math.max(viewportPadding, centeredLeft)
            );

            globalTooltip.style.left = `${left}px`;
            globalTooltip.style.top = `${top}px`;
        }

        function hideGlobalTooltip(trigger = activeTooltipTrigger) {
            if (trigger?.dataset.tooltipTitle !== undefined) {
                if (trigger.dataset.tooltipTitle) trigger.title = trigger.dataset.tooltipTitle;
                delete trigger.dataset.tooltipTitle;
            }
            globalTooltip.hidden = true;
            activeTooltipTrigger = null;
        }

        document.addEventListener('pointerover', function (event) {
            const trigger = event.target.closest('[data-tooltip]');
            if (trigger && !trigger.contains(event.relatedTarget)) showGlobalTooltip(trigger);
        });
        document.addEventListener('pointerout', function (event) {
            const trigger = event.target.closest('[data-tooltip]');
            if (trigger && !trigger.contains(event.relatedTarget)) hideGlobalTooltip(trigger);
        });
        document.addEventListener('focusin', function (event) {
            const trigger = event.target.closest('[data-tooltip]');
            if (trigger) showGlobalTooltip(trigger);
        });
        document.addEventListener('focusout', function (event) {
            const trigger = event.target.closest('[data-tooltip]');
            if (trigger) hideGlobalTooltip(trigger);
        });
        window.addEventListener('scroll', () => hideGlobalTooltip(), true);
        window.addEventListener('resize', () => hideGlobalTooltip());

        document.addEventListener('click', function (event) {
            document.querySelectorAll('.searchable-select.open').forEach(function (wrapper) {
                if (!wrapper.contains(event.target)) {
                    const panel = wrapper.querySelector('.searchable-select-panel');
                    if (panel) {
                        panel.hidden = true;
                    }
                    wrapper.classList.remove('open');
                    wrapper.closest('form')?.classList.remove('searchable-select-active');
                    wrapper.querySelector('.searchable-select-trigger')?.setAttribute('aria-expanded', 'false');
                }
            });
        });

        const themeToggle = document.getElementById('theme-toggle');

        function syncThemeToggle() {
            if (!themeToggle) {
                return;
            }

            const isDark = document.documentElement.dataset.theme === 'dark';
            const label = isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap';
            themeToggle.setAttribute('aria-label', label);
            themeToggle.title = label;
        }

        themeToggle?.addEventListener('click', function () {
            const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
            themeToggle.dataset.transition = nextTheme;
            document.documentElement.classList.add('theme-transition');
            document.documentElement.dataset.theme = nextTheme;
            document.documentElement.style.backgroundColor = nextTheme === 'dark' ? '#18212b' : '#f3f6f9';
            document.documentElement.style.colorScheme = nextTheme;
            document.getElementById('theme-color-meta')?.setAttribute('content', nextTheme === 'dark' ? '#18212b' : '#f3f6f9');
            localStorage.setItem('simba-theme', nextTheme);
            window.setTimeout(() => {
                delete themeToggle.dataset.transition;
                document.documentElement.classList.remove('theme-transition');
            }, 600);
            syncThemeToggle();
        });

        syncThemeToggle();

        const confirmBackdrop = document.querySelector('[data-confirm-modal]');
        const confirmDialog = confirmBackdrop?.querySelector('.confirm-modal');
        const confirmMessage = confirmBackdrop?.querySelector('#confirm-modal-message');
        const confirmAccept = confirmBackdrop?.querySelector('[data-confirm-accept]');
        const confirmCancel = confirmBackdrop?.querySelector('[data-confirm-cancel]');
        let pendingConfirmation = null;
        let confirmationTrigger = null;

        function closeConfirmation() {
            confirmBackdrop.hidden = true;
            pendingConfirmation = null;
            confirmationTrigger?.focus();
            confirmationTrigger = null;
        }

        function openConfirmation(trigger, message, isDanger, action) {
            confirmationTrigger = trigger;
            pendingConfirmation = action;
            confirmMessage.textContent = message;
            confirmDialog.classList.toggle('is-danger', isDanger);
            confirmAccept.classList.toggle('danger', isDanger);
            confirmAccept.textContent = isDanger ? 'Ya, Lanjutkan' : 'Konfirmasi';
            confirmBackdrop.hidden = false;
            window.requestAnimationFrame(() => confirmAccept.focus());
        }

        document.addEventListener('click', function (event) {
            const trigger = event.target.closest('button[data-confirm], a[data-confirm]');
            if (!trigger || trigger.dataset.confirmed === 'true') {
                if (trigger) delete trigger.dataset.confirmed;
                return;
            }

            event.preventDefault();
            openConfirmation(trigger, trigger.dataset.confirm, trigger.hasAttribute('data-confirm-danger'), function () {
                trigger.dataset.confirmed = 'true';
                trigger.click();
            });
        }, true);

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!form.matches('form[data-confirm]') || form.dataset.confirmed === 'true') {
                if (form.dataset.confirmed === 'true') delete form.dataset.confirmed;
                return;
            }

            event.preventDefault();
            const submitter = event.submitter;
            openConfirmation(submitter || form, form.dataset.confirm, form.hasAttribute('data-confirm-danger'), function () {
                form.dataset.confirmed = 'true';
                submitter ? form.requestSubmit(submitter) : form.requestSubmit();
            });
        }, true);

        confirmAccept?.addEventListener('click', function () {
            const action = pendingConfirmation;
            confirmBackdrop.hidden = true;
            pendingConfirmation = null;
            action?.();
        });
        confirmCancel?.addEventListener('click', closeConfirmation);
        confirmBackdrop?.addEventListener('click', function (event) {
            if (event.target === confirmBackdrop) closeConfirmation();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !confirmBackdrop?.hidden) closeConfirmation();
        });

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/service-worker.js', { updateViaCache: 'none' })
                    .then(registration => registration.update())
                    .catch(function () {});
            });
        }

        document.addEventListener('submit', function (event) {
            const button = event.submitter instanceof HTMLButtonElement
                ? event.submitter
                : event.target.querySelector('button[type="submit"]');
            if (!button || button.dataset.keepText) {
                return;
            }
            if (button.name) {
                const submittedValue = document.createElement('input');
                submittedValue.type = 'hidden';
                submittedValue.name = button.name;
                submittedValue.value = button.value;
                event.target.appendChild(submittedValue);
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

            const activeDropdown = event.target.closest('details.nav-dropdown, details.profile-dropdown, details.notification-dropdown');
            document.querySelectorAll('details.nav-dropdown[open], details.profile-dropdown[open], details.notification-dropdown[open]').forEach(function (dropdown) {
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
            if (!dropdown.matches?.('details.nav-dropdown, details.profile-dropdown, details.notification-dropdown') || !dropdown.open) {
                return;
            }

            document.querySelectorAll('details.nav-dropdown[open], details.profile-dropdown[open], details.notification-dropdown[open]').forEach(function (otherDropdown) {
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
