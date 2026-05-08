<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/site.php';

$siteSettings = loadSiteSettings($conn);
$siteName = siteSetting($siteSettings, 'site_name', 'Narasaon Travel');
$contactWhatsapp = siteSetting($siteSettings, 'contact_whatsapp', '6281234567890');

$bookingMessage = '';
$bookingSuccess = false;
$createdBookingCode = '';
$defaultWhatsappAdminNote = 'Draft booking armada dari tombol WhatsApp website. Menunggu follow-up admin di chat WhatsApp.';

function oldValue($key, $default = '') {
    return htmlspecialchars($_POST[$key] ?? $default, ENT_QUOTES, 'UTF-8');
}

function bindAllParamsAsString($stmt, array $params) {
    if (empty($params)) {
        return true;
    }

    $types = str_repeat('s', count($params));
    $bindParams = [$types];

    foreach (array_keys($params) as $index) {
        $bindParams[] = &$params[$index];
    }

    return call_user_func_array([$stmt, 'bind_param'], $bindParams);
}

function findBookingByCodeLocal($conn, $bookingCode) {
    $bookingCode = trim((string) $bookingCode);

    if ($bookingCode === '') {
        return null;
    }

    $stmt = $conn->prepare('SELECT * FROM bookings WHERE kode_booking = ? LIMIT 1');

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('s', $bookingCode);
    $stmt->execute();
    $result = $stmt->get_result();
    $booking = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $booking;
}

function inferArmadaBillingUnit($armada, $fallback = 'Hari') {
    $priceNote = strtolower(trim((string) ($armada['price_note'] ?? '')));

    if (strpos($priceNote, 'jam') !== false) {
        return 'Jam';
    }

    if (strpos($priceNote, 'hari') !== false) {
        return 'Hari';
    }

    return $fallback;
}

function resolveArmadaPriceEstimate($armada, $durationValue, $durationUnit, $fallbackUnit = 'Hari') {
    $includeDriver = !empty($armada['__include_driver']);
    $priceAmount = max(0, intval($armada['harga'] ?? 0));
    $driverPackagePrice = max(0, intval($armada['driver_package_price'] ?? 0));
    $priceNote = trim((string) ($armada['price_note'] ?? ''));
    $billingUnit = inferArmadaBillingUnit($armada, $fallbackUnit);
    $durationValue = max(0, intval($durationValue));
    $durationUnit = in_array($durationUnit, ['Hari', 'Jam'], true) ? $durationUnit : $billingUnit;
    $basePriceLabel = $priceAmount > 0
        ? trim(formatRupiah($priceAmount) . ' ' . $priceNote)
        : trim((string) ($armada['harga_label'] ?? 'Custom') . ' ' . $priceNote);
    $driverPriceLabel = $driverPackagePrice > 0
        ? trim(formatRupiah($driverPackagePrice) . ' ' . $priceNote)
        : 'Konfirmasi admin';
    $activePriceAmount = $priceAmount + ($includeDriver ? $driverPackagePrice : 0);
    $activePriceLabel = $activePriceAmount > 0
        ? trim(formatRupiah($activePriceAmount) . ' ' . $priceNote)
        : $basePriceLabel;
    $packageLabel = $includeDriver ? 'Include Supir' : 'Tanpa Supir';

    $estimate = [
        'price_amount' => $priceAmount,
        'driver_package_price' => $driverPackagePrice,
        'price_note' => $priceNote,
        'billing_unit' => $billingUnit,
        'base_price_label' => $basePriceLabel !== '' ? $basePriceLabel : 'Custom',
        'driver_price_label' => $driverPriceLabel,
        'active_price_label' => $activePriceLabel !== '' ? $activePriceLabel : 'Custom',
        'package_label' => $packageLabel,
        'include_driver' => $includeDriver,
        'total' => 0,
        'is_calculated' => false,
        'summary' => 'Harga unit ini masih dikonfirmasi admin.',
    ];

    if ($priceAmount <= 0) {
        $estimate['summary'] = $includeDriver
            ? 'Harga dasar unit ini masih custom, jadi total booking dengan include supir akan dikonfirmasi admin.'
            : 'Harga unit ini masih custom, jadi total booking akan dikonfirmasi admin.';
        return $estimate;
    }

    if ($includeDriver && $driverPackagePrice <= 0) {
        $estimate['summary'] = 'Biaya include supir untuk unit ini masih menunggu penyesuaian admin.';
        return $estimate;
    }

    if ($durationValue <= 0) {
        $estimate['summary'] = $includeDriver
            ? 'Pilih durasi agar estimasi tarif mobil + include supir otomatis muncul.'
            : 'Isi durasi pemakaian agar estimasi total otomatis muncul.';
        return $estimate;
    }

    if ($durationUnit !== $billingUnit) {
        $estimate['summary'] = 'Tarif unit ini dihitung per ' . strtolower($billingUnit) . '. Ubah satuan durasi agar total bisa dihitung otomatis.';
        return $estimate;
    }

    $estimate['total'] = $activePriceAmount * $durationValue;
    $estimate['is_calculated'] = true;
    $estimate['summary'] = $includeDriver
        ? 'Tarif dasar ' . $basePriceLabel . ' + include supir ' . $driverPriceLabel . ' = ' . $activePriceLabel . ' x ' . $durationValue . ' ' . strtolower($durationUnit) . '.'
        : 'Tarif dasar ' . $activePriceLabel . ' x ' . $durationValue . ' ' . strtolower($durationUnit) . '.';

    return $estimate;
}

