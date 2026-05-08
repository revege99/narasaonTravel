document.addEventListener('DOMContentLoaded', function () {
    const bookingForm = document.getElementById('armadaBookingForm');
    const toastCustom = document.getElementById('toastCustom');

    function sanitizeDigits(value) {
        return String(value || '').replace(/[^0-9]/g, '');
    }

    function formatThousands(value) {
        const digits = sanitizeDigits(value);
        return digits === '' ? '' : Number(digits).toLocaleString('id-ID');
    }

    function bindMoneyInput(input) {
        if (!input) {
            return;
        }

        input.addEventListener('input', function () {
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
        });
    }

    document.querySelectorAll('[data-money-input]').forEach(bindMoneyInput);

    if (!bookingForm) {
        return;
    }

    const nama = document.getElementById('nama');
    const whatsapp = document.getElementById('whatsapp');
    const tanggal = document.getElementById('tanggal');
    const jam = document.getElementById('jam');
    const lokasiJemput = document.getElementById('lokasiJemput');
    const tujuan = document.getElementById('tujuan');
    const durasiNilai = document.getElementById('durasiNilai');
    const durasiUnit = document.getElementById('durasiUnit');
    const includeDriverInputs = bookingForm.querySelectorAll('input[name="include_driver"]');
    const catatan = document.getElementById('catatan');
    const bookingPreview = document.getElementById('armadaBookingPreview');
    const btnWhatsapp = document.getElementById('btnWhatsapp');
    const draftBookingCodeInput = document.getElementById('draftBookingCode');
    const estimateCard = document.getElementById('armadaPriceEstimate');
    const estimateTotal = estimateCard ? estimateCard.querySelector('[data-estimate-total]') : null;
    const estimateSummary = estimateCard ? estimateCard.querySelector('[data-estimate-summary]') : null;
    const estimateBase = estimateCard ? estimateCard.querySelector('[data-estimate-base]') : null;

    const adminWhatsapp = bookingForm.dataset.adminWhatsapp || '6281234567890';
    const armadaName = bookingForm.dataset.armadaName || 'Armada Pilihan';
    const armadaService = bookingForm.dataset.armadaService || 'Rental / Carter Mobil';
    const armadaPrice = bookingForm.dataset.armadaPrice || 'Harga menyesuaikan kebutuhan';
    const armadaPriceAmount = parseInt(bookingForm.dataset.armadaPriceAmount || '0', 10);
    const armadaDriverPrice = bookingForm.dataset.armadaDriverPrice || 'Konfirmasi admin';
    const armadaDriverPriceAmount = parseInt(bookingForm.dataset.armadaDriverPriceAmount || '0', 10);
    const armadaPriceNote = bookingForm.dataset.armadaPriceNote || '';
    const armadaBillingUnit = bookingForm.dataset.armadaBillingUnit || 'Hari';
    let draftBookingCode = draftBookingCodeInput ? draftBookingCodeInput.value.trim() : '';

    function getValue(input, fallback = '-') {
        return input && input.value.trim() !== '' ? input.value.trim() : fallback;
    }

    function formatRupiah(amount) {
        return `Rp ${Number(amount || 0).toLocaleString('id-ID')}`;
    }

    function getDurationValue() {
        if (!durasiNilai || !durasiNilai.value.trim()) {
            return '-';
        }

        return `${durasiNilai.value.trim()} ${getValue(durasiUnit, 'Hari')}`;
    }

    function includeDriverSelected() {
        const checked = bookingForm.querySelector('input[name="include_driver"]:checked');
        return Boolean(checked && checked.value === '1');
    }

    function getDriverPackageLabel() {
        return includeDriverSelected() ? 'Include Supir' : 'Tanpa Supir';
    }

    function getEstimateState() {
        const durationValue = parseInt((durasiNilai.value || '').trim(), 10);
        const selectedDurationUnit = getValue(durasiUnit, armadaBillingUnit);
        const withDriver = includeDriverSelected();
        const driverFeeAmount = withDriver ? armadaDriverPriceAmount : 0;
        const activePriceAmount = armadaPriceAmount + driverFeeAmount;
        const activePriceLabel = activePriceAmount > 0
            ? `${formatRupiah(activePriceAmount)}${armadaPriceNote ? ` ${armadaPriceNote}` : ''}`
            : armadaPrice;
        const baseLabel = withDriver
            ? `Tarif dasar ${armadaPrice} ditambah include supir ${armadaDriverPrice}`
            : `Tarif dasar ${armadaPrice}`;

        if (armadaPriceAmount <= 0) {
            return {
                totalLabel: 'Custom',
                summary: withDriver
                    ? 'Harga dasar unit ini masih custom, jadi total booking dengan include supir akan dikonfirmasi admin.'
                    : 'Harga unit ini masih custom, jadi total booking akan dikonfirmasi admin.',
                baseLabel,
                packageLabel: getDriverPackageLabel(),
                unitPriceLabel: activePriceLabel,
                isCalculated: false
            };
        }

        if (withDriver && armadaDriverPriceAmount <= 0) {
            return {
                totalLabel: 'Menunggu penyesuaian',
                summary: 'Biaya include supir untuk unit ini masih perlu dikonfirmasi admin.',
                baseLabel,
                packageLabel: getDriverPackageLabel(),
                unitPriceLabel: activePriceLabel,
                isCalculated: false
            };
        }

        if (!durationValue || durationValue < 1) {
            return {
                totalLabel: 'Isi durasi dulu',
                summary: withDriver
                    ? `Tarif dasar ${armadaPrice} ditambah include supir ${armadaDriverPrice}. Total otomatis muncul setelah durasi diisi.`
                    : `Tarif dasar ${activePriceLabel}. Total otomatis muncul setelah durasi diisi.`,
                baseLabel,
                packageLabel: getDriverPackageLabel(),
                unitPriceLabel: activePriceLabel,
                isCalculated: false
            };
        }

        if (selectedDurationUnit !== armadaBillingUnit) {
            return {
                totalLabel: 'Menunggu penyesuaian',
                summary: `Tarif unit ini dihitung per ${armadaBillingUnit.toLowerCase()}. Ubah satuan durasi agar total bisa dihitung otomatis.`,
                baseLabel,
                packageLabel: getDriverPackageLabel(),
                unitPriceLabel: activePriceLabel,
                isCalculated: false
            };
        }

        const totalValue = activePriceAmount * durationValue;
        const calculationLine = withDriver
            ? `Tarif dasar ${formatRupiah(armadaPriceAmount)} ditambah include supir ${formatRupiah(armadaDriverPriceAmount)} = ${activePriceLabel} x ${durationValue} ${selectedDurationUnit.toLowerCase()}.`
            : `Tarif dasar ${activePriceLabel} x ${durationValue} ${selectedDurationUnit.toLowerCase()}.`;

        return {
            totalLabel: formatRupiah(totalValue),
            summary: calculationLine,
            baseLabel,
            packageLabel: getDriverPackageLabel(),
            unitPriceLabel: activePriceLabel,
            isCalculated: true
        };
    }

    function getBookingCode() {
        const now = new Date();
        const datePart = now.getFullYear().toString()
            + String(now.getMonth() + 1).padStart(2, '0')
            + String(now.getDate()).padStart(2, '0');

        const timePart = String(now.getHours()).padStart(2, '0')
            + String(now.getMinutes()).padStart(2, '0')
            + String(now.getSeconds()).padStart(2, '0');

        const randomPart = String(Math.floor(Math.random() * 9000) + 1000);

        return `NRS-${datePart}-${timePart}-${randomPart}`;
    }

    function showToast(message) {
        if (!toastCustom) {
            alert(message);
            return;
        }

        toastCustom.textContent = message;
        toastCustom.classList.add('show');

        setTimeout(function () {
            toastCustom.classList.remove('show');
        }, 3200);
    }

    function setDraftBookingCode(value) {
        draftBookingCode = value ? value.trim() : '';

        if (draftBookingCodeInput) {
            draftBookingCodeInput.value = draftBookingCode;
        }
    }

    function generateMessage(bookingCode) {
        const estimate = getEstimateState();
        const activeBookingCode = bookingCode || draftBookingCode || getBookingCode();

        return `Halo Admin Narasaon Travel, saya ingin booking armada.

*Kode Booking:* ${activeBookingCode}
*Layanan:* ${armadaService}
*Unit Pilihan:* ${armadaName}
*Paket Pengemudi:* ${getDriverPackageLabel()}
*Tarif Dasar:* ${armadaPrice}
*Biaya Include Supir:* ${includeDriverSelected() ? armadaDriverPrice : 'Tidak dipilih'}
*Tarif Terhitung:* ${estimate.unitPriceLabel}
*Estimasi Total:* ${estimate.totalLabel}
*Keterangan Harga:* ${estimate.summary}
*Nama:* ${getValue(nama)}
*WhatsApp:* ${getValue(whatsapp)}
*Tanggal Mulai:* ${getValue(tanggal)}
*Jam Mulai:* ${getValue(jam)}
*Lokasi Pengambilan:* ${getValue(lokasiJemput)}
*Tujuan/Area Penggunaan:* ${getValue(tujuan)}
*Durasi:* ${getDurationValue()}
*Catatan:* ${getValue(catatan)}

Mohon info ketersediaan unit, detail biaya, dan langkah konfirmasinya.`;
    }

    function setWhatsappLoading(isLoading) {
        btnWhatsapp.disabled = isLoading;
        btnWhatsapp.textContent = isLoading ? 'Menyiapkan Draft...' : 'Kirim ke WhatsApp';
    }

    async function saveWhatsappDraft() {
        const formData = new FormData(bookingForm);
        formData.set('action', 'save_whatsapp_draft');
        formData.set('draftBookingCode', draftBookingCode);

        const response = await fetch(bookingForm.getAttribute('action') || window.location.href, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Gagal menyimpan draft booking armada WhatsApp.');
        }

        return result;
    }

    function updatePreview() {
        const estimate = getEstimateState();

        if (estimateCard) {
            estimateCard.classList.toggle('is-ready', estimate.isCalculated);
            estimateCard.classList.toggle('is-pending', !estimate.isCalculated);
        }

        if (estimateTotal) {
            estimateTotal.textContent = estimate.totalLabel;
        }

        if (estimateSummary) {
            estimateSummary.textContent = estimate.summary;
        }

        if (estimateBase) {
            estimateBase.textContent = estimate.baseLabel;
        }

        bookingPreview.innerHTML = `
            <strong>Ringkasan Booking Armada</strong>
            <p>
                <b>Layanan:</b> ${armadaService}<br>
                <b>Unit:</b> ${armadaName}<br>
                <b>Paket Pengemudi:</b> ${estimate.packageLabel}<br>
                <b>Tarif Dasar:</b> ${armadaPrice}<br>
                <b>Biaya Include Supir:</b> ${includeDriverSelected() ? armadaDriverPrice : 'Tidak dipilih'}<br>
                <b>Tarif Terhitung:</b> ${estimate.unitPriceLabel}<br>
                <b>Estimasi Total:</b> ${estimate.totalLabel}<br>
                <b>Nama:</b> ${getValue(nama)}<br>
                <b>WhatsApp:</b> ${getValue(whatsapp)}<br>
                <b>Tanggal/Jam:</b> ${getValue(tanggal)} ${getValue(jam, '')}<br>
                <b>Lokasi:</b> ${getValue(lokasiJemput)}<br>
                <b>Area Penggunaan:</b> ${getValue(tujuan)}<br>
                <b>Durasi:</b> ${getDurationValue()}<br>
                <b>Keterangan Harga:</b> ${estimate.summary}
            </p>
        `;
    }

    function validateMainFields() {
        if (!nama.value.trim()) {
            showToast('Nama pemesan wajib diisi.');
            nama.focus();
            return false;
        }

        if (!whatsapp.value.trim()) {
            showToast('Nomor WhatsApp wajib diisi.');
            whatsapp.focus();
            return false;
        }

        if (!durasiNilai.value.trim()) {
            showToast('Durasi pemakaian wajib diisi.');
            durasiNilai.focus();
            return false;
        }

        return true;
    }

    [
        nama,
        whatsapp,
        tanggal,
        jam,
        lokasiJemput,
        tujuan,
        durasiNilai,
        durasiUnit,
        catatan
    ].forEach(function (input) {
        if (!input) {
            return;
        }

        input.addEventListener('input', updatePreview);
        input.addEventListener('change', updatePreview);
    });

    includeDriverInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            bookingForm.querySelectorAll('.driver-package-card').forEach(function (card) {
                card.classList.toggle('is-active', card.querySelector('input') && card.querySelector('input').checked);
            });

            updatePreview();
        });
    });

    if (btnWhatsapp && (btnWhatsapp.getAttribute('type') || '').toLowerCase() === 'button') {
        btnWhatsapp.addEventListener('click', async function () {
            if (!validateMainFields()) {
                return;
            }

            try {
                setWhatsappLoading(true);

                const result = await saveWhatsappDraft();
                setDraftBookingCode(result.booking_code || '');

                const message = encodeURIComponent(generateMessage(result.booking_code || ''));
                const waUrl = `https://wa.me/${adminWhatsapp}?text=${message}`;

                window.location.href = waUrl;
            } catch (error) {
                showToast(error.message || 'Gagal menyiapkan draft booking armada WhatsApp.');
            } finally {
                setWhatsappLoading(false);
            }
        });
    }

    updatePreview();
});
