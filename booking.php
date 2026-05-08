<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/site.php';

$siteSettings = loadSiteSettings($conn);
$siteName = siteSetting($siteSettings, 'site_name', 'Narasaon Travel');
$contactWhatsapp = siteSetting($siteSettings, 'contact_whatsapp', '6281234567890');

$allowedServices = [
    'Antar Jemput Bandara',
    'Perjalanan Danau Toba',
    'Mobil Pengantin / Pesta',
];

$requestedService = trim($_GET['service'] ?? '');
$requestedMobil = trim($_GET['mobil'] ?? '');
$requestedArmada = isset($_GET['armada']) ? intval($_GET['armada']) : 0;
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (
    $requestMethod !== 'POST'
    && (
        $requestedService === 'Rental / Carter Mobil'
        || $requestedMobil !== ''
        || $requestedArmada > 0
    )
) {
    $redirectParams = [];

    if ($requestedArmada > 0) {
        $redirectParams['armada'] = $requestedArmada;
    }

    if ($requestedMobil !== '') {
        $redirectParams['mobil'] = $requestedMobil;
    }

    $redirectUrl = 'booking-armada.php';

    if (!empty($redirectParams)) {
        $redirectUrl .= '?' . http_build_query($redirectParams);
    }

    header('Location: ' . $redirectUrl);
    exit;
}

$bookingMessage = '';
$bookingSuccess = false;
$createdBookingCode = '';
$selectedService = $_POST['layanan'] ?? $requestedService;
$selectedService = in_array($selectedService, $allowedServices, true) ? $selectedService : '';
$defaultWhatsappAdminNote = 'Draft booking dari tombol WhatsApp website. Menunggu follow-up admin di chat WhatsApp.';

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

function payloadValueText($payload, $key, $fallback = '-') {
    $value = trim((string) ($payload[$key] ?? ''));
    return $value !== '' ? $value : $fallback;
}

function buildServiceBookingWhatsappMessage($payload, $bookingCode) {
    $scheduleText = trim(payloadValueText($payload, 'tanggal', '') . ' ' . payloadValueText($payload, 'jam', ''));
    $scheduleText = $scheduleText !== '' ? $scheduleText : '-';

    return "Halo Admin Narasaon Travel, saya ingin melakukan booking layanan.\n\n"
        . "*Kode Booking:* {$bookingCode}\n"
        . "*Jenis Layanan:* " . payloadValueText($payload, 'layanan') . "\n"
        . "*Nama:* " . payloadValueText($payload, 'nama') . "\n"
        . "*WhatsApp:* " . payloadValueText($payload, 'whatsapp') . "\n"
        . "*Tanggal:* " . payloadValueText($payload, 'tanggal') . "\n"
        . "*Jam:* " . payloadValueText($payload, 'jam') . "\n"
        . "*Lokasi Jemput:* " . payloadValueText($payload, 'lokasiJemput') . "\n"
        . "*Tujuan:* " . payloadValueText($payload, 'tujuan') . "\n"
        . "*Jumlah Penumpang:* " . payloadValueText($payload, 'jumlahPenumpang') . "\n"
        . "*Jumlah Barang:* " . payloadValueText($payload, 'jumlahBarang') . "\n"
        . "*Durasi/Kebutuhan:* " . payloadValueText($payload, 'durasi') . "\n"
        . "*Catatan:* " . payloadValueText($payload, 'catatan') . "\n\n"
        . "Mohon info ketersediaan jadwal, unit yang cocok, dan estimasi biayanya.";
}