function payloadValueText($payload, $key, $fallback = '-') {
    $value = trim((string) ($payload[$key] ?? ''));
    return $value !== '' ? $value : $fallback;
}

function buildArmadaBookingWhatsappMessage($payload, $bookingCode, $selectedArmada, $selectedBillingUnit) {
    $includeDriver = isset($payload['include_driver']) && (string) $payload['include_driver'] === '1';
    $selectedArmada['__include_driver'] = $includeDriver ? 1 : 0;

    $durationValue = is_numeric($payload['durasiNilai'] ?? '') ? intval($payload['durasiNilai']) : 0;
    $durationUnit = trim((string) ($payload['durasiUnit'] ?? ''));
    $durationUnit = in_array($durationUnit, ['Hari', 'Jam'], true) ? $durationUnit : $selectedBillingUnit;
    $pricingEstimate = resolveArmadaPriceEstimate($selectedArmada, $durationValue, $durationUnit, $selectedBillingUnit);
    $durationText = $durationValue > 0 ? $durationValue . ' ' . strtolower($durationUnit) : '-';
    $driverPriceText = $includeDriver ? $pricingEstimate['driver_price_label'] : 'Tidak dipilih';
    $totalLabel = $pricingEstimate['is_calculated'] ? formatRupiah($pricingEstimate['total']) : 'Menunggu penyesuaian';

    return "Halo Admin Narasaon Travel, saya ingin booking armada.\n\n"
        . "*Kode Booking:* {$bookingCode}\n"
        . "*Layanan:* " . trim((string) ($selectedArmada['service'] ?? 'Rental / Carter Mobil')) . "\n"
        . "*Unit Pilihan:* " . trim((string) ($selectedArmada['mobil'] ?? 'Armada Pilihan')) . "\n"
        . "*Paket Pengemudi:* " . $pricingEstimate['package_label'] . "\n"
        . "*Tarif Dasar:* " . $pricingEstimate['base_price_label'] . "\n"
        . "*Biaya Include Supir:* " . $driverPriceText . "\n"
        . "*Tarif Terhitung:* " . $pricingEstimate['active_price_label'] . "\n"
        . "*Estimasi Total:* " . $totalLabel . "\n"
        . "*Keterangan Harga:* " . $pricingEstimate['summary'] . "\n"
        . "*Nama:* " . payloadValueText($payload, 'nama') . "\n"
        . "*WhatsApp:* " . payloadValueText($payload, 'whatsapp') . "\n"
        . "*Tanggal Mulai:* " . payloadValueText($payload, 'tanggal') . "\n"
        . "*Jam Mulai:* " . payloadValueText($payload, 'jam') . "\n"
        . "*Lokasi Pengambilan:* " . payloadValueText($payload, 'lokasiJemput') . "\n"
        . "*Tujuan/Area Penggunaan:* " . payloadValueText($payload, 'tujuan') . "\n"
        . "*Durasi:* " . $durationText . "\n"
        . "*Catatan:* " . payloadValueText($payload, 'catatan') . "\n\n"
        . "Mohon info ketersediaan unit, detail biaya, dan langkah konfirmasinya.";
}

function findArmadaBySelection($conn, $armadaId, $mobilName) {
    if ($armadaId > 0) {
        $stmt = $conn->prepare('SELECT * FROM paket WHERE id = ? LIMIT 1');

        if ($stmt) {
            $stmt->bind_param('i', $armadaId);
            $stmt->execute();
            $result = $stmt->get_result();
            $armada = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            if ($armada) {
                return $armada;
            }
        }
    }

    if ($mobilName !== '') {
        $stmt = $conn->prepare('SELECT * FROM paket WHERE mobil = ? LIMIT 1');

        if ($stmt) {
            $stmt->bind_param('s', $mobilName);
            $stmt->execute();
            $result = $stmt->get_result();
            $armada = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            if ($armada) {
                return $armada;
            }
        }
    }

    return null;
}

