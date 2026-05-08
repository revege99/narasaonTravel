document.addEventListener('DOMContentLoaded', function () {
    const bookingForm = document.getElementById('bookingForm');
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

    const layanan = document.getElementById('layanan');
    const nama = document.getElementById('nama');
    const whatsapp = document.getElementById('whatsapp');
    const tanggal = document.getElementById('tanggal');
    const jam = document.getElementById('jam');
    const lokasiJemput = document.getElementById('lokasiJemput');
    const tujuan = document.getElementById('tujuan');
    const jumlahPenumpang = document.getElementById('jumlahPenumpang');
    const jumlahBarang = document.getElementById('jumlahBarang');
    const durasi = document.getElementById('durasi');
    const catatan = document.getElementById('catatan');
    const dynamicNote = document.getElementById('dynamicNote');
    const labelJemput = document.getElementById('labelJemput');
    const labelTujuan = document.getElementById('labelTujuan');
    const labelBarang = document.getElementById('labelBarang');
    const labelDurasi = document.getElementById('labelDurasi');
    const bookingPreview = document.getElementById('bookingPreview');
    const btnWhatsapp = document.getElementById('btnWhatsapp');
    const draftBookingCodeInput = document.getElementById('draftBookingCode');

    const adminWhatsapp = bookingForm.dataset.adminWhatsapp || '6281234567890';
    let draftBookingCode = draftBookingCodeInput ? draftBookingCodeInput.value.trim() : '';

    const serviceConfig = {
        'Antar Jemput Bandara': {
            note: 'Layanan bandara lebih fokus ke titik jemput, tujuan antar, jumlah penumpang, dan jumlah koper agar admin bisa menyiapkan unit yang pas.',
            jemput: 'Lokasi Jemput',
            tujuan: 'Tujuan / Lokasi Antar',
            barang: 'Jumlah Barang / Koper',
            durasi: 'Jenis Perjalanan',
            lokasiPlaceholder: 'Contoh: Bandara Silangit',
            tujuanPlaceholder: 'Contoh: Balige / Parapat / Tarutung',
            barangPlaceholder: 'Contoh: 3',
            durasiPlaceholder: 'Contoh: sekali jalan / pulang-pergi'
        },
        'Perjalanan Danau Toba': {
            note: 'Untuk perjalanan Danau Toba, isi titik jemput, tujuan wisata, jumlah peserta, dan lama perjalanan agar itinerary lebih mudah dikonfirmasi.',
            jemput: 'Titik Jemput',
            tujuan: 'Tujuan Wisata / Rute',
            barang: 'Jumlah Tas / Barang',
            durasi: 'Durasi Perjalanan',
            lokasiPlaceholder: 'Contoh: Balige / Medan / Hotel',
            tujuanPlaceholder: 'Contoh: Parapat, Samosir, Bukit Holbung',
            barangPlaceholder: 'Contoh: 4',
            durasiPlaceholder: 'Contoh: 1 hari / 2 hari 1 malam'
        },
        'Mobil Pengantin / Pesta': {
            note: 'Untuk kebutuhan acara, fokus utama ada pada tanggal, jam, lokasi acara, dan kebutuhan tambahan agar admin dapat menyiapkan unit dan briefing lebih awal.',
            jemput: 'Lokasi Acara',
            tujuan: 'Jenis Acara / Lokasi Tujuan',
            barang: 'Jumlah Barang / Keperluan',
            durasi: 'Durasi Pemakaian',
            lokasiPlaceholder: 'Contoh: Gereja / Gedung acara',
            tujuanPlaceholder: 'Contoh: Pengantin / Pesta keluarga / Acara gereja',
            barangPlaceholder: 'Contoh: 1',
            durasiPlaceholder: 'Contoh: 6 jam / 1 hari / 1 acara'
        }
    };

    function getValue(input, fallback = '-') {
        return input && input.value.trim() !== '' ? input.value.trim() : fallback;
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

    function updateServiceUI() {
        const selected = layanan.value;

        if (!selected || !serviceConfig[selected]) {
            dynamicNote.textContent = 'Silakan pilih layanan terlebih dahulu agar kebutuhan form menyesuaikan jenis pemesanan Anda.';
            dynamicNote.classList.remove('active');

            labelJemput.textContent = 'Lokasi Jemput';
            labelTujuan.textContent = 'Tujuan';
            labelBarang.textContent = 'Jumlah Barang / Koper';
            labelDurasi.textContent = 'Durasi / Kebutuhan';

            lokasiJemput.placeholder = 'Contoh: Bandara Silangit';
            tujuan.placeholder = 'Contoh: Balige / Parapat';
            jumlahBarang.placeholder = 'Contoh: 3';
            durasi.placeholder = 'Contoh: sekali jalan / pulang-pergi / 2 hari 1 malam';

            updatePreview();
            return;
        }

        const config = serviceConfig[selected];

        dynamicNote.textContent = config.note;
        dynamicNote.classList.add('active');

        labelJemput.textContent = config.jemput;
        labelTujuan.textContent = config.tujuan;
        labelBarang.textContent = config.barang;
        labelDurasi.textContent = config.durasi;

        lokasiJemput.placeholder = config.lokasiPlaceholder;
        tujuan.placeholder = config.tujuanPlaceholder;
        jumlahBarang.placeholder = config.barangPlaceholder;
        durasi.placeholder = config.durasiPlaceholder;

        updatePreview();
    }

    function setDraftBookingCode(value) {
        draftBookingCode = value ? value.trim() : '';

        if (draftBookingCodeInput) {
            draftBookingCodeInput.value = draftBookingCode;
        }
    }

    function generateMessage(bookingCode) {
        const activeBookingCode = bookingCode || draftBookingCode || getBookingCode();

        return `Halo Admin Narasaon Travel, saya ingin melakukan booking layanan.

*Kode Booking:* ${activeBookingCode}
*Jenis Layanan:* ${getValue(layanan)}
*Nama:* ${getValue(nama)}
*WhatsApp:* ${getValue(whatsapp)}
*Tanggal:* ${getValue(tanggal)}
*Jam:* ${getValue(jam)}
*Lokasi Jemput:* ${getValue(lokasiJemput)}
*Tujuan:* ${getValue(tujuan)}
*Jumlah Penumpang:* ${getValue(jumlahPenumpang)}
*Jumlah Barang:* ${getValue(jumlahBarang)}
*Durasi/Kebutuhan:* ${getValue(durasi)}
*Catatan:* ${getValue(catatan)}

Mohon info ketersediaan jadwal, unit yang cocok, dan estimasi biayanya.`;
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
            throw new Error(result.message || 'Gagal menyimpan draft booking WhatsApp.');
        }

        return result;
    }

    function updatePreview() {
        const selected = layanan.value || 'Belum dipilih';

        bookingPreview.innerHTML = `
            <strong>Ringkasan Booking</strong>
            <p>
                <b>Layanan:</b> ${selected}<br>
                <b>Nama:</b> ${getValue(nama)}<br>
                <b>WhatsApp:</b> ${getValue(whatsapp)}<br>
                <b>Tanggal/Jam:</b> ${getValue(tanggal)} ${getValue(jam, '')}<br>
                <b>Lokasi:</b> ${getValue(lokasiJemput)}<br>
                <b>Tujuan:</b> ${getValue(tujuan)}<br>
                <b>Penumpang:</b> ${getValue(jumlahPenumpang)}<br>
                <b>Barang:</b> ${getValue(jumlahBarang)}<br>
                <b>Durasi:</b> ${getValue(durasi)}
            </p>
        `;
    }

    function validateMainFields() {
        if (!layanan.value) {
            showToast('Silakan pilih jenis layanan terlebih dahulu.');
            layanan.focus();
            return false;
        }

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

        return true;
    }

    [
        layanan,
        nama,
        whatsapp,
        tanggal,
        jam,
        lokasiJemput,
        tujuan,
        jumlahPenumpang,
        jumlahBarang,
        durasi,
        catatan
    ].forEach(function (input) {
        if (!input) {
            return;
        }

        input.addEventListener('input', updatePreview);
        input.addEventListener('change', updatePreview);
    });

    layanan.addEventListener('change', updateServiceUI);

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
                showToast(error.message || 'Gagal menyiapkan draft booking WhatsApp.');
            } finally {
                setWhatsappLoading(false);
            }
        });
    }

    updateServiceUI();
    updatePreview();
});