function saveServiceBookingRecord($conn, $payload, $sourceHint = 'Website', $defaultWhatsappAdminNote = null) {
    $draftBookingCode = trim((string) ($payload['draftBookingCode'] ?? ''));
    $existingBooking = $draftBookingCode !== '' ? findBookingByCodeLocal($conn, $draftBookingCode) : null;

    $layanan = trim((string) ($payload['layanan'] ?? ''));
    $nama = trim((string) ($payload['nama'] ?? ''));
    $whatsapp = trim((string) ($payload['whatsapp'] ?? ''));
    $tanggal = !empty($payload['tanggal']) ? $payload['tanggal'] : null;
    $jam = !empty($payload['jam']) ? $payload['jam'] : null;
    $lokasiJemput = trim((string) ($payload['lokasiJemput'] ?? ''));
    $tujuan = trim((string) ($payload['tujuan'] ?? ''));
    $jumlahPenumpang = is_numeric($payload['jumlahPenumpang'] ?? '') ? intval($payload['jumlahPenumpang']) : null;
    $jumlahBarang = is_numeric($payload['jumlahBarang'] ?? '') ? intval($payload['jumlahBarang']) : null;
    $durasi = trim((string) ($payload['durasi'] ?? ''));
    $durasi = $durasi !== '' ? $durasi : null;
    $catatan = trim((string) ($payload['catatan'] ?? ''));
    $catatan = $catatan !== '' ? $catatan : null;
    $jenisMobil = '';

    $source = $sourceHint;
    if ($existingBooking && trim((string) ($existingBooking['sumber'] ?? '')) === 'WhatsApp') {
        $source = 'WhatsApp';
    }

    $adminNote = trim((string) ($existingBooking['admin_note'] ?? ''));
    if ($adminNote === '' && $source === 'WhatsApp' && $defaultWhatsappAdminNote) {
        $adminNote = $defaultWhatsappAdminNote;
    }
    $adminNote = $adminNote !== '' ? $adminNote : null;

    if ($existingBooking) {
        $stmt = $conn->prepare('UPDATE bookings SET layanan = ?, nama = ?, whatsapp = ?, tanggal = ?, jam = ?, lokasi_jemput = ?, tujuan = ?, jumlah_penumpang = ?, jumlah_barang = ?, jenis_mobil = ?, durasi = ?, sumber = ?, catatan = ?, admin_note = ? WHERE id = ?');

        if (!$stmt) {
            return [
                'success' => false,
                'message' => 'Gagal menyiapkan update booking.',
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
            $durasi,
            $source,
            $catatan,
            $adminNote,
            $existingBooking['id'],
        ];

        bindAllParamsAsString($stmt, $params);

        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();

            return [
                'success' => false,
                'message' => 'Gagal memperbarui booking: ' . $message,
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
    $stmt = $conn->prepare('INSERT INTO bookings (kode_booking, layanan, nama, whatsapp, tanggal, jam, lokasi_jemput, tujuan, jumlah_penumpang, jumlah_barang, jenis_mobil, durasi, sumber, catatan, admin_note) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');

    if (!$stmt) {
        return [
            'success' => false,
            'message' => 'Gagal menyiapkan query booking.',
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
        $durasi,
        $source,
        $catatan,
        $adminNote,
    ];

    bindAllParamsAsString($stmt, $params);

    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();

        return [
            'success' => false,
            'message' => 'Gagal menyimpan booking: ' . $message,
        ];
    }

    $stmt->close();

    return [
        'success' => true,
        'booking_code' => $kodeBooking,
        'updated' => false,
    ];
}

if ($requestMethod === 'POST' && ($_POST['action'] ?? '') === 'save_whatsapp_draft') {
    header('Content-Type: application/json; charset=UTF-8');

    $layanan = trim($_POST['layanan'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $whatsapp = trim($_POST['whatsapp'] ?? '');

    if (!in_array($layanan, $allowedServices, true)) {
        echo json_encode([
            'success' => false,
            'message' => 'Jenis layanan tidak valid. Silakan pilih salah satu layanan yang tersedia.',
        ]);
        exit;
    }

    if ($nama === '' || $whatsapp === '') {
        echo json_encode([
            'success' => false,
            'message' => 'Nama pemesan dan nomor WhatsApp wajib diisi.',
        ]);
        exit;
    }

    $draftResult = saveServiceBookingRecord($conn, $_POST, 'WhatsApp', $defaultWhatsappAdminNote);

    if (!$draftResult['success']) {
        echo json_encode($draftResult);
        exit;
    }

    echo json_encode([
        'success' => true,
        'booking_code' => $draftResult['booking_code'],
        'message' => $draftResult['updated']
            ? 'Draft booking WhatsApp berhasil diperbarui.'
            : 'Draft booking WhatsApp berhasil disimpan.',
    ]);
    exit;
}

if ($requestMethod === 'POST' && ($_POST['action'] ?? '') === 'redirect_whatsapp_draft') {
    $layanan = trim($_POST['layanan'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $whatsapp = trim($_POST['whatsapp'] ?? '');

    if (!in_array($layanan, $allowedServices, true)) {
        $bookingMessage = 'Jenis layanan tidak valid. Silakan pilih salah satu layanan yang tersedia.';
    } elseif ($nama === '' || $whatsapp === '') {
        $bookingMessage = 'Nama pemesan dan nomor WhatsApp wajib diisi.';
    } else {
        $draftResult = saveServiceBookingRecord($conn, $_POST, 'WhatsApp', $defaultWhatsappAdminNote);

        if ($draftResult['success']) {
            $waMessage = buildServiceBookingWhatsappMessage($_POST, $draftResult['booking_code']);
            header('Location: ' . whatsappUrl($contactWhatsapp, $waMessage));
            exit;
        }

        $bookingMessage = $draftResult['message'];
    }
}

if ($requestMethod === 'POST' && !in_array(($_POST['action'] ?? ''), ['redirect_whatsapp_draft', 'save_whatsapp_draft'], true)) {
    $layanan = trim($_POST['layanan'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $whatsapp = trim($_POST['whatsapp'] ?? '');

    if (!in_array($layanan, $allowedServices, true)) {
        $bookingMessage = 'Jenis layanan tidak valid. Silakan pilih salah satu layanan yang tersedia.';
    } elseif ($nama === '' || $whatsapp === '') {
        $bookingMessage = 'Nama pemesan dan nomor WhatsApp wajib diisi.';
    } else {
        $saveResult = saveServiceBookingRecord($conn, $_POST, 'Website', $defaultWhatsappAdminNote);

        if ($saveResult['success']) {
            $bookingSuccess = true;
            $createdBookingCode = $saveResult['booking_code'];
            $bookingMessage = $saveResult['updated']
                ? "Booking berhasil diperbarui. Kode booking Anda: {$createdBookingCode}"
                : "Booking berhasil disimpan. Kode booking Anda: {$createdBookingCode}";
        } else {
            $bookingMessage = $saveResult['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') ?> - Booking Layanan</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/booking.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<main class="booking-page page-variant-service">
    <section class="booking-hero">
        <div class="booking-bg"></div>

        <div class="container position-relative">
            <div class="row align-items-center g-5">
                <div class="col-lg-5">
                    <div class="booking-copy">
                        <span class="page-label">Booking Layanan</span>
                        <h1>Pemesanan Lebih Tepat untuk Bandara, Wisata, dan Acara</h1>
                        <p>
                            Form ini dibuat untuk kebutuhan layanan umum. Anda cukup isi layanan, jadwal,
                            jumlah penumpang, dan barang bawaan. Tim admin akan menyesuaikan unit yang paling cocok.
                        </p>

                        <div class="booking-benefits">
                            <div>
                                <strong>01</strong>
                                <span>Tentukan jenis layanan dan jadwal perjalanan</span>
                            </div>
                            <div>
                                <strong>02</strong>
                                <span>Isi jumlah penumpang dan barang bawaan secara singkat</span>
                            </div>
                            <div>
                                <strong>03</strong>
                                <span>Admin bantu tentukan unit dan konfirmasi biaya</span>
                            </div>
                        </div>

                        <div class="copy-actions">
                            <a href="armada.php" class="btn btn-outline-custom">Lihat Armada</a>
                            <a href="<?= htmlspecialchars(whatsappUrl($contactWhatsapp), ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-soft">Konsultasi Admin</a>
                        </div>

                        <div class="support-card">
                            <div class="support-icon">INFO</div>
                            <div>
                                <strong>Sudah memilih mobil tertentu?</strong>
                                <span>Gunakan booking armada agar unit yang dipilih langsung tercatat di form pemesanan.</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="booking-panel">
                        <div class="booking-panel-top">
                            <div>
                                <span>Form Pemesanan</span>
                                <h2>Data Layanan Umum</h2>
                            </div>
                            <div class="booking-status">Bandara, Wisata, Acara</div>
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

                        <form id="bookingForm" method="post" data-admin-whatsapp="<?= htmlspecialchars(normalizePhoneNumber($contactWhatsapp), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="draftBookingCode" id="draftBookingCode" value="<?= oldValue('draftBookingCode') ?>">
                            <div class="service-picker">
                                <label class="form-label">Pilih Jenis Layanan</label>
                                <select id="layanan" name="layanan" class="form-select form-control-custom" required>
                                    <option value="">Pilih layanan</option>
                                    <option value="Antar Jemput Bandara" <?= $selectedService === 'Antar Jemput Bandara' ? 'selected' : '' ?>>Antar Jemput Bandara</option>
                                    <option value="Perjalanan Danau Toba" <?= $selectedService === 'Perjalanan Danau Toba' ? 'selected' : '' ?>>Perjalanan Danau Toba</option>
                                    <option value="Mobil Pengantin / Pesta" <?= $selectedService === 'Mobil Pengantin / Pesta' ? 'selected' : '' ?>>Mobil Pengantin / Pesta</option>
                                </select>
                                <small class="field-hint">Untuk rental mobil dengan unit tertentu, silakan pilih kendaraan dari halaman Armada.</small>
                            </div>

                            <div class="dynamic-note" id="dynamicNote">
                                Silakan pilih layanan terlebih dahulu agar kebutuhan form menyesuaikan jenis pemesanan Anda.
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
                                    <label class="form-label">Tanggal</label>
                                    <input type="date" id="tanggal" name="tanggal" class="form-control form-control-custom" value="<?= oldValue('tanggal') ?>">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Jam</label>
                                    <input type="time" id="jam" name="jam" class="form-control form-control-custom" value="<?= oldValue('jam') ?>">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" id="labelJemput">Lokasi Jemput</label>
                                    <input type="text" id="lokasiJemput" name="lokasiJemput" class="form-control form-control-custom" placeholder="Contoh: Bandara Silangit" value="<?= oldValue('lokasiJemput') ?>">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" id="labelTujuan">Tujuan</label>
                                    <input type="text" id="tujuan" name="tujuan" class="form-control form-control-custom" placeholder="Contoh: Balige / Parapat" value="<?= oldValue('tujuan') ?>">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Jumlah Penumpang</label>
                                    <input type="number" id="jumlahPenumpang" name="jumlahPenumpang" class="form-control form-control-custom" placeholder="Contoh: 4" min="1" value="<?= oldValue('jumlahPenumpang') ?>">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" id="labelBarang">Jumlah Barang / Koper</label>
                                    <input type="number" id="jumlahBarang" name="jumlahBarang" class="form-control form-control-custom" placeholder="Contoh: 3" min="0" value="<?= oldValue('jumlahBarang') ?>">
                                </div>

                                <div class="col-md-12">
                                    <label class="form-label" id="labelDurasi">Durasi / Kebutuhan</label>
                                    <input type="text" id="durasi" name="durasi" class="form-control form-control-custom" placeholder="Contoh: sekali jalan / pulang-pergi / 2 hari 1 malam" value="<?= oldValue('durasi') ?>">
                                </div>

                                <div class="col-md-12">
                                    <label class="form-label">Catatan Tambahan</label>
                                    <textarea id="catatan" name="catatan" class="form-control form-control-custom" rows="4" placeholder="Contoh: ada bayi, koper besar, jam acara, kebutuhan khusus"><?= oldValue('catatan') ?></textarea>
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

                        <div class="booking-preview" id="bookingPreview">
                            <strong>Ringkasan Booking</strong>
                            <p>Data booking akan muncul setelah Anda mengisi form.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="booking-service-strip">
                <div>
                    <span>&#9992;</span>
                    <strong>Bandara</strong>
                    <small>Fokus ke rute, penumpang, dan koper</small>
                </div>
                <div>
                    <span>&#127966;</span>
                    <strong>Danau Toba</strong>
                    <small>Trip wisata dan perjalanan keluarga</small>
                </div>
                <div>
                    <span>&#128141;</span>
                    <strong>Acara</strong>
                    <small>Pesta, pengantin, dan kebutuhan seremonial</small>
                </div>
                <div>
                    <span>&#128663;</span>
                    <strong>Armada</strong>
                    <small>Booking unit dilakukan terpisah dari katalog armada</small>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<div class="toast-custom" id="toastCustom">
    Silakan lengkapi data utama sebelum mengirim booking.
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>
<script src="assets/js/booking.js"></script>
</body>
</html>