function saveArmadaBookingRecord($conn, $payload, $selectedArmada, $selectedBillingUnit, $sourceHint = 'Website', $defaultWhatsappAdminNote = null) {
    $draftBookingCode = trim((string) ($payload['draftBookingCode'] ?? ''));
    $existingBooking = $draftBookingCode !== '' ? findBookingByCodeLocal($conn, $draftBookingCode) : null;

    $layanan = $selectedArmada['service'] ?: 'Rental / Carter Mobil';
    $nama = trim((string) ($payload['nama'] ?? ''));
    $whatsapp = trim((string) ($payload['whatsapp'] ?? ''));
    $tanggal = !empty($payload['tanggal']) ? $payload['tanggal'] : null;
    $jam = !empty($payload['jam']) ? $payload['jam'] : null;
    $lokasiJemput = trim((string) ($payload['lokasiJemput'] ?? ''));
    $tujuan = trim((string) ($payload['tujuan'] ?? ''));
    $durasiNilai = is_numeric($payload['durasiNilai'] ?? '') ? intval($payload['durasiNilai']) : null;
    $durasiUnit = trim((string) ($payload['durasiUnit'] ?? ''));
    $durasiUnit = in_array($durasiUnit, ['Hari', 'Jam'], true) ? $durasiUnit : $selectedBillingUnit;
    $durasi = $durasiNilai ? $durasiNilai . ' ' . strtolower($durasiUnit) : null;
    $includeDriver = isset($payload['include_driver']) && (string) $payload['include_driver'] === '1';
    $catatan = trim((string) ($payload['catatan'] ?? ''));
    $catatan = $catatan !== '' ? $catatan : null;
    $jumlahPenumpang = null;
    $jumlahBarang = null;
    $jenisMobil = $selectedArmada['mobil'] ?: trim((string) ($payload['selected_mobil'] ?? ''));
    $armadaId = intval($selectedArmada['id']);

    $selectedArmada['__include_driver'] = $includeDriver ? 1 : 0;
    $pricingEstimate = resolveArmadaPriceEstimate($selectedArmada, $durasiNilai ?: 0, $durasiUnit, $selectedBillingUnit);
    $totalHarga = $pricingEstimate['total'];
    $paymentState = deriveBookingPaymentState('Belum Ditentukan', 'Menunggu Pembayaran', 'Menunggu Konfirmasi', $totalHarga, 0);

    $source = $sourceHint;
    if ($existingBooking && trim((string) ($existingBooking['sumber'] ?? '')) === 'WhatsApp') {
        $source = 'WhatsApp';
    }

    $paymentScheme = $paymentState['payment_scheme'];
    $paymentStatus = $paymentState['payment_status'];
    $uangMuka = $paymentState['uang_muka'];
    $sisaPembayaran = $paymentState['sisa_pembayaran'];
    $status = $paymentState['status'];
    $paymentNote = $pricingEstimate['is_calculated']
        ? buildBookingPaymentNote($totalHarga, $uangMuka, $sisaPembayaran, $paymentScheme, $paymentStatus)
        : $pricingEstimate['summary'];

    if ($existingBooking) {
        $paymentScheme = $existingBooking['payment_scheme'] ?? $paymentScheme;
        $paymentStatus = $existingBooking['payment_status'] ?? $paymentStatus;
        $uangMuka = intval($existingBooking['uang_muka'] ?? $uangMuka);
        $sisaPembayaran = max($totalHarga - $uangMuka, 0);
        $status = $existingBooking['status'] ?? $status;
        $paymentNote = $pricingEstimate['is_calculated']
            ? buildBookingPaymentNote($totalHarga, $uangMuka, $sisaPembayaran, $paymentScheme, $paymentStatus)
            : $pricingEstimate['summary'];
    }

    $adminNote = trim((string) ($existingBooking['admin_note'] ?? ''));
    if ($adminNote === '' && $source === 'WhatsApp' && $defaultWhatsappAdminNote) {
        $adminNote = $defaultWhatsappAdminNote;
    }
    $adminNote = $adminNote !== '' ? $adminNote : null;

    if ($existingBooking) {
        $stmt = $conn->prepare('UPDATE bookings SET layanan = ?, nama = ?, whatsapp = ?, tanggal = ?, jam = ?, lokasi_jemput = ?, tujuan = ?, jumlah_penumpang = ?, jumlah_barang = ?, jenis_mobil = ?, armada_id = ?, include_driver = ?, durasi = ?, sumber = ?, payment_scheme = ?, payment_status = ?, total_harga = ?, uang_muka = ?, sisa_pembayaran = ?, payment_note = ?, catatan = ?, admin_note = ?, status = ? WHERE id = ?');

        if (!$stmt) {
            return [
                'success' => false,
                'message' => 'Gagal menyiapkan update booking armada.',
            ];
        }

        $params = [
            $layanan,
            $nama,
            $whatsapp,
            $tanggal,
            $jam,
            $lokasiJemput,
            $tujuan,
            $jumlahPenumpang,
            $jumlahBarang,
            $jenisMobil,
            $armadaId,
            $includeDriver ? 1 : 0,
            $durasi,
            $source,
            $paymentScheme,
            $paymentStatus,
            $totalHarga,
            $uangMuka,
            $sisaPembayaran,
            $paymentNote,
            $catatan,
            $adminNote,
            $status,
            $existingBooking['id'],
        ];

        bindAllParamsAsString($stmt, $params);

        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();

            return [
                'success' => false,
                'message' => 'Gagal memperbarui booking armada: ' . $message,
            ];
        }

        $stmt->close();

        return [
            'success' => true,
            'booking_code' => $existingBooking['kode_booking'],
            'updated' => true,
        ];
    }

    $kodeBooking = generateBookingCode();
    $stmt = $conn->prepare('INSERT INTO bookings (kode_booking, layanan, nama, whatsapp, tanggal, jam, lokasi_jemput, tujuan, jumlah_penumpang, jumlah_barang, jenis_mobil, armada_id, include_driver, durasi, sumber, payment_scheme, payment_status, total_harga, uang_muka, sisa_pembayaran, payment_note, catatan, admin_note, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');

    if (!$stmt) {
        return [
            'success' => false,
            'message' => 'Gagal menyiapkan query booking armada.',
        ];
    }

    $params = [
        $kodeBooking,
        $layanan,
        $nama,
        $whatsapp,
        $tanggal,
        $jam,
        $lokasiJemput,
        $tujuan,
        $jumlahPenumpang,
        $jumlahBarang,
        $jenisMobil,
        $armadaId,
        $includeDriver ? 1 : 0,
        $durasi,
        $source,
        $paymentScheme,
        $paymentStatus,
        $totalHarga,
        $uangMuka,
        $sisaPembayaran,
        $paymentNote,
        $catatan,
        $adminNote,
        $status,
    ];

    bindAllParamsAsString($stmt, $params);

    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();

        return [
            'success' => false,
            'message' => 'Gagal menyimpan booking armada: ' . $message,
        ];
    }

    $stmt->close();

    return [
        'success' => true,
        'booking_code' => $kodeBooking,
        'updated' => false,
        'total_harga' => $totalHarga,
        'is_calculated' => $pricingEstimate['is_calculated'],
    ];
}

