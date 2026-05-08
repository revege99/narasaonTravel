document.addEventListener('DOMContentLoaded', function () {
    const body = document.body;
    const menuToggle = document.getElementById('adminMenuToggle');
    const sidebar = document.getElementById('adminSidebar');
    const sidebarClose = document.getElementById('adminSidebarClose');
    const sidebarOverlay = document.getElementById('adminSidebarOverlay');
    const sidebarLinks = document.querySelectorAll('.admin-nav a');
    const toast = document.querySelector('[data-admin-toast]');
    const confirmModalEl = document.getElementById('adminConfirmModal');
    const confirmTitleEl = document.getElementById('adminConfirmTitle');
    const confirmMessageEl = document.getElementById('adminConfirmMessage');
    const confirmSubmitBtn = document.getElementById('adminConfirmSubmit');
    let pendingConfirmForm = null;
    let pendingConfirmButton = null;

    function sanitizeDigits(value) {
        return String(value || '').replace(/[^0-9]/g, '');
    }

    function formatThousands(value) {
        const digits = sanitizeDigits(value);
        return digits === '' ? '' : Number(digits).toLocaleString('id-ID');
    }

    function setMoneyInputValue(input, value) {
        if (!input) {
            return;
        }

        input.value = formatThousands(value);
    }

    function bindMoneyInput(input) {
        if (!input) {
            return;
        }

        const applyFormat = function () {
            const rawValue = input.value || '';
            const caretPosition = typeof input.selectionStart === 'number' ? input.selectionStart : rawValue.length;
            const digitsBeforeCaret = sanitizeDigits(rawValue.slice(0, caretPosition)).length;
            const formattedValue = formatThousands(rawValue);

            input.value = formattedValue;

            if (document.activeElement !== input || typeof input.setSelectionRange !== 'function') {
                return;
            }

            let nextCaret = formattedValue.length;
            let digitCount = 0;

            for (let index = 0; index < formattedValue.length; index += 1) {
                if (/\d/.test(formattedValue.charAt(index))) {
                    digitCount += 1;
                }

                if (digitCount >= digitsBeforeCaret) {
                    nextCaret = index + 1;
                    break;
                }
            }

            input.setSelectionRange(nextCaret, nextCaret);
        };

        input.addEventListener('input', applyFormat);
        input.addEventListener('blur', applyFormat);
        applyFormat();
    }

    document.querySelectorAll('[data-money-input]').forEach(bindMoneyInput);

    function isMobileAdmin() {
        return window.matchMedia('(max-width: 991px)').matches;
    }

    function setMenuState(isOpen) {
        if (!body || !menuToggle || !sidebar) {
            return;
        }

        const mobileView = isMobileAdmin();
        const shouldOpen = Boolean(isOpen && mobileView);
        body.classList.toggle('admin-menu-open', shouldOpen);
        menuToggle.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
        sidebar.setAttribute('aria-hidden', mobileView ? (shouldOpen ? 'false' : 'true') : 'false');
    }

    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function () {
            setMenuState(!body.classList.contains('admin-menu-open'));
        });
    }

    if (sidebarClose) {
        sidebarClose.addEventListener('click', function () {
            setMenuState(false);
        });
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function () {
            setMenuState(false);
        });
    }

    sidebarLinks.forEach(function (link) {
        link.addEventListener('click', function () {
            if (isMobileAdmin()) {
                setMenuState(false);
            }
        });
    });

    window.addEventListener('resize', function () {
        if (!isMobileAdmin()) {
            setMenuState(false);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && body.classList.contains('admin-menu-open')) {
            setMenuState(false);
        }
    });

    setMenuState(false);

    if (toast) {
        window.setTimeout(function () {
            toast.classList.add('is-hiding');

            window.setTimeout(function () {
                const toastLayer = toast.closest('[data-admin-toast-layer]');

                if (toastLayer) {
                    toastLayer.remove();
                } else {
                    toast.remove();
                }
            }, 320);
        }, 3400);
    }

    if (confirmModalEl && window.bootstrap && window.bootstrap.Modal && confirmSubmitBtn) {
        const confirmModal = new window.bootstrap.Modal(confirmModalEl);

        function openConfirmModal(title, message, form, button) {
            pendingConfirmForm = form || null;
            pendingConfirmButton = button || null;

            if (confirmTitleEl) {
                confirmTitleEl.textContent = title || 'Lanjutkan tindakan ini?';
            }

            if (confirmMessageEl) {
                confirmMessageEl.textContent = message || 'Perubahan ini akan langsung diproses di dashboard.';
            }

            confirmModal.show();
        }

        document.querySelectorAll('[data-confirm-form]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                openConfirmModal(
                    form.getAttribute('data-confirm-title'),
                    form.getAttribute('data-confirm-message'),
                    form,
                    null
                );
            });
        });

        document.querySelectorAll('[data-confirm-button]').forEach(function (button) {
            button.addEventListener('click', function (event) {
                if (button.dataset.confirmSkip === '1') {
                    button.dataset.confirmSkip = '0';
                    return;
                }

                event.preventDefault();
                openConfirmModal(
                    button.getAttribute('data-confirm-title'),
                    button.getAttribute('data-confirm-message'),
                    button.form || null,
                    button
                );
            });
        });

        confirmSubmitBtn.addEventListener('click', function () {
            confirmModal.hide();

            if (pendingConfirmButton && pendingConfirmButton.form) {
                const form = pendingConfirmButton.form;
                const button = pendingConfirmButton;
                pendingConfirmForm = null;
                pendingConfirmButton = null;

                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit(button);
                } else {
                    button.dataset.confirmSkip = '1';
                    button.click();
                }

                return;
            }

            if (pendingConfirmForm) {
                const form = pendingConfirmForm;
                pendingConfirmForm = null;
                pendingConfirmButton = null;

                form.removeAttribute('data-confirm-form');
                form.submit();
            }
        });

        confirmModalEl.addEventListener('hidden.bs.modal', function () {
            pendingConfirmForm = null;
            pendingConfirmButton = null;
        });
    }

    function bindAutoModal(selector) {
        const modalEl = document.querySelector(selector);

        if (!modalEl || !window.bootstrap || !window.bootstrap.Modal) {
            return;
        }

        const modal = new window.bootstrap.Modal(modalEl);
        const closeUrl = modalEl.getAttribute('data-close-url') || '';

        modalEl.addEventListener('hidden.bs.modal', function () {
            if (!closeUrl) {
                return;
            }

            try {
                window.history.replaceState({}, '', closeUrl);
            } catch (error) {
                // Ignore history update failures and keep the current page state.
            }
        });

        modal.show();
    }

    bindAutoModal('[data-booking-editor-modal]');
    bindAutoModal('[data-armada-editor-modal]');

    const bookingDetailModalEl = document.getElementById('bookingDetailModal');

    if (bookingDetailModalEl) {
        const detailStatusBadge = bookingDetailModalEl.querySelector('[data-detail-status-badge]');
        const detailPaymentBadge = bookingDetailModalEl.querySelector('[data-detail-payment-badge]');
        const detailEditLink = bookingDetailModalEl.querySelector('[data-detail-edit-link]');
        const detailWaLink = bookingDetailModalEl.querySelector('[data-detail-wa-link]');

        function setDetailText(key, value) {
            const target = bookingDetailModalEl.querySelector('[data-detail-' + key + '-text]');

            if (!target) {
                return;
            }

            target.textContent = value && value.trim() !== '' ? value : '-';
        }

        bookingDetailModalEl.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;

            if (!trigger) {
                return;
            }

            setDetailText('code', trigger.getAttribute('data-detail-code') || '-');
            setDetailText('customer', trigger.getAttribute('data-detail-customer') || '-');
            setDetailText('whatsapp', trigger.getAttribute('data-detail-whatsapp') || '-');
            setDetailText('service', trigger.getAttribute('data-detail-service') || '-');
            setDetailText('vehicle', trigger.getAttribute('data-detail-vehicle') || '-');
            setDetailText('package', trigger.getAttribute('data-detail-package') || '-');
            setDetailText('schedule', trigger.getAttribute('data-detail-schedule') || '-');
            setDetailText('source', trigger.getAttribute('data-detail-source') || '-');
            setDetailText('destination', trigger.getAttribute('data-detail-destination') || '-');
            setDetailText('payment-scheme', trigger.getAttribute('data-detail-payment-scheme') || '-');
            setDetailText('total', trigger.getAttribute('data-detail-total') || '-');
            setDetailText('paid', 'Masuk: ' + (trigger.getAttribute('data-detail-paid') || '-'));
            setDetailText('remaining', 'Sisa: ' + (trigger.getAttribute('data-detail-remaining') || '-'));
            setDetailText('pickup', trigger.getAttribute('data-detail-pickup') || '-');
            setDetailText('payment-note', trigger.getAttribute('data-detail-payment-note') || '-');
            setDetailText('customer-note', trigger.getAttribute('data-detail-customer-note') || '-');
            setDetailText('admin-note', trigger.getAttribute('data-detail-admin-note') || '-');

            if (detailStatusBadge) {
                detailStatusBadge.className = 'badge-soft ' + (trigger.getAttribute('data-detail-status-class') || 'soft-muted');
                detailStatusBadge.textContent = trigger.getAttribute('data-detail-status') || 'Status';
            }

            if (detailPaymentBadge) {
                detailPaymentBadge.className = 'badge-soft ' + (trigger.getAttribute('data-detail-payment-class') || 'soft-muted');
                detailPaymentBadge.textContent = trigger.getAttribute('data-detail-payment') || 'Pembayaran';
            }

            if (detailEditLink) {
                detailEditLink.setAttribute('href', trigger.getAttribute('data-detail-edit-url') || '#');
            }

            if (detailWaLink) {
                detailWaLink.setAttribute('href', trigger.getAttribute('data-detail-wa-url') || '#');
            }
        });
    }

    document.querySelectorAll('[data-payment-group]').forEach(function (group) {
        const totalInput = group.querySelector('[data-total-harga]');
        const dpInput = group.querySelector('[data-uang-muka]');
        const sisaInput = group.querySelector('[data-sisa-pembayaran]');
        const noteInput = group.querySelector('[data-payment-note]');
        const summaryText = group.querySelector('[data-payment-summary-text]');
        const paymentSchemeSelect = group.querySelector('[name="payment_scheme"]');
        const paymentStatusSelect = group.querySelector('[name="payment_status"]');
        const bookingStatusSelect = group.querySelector('[name="status"]');
        const paymentActionButtons = group.querySelectorAll('[data-payment-action]');
        const statusActionButtons = group.querySelectorAll('[data-status-action]');

        if (!totalInput || !dpInput || !sisaInput) {
            return;
        }

        function parseValue(input) {
            const value = sanitizeDigits(input.value || '');
            return value === '' ? 0 : parseInt(value, 10);
        }

        function formatRupiah(value) {
            return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
        }

        function buildSummary(total, paid, remaining) {
            if (total <= 0 && paid <= 0) {
                return 'Total booking masih menunggu penetapan harga dari admin. Belum ada pembayaran yang dicatat.';
            }

            if (total <= 0 && paid > 0) {
                return 'Sudah ada pembayaran masuk sebesar ' + formatRupiah(paid) + '. Total akhir booking masih menunggu penetapan harga dari admin.';
            }

            if (paid <= 0) {
                return 'Total booking ' + formatRupiah(total) + '. Belum ada pembayaran masuk.';
            }

            if (remaining > 0) {
                return 'Pelanggan sudah membayar uang muka sebesar ' + formatRupiah(paid) + ' dari total ' + formatRupiah(total) + '. Sisa pembayaran ' + formatRupiah(remaining) + '.';
            }

            return 'Pembayaran booking sudah lunas sebesar ' + formatRupiah(total) + '.';
        }

        function setBookingStatus(mode) {
            if (!bookingStatusSelect) {
                return;
            }

            const current = bookingStatusSelect.value;

            if (mode === 'dp' && (current === '' || current === 'Menunggu Konfirmasi' || current === 'Menunggu Pembayaran')) {
                bookingStatusSelect.value = 'DP Masuk';
            }

            if (mode === 'full' && (current === '' || current === 'Menunggu Konfirmasi' || current === 'Menunggu Pembayaran' || current === 'DP Masuk')) {
                bookingStatusSelect.value = 'Terkonfirmasi';
            }
        }

        function syncRemaining(forceNote) {
            const total = parseValue(totalInput);
            const dp = parseValue(dpInput);
            const remaining = Math.max(total - dp, 0);
            setMoneyInputValue(sisaInput, remaining);

            const summary = buildSummary(total, dp, remaining);

            if (summaryText) {
                summaryText.textContent = summary;
            }

            if (noteInput) {
                const current = (noteInput.value || '').trim();
                const lastAuto = noteInput.dataset.lastAuto || '';
                const isAuto = noteInput.dataset.autofill !== 'manual';

                if (forceNote || current === '' || current === lastAuto || isAuto) {
                    noteInput.value = summary;
                    noteInput.dataset.autofill = 'auto';
                }

                noteInput.dataset.lastAuto = summary;
            }
        }

        if (noteInput) {
            const initialSummary = buildSummary(parseValue(totalInput), parseValue(dpInput), Math.max(parseValue(totalInput) - parseValue(dpInput), 0));
            const initialNote = (noteInput.value || '').trim();
            noteInput.dataset.lastAuto = initialSummary;
            noteInput.dataset.autofill = initialNote === '' || initialNote === initialSummary ? 'auto' : 'manual';

            noteInput.addEventListener('input', function () {
                const current = (noteInput.value || '').trim();
                noteInput.dataset.autofill = current === '' || current === noteInput.dataset.lastAuto ? 'auto' : 'manual';
            });
        }

        paymentActionButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                const mode = button.getAttribute('data-payment-action');
                const total = parseValue(totalInput);

                if (mode === 'dp') {
                    if (paymentSchemeSelect) {
                        paymentSchemeSelect.value = 'DP';
                    }

                    if (paymentStatusSelect) {
                        paymentStatusSelect.value = 'DP Masuk';
                    }

                    setBookingStatus('dp');
                    syncRemaining(true);

                    if (parseValue(dpInput) === 0) {
                        dpInput.focus();
                    }

                    return;
                }

                if (mode === 'full') {
                    if (total > 0) {
                        setMoneyInputValue(dpInput, total);
                    }

                    if (paymentSchemeSelect) {
                        paymentSchemeSelect.value = 'Full Payment';
                    }

                    if (paymentStatusSelect) {
                        paymentStatusSelect.value = 'Lunas';
                    }

                    setBookingStatus('full');
                    syncRemaining(true);
                }
            });
        });

        statusActionButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                const action = button.getAttribute('data-status-action');
                const total = parseValue(totalInput);
                const paid = parseValue(dpInput);

                if (!bookingStatusSelect) {
                    return;
                }

                if (action === 'waiting-payment') {
                    bookingStatusSelect.value = 'Menunggu Pembayaran';

                    if (paymentStatusSelect) {
                        paymentStatusSelect.value = 'Menunggu Pembayaran';
                    }

                    if (paymentSchemeSelect && total > 0 && paid === 0 && paymentSchemeSelect.value === 'Belum Ditentukan') {
                        paymentSchemeSelect.value = 'DP';
                    }

                    syncRemaining(true);
                    return;
                }

                if (action === 'confirmed') {
                    bookingStatusSelect.value = 'Terkonfirmasi';
                    syncRemaining(false);
                    return;
                }

                if (action === 'running') {
                    bookingStatusSelect.value = 'Berjalan';
                    syncRemaining(false);
                    return;
                }

                if (action === 'finished') {
                    bookingStatusSelect.value = 'Selesai';

                    if (paymentStatusSelect && total > 0 && paid >= total) {
                        paymentStatusSelect.value = 'Lunas';
                    }

                    syncRemaining(false);
                    return;
                }

                if (action === 'cancelled') {
                    bookingStatusSelect.value = 'Dibatalkan';
                    syncRemaining(false);
                }
            });
        });

        totalInput.addEventListener('input', function () {
            syncRemaining(false);
        });

        dpInput.addEventListener('input', function () {
            syncRemaining(false);
        });

        syncRemaining(false);
    });
});