$lookupArmadaId = isset($_POST['armada_id']) ? intval($_POST['armada_id']) : (isset($_GET['armada']) ? intval($_GET['armada']) : 0);
$lookupMobil = trim($_POST['selected_mobil'] ?? ($_GET['mobil'] ?? ''));
$selectedArmada = findArmadaBySelection($conn, $lookupArmadaId, $lookupMobil);
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$selectedService = $selectedArmada ? ($selectedArmada['service'] ?: 'Rental / Carter Mobil') : 'Rental / Carter Mobil';
$isEventArmada = $selectedService === 'Mobil Pengantin / Pesta';
$armadaNote = $isEventArmada
    ? 'Karena unit sudah dipilih dari katalog armada, Anda cukup isi tanggal, lokasi acara, lama pemakaian, dan catatan tambahan agar admin bisa menyiapkan unit dengan lebih presisi.'
    : 'Karena mobil sudah dipilih dari katalog armada, Anda cukup isi tanggal mulai, lokasi pengambilan, area penggunaan, dan durasi rental agar admin bisa memproses lebih cepat.';
$areaLabel = $isEventArmada ? 'Lokasi Acara / Rute' : 'Tujuan / Area Penggunaan';
$areaPlaceholder = $isEventArmada ? 'Contoh: Gereja, rumah, gedung resepsi' : 'Contoh: Balige, Parapat, Medan';
$durationLabel = $isEventArmada ? 'Durasi Pemakaian' : 'Durasi Rental';
$selectedBillingUnit = $selectedArmada ? inferArmadaBillingUnit($selectedArmada, $isEventArmada ? 'Jam' : 'Hari') : ($isEventArmada ? 'Jam' : 'Hari');
$defaultDurationUnit = $_POST['durasiUnit'] ?? $selectedBillingUnit;
$defaultDurationUnit = in_array($defaultDurationUnit, ['Hari', 'Jam'], true) ? $defaultDurationUnit : $selectedBillingUnit;
$includeDriverSelected = isset($_POST['include_driver']) ? $_POST['include_driver'] === '1' : false;
$submittedDurationValue = is_numeric($_POST['durasiNilai'] ?? '') ? intval($_POST['durasiNilai']) : 0;
$pricingArmada = $selectedArmada;
if ($pricingArmada) {
    $pricingArmada['__include_driver'] = $includeDriverSelected ? 1 : 0;
}
$pricingEstimate = $pricingArmada ? resolveArmadaPriceEstimate($pricingArmada, $submittedDurationValue, $defaultDurationUnit, $selectedBillingUnit) : null;
$estimateHeadline = 'Isi durasi dulu';
$estimateSummary = 'Isi durasi pemakaian agar estimasi total otomatis muncul.';
$defaultBasePriceAmount = max(0, intval($selectedArmada['harga'] ?? 0));
$defaultBasePriceLabel = $defaultBasePriceAmount > 0
    ? formatRupiah($defaultBasePriceAmount)
    : (($selectedArmada['harga_label'] ?? 'Custom') ?: 'Custom');
$defaultPriceNote = trim((string) ($selectedArmada['price_note'] ?? ''));
$estimateBaseLabel = 'Tarif dasar ' . trim($defaultBasePriceLabel . ' ' . $defaultPriceNote);

if ($pricingEstimate) {
    if ($pricingEstimate['is_calculated']) {
        $estimateHeadline = formatRupiah($pricingEstimate['total']);
    } elseif ($pricingEstimate['price_amount'] <= 0) {
        $estimateHeadline = 'Custom';
    } elseif ($submittedDurationValue > 0) {
        $estimateHeadline = 'Menunggu penyesuaian';
    }

    $estimateSummary = $pricingEstimate['summary'];
    $estimateBaseLabel = $pricingEstimate['include_driver']
        ? 'Tarif dasar ' . $pricingEstimate['base_price_label'] . ' + include supir ' . $pricingEstimate['driver_price_label']
        : 'Tarif dasar ' . $pricingEstimate['base_price_label'];
}

if ($requestMethod === 'POST' && ($_POST['action'] ?? '') === 'save_whatsapp_draft') {
    header('Content-Type: application/json; charset=UTF-8');

    if (!$selectedArmada) {
        echo json_encode([
            'success' => false,
            'message' => 'Armada yang dipilih tidak ditemukan. Silakan kembali ke halaman armada dan pilih unit kembali.',
        ]);
        exit;
    }

    $nama = trim($_POST['nama'] ?? '');
    $whatsapp = trim($_POST['whatsapp'] ?? '');
    $durasiNilai = is_numeric($_POST['durasiNilai'] ?? '') ? intval($_POST['durasiNilai']) : null;

    if ($nama === '' || $whatsapp === '') {
        echo json_encode([
            'success' => false,
            'message' => 'Nama pemesan dan nomor WhatsApp wajib diisi.',
        ]);
        exit;
    }

    if ($durasiNilai === null) {
        echo json_encode([
            'success' => false,
            'message' => 'Durasi pemakaian wajib diisi untuk booking armada.',
        ]);
        exit;
    }

    $draftResult = saveArmadaBookingRecord($conn, $_POST, $selectedArmada, $selectedBillingUnit, 'WhatsApp', $defaultWhatsappAdminNote);

    if (!$draftResult['success']) {
        echo json_encode($draftResult);
        exit;
    }

    echo json_encode([
        'success' => true,
        'booking_code' => $draftResult['booking_code'],
        'message' => $draftResult['updated']
            ? 'Draft booking armada WhatsApp berhasil diperbarui.'
            : 'Draft booking armada WhatsApp berhasil disimpan.',
    ]);
    exit;
}

if ($requestMethod === 'POST' && ($_POST['action'] ?? '') === 'redirect_whatsapp_draft') {
    if (!$selectedArmada) {
        $bookingMessage = 'Armada yang dipilih tidak ditemukan. Silakan kembali ke halaman armada dan pilih unit kembali.';
    } else {
        $nama = trim($_POST['nama'] ?? '');
        $whatsapp = trim($_POST['whatsapp'] ?? '');
        $durasiNilai = is_numeric($_POST['durasiNilai'] ?? '') ? intval($_POST['durasiNilai']) : null;

        if ($nama === '' || $whatsapp === '') {
            $bookingMessage = 'Nama pemesan dan nomor WhatsApp wajib diisi.';
        } elseif ($durasiNilai === null) {
            $bookingMessage = 'Durasi pemakaian wajib diisi untuk booking armada.';
        } else {
            $draftResult = saveArmadaBookingRecord($conn, $_POST, $selectedArmada, $selectedBillingUnit, 'WhatsApp', $defaultWhatsappAdminNote);

            if ($draftResult['success']) {
                $waMessage = buildArmadaBookingWhatsappMessage($_POST, $draftResult['booking_code'], $selectedArmada, $selectedBillingUnit);
                header('Location: ' . whatsappUrl($contactWhatsapp, $waMessage));
                exit;
            }

            $bookingMessage = $draftResult['message'];
        }
    }
}

if ($requestMethod === 'POST' && !in_array(($_POST['action'] ?? ''), ['redirect_whatsapp_draft', 'save_whatsapp_draft'], true)) {
    if (!$selectedArmada) {
        $bookingMessage = 'Armada yang dipilih tidak ditemukan. Silakan kembali ke halaman armada dan pilih unit kembali.';
    } else {
        $nama = trim($_POST['nama'] ?? '');
        $whatsapp = trim($_POST['whatsapp'] ?? '');
        $durasiNilai = is_numeric($_POST['durasiNilai'] ?? '') ? intval($_POST['durasiNilai']) : null;

        if ($nama === '' || $whatsapp === '') {
            $bookingMessage = 'Nama pemesan dan nomor WhatsApp wajib diisi.';
        } elseif ($durasiNilai === null) {
            $bookingMessage = 'Durasi pemakaian wajib diisi untuk booking armada.';
        } else {
            $saveResult = saveArmadaBookingRecord($conn, $_POST, $selectedArmada, $selectedBillingUnit, 'Website', $defaultWhatsappAdminNote);

            if ($saveResult['success']) {
                $bookingSuccess = true;
                $createdBookingCode = $saveResult['booking_code'];
                $bookingMessage = $saveResult['updated']
                    ? "Booking armada berhasil diperbarui. Kode booking Anda: {$createdBookingCode}"
                    : "Booking armada berhasil disimpan. Kode booking Anda: {$createdBookingCode}";

                if (!empty($saveResult['is_calculated'])) {
                    $bookingMessage .= '. Estimasi total tersimpan: ' . formatRupiah($saveResult['total_harga'] ?? 0);
                }
            } else {
                $bookingMessage = $saveResult['message'];
            }
        }
    }
}

$priceLabel = $selectedArmada
    ? ($selectedArmada['harga'] > 0 ? formatRupiah($selectedArmada['harga']) : ($selectedArmada['harga_label'] ?: 'Custom'))
    : '';
$driverPackageLabel = $selectedArmada
    ? (intval($selectedArmada['driver_package_price'] ?? 0) > 0 ? '+ ' . formatRupiah($selectedArmada['driver_package_price']) : 'Konfirmasi admin')
    : '';
$priceNote = $selectedArmada ? ($selectedArmada['price_note'] ?: '') : '';
$imageUrl = $selectedArmada ? ($selectedArmada['gambar'] ?: 'https://images.unsplash.com/photo-1542362567-b07e54358753?auto=format&fit=crop&w=900&q=80') : 'https://images.unsplash.com/photo-1542362567-b07e54358753?auto=format&fit=crop&w=900&q=80';
$facilities = $selectedArmada ? array_filter(array_map('trim', explode(',', $selectedArmada['fasilitas'] ?: ''))) : [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') ?> - Booking Armada</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/booking.css">
    <link rel="stylesheet" href="assets/css/booking-armada.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<main class="booking-page page-variant-armada">
    <section class="booking-hero">
        <div class="booking-bg"></div>

        <div class="container position-relative">
            <div class="row align-items-start g-5">
                <div class="col-lg-5">
                    <div class="booking-copy">
                        <span class="page-label">Booking Armada</span>
                        <h1>Unit Sudah Dipilih, Form Pemesanan Jadi Lebih Ringkas</h1>
                        <p>
                            Halaman ini khusus untuk pemesanan dari katalog armada. Mobil langsung terkunci di form,
                            sehingga proses rental atau pemakaian acara terasa lebih profesional dan tidak tercampur
                            dengan booking layanan umum.
                        </p>

                        <div class="booking-benefits">
                            <div>
                                <strong>01</strong>
                                <span>Pilih unit terlebih dahulu dari halaman armada</span>
                            </div>
                            <div>
                                <strong>02</strong>
                                <span>Isi jadwal, lokasi penggunaan, dan durasi pemakaian</span>
                            </div>
                            <div>
                                <strong>03</strong>
                                <span>Admin cek ketersediaan unit dan kirim konfirmasi lanjutan</span>
                            </div>
                        </div>

                        <?php if ($selectedArmada): ?>
                            <div class="selection-card">
                                <div class="selection-media" style="background-image: url('<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>');">
                                    <span class="selection-tag"><?= htmlspecialchars($selectedArmada['status_badge'] ?: 'Tersedia', ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="selection-body">
                                    <h2><?= htmlspecialchars($selectedArmada['mobil'], ENT_QUOTES, 'UTF-8') ?></h2>
                                    <p><?= htmlspecialchars($selectedArmada['deskripsi'] ?: 'Armada pilihan Narasaon Travel.', ENT_QUOTES, 'UTF-8') ?></p>

                                    <div class="selection-pricing">
                                        <div>
                                            <span>Kategori layanan</span>
                                            <strong><?= htmlspecialchars($selectedService, ENT_QUOTES, 'UTF-8') ?></strong>
                                        </div>
                                        <div class="text-end">
                                            <span>Tarif dasar</span>
                                            <strong><?= htmlspecialchars(trim($priceLabel . ' ' . $priceNote), ENT_QUOTES, 'UTF-8') ?></strong>
                                        </div>
                                    </div>

                                    <div class="selection-driver-rate">
                                        <span>Biaya Include Supir</span>
                                        <strong><?= htmlspecialchars(trim($driverPackageLabel . ' ' . $priceNote), ENT_QUOTES, 'UTF-8') ?></strong>
                                    </div>

                                    <div class="selection-meta">
                                        <div>
                                            <small>Kapasitas</small>
                                            <b><?= htmlspecialchars($selectedArmada['capacity'] ?: '-', ENT_QUOTES, 'UTF-8') ?></b>
                                        </div>
                                        <div>
                                            <small>Bahan Bakar</small>
                                            <b><?= htmlspecialchars($selectedArmada['fuel'] ?: '-', ENT_QUOTES, 'UTF-8') ?></b>
                                        </div>
                                        <div>
                                            <small>Transmisi</small>
                                            <b><?= htmlspecialchars($selectedArmada['transmission'] ?: '-', ENT_QUOTES, 'UTF-8') ?></b>
                                        </div>
                                        <div>
                                            <small>Nama Paket</small>
                                            <b><?= htmlspecialchars($selectedArmada['nama'] ?: '-', ENT_QUOTES, 'UTF-8') ?></b>
                                        </div>
                                    </div>

                                    <?php if (!empty($facilities)): ?>
                                        <div class="selection-facilities">
                                            <?php foreach ($facilities as $facility): ?>
                                                <span class="selection-chip"><?= htmlspecialchars($facility, ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="booking-side-stack">
                                <div class="booking-side-card highlight">
                                    <h3>Kenapa dipisah dari booking umum?</h3>
                                    <p>Karena booking armada menekankan unit yang sudah dipilih, lama pemakaian, dan detail penggunaan kendaraan.</p>
                                </div>
                                <div class="booking-side-card">
                                    <h3>Catatan singkat</h3>
                                    <ul class="booking-side-list">
                                        <li>Unit ini tetap memerlukan konfirmasi jadwal dari admin.</li>
                                        <li>Harga akhir dapat menyesuaikan rute, lama pemakaian, dan kebutuhan tambahan.</li>
                                        <li>Jika ingin ganti unit, Anda bisa kembali ke <a href="armada.php" class="booking-inline-link">halaman armada</a>.</li>
                                    </ul>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="booking-empty-state">
                                <strong>Belum ada armada yang dipilih</strong>
                                <p>
                                    Silakan kembali ke <a href="armada.php" class="booking-inline-link">halaman armada</a>
                                    untuk memilih kendaraan yang ingin Anda booking.
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-7">
                    <?php if ($selectedArmada): ?>
                        <div class="booking-panel">
                            <div class="booking-panel-top">
                                <div>
                                    <span>Form Pemesanan</span>
                                    <h2>Data Booking Armada</h2>
                                </div>
                                <div class="booking-status"><?= htmlspecialchars($selectedService, ENT_QUOTES, 'UTF-8') ?></div>
                            </div>

                            <?php if ($bookingMessage): ?>
                                <div class="alert alert-<?= $bookingSuccess ? 'success' : 'danger' ?> mb-3">
                                    <?= htmlspecialchars($bookingMessage, ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($bookingSuccess && $createdBookingCode !== ''): ?>
                                <div class="dynamic-note active mb-3">
                                    Simpan kode booking Anda dan gunakan untuk cek status di
                                    <a href="lacak-booking.php?kode=<?= urlencode($createdBookingCode) ?>" class="booking-inline-link">halaman lacak booking</a>.
                                </div>
                            <?php endif; ?>

                            <form id="armadaBookingForm"
                                  method="post"
                                  data-admin-whatsapp="<?= htmlspecialchars(normalizePhoneNumber($contactWhatsapp), ENT_QUOTES, 'UTF-8') ?>"
                                  data-armada-name="<?= htmlspecialchars($selectedArmada['mobil'], ENT_QUOTES, 'UTF-8') ?>"
                                  data-armada-service="<?= htmlspecialchars($selectedService, ENT_QUOTES, 'UTF-8') ?>"
                                  data-armada-price="<?= htmlspecialchars(trim($priceLabel . ' ' . $priceNote), ENT_QUOTES, 'UTF-8') ?>"
                                  data-armada-price-amount="<?= intval($selectedArmada['harga'] ?? 0) ?>"
                                  data-armada-driver-price="<?= htmlspecialchars(trim($driverPackageLabel . ' ' . $priceNote), ENT_QUOTES, 'UTF-8') ?>"
                                  data-armada-driver-price-amount="<?= intval($selectedArmada['driver_package_price'] ?? 0) ?>"
                                  data-armada-price-note="<?= htmlspecialchars($priceNote, ENT_QUOTES, 'UTF-8') ?>"
                                  data-armada-billing-unit="<?= htmlspecialchars($selectedBillingUnit, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="draftBookingCode" id="draftBookingCode" value="<?= oldValue('draftBookingCode') ?>">
                                <input type="hidden" name="armada_id" value="<?= intval($selectedArmada['id']) ?>">
                                <input type="hidden" name="selected_mobil" value="<?= htmlspecialchars($selectedArmada['mobil'], ENT_QUOTES, 'UTF-8') ?>">

                                <div class="service-picker service-picker-locked">
                                    <label class="form-label">Unit Terpilih</label>
                                    <div class="locked-selection">
                                        <strong><?= htmlspecialchars($selectedArmada['mobil'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <span><?= htmlspecialchars($selectedService, ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars(trim($priceLabel . ' ' . $priceNote), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <small class="field-hint">Unit sudah dipilih dari halaman armada dan tidak perlu dipilih ulang.</small>
                                </div>

                                <div class="dynamic-note active" id="armadaDynamicNote">
                                    <?= htmlspecialchars($armadaNote, ENT_QUOTES, 'UTF-8') ?>
                                </div>

                                <div class="driver-package-head">
                                    <label class="form-label">Pilih Opsi Armada</label>
                                    <small>Pilih tarif dasar tanpa supir atau tambah include supir yang akan dijumlahkan ke estimasi total.</small>
                                </div>

                                <div class="driver-package-grid">
                                    <label class="driver-package-card<?= !$includeDriverSelected ? ' is-active' : '' ?>">
                                        <input type="radio" name="include_driver" value="0" <?= !$includeDriverSelected ? 'checked' : '' ?>>
                                        <span>Tanpa Supir</span>
                                        <strong><?= htmlspecialchars(trim($priceLabel . ' ' . $priceNote), ENT_QUOTES, 'UTF-8') ?></strong>
                                        <small>Cocok untuk lepas kunci atau penggunaan tanpa pengemudi dari travel.</small>
                                    </label>
                                    <label class="driver-package-card<?= $includeDriverSelected ? ' is-active' : '' ?>">
                                        <input type="radio" name="include_driver" value="1" <?= $includeDriverSelected ? 'checked' : '' ?>>
                                        <span>Include Supir</span>
                                        <strong><?= htmlspecialchars(trim($driverPackageLabel . ' ' . $priceNote), ENT_QUOTES, 'UTF-8') ?></strong>
                                        <small>Biaya ini dijumlahkan ke tarif dasar lalu dikalikan sesuai durasi pemakaian.</small>
                                    </label>
                                </div>

                                <div class="row g-3 mt-2">
                                    <div class="col-md-6">
                                        <label class="form-label">Nama Pemesan</label>
                                        <input type="text" id="nama" name="nama" class="form-control form-control-custom" placeholder="Nama lengkap" value="<?= oldValue('nama') ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Nomor WhatsApp</label>
                                        <input type="text" id="whatsapp" name="whatsapp" class="form-control form-control-custom" placeholder="08xxxxxxxxxx" value="<?= oldValue('whatsapp') ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Tanggal Mulai</label>
                                        <input type="date" id="tanggal" name="tanggal" class="form-control form-control-custom" value="<?= oldValue('tanggal') ?>">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Jam Mulai</label>
                                        <input type="time" id="jam" name="jam" class="form-control form-control-custom" value="<?= oldValue('jam') ?>">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Lokasi Penjemputan / Pengambilan</label>
                                        <input type="text" id="lokasiJemput" name="lokasiJemput" class="form-control form-control-custom" placeholder="Contoh: Bandara Silangit / hotel / rumah" value="<?= oldValue('lokasiJemput') ?>">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label" id="labelTujuan"><?= htmlspecialchars($areaLabel, ENT_QUOTES, 'UTF-8') ?></label>
                                        <input type="text" id="tujuan" name="tujuan" class="form-control form-control-custom" placeholder="<?= htmlspecialchars($areaPlaceholder, ENT_QUOTES, 'UTF-8') ?>" value="<?= oldValue('tujuan') ?>">
                                    </div>

                                    <div class="col-md-12">
                                        <div class="duration-grid">
                                            <div>
                                                <label class="form-label" id="labelDurasi"><?= htmlspecialchars($durationLabel, ENT_QUOTES, 'UTF-8') ?></label>
                                                <input type="number" id="durasiNilai" name="durasiNilai" class="form-control form-control-custom" placeholder="Contoh: 2" min="1" value="<?= oldValue('durasiNilai') ?>">
                                            </div>
                                            <div>
                                                <label class="form-label">Satuan</label>
                                                <select id="durasiUnit" name="durasiUnit" class="form-select form-control-custom">
                                                    <option value="Hari" <?= $defaultDurationUnit === 'Hari' ? 'selected' : '' ?>>Hari</option>
                                                    <option value="Jam" <?= $defaultDurationUnit === 'Jam' ? 'selected' : '' ?>>Jam</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-12">
                                        <div class="armada-estimate-card <?= $pricingEstimate && $pricingEstimate['is_calculated'] ? 'is-ready' : 'is-pending' ?>" id="armadaPriceEstimate">
                                            <span>Estimasi Total Booking</span>
                                            <strong data-estimate-total><?= htmlspecialchars($estimateHeadline, ENT_QUOTES, 'UTF-8') ?></strong>
                                            <small data-estimate-summary><?= htmlspecialchars($estimateSummary, ENT_QUOTES, 'UTF-8') ?></small>
                                            <em data-estimate-base><?= htmlspecialchars($estimateBaseLabel, ENT_QUOTES, 'UTF-8') ?></em>
                                        </div>
                                    </div>

                                    <div class="col-md-12">
                                        <label class="form-label">Catatan Tambahan</label>
                                        <textarea id="catatan" name="catatan" class="form-control form-control-custom" rows="4" placeholder="Contoh: butuh driver, titik antar tambahan, dekorasi, rundown acara"><?= oldValue('catatan') ?></textarea>
                                    </div>
                                </div>

                                <div class="booking-actions">
                                    <button type="submit" class="btn btn-main">
                                        Booking Lewat Web
                                    </button>
                                    <button type="submit" class="btn btn-wa" id="btnWhatsapp" name="action" value="redirect_whatsapp_draft">
                                        Kirim ke WhatsApp
                                    </button>
                                </div>
                            </form>

                            <div class="booking-preview" id="armadaBookingPreview">
                                <strong>Ringkasan Booking Armada</strong>
                                <p>Ringkasan booking akan muncul setelah Anda mengisi form.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="booking-panel booking-panel-empty">
                            <div class="booking-panel-top">
                                <div>
                                    <span>Booking Armada</span>
                                    <h2>Pilih Unit Terlebih Dahulu</h2>
                                </div>
                                <div class="booking-status">Menunggu Pilihan Armada</div>
                            </div>

                            <div class="booking-preview">
                                <strong>Armada belum tersedia di form</strong>
                                <p>
                                    Buka <a href="armada.php">halaman armada</a>, pilih unit yang diinginkan,
                                    lalu klik tombol pemesanan dari kartu armada tersebut.
                                </p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="booking-service-strip">
                <div>
                    <span>&#128663;</span>
                    <strong>Unit Terkunci</strong>
                    <small>Mobil langsung mengikuti pilihan dari katalog armada</small>
                </div>
                <div>
                    <span>&#128197;</span>
                    <strong>Durasi Jelas</strong>
                    <small>Lebih fokus ke lama pemakaian dan jadwal mulai</small>
                </div>
                <div>
                    <span>&#128205;</span>
                    <strong>Rute Singkat</strong>
                    <small>Isi lokasi pengambilan dan area penggunaan utama</small>
                </div>
                <div>
                    <span>&#128188;</span>
                    <strong>Konfirmasi Cepat</strong>
                    <small>Admin tinggal cek unit, harga, dan ketersediaan</small>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<div class="toast-custom" id="toastCustom">
    Silakan lengkapi nama, WhatsApp, dan durasi pemakaian.
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>
<script src="assets/js/booking-armada.js"></script>
</body>
</html>
