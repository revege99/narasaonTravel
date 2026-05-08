<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/site.php';
require_once __DIR__ . '/auth.php';

requireAdminLogin();

function adminSetFlash($message, $type = 'success') {
    $_SESSION['admin_flash'] = [
        'message' => $message,
        'type' => $type,
    ];
}

function adminPullFlash() {
    $flash = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    return $flash;
}

function adminRedirectToTab($tab, $params = []) {
    $query = array_merge(['tab' => $tab], $params);
    header('Location: dashboard.php?' . http_build_query($query));
    exit;
}

function dashboardTabUrl($tab, $params = []) {
    return 'dashboard.php?' . http_build_query(array_merge(['tab' => $tab], $params));
}

function bookingFilterKeys() {
    return ['q', 'status', 'payment_status', 'service', 'source', 'date_from', 'date_to'];
}

function collectBookingFilters($source) {
    $filters = [];

    foreach (bookingFilterKeys() as $key) {
        $value = trim((string) ($source[$key] ?? ''));
        if ($value !== '') {
            $filters[$key] = $value;
        }
    }

    return $filters;
}

function bindDynamicParams($stmt, $types, $params) {
    if ($types === '' || empty($params)) {
        return true;
    }

    $bindParams = [$types];

    foreach (array_keys($params) as $index) {
        $bindParams[] = &$params[$index];
    }

    return call_user_func_array([$stmt, 'bind_param'], $bindParams);
}

function postText($key, $default = '') {
    return trim($_POST[$key] ?? $default);
}

function postNullableText($key) {
    $value = trim((string) ($_POST[$key] ?? ''));
    return $value === '' ? null : $value;
}

function postInt($key, $default = 0) {
    return is_numeric($_POST[$key] ?? null) ? intval($_POST[$key]) : $default;
}

function postMoney($key, $default = 0) {
    $raw = preg_replace('/[^0-9]/', '', (string) ($_POST[$key] ?? ''));
    return $raw === '' ? $default : intval($raw);
}

function postCheckbox($key) {
    return isset($_POST[$key]) ? 1 : 0;
}

function findArmadaById($conn, $id) {
    if ($id <= 0) {
        return null;
    }

    $stmt = $conn->prepare('SELECT * FROM paket WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $item;
}

function findServicePackageById($conn, $id) {
    if ($id <= 0) {
        return null;
    }

    $stmt = $conn->prepare('SELECT * FROM service_packages WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $item;
}

function findTestimonialById($conn, $id) {
    if ($id <= 0) {
        return null;
    }

    $stmt = $conn->prepare('SELECT * FROM testimonials WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $item;
}

function findBankAccountById($conn, $id) {
    if ($id <= 0) {
        return null;
    }

    $stmt = $conn->prepare('SELECT * FROM bank_accounts WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $item;
}

function findBookingById($conn, $id) {
    if ($id <= 0) {
        return null;
    }

    $stmt = $conn->prepare('SELECT b.*, p.nama AS armada_nama, p.mobil AS armada_label, p.minimal_dp AS armada_minimal_dp FROM bookings b LEFT JOIN paket p ON p.id = b.armada_id WHERE b.id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $item;
}

function resolveBookingVehicleLabel($booking) {
    $vehicle = trim((string) ($booking['jenis_mobil'] ?? ''));
    if ($vehicle !== '') {
        return $vehicle;
    }

    $armadaLabel = trim((string) ($booking['armada_label'] ?? ''));
    if ($armadaLabel !== '') {
        return $armadaLabel;
    }

    $armadaName = trim((string) ($booking['armada_nama'] ?? ''));
    if ($armadaName !== '') {
        return $armadaName;
    }

    return '';
}

function bookingDriverPackageLabel($booking) {
    return !empty($booking['include_driver']) ? 'Include Supir' : 'Tanpa Supir';
}

function bookingHasVehiclePackage($booking) {
    if (intval($booking['armada_id'] ?? 0) > 0) {
        return true;
    }

    return resolveBookingVehicleLabel($booking) !== '';
}

function bookingDriverPackageDisplayLabel($booking) {
    return bookingHasVehiclePackage($booking) ? bookingDriverPackageLabel($booking) : 'Tidak digunakan';
}

function bookingVehicleMetaLabel($booking) {
    $vehicleLabel = resolveBookingVehicleLabel($booking);
    $vehicleLabel = $vehicleLabel !== '' ? $vehicleLabel : 'Unit disesuaikan';

    if (!bookingHasVehiclePackage($booking)) {
        return $vehicleLabel;
    }

    return $vehicleLabel . ' | ' . bookingDriverPackageLabel($booking);
}

function adminActionIcon($type) {
    $icons = [
        'detail' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.75-6.75 10-6.75S22 12 22 12s-3.75 6.75-10 6.75S2 12 2 12Z" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"/><circle cx="12" cy="12" r="3.2" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"/></svg>',
        'edit' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 17.75V20.5h2.75L18.3 8.45a1.95 1.95 0 0 0 0-2.75l-.5-.5a1.95 1.95 0 0 0-2.75 0L3.5 17.75Z" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"/><path d="m14.95 5.95 3.1 3.1" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"/></svg>',
        'delete' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 6h15" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"/><path d="M9 6V4.8c0-.66.54-1.2 1.2-1.2h3.6c.66 0 1.2.54 1.2 1.2V6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"/><path d="M7 6l.9 12.1c.07.93.84 1.65 1.77 1.65h4.66c.93 0 1.7-.72 1.77-1.65L17 6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"/><path d="M10.2 10.1v6M13.8 10.1v6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"/></svg>',
        'whatsapp' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11.65A8.35 8.35 0 0 1 7.8 19l-4.05 1.1 1.08-3.95A8.35 8.35 0 1 1 20 11.65Z" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"/><path d="M9.3 9c.17-.36.36-.42.67-.42h.48c.25 0 .44.06.59.42l.53 1.35c.12.28.1.48-.08.69l-.45.58c-.13.15-.14.3-.03.46.42.7.95 1.28 1.68 1.72.16.09.31.08.46-.03l.63-.47c.21-.16.42-.18.68-.06l1.22.5c.35.15.42.34.42.59v.49c0 .3-.1.52-.39.68-.52.28-1.18.34-1.87.17-.96-.23-1.95-.84-2.94-1.84s-1.6-1.98-1.83-2.94c-.17-.69-.11-1.35.17-1.89Z" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"/></svg>',
    ];

    return $icons[$type] ?? '';
}

function resolveBookingMinimalDp($booking) {
    $minimalDp = intval($booking['armada_minimal_dp'] ?? 0);
    $totalHarga = max(0, intval($booking['total_harga'] ?? 0));

    if ($minimalDp > 0 && $totalHarga > 0) {
        return min($minimalDp, $totalHarga);
    }

    return max(0, $minimalDp);
}

function buildBookingWhatsappMessage($booking, $siteName, $mode = 'general') {
    $customer = trim((string) ($booking['nama'] ?? '')) ?: 'Bapak/Ibu';
    $code = trim((string) ($booking['kode_booking'] ?? '')) ?: '-';
    $service = trim((string) ($booking['layanan'] ?? '')) ?: '-';
    $vehicle = resolveBookingVehicleLabel($booking);
    $date = formatBookingDateTime($booking['tanggal'] ?? null, $booking['jam'] ?? null);
    $pickup = trim((string) ($booking['lokasi_jemput'] ?? ''));
    $destination = trim((string) ($booking['tujuan'] ?? ''));
    $status = trim((string) ($booking['status'] ?? ''));
    $paymentStatus = trim((string) ($booking['payment_status'] ?? ''));
    $totalHarga = max(0, intval($booking['total_harga'] ?? 0));
    $sisaPembayaran = max(0, intval($booking['sisa_pembayaran'] ?? 0));
    $minimalDp = resolveBookingMinimalDp($booking);

    $lines = [
        'Halo ' . $customer . ',',
        '',
        '*Detail Booking*',
        '- Kode Booking: ' . $code,
        '- Layanan: ' . $service,
    ];

    if ($vehicle !== '') {
        $lines[] = '- Unit: ' . $vehicle;
    }

    if (bookingHasVehiclePackage($booking)) {
        $lines[] = '- Paket: ' . bookingDriverPackageLabel($booking);
    }

    if ($date !== '-') {
        $lines[] = '- Jadwal: ' . $date;
    }

    if ($pickup !== '') {
        $lines[] = '- Titik Jemput: ' . $pickup;
    }

    if ($destination !== '') {
        $lines[] = '- Tujuan: ' . $destination;
    }

    if ($totalHarga > 0) {
        $lines[] = '- Total Booking: ' . formatRupiah($totalHarga);
    }

    if ($mode === 'dp') {
        $lines[] = '';
        $lines[] = '*Instruksi Pembayaran DP*';
        $lines[] = '- Status Booking: ' . ($status !== '' ? $status : 'Menunggu Konfirmasi');

        if ($minimalDp > 0) {
            $lines[] = '- Minimal DP: ' . formatRupiah($minimalDp);

            if ($totalHarga > 0) {
                $lines[] = '- Estimasi Sisa Pelunasan: ' . formatRupiah(max($totalHarga - $minimalDp, 0));
            }
        } else {
            $lines[] = '- Minimal DP: Akan kami konfirmasi di chat ini.';
        }

        $lines[] = '- Kirim bukti pembayaran setelah transfer.';
        $lines[] = '- Balas chat ini jika ada perubahan jadwal atau kebutuhan tambahan.';
    } elseif ($mode === 'full') {
        $lines[] = '';
        $lines[] = '*Instruksi Pelunasan*';
        $lines[] = '- Status Pembayaran: ' . ($paymentStatus !== '' ? $paymentStatus : 'Menunggu Pembayaran');

        if ($sisaPembayaran > 0) {
            $lines[] = '- Nominal Pelunasan: ' . formatRupiah($sisaPembayaran);
        } elseif ($totalHarga > 0) {
            $lines[] = '- Nominal Pelunasan: ' . formatRupiah($totalHarga);
        } else {
            $lines[] = '- Nominal Pelunasan: Akan kami konfirmasi di chat ini.';
        }

        $lines[] = '- Kirim bukti pembayaran setelah transfer.';
        $lines[] = '- Status booking akan kami update setelah pembayaran kami cek.';
    } else {
        $lines[] = '';
        $lines[] = '*Tindak Lanjut Admin*';
        $lines[] = '- Status Booking: ' . ($status !== '' ? $status : 'Menunggu Konfirmasi');
        $lines[] = '- Status Pembayaran: ' . ($paymentStatus !== '' ? $paymentStatus : 'Menunggu Pembayaran');
        $lines[] = '- Admin ' . $siteName . ' siap membantu proses booking Anda.';
    }

    $lines[] = '';
    $lines[] = 'Admin ' . $siteName;

    return implode("\n", $lines);
}

function buildPaymentMessage($booking, $mode = 'dp', $siteName = 'Narasaon Travel', $bankAccounts = []) {
    $customer = trim((string) ($booking['nama'] ?? '')) ?: 'Bapak/Ibu';
    $code = trim((string) ($booking['kode_booking'] ?? '')) ?: '-';
    $service = trim((string) ($booking['layanan'] ?? '')) ?: '-';
    $vehicle = resolveBookingVehicleLabel($booking);
    $date = formatBookingDateTime($booking['tanggal'] ?? null, $booking['jam'] ?? null);
    $status = trim((string) ($booking['status'] ?? ''));
    $paymentStatus = trim((string) ($booking['payment_status'] ?? ''));
    $totalHarga = max(0, intval($booking['total_harga'] ?? 0));
    $sisaPembayaran = max(0, intval($booking['sisa_pembayaran'] ?? 0));
    $minimalDp = resolveBookingMinimalDp($booking);

    $lines = [
        'Halo ' . $customer . ',',
        '',
        '*Detail Booking*',
        '- Kode Booking: ' . $code,
        '- Layanan: ' . $service,
    ];

    if ($vehicle !== '') {
        $lines[] = '- Unit: ' . $vehicle;
    }

    if (bookingHasVehiclePackage($booking)) {
        $lines[] = '- Paket: ' . bookingDriverPackageLabel($booking);
    }

    if ($date !== '-') {
        $lines[] = '- Jadwal: ' . $date;
    }

    if ($totalHarga > 0) {
        $lines[] = '- Total Booking: ' . formatRupiah($totalHarga);
    }

    $lines[] = '';
    $lines[] = $mode === 'full' ? '*Instruksi Pelunasan*' : '*Instruksi Pembayaran DP*';

    if ($mode === 'full') {
        $lines[] = '- Status Pembayaran: ' . ($paymentStatus !== '' ? $paymentStatus : 'Menunggu Pembayaran');

        if ($sisaPembayaran > 0) {
            $lines[] = '- Nominal Pelunasan: ' . formatRupiah($sisaPembayaran);
        } elseif ($totalHarga > 0) {
            $lines[] = '- Nominal Pelunasan: ' . formatRupiah($totalHarga);
        } else {
            $lines[] = '- Nominal Pelunasan: Akan kami konfirmasi di chat ini.';
        }
    } else {
        $lines[] = '- Status Booking: ' . ($status !== '' ? $status : 'Menunggu Konfirmasi');

        if ($minimalDp > 0) {
            $lines[] = '- Minimal DP: ' . formatRupiah($minimalDp);

            if ($totalHarga > 0) {
                $lines[] = '- Estimasi Sisa Pelunasan: ' . formatRupiah(max($totalHarga - $minimalDp, 0));
            }
        } else {
            $lines[] = '- Minimal DP: Akan kami konfirmasi di chat ini.';
        }
    }

    if (!empty($bankAccounts)) {
        $lines[] = '';
        $lines[] = '*Rekening Pembayaran*';

        foreach ($bankAccounts as $index => $account) {
            $bankName = trim((string) ($account['bank_name'] ?? ''));
            $accountNumber = trim((string) ($account['account_number'] ?? ''));
            $accountName = trim((string) ($account['account_name'] ?? ''));
            $accountNote = trim((string) ($account['account_note'] ?? ''));
            $summary = trim(implode(' - ', array_filter([$bankName, $accountNumber])));

            if ($summary === '') {
                continue;
            }

            $lines[] = ($index + 1) . '. ' . $summary;

            if ($accountName !== '') {
                $lines[] = '   a.n. ' . $accountName;
            }

            if ($accountNote !== '') {
                $lines[] = '   ' . $accountNote;
            }
        }
    } else {
        $lines[] = '- Nomor rekening: Akan kami kirim di chat ini.';
    }

    $lines[] = '';
    $lines[] = '- Kirim bukti transfer setelah pembayaran.';
    $lines[] = '- Status booking akan kami update setelah pembayaran kami cek.';
    $lines[] = '';
    $lines[] = 'Admin ' . $siteName;

    return implode("\n", $lines);
}

$tab = $_GET['tab'] ?? 'overview';
$allowedTabs = ['overview', 'bookings', 'create-booking', 'armada', 'layanan', 'testimonials', 'social', 'website'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'overview';
}
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($requestMethod === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_armada') {
        $armadaId = postInt('armada_id');
        $nama = postText('nama');
        $mobil = postText('mobil');
        $harga = postMoney('harga');
        $minimalDp = postMoney('minimal_dp');
        $driverPackagePrice = postMoney('driver_package_price');
        $hargaLabel = postText('harga_label');
        $gambar = postText('gambar');
        $statusBadge = postText('status_badge', 'Tersedia');
        $category = postText('category', 'all');
        $service = postText('service', 'Rental / Carter Mobil');
        $priceNote = postText('price_note', '/ Hari');
        $capacity = postText('capacity');
        $fuel = postText('fuel');
        $transmission = postText('transmission');
        $deskripsi = postText('deskripsi');
        $detail = postText('detail');
        $fasilitas = postText('fasilitas');
        $hotSale = postCheckbox('hot_sale');
        $isActive = postCheckbox('is_active');
        $sortOrder = postInt('sort_order');

        if ($nama === '' || $mobil === '') {
            adminSetFlash('Nama paket dan nama mobil wajib diisi.', 'error');
            adminRedirectToTab('armada', array_filter([
                'edit_armada' => $armadaId > 0 ? $armadaId : null,
                'manage_armada' => 1,
            ]));
        }

        if ($armadaId > 0) {
            $stmt = $conn->prepare('UPDATE paket SET nama = ?, mobil = ?, harga = ?, minimal_dp = ?, driver_package_price = ?, harga_label = ?, gambar = ?, status_badge = ?, category = ?, service = ?, price_note = ?, capacity = ?, fuel = ?, transmission = ?, deskripsi = ?, detail = ?, fasilitas = ?, hot_sale = ?, is_active = ?, sort_order = ? WHERE id = ?');
            if ($stmt) {
                $params = [$nama, $mobil, $harga, $minimalDp, $driverPackagePrice, $hargaLabel, $gambar, $statusBadge, $category, $service, $priceNote, $capacity, $fuel, $transmission, $deskripsi, $detail, $fasilitas, $hotSale, $isActive, $sortOrder, $armadaId];
                bindDynamicParams($stmt, 'ssiii' . str_repeat('s', 12) . 'iiii', $params);
                $stmt->execute();
                $stmt->close();
                adminSetFlash('Data armada berhasil diperbarui.');
            } else {
                adminSetFlash('Gagal menyiapkan update armada.', 'error');
            }
            adminRedirectToTab('armada', ['edit_armada' => $armadaId, 'manage_armada' => 1]);
        }

        $stmt = $conn->prepare('INSERT INTO paket (nama, mobil, harga, minimal_dp, driver_package_price, harga_label, gambar, status_badge, category, service, price_note, capacity, fuel, transmission, deskripsi, detail, fasilitas, hot_sale, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        if ($stmt) {
            $params = [$nama, $mobil, $harga, $minimalDp, $driverPackagePrice, $hargaLabel, $gambar, $statusBadge, $category, $service, $priceNote, $capacity, $fuel, $transmission, $deskripsi, $detail, $fasilitas, $hotSale, $isActive, $sortOrder];
            bindDynamicParams($stmt, 'ssiii' . str_repeat('s', 12) . 'iii', $params);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            adminSetFlash('Armada baru berhasil ditambahkan.');
            adminRedirectToTab('armada', ['edit_armada' => $newId, 'manage_armada' => 1]);
        }

        adminSetFlash('Gagal menyimpan armada.', 'error');
        adminRedirectToTab('armada', ['manage_armada' => 1]);
    }

    if ($action === 'delete_armada') {
        $armadaId = postInt('armada_id');
        if ($armadaId > 0) {
            $stmt = $conn->prepare('DELETE FROM paket WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('i', $armadaId);
                $stmt->execute();
                $stmt->close();
                adminSetFlash('Armada berhasil dihapus.');
            }
        }
        adminRedirectToTab('armada');
    }

    if ($action === 'save_service_package') {
        $serviceId = postInt('service_id');
        $nama = postText('nama');
        $icon = postText('icon', '&#128664;');
        $ringkas = postText('ringkas');
        $deskripsi = postText('deskripsi');
        $ctaLabel = postText('cta_label', 'Lihat Detail');
        $ctaUrl = postText('cta_url', '#');
        $badge = postText('badge');
        $isActive = postCheckbox('is_active');
        $sortOrder = postInt('sort_order');

        if ($nama === '' || $deskripsi === '') {
            adminSetFlash('Nama layanan dan deskripsi wajib diisi.', 'error');
            adminRedirectToTab('layanan', ['edit_service' => $serviceId]);
        }

        if ($serviceId > 0) {
            $stmt = $conn->prepare('UPDATE service_packages SET nama = ?, icon = ?, ringkas = ?, deskripsi = ?, cta_label = ?, cta_url = ?, badge = ?, is_active = ?, sort_order = ? WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('sssssssiii', $nama, $icon, $ringkas, $deskripsi, $ctaLabel, $ctaUrl, $badge, $isActive, $sortOrder, $serviceId);
                $stmt->execute();
                $stmt->close();
                adminSetFlash('Paket layanan berhasil diperbarui.');
            } else {
                adminSetFlash('Gagal menyiapkan update paket layanan.', 'error');
            }
            adminRedirectToTab('layanan', ['edit_service' => $serviceId]);
        }

        $stmt = $conn->prepare('INSERT INTO service_packages (nama, icon, ringkas, deskripsi, cta_label, cta_url, badge, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        if ($stmt) {
            $stmt->bind_param('sssssssii', $nama, $icon, $ringkas, $deskripsi, $ctaLabel, $ctaUrl, $badge, $isActive, $sortOrder);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            adminSetFlash('Paket layanan baru berhasil ditambahkan.');
            adminRedirectToTab('layanan', ['edit_service' => $newId]);
        }

        adminSetFlash('Gagal menyimpan paket layanan.', 'error');
        adminRedirectToTab('layanan');
    }

    if ($action === 'delete_service_package') {
        $serviceId = postInt('service_id');
        if ($serviceId > 0) {
            $stmt = $conn->prepare('DELETE FROM service_packages WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('i', $serviceId);
                $stmt->execute();
                $stmt->close();
                adminSetFlash('Paket layanan berhasil dihapus.');
            }
        }
        adminRedirectToTab('layanan');
    }

    if ($action === 'create_manual_booking') {
        $kodeBooking = generateBookingCode();
        $layanan = postText('layanan');
        $nama = postText('nama');
        $whatsapp = postText('whatsapp');
        $tanggal = postNullableText('tanggal');
        $jam = postNullableText('jam');
        $tanggalSelesai = postNullableText('tanggal_selesai');
        $jamSelesai = postNullableText('jam_selesai');
        $lokasiJemput = postText('lokasi_jemput');
        $tujuan = postText('tujuan');
        $jumlahPenumpang = postInt('jumlah_penumpang');
        $jumlahBarang = postInt('jumlah_barang');
        $armadaId = postInt('armada_id');
        $jenisMobil = postText('jenis_mobil');
        $durasi = postText('durasi');
        $sumber = postText('sumber', 'Admin');
        $paymentScheme = postText('payment_scheme', 'Belum Ditentukan');
        $paymentStatus = postText('payment_status', 'Menunggu Pembayaran');
        $totalHarga = postMoney('total_harga');
        $uangMuka = postMoney('uang_muka');
        $paymentNote = postText('payment_note');
        $catatan = postText('catatan');
        $adminNote = postText('admin_note');
        $status = postText('status', 'Menunggu Konfirmasi');

        $paymentState = deriveBookingPaymentState($paymentScheme, $paymentStatus, $status, $totalHarga, $uangMuka);
        $paymentScheme = $paymentState['payment_scheme'];
        $paymentStatus = $paymentState['payment_status'];
        $status = $paymentState['status'];
        $totalHarga = $paymentState['total_harga'];
        $uangMuka = $paymentState['uang_muka'];
        $sisaPembayaran = $paymentState['sisa_pembayaran'];

        if ($paymentNote === '') {
            $paymentNote = buildBookingPaymentNote($totalHarga, $uangMuka, $sisaPembayaran, $paymentScheme, $paymentStatus);
        }

        if ($layanan === '' || $nama === '' || $whatsapp === '') {
            adminSetFlash('Layanan, nama pemesan, dan nomor WhatsApp wajib diisi untuk menambah pesanan.', 'error');
            adminRedirectToTab('create-booking');
        }

        $selectedArmada = findArmadaById($conn, $armadaId);
        if ($selectedArmada) {
            $jenisMobil = $selectedArmada['mobil'];
        }

        $stmt = $conn->prepare('INSERT INTO bookings (kode_booking, layanan, nama, whatsapp, tanggal, jam, tanggal_selesai, jam_selesai, lokasi_jemput, tujuan, jumlah_penumpang, jumlah_barang, jenis_mobil, armada_id, durasi, sumber, payment_scheme, payment_status, total_harga, uang_muka, sisa_pembayaran, payment_note, catatan, admin_note, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        if ($stmt) {
            $stmt->bind_param('ssssssssssiisissssiiissss', $kodeBooking, $layanan, $nama, $whatsapp, $tanggal, $jam, $tanggalSelesai, $jamSelesai, $lokasiJemput, $tujuan, $jumlahPenumpang, $jumlahBarang, $jenisMobil, $armadaId, $durasi, $sumber, $paymentScheme, $paymentStatus, $totalHarga, $uangMuka, $sisaPembayaran, $paymentNote, $catatan, $adminNote, $status);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            adminSetFlash('Pesanan manual berhasil ditambahkan dan siap dikelola.');
            adminRedirectToTab('bookings', ['edit_booking' => $newId]);
        }

        adminSetFlash('Gagal menambahkan pesanan manual.', 'error');
        adminRedirectToTab('create-booking');
    }

    if ($action === 'delete_booking') {
        $bookingId = postInt('booking_id');
        $returnFilters = collectBookingFilters($_POST);

        if ($bookingId > 0) {
            $stmt = $conn->prepare('DELETE FROM bookings WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('i', $bookingId);
                $stmt->execute();
                $deletedRows = $stmt->affected_rows;
                $stmt->close();

                if ($deletedRows > 0) {
                    adminSetFlash('Booking berhasil dihapus dari daftar pesanan.');
                } else {
                    adminSetFlash('Booking tidak ditemukan atau sudah dihapus sebelumnya.', 'error');
                }
            } else {
                adminSetFlash('Gagal menyiapkan penghapusan booking.', 'error');
            }
        } else {
            adminSetFlash('ID booking tidak valid.', 'error');
        }

        adminRedirectToTab('bookings', $returnFilters);
    }

    if ($action === 'update_booking') {
        $bookingId = postInt('booking_id');
        $returnFilters = collectBookingFilters($_POST);
        $existingBooking = findBookingById($conn, $bookingId);

        if (!$existingBooking) {
            adminSetFlash('Data booking tidak ditemukan.', 'error');
            adminRedirectToTab('bookings', $returnFilters);
        }

        $layanan = postText('layanan');
        $nama = postText('nama');
        $whatsapp = postText('whatsapp');
        $tanggal = postNullableText('tanggal');
        $jam = postNullableText('jam');
        $tanggalSelesai = postNullableText('tanggal_selesai');
        $jamSelesai = postNullableText('jam_selesai');
        $lokasiJemput = postText('lokasi_jemput');
        $tujuan = postText('tujuan');
        $jumlahPenumpang = postInt('jumlah_penumpang');
        $jumlahBarang = postInt('jumlah_barang');
        $armadaId = postInt('armada_id');
        $jenisMobil = postText('jenis_mobil');
        $durasi = postText('durasi');
        $sumber = postText('sumber', 'Website');
        $paymentScheme = postText('payment_scheme', 'Belum Ditentukan');
        $paymentStatus = postText('payment_status', 'Menunggu Pembayaran');
        $totalHarga = postMoney('total_harga');
        $uangMuka = postMoney('uang_muka');
        $paymentNote = postText('payment_note');
        $catatan = postText('catatan');
        $adminNote = postText('admin_note');
        $status = postText('status', 'Menunggu Konfirmasi');

        $paymentState = deriveBookingPaymentState($paymentScheme, $paymentStatus, $status, $totalHarga, $uangMuka);
        $paymentScheme = $paymentState['payment_scheme'];
        $paymentStatus = $paymentState['payment_status'];
        $status = $paymentState['status'];
        $totalHarga = $paymentState['total_harga'];
        $uangMuka = $paymentState['uang_muka'];
        $sisaPembayaran = $paymentState['sisa_pembayaran'];

        if ($paymentNote === '') {
            $paymentNote = buildBookingPaymentNote($totalHarga, $uangMuka, $sisaPembayaran, $paymentScheme, $paymentStatus);
        }

        $selectedArmada = findArmadaById($conn, $armadaId);
        if ($selectedArmada) {
            $jenisMobil = $selectedArmada['mobil'];
        }

        $stmt = $conn->prepare('UPDATE bookings SET layanan = ?, nama = ?, whatsapp = ?, tanggal = ?, jam = ?, tanggal_selesai = ?, jam_selesai = ?, lokasi_jemput = ?, tujuan = ?, jumlah_penumpang = ?, jumlah_barang = ?, jenis_mobil = ?, armada_id = ?, durasi = ?, sumber = ?, payment_scheme = ?, payment_status = ?, total_harga = ?, uang_muka = ?, sisa_pembayaran = ?, payment_note = ?, catatan = ?, admin_note = ?, status = ? WHERE id = ?');
        if ($stmt) {
            $stmt->bind_param('sssssssssiisissssiiissssi', $layanan, $nama, $whatsapp, $tanggal, $jam, $tanggalSelesai, $jamSelesai, $lokasiJemput, $tujuan, $jumlahPenumpang, $jumlahBarang, $jenisMobil, $armadaId, $durasi, $sumber, $paymentScheme, $paymentStatus, $totalHarga, $uangMuka, $sisaPembayaran, $paymentNote, $catatan, $adminNote, $status, $bookingId);
            $stmt->execute();
            $stmt->close();
            adminSetFlash('Workflow booking berhasil diperbarui.');
            adminRedirectToTab('bookings', $returnFilters);
        }

        adminSetFlash('Gagal memperbarui data booking.', 'error');
        adminRedirectToTab('bookings', array_merge($returnFilters, ['edit_booking' => $bookingId]));
    }

    if ($action === 'save_testimonial_section') {
        $settingKeys = [
            'testimonials_kicker',
            'testimonials_title',
            'testimonials_description',
        ];

        $stmt = $conn->prepare('UPDATE website_settings SET setting_value = ? WHERE setting_key = ?');
        if ($stmt) {
            foreach ($settingKeys as $key) {
                $value = postText($key);
                $stmt->bind_param('ss', $value, $key);
                $stmt->execute();
            }
            $stmt->close();
            adminSetFlash('Pengaturan section testimoni berhasil diperbarui.');
        } else {
            adminSetFlash('Gagal menyimpan pengaturan section testimoni.', 'error');
        }

        adminRedirectToTab('testimonials');
    }

    if ($action === 'save_testimonial') {
        $testimonialId = postInt('testimonial_id');
        $customerName = postText('customer_name');
        $customerMeta = postText('customer_meta');
        $quote = postText('quote');
        $rating = max(1, min(5, postInt('rating', 5)));
        $source = postText('source', 'Admin');
        $isPublished = postCheckbox('is_published');
        $sortOrder = postInt('sort_order');

        if ($customerName === '' || $quote === '') {
            adminSetFlash('Nama pelanggan dan isi testimoni wajib diisi.', 'error');
            adminRedirectToTab('testimonials', $testimonialId > 0 ? ['edit_testimonial' => $testimonialId] : []);
        }

        if ($testimonialId > 0) {
            $stmt = $conn->prepare('UPDATE testimonials SET customer_name = ?, customer_meta = ?, quote = ?, rating = ?, source = ?, is_published = ?, sort_order = ? WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('sssisiii', $customerName, $customerMeta, $quote, $rating, $source, $isPublished, $sortOrder, $testimonialId);
                $stmt->execute();
                $stmt->close();
                adminSetFlash('Testimoni berhasil diperbarui.');
            } else {
                adminSetFlash('Gagal menyiapkan update testimoni.', 'error');
            }

            adminRedirectToTab('testimonials', ['edit_testimonial' => $testimonialId]);
        }

        $stmt = $conn->prepare('INSERT INTO testimonials (customer_name, customer_meta, quote, rating, source, is_published, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)');
        if ($stmt) {
            $stmt->bind_param('sssisii', $customerName, $customerMeta, $quote, $rating, $source, $isPublished, $sortOrder);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            adminSetFlash('Testimoni baru berhasil ditambahkan.');
            adminRedirectToTab('testimonials', ['edit_testimonial' => $newId]);
        }

        adminSetFlash('Gagal menyimpan testimoni.', 'error');
        adminRedirectToTab('testimonials');
    }

    if ($action === 'delete_testimonial') {
        $testimonialId = postInt('testimonial_id');

        if ($testimonialId > 0) {
            $stmt = $conn->prepare('DELETE FROM testimonials WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('i', $testimonialId);
                $stmt->execute();
                $deletedRows = $stmt->affected_rows;
                $stmt->close();

                if ($deletedRows > 0) {
                    adminSetFlash('Testimoni berhasil dihapus.');
                } else {
                    adminSetFlash('Testimoni tidak ditemukan atau sudah dihapus.', 'error');
                }
            } else {
                adminSetFlash('Gagal menyiapkan penghapusan testimoni.', 'error');
            }
        } else {
            adminSetFlash('ID testimoni tidak valid.', 'error');
        }

        adminRedirectToTab('testimonials');
    }

    if ($action === 'save_bank_account') {
        $bankAccountId = postInt('bank_account_id');
        $bankName = postText('bank_name');
        $accountName = postText('account_name');
        $accountNumber = postText('account_number');
        $accountNote = postText('account_note');
        $isActive = postCheckbox('is_active');
        $sortOrder = postInt('sort_order');

        if ($bankName === '' || $accountName === '' || $accountNumber === '') {
            adminSetFlash('Nama bank, nama pemilik rekening, dan nomor rekening wajib diisi.', 'error');
            adminRedirectToTab('social', $bankAccountId > 0 ? ['edit_bank_account' => $bankAccountId] : []);
        }

        if ($bankAccountId > 0) {
            $stmt = $conn->prepare('UPDATE bank_accounts SET bank_name = ?, account_name = ?, account_number = ?, account_note = ?, is_active = ?, sort_order = ? WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('ssssiii', $bankName, $accountName, $accountNumber, $accountNote, $isActive, $sortOrder, $bankAccountId);
                $stmt->execute();
                $stmt->close();
                adminSetFlash('Rekening pembayaran berhasil diperbarui.');
            } else {
                adminSetFlash('Gagal menyiapkan update rekening pembayaran.', 'error');
            }

            adminRedirectToTab('social', ['edit_bank_account' => $bankAccountId]);
        }

        $stmt = $conn->prepare('INSERT INTO bank_accounts (bank_name, account_name, account_number, account_note, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?)');
        if ($stmt) {
            $stmt->bind_param('ssssii', $bankName, $accountName, $accountNumber, $accountNote, $isActive, $sortOrder);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            adminSetFlash('Rekening pembayaran baru berhasil ditambahkan.');
            adminRedirectToTab('social', ['edit_bank_account' => $newId]);
        }

        adminSetFlash('Gagal menyimpan rekening pembayaran.', 'error');
        adminRedirectToTab('social');
    }

    if ($action === 'delete_bank_account') {
        $bankAccountId = postInt('bank_account_id');

        if ($bankAccountId > 0) {
            $stmt = $conn->prepare('DELETE FROM bank_accounts WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('i', $bankAccountId);
                $stmt->execute();
                $deletedRows = $stmt->affected_rows;
                $stmt->close();

                if ($deletedRows > 0) {
                    adminSetFlash('Rekening pembayaran berhasil dihapus.');
                } else {
                    adminSetFlash('Rekening pembayaran tidak ditemukan atau sudah dihapus.', 'error');
                }
            } else {
                adminSetFlash('Gagal menyiapkan penghapusan rekening pembayaran.', 'error');
            }
        } else {
            adminSetFlash('ID rekening pembayaran tidak valid.', 'error');
        }

        adminRedirectToTab('social');
    }

    if ($action === 'save_social_links') {
        $settingKeys = [
            'contact_phone',
            'contact_whatsapp',
            'contact_email',
            'instagram_label',
            'instagram_url',
            'tiktok_label',
            'tiktok_url',
            'facebook_label',
            'facebook_url',
            'youtube_label',
            'youtube_url',
            'maps_label',
            'maps_url',
        ];

        $stmt = $conn->prepare('UPDATE website_settings SET setting_value = ? WHERE setting_key = ?');
        if ($stmt) {
            foreach ($settingKeys as $key) {
                $value = postText($key);
                $stmt->bind_param('ss', $value, $key);
                $stmt->execute();
            }
            $stmt->close();
            adminSetFlash('Tautan sosial dan kontak berhasil diperbarui.');
        } else {
            adminSetFlash('Gagal menyimpan tautan sosial dan kontak.', 'error');
        }

        adminRedirectToTab('social');
    }

    if ($action === 'save_settings') {
        $settingKeys = [
            'site_name',
            'site_tagline',
            'hero_title',
            'hero_description',
            'hero_panel_note',
            'about_kicker',
            'about_title',
            'about_description',
            'about_highlight_title',
            'about_highlight_text',
            'about_points',
            'contact_heading',
            'contact_description',
            'footer_description',
            'tracking_heading',
            'tracking_description',
            'admin_notice',
        ];

        $stmt = $conn->prepare('UPDATE website_settings SET setting_value = ? WHERE setting_key = ?');
        if ($stmt) {
            foreach ($settingKeys as $key) {
                $value = postText($key);
                $stmt->bind_param('ss', $value, $key);
                $stmt->execute();
            }
            $stmt->close();
            adminSetFlash('Informasi website berhasil diperbarui.');
        } else {
            adminSetFlash('Gagal menyimpan pengaturan website.', 'error');
        }

        adminRedirectToTab('website');
    }
}

$siteSettings = loadSiteSettings($conn);
$currentAdmin = adminCurrentUser();
$flash = adminPullFlash();

$bookingStatuses = [
    'Menunggu Konfirmasi',
    'Menunggu Pembayaran',
    'DP Masuk',
    'Terkonfirmasi',
    'Berjalan',
    'Selesai',
    'Dibatalkan',
];

$paymentSchemes = ['Belum Ditentukan', 'DP', 'Full Payment'];
$paymentStatuses = ['Menunggu Pembayaran', 'DP Masuk', 'Lunas'];
$bookingSources = ['Website', 'WhatsApp', 'Admin'];

$serviceSuggestions = [
    'Antar Jemput Bandara',
    'Rental / Carter Mobil',
    'Perjalanan Danau Toba',
    'Mobil Pengantin / Pesta',
];

$statsResult = $conn->query("SELECT
    COUNT(*) AS total_bookings,
    SUM(CASE WHEN status = 'Menunggu Konfirmasi' THEN 1 ELSE 0 END) AS pending_bookings,
    SUM(CASE WHEN status IN ('Terkonfirmasi', 'Berjalan', 'DP Masuk', 'Menunggu Pembayaran') THEN 1 ELSE 0 END) AS active_bookings,
    SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS completed_bookings,
    SUM(total_harga) AS total_revenue,
    SUM(uang_muka) AS total_dp
    FROM bookings");
$stats = $statsResult ? $statsResult->fetch_assoc() : [];

$armadaCount = tableRowCount($conn, 'paket');
$serviceCount = tableRowCount($conn, 'service_packages');
$testimonialCount = tableRowCount($conn, 'testimonials');
$bankAccountRows = loadBankAccounts($conn, false);
$activeBankAccounts = array_values(array_filter($bankAccountRows, function ($account) {
    return !empty($account['is_active']);
}));
$bankAccountCount = count($activeBankAccounts);

$testimonialStatsResult = $conn->query("SELECT
    COUNT(*) AS total_testimonials,
    SUM(CASE WHEN is_published = 1 THEN 1 ELSE 0 END) AS published_testimonials,
    SUM(CASE WHEN is_published = 0 THEN 1 ELSE 0 END) AS pending_testimonials,
    SUM(CASE WHEN source = 'Website' THEN 1 ELSE 0 END) AS website_testimonials
    FROM testimonials");
$testimonialStats = $testimonialStatsResult ? $testimonialStatsResult->fetch_assoc() : [];

$bookingFilters = [
    'q' => trim($_GET['q'] ?? ''),
    'status' => trim($_GET['status'] ?? ''),
    'payment_status' => trim($_GET['payment_status'] ?? ''),
    'service' => trim($_GET['service'] ?? ''),
    'source' => trim($_GET['source'] ?? ''),
    'date_from' => trim($_GET['date_from'] ?? ''),
    'date_to' => trim($_GET['date_to'] ?? ''),
];
$activeBookingFilterParams = collectBookingFilters($bookingFilters);
$hasBookingFilters = !empty($activeBookingFilterParams);

$bookingWhere = [];
$bookingParams = [];
$bookingTypes = '';

if ($bookingFilters['q'] !== '') {
    $keyword = '%' . $bookingFilters['q'] . '%';
    $bookingWhere[] = '(b.kode_booking LIKE ? OR b.nama LIKE ? OR b.whatsapp LIKE ? OR b.jenis_mobil LIKE ? OR b.layanan LIKE ?)';
    array_push($bookingParams, $keyword, $keyword, $keyword, $keyword, $keyword);
    $bookingTypes .= 'sssss';
}

if ($bookingFilters['status'] !== '') {
    $bookingWhere[] = 'b.status = ?';
    $bookingParams[] = $bookingFilters['status'];
    $bookingTypes .= 's';
}

if ($bookingFilters['payment_status'] !== '') {
    $bookingWhere[] = 'b.payment_status = ?';
    $bookingParams[] = $bookingFilters['payment_status'];
    $bookingTypes .= 's';
}

if ($bookingFilters['service'] !== '') {
    $bookingWhere[] = 'b.layanan = ?';
    $bookingParams[] = $bookingFilters['service'];
    $bookingTypes .= 's';
}

if ($bookingFilters['source'] !== '') {
    $bookingWhere[] = 'b.sumber = ?';
    $bookingParams[] = $bookingFilters['source'];
    $bookingTypes .= 's';
}

if ($bookingFilters['date_from'] !== '') {
    $bookingWhere[] = 'b.tanggal >= ?';
    $bookingParams[] = $bookingFilters['date_from'];
    $bookingTypes .= 's';
}

if ($bookingFilters['date_to'] !== '') {
    $bookingWhere[] = 'b.tanggal <= ?';
    $bookingParams[] = $bookingFilters['date_to'];
    $bookingTypes .= 's';
}

$bookingSql = "SELECT b.*, p.nama AS armada_nama, p.mobil AS armada_label, p.minimal_dp AS armada_minimal_dp
    FROM bookings b
    LEFT JOIN paket p ON p.id = b.armada_id";

if (!empty($bookingWhere)) {
    $bookingSql .= ' WHERE ' . implode(' AND ', $bookingWhere);
}

$bookingSql .= ' ORDER BY b.created_at DESC LIMIT 120';

$bookingRows = [];
$bookingsStmt = $conn->prepare($bookingSql);

if ($bookingsStmt) {
    bindDynamicParams($bookingsStmt, $bookingTypes, $bookingParams);
    $bookingsStmt->execute();
    $bookingsResult = $bookingsStmt->get_result();
    $bookingRows = $bookingsResult ? $bookingsResult->fetch_all(MYSQLI_ASSOC) : [];
    $bookingsStmt->close();
}

$bookingDisplayCount = count($bookingRows);

$recentBookings = array_slice($bookingRows, 0, 6);

$armadaResult = $conn->query('SELECT * FROM paket ORDER BY sort_order ASC, id ASC');
$armadaRows = $armadaResult ? $armadaResult->fetch_all(MYSQLI_ASSOC) : [];

$serviceResult = $conn->query('SELECT * FROM service_packages ORDER BY sort_order ASC, id ASC');
$serviceRows = $serviceResult ? $serviceResult->fetch_all(MYSQLI_ASSOC) : [];
foreach ($serviceRows as $serviceRow) {
    if (!empty($serviceRow['nama']) && !in_array($serviceRow['nama'], $serviceSuggestions, true)) {
        $serviceSuggestions[] = $serviceRow['nama'];
    }
}

$testimonialResult = $conn->query("SELECT * FROM testimonials ORDER BY
    CASE WHEN is_published = 0 THEN 0 ELSE 1 END ASC,
    sort_order ASC,
    created_at DESC");
$testimonialRows = $testimonialResult ? $testimonialResult->fetch_all(MYSQLI_ASSOC) : [];

$selectedBookingId = isset($_GET['edit_booking']) ? intval($_GET['edit_booking']) : 0;
$selectedArmadaId = isset($_GET['edit_armada']) ? intval($_GET['edit_armada']) : 0;
$selectedServiceId = isset($_GET['edit_service']) ? intval($_GET['edit_service']) : 0;
$selectedTestimonialId = isset($_GET['edit_testimonial']) ? intval($_GET['edit_testimonial']) : 0;
$selectedBankAccountId = isset($_GET['edit_bank_account']) ? intval($_GET['edit_bank_account']) : 0;
$armadaModalOpen = $selectedArmadaId > 0 || isset($_GET['manage_armada']);

$selectedBooking = $selectedBookingId > 0 ? findBookingById($conn, $selectedBookingId) : null;
$selectedArmada = $selectedArmadaId > 0 ? findArmadaById($conn, $selectedArmadaId) : null;
$selectedServicePackage = $selectedServiceId > 0 ? findServicePackageById($conn, $selectedServiceId) : null;
$selectedTestimonial = $selectedTestimonialId > 0 ? findTestimonialById($conn, $selectedTestimonialId) : null;
$selectedBankAccount = $selectedBankAccountId > 0 ? findBankAccountById($conn, $selectedBankAccountId) : null;
$bookingModalCloseUrl = dashboardTabUrl('bookings', $activeBookingFilterParams);
$armadaModalCloseUrl = dashboardTabUrl('armada');

$trackingBaseUrl = '../lacak-booking.php';
$contactWhatsapp = siteSetting($siteSettings, 'contact_whatsapp', '6281234567890');
$contactPhone = siteSetting($siteSettings, 'contact_phone', '+6281234567890');
$contactEmail = siteSetting($siteSettings, 'contact_email', '');
$siteSocialChannels = siteSocialChannels($siteSettings);
$socialChannelCount = count($siteSocialChannels);

$tabTitles = [
    'overview' => 'Dashboard Operasional',
    'bookings' => 'Kelola Pesanan & Workflow',
    'create-booking' => 'Tambah Pesanan Manual',
    'armada' => 'Manajemen Armada',
    'layanan' => 'Paket Layanan Website',
    'testimonials' => 'Manajemen Testimoni',
    'social' => 'Sosial Media & Kontak',
    'website' => 'Pengaturan Informasi Website',
];

$tabDescriptions = [
    'overview' => 'Pantau booking terbaru, progres operasional, dan arah kerja admin dari satu tampilan.',
    'bookings' => '',
    'create-booking' => 'Tambahkan pesanan manual dari telepon, chat, atau pemesanan offline tanpa harus lewat form website.',
    'armada' => 'Kelola unit mobil, harga, fasilitas, kategori, dan status tayang untuk katalog armada.',
    'layanan' => 'Atur paket layanan yang tampil di website agar pengunjung melihat pilihan layanan yang paling relevan.',
    'testimonials' => 'Kelola testimoni yang tayang di website, atur status tampilnya, dan rapikan urutan tampil di beranda.',
    'social' => 'Kelola WhatsApp, telepon, email, tautan sosial, dan rekening pembayaran dari satu tempat.',
    'website' => 'Perbarui hero, sesi perkenalan, footer, dan informasi tracking website langsung dari dashboard.',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($tabTitles[$tab], ENT_QUOTES, 'UTF-8') ?> - <?= htmlspecialchars(siteSetting($siteSettings, 'site_name', 'Narasaon Travel'), ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-sidebar" id="adminSidebar" aria-hidden="false">
            <div class="admin-sidebar-head">
                <div class="admin-brand">
                    <div class="admin-brand-mark">NT</div>
                    <div class="admin-brand-copy">
                        <strong><?= htmlspecialchars(siteSetting($siteSettings, 'site_name', 'Narasaon Travel'), ENT_QUOTES, 'UTF-8') ?></strong>
                        <span>Dashboard Travel Management</span>
                    </div>
                </div>
                <button type="button" class="admin-sidebar-close" id="adminSidebarClose" aria-label="Tutup menu">
                    &times;
                </button>
            </div>

            <div class="admin-hero-note">
                <strong><?= htmlspecialchars($currentAdmin['full_name'] ?? 'Administrator', ENT_QUOTES, 'UTF-8') ?></strong>
                <p><?= htmlspecialchars(siteSetting($siteSettings, 'admin_notice', 'Gunakan dashboard untuk mengelola operasional travel.'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <nav class="admin-nav">
                <a href="dashboard.php?tab=overview" class="<?= $tab === 'overview' ? 'active' : '' ?>">
                    <span class="admin-nav-label"><span>01</span>Overview</span>
                </a>
                <a href="dashboard.php?tab=bookings" class="<?= $tab === 'bookings' ? 'active' : '' ?>">
                    <span class="admin-nav-label"><span>02</span>Pesanan</span>
                    <span class="admin-nav-badge"><?= intval($stats['total_bookings'] ?? 0) ?></span>
                </a>
                <a href="dashboard.php?tab=create-booking" class="<?= $tab === 'create-booking' ? 'active' : '' ?>">
                    <span class="admin-nav-label"><span>03</span>Tambah Pesanan</span>
                </a>
                <a href="dashboard.php?tab=armada" class="<?= $tab === 'armada' ? 'active' : '' ?>">
                    <span class="admin-nav-label"><span>04</span>Armada</span>
                    <span class="admin-nav-badge"><?= $armadaCount ?></span>
                </a>
                <a href="dashboard.php?tab=layanan" class="<?= $tab === 'layanan' ? 'active' : '' ?>">
                    <span class="admin-nav-label"><span>05</span>Paket Layanan</span>
                    <span class="admin-nav-badge"><?= $serviceCount ?></span>
                </a>
                <a href="dashboard.php?tab=testimonials" class="<?= $tab === 'testimonials' ? 'active' : '' ?>">
                    <span class="admin-nav-label"><span>06</span>Testimoni</span>
                    <span class="admin-nav-badge"><?= $testimonialCount ?></span>
                </a>
                <a href="dashboard.php?tab=social" class="<?= $tab === 'social' ? 'active' : '' ?>">
                    <span class="admin-nav-label"><span>07</span>Sosial & Kontak</span>
                    <span class="admin-nav-badge"><?= $socialChannelCount ?></span>
                </a>
                <a href="dashboard.php?tab=website" class="<?= $tab === 'website' ? 'active' : '' ?>">
                    <span class="admin-nav-label"><span>08</span>Informasi Website</span>
                </a>
            </nav>

            <div class="admin-side-card">
                <h3>Workflow singkat</h3>
                <ul class="admin-side-list">
                    <li>Booking masuk berdasarkan kode booking pelanggan.</li>
                    <li>Admin cek unit lalu kirim instruksi DP atau pelunasan lewat WhatsApp.</li>
                    <li>Status diperbarui bertahap sampai perjalanan selesai dan unit kembali.</li>
                </ul>
            </div>
        </aside>
        <button type="button" class="admin-sidebar-overlay" id="adminSidebarOverlay" aria-label="Tutup sidebar"></button>

        <main class="admin-main">
            <div class="admin-topbar">
                <div class="admin-topbar-copy">
                    <button type="button" class="admin-menu-toggle" id="adminMenuToggle" aria-controls="adminSidebar" aria-expanded="false">
                        <span class="admin-menu-toggle-bars">
                            <span></span>
                            <span></span>
                            <span></span>
                        </span>
                        <b>Menu</b>
                    </button>
                    <div>
                        <span class="section-kicker"><?= htmlspecialchars($tabTitles[$tab], ENT_QUOTES, 'UTF-8') ?></span>
                        <h1><?= htmlspecialchars($tabTitles[$tab], ENT_QUOTES, 'UTF-8') ?></h1>
                        <?php if (($tabDescriptions[$tab] ?? '') !== ''): ?>
                            <p><?= htmlspecialchars($tabDescriptions[$tab], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="admin-top-actions">
                    <a href="../index.php" class="btn btn-admin-soft">Lihat Website</a>
                    <a href="../lacak-booking.php" class="btn btn-admin-soft">Cek Lacak Booking</a>
                    <a href="logout.php" class="btn btn-main">Logout</a>
                </div>
            </div>

            <?php if ($tab === 'overview'): ?>
                <section class="stats-grid">
                    <div class="stat-card">
                        <span>Total Booking</span>
                        <strong><?= intval($stats['total_bookings'] ?? 0) ?></strong>
                        <small>Semua booking yang sudah tercatat dari web, admin, maupun tindak lanjut manual.</small>
                    </div>
                    <div class="stat-card">
                        <span>Butuh Tindak Lanjut</span>
                        <strong><?= intval($stats['pending_bookings'] ?? 0) ?></strong>
                        <small>Booking yang masih menunggu konfirmasi admin sebelum masuk ke tahap pembayaran.</small>
                    </div>
                    <div class="stat-card">
                        <span>Operasional Aktif</span>
                        <strong><?= intval($stats['active_bookings'] ?? 0) ?></strong>
                        <small>Pesanan yang sedang diproses, menunggu pembayaran, atau sedang berjalan.</small>
                    </div>
                    <div class="stat-card">
                        <span>DP Tercatat</span>
                        <strong><?= formatRupiah($stats['total_dp'] ?? 0) ?></strong>
                        <small>Akumulasi uang muka yang sudah tercatat di sistem untuk tindak lanjut kas travel.</small>
                    </div>
                </section>

                <section class="split-layout">
                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Booking Terbaru</span>
                                <h2>Pesanan Masuk Terakhir</h2>
                                <p>Gunakan daftar ini untuk mengenali booking yang perlu segera dibalas atau dikonfirmasi.</p>
                            </div>
                        </div>

                        <?php if (!empty($recentBookings)): ?>
                            <div class="stack-list">
                                <?php foreach ($recentBookings as $booking): ?>
                                    <li>
                                        <div>
                                            <strong><?= htmlspecialchars($booking['nama'] ?: 'Tanpa Nama', ENT_QUOTES, 'UTF-8') ?></strong>
                                            <small>
                                                <?= htmlspecialchars($booking['kode_booking'] ?: '-', ENT_QUOTES, 'UTF-8') ?> •
                                                <?= htmlspecialchars($booking['layanan'] ?: '-', ENT_QUOTES, 'UTF-8') ?> •
                                                <?= htmlspecialchars(formatBookingDateTime($booking['tanggal'] ?? null, $booking['jam'] ?? null), ENT_QUOTES, 'UTF-8') ?>
                                            </small>
                                        </div>
                                        <div>
                                            <span class="badge-soft <?= bookingStatusClass($booking['status'] ?? '') ?>">
                                                <?= htmlspecialchars($booking['status'] ?: '-', ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-card">Belum ada booking yang tercatat.</div>
                        <?php endif; ?>
                    </div>

                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Workflow Travel</span>
                                <h2>Alur Operasional yang Akan Dipakai</h2>
                            </div>
                        </div>

                        <div class="status-board">
                            <div class="status-column">
                                <strong>1. Booking Masuk</strong>
                                <small>Kode booking terbentuk dan data pelanggan tercatat.</small>
                                <span>Menunggu Konfirmasi</span>
                            </div>
                            <div class="status-column">
                                <strong>2. Follow-up WA</strong>
                                <small>Admin cek WA pelanggan dan kirim instruksi pembayaran.</small>
                                <span>Menunggu Pembayaran</span>
                            </div>
                            <div class="status-column">
                                <strong>3. DP / Lunas</strong>
                                <small>Pembayaran diperbarui sesuai uang muka atau pelunasan penuh.</small>
                                <span>DP Masuk / Lunas</span>
                            </div>
                            <div class="status-column">
                                <strong>4. Perjalanan Jalan</strong>
                                <small>Booking dikonfirmasi, armada berjalan, dan status operasional aktif.</small>
                                <span>Terkonfirmasi / Berjalan</span>
                            </div>
                            <div class="status-column">
                                <strong>5. Selesai</strong>
                                <small>Mobil kembali, sisa pembayaran lunas, dan pesanan ditutup.</small>
                                <span>Selesai</span>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="three-grid mt-4">
                    <div class="content-card compact-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Tracking</span>
                                <h3>Lacak Booking Publik</h3>
                            </div>
                        </div>
                        <p class="mb-3">Pelanggan dapat mengecek status booking berdasarkan kode booking tanpa perlu bertanya manual ke admin.</p>
                        <a href="../lacak-booking.php" class="btn btn-main">Buka Halaman Tracking</a>
                    </div>

                    <div class="content-card compact-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Kontak Admin</span>
                                <h3>Informasi Cepat</h3>
                            </div>
                        </div>
                        <div class="metric-line">
                            <span>Telepon</span>
                            <strong><?= htmlspecialchars($contactPhone, ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                        <div class="metric-line">
                            <span>WhatsApp</span>
                            <strong><?= htmlspecialchars($contactWhatsapp, ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                        <div class="metric-line">
                            <span>Email</span>
                            <strong><?= htmlspecialchars($contactEmail !== '' ? $contactEmail : '-', ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                        <div class="metric-line">
                            <span>Channel Publik</span>
                            <strong><?= $socialChannelCount ?> aktif</strong>
                        </div>
                    </div>

                    <div class="content-card compact-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Omzet Booking</span>
                                <h3>Gambaran Nilai Pesanan</h3>
                            </div>
                        </div>
                        <div class="metric-line">
                            <span>Total nilai booking</span>
                            <strong><?= formatRupiah($stats['total_revenue'] ?? 0) ?></strong>
                        </div>
                        <div class="metric-line">
                            <span>Booking selesai</span>
                            <strong><?= intval($stats['completed_bookings'] ?? 0) ?></strong>
                        </div>
                        <div class="metric-line">
                            <span>Unit armada tersimpan</span>
                            <strong><?= $armadaCount ?></strong>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($tab === 'bookings'): ?>
                <section class="content-grid">
                    <div class="content-card">
                        <form method="get" class="booking-filter-form">
                            <input type="hidden" name="tab" value="bookings">

                            <div class="booking-filter-grid">
                                <div class="field-box booking-filter-search">
                                    <label>Cari booking</label>
                                    <input type="text" name="q" value="<?= htmlspecialchars($bookingFilters['q'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Kode, nama, WhatsApp, layanan, atau mobil">
                                </div>

                                <div class="field-box">
                                    <label>Status</label>
                                    <select name="status">
                                        <option value="">Semua status</option>
                                        <?php foreach ($bookingStatuses as $status): ?>
                                            <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= $bookingFilters['status'] === $status ? 'selected' : '' ?>><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="field-box">
                                    <label>Pembayaran</label>
                                    <select name="payment_status">
                                        <option value="">Semua pembayaran</option>
                                        <?php foreach ($paymentStatuses as $paymentStatus): ?>
                                            <option value="<?= htmlspecialchars($paymentStatus, ENT_QUOTES, 'UTF-8') ?>" <?= $bookingFilters['payment_status'] === $paymentStatus ? 'selected' : '' ?>><?= htmlspecialchars($paymentStatus, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="field-box">
                                    <label>Layanan</label>
                                    <select name="service">
                                        <option value="">Semua layanan</option>
                                        <?php foreach ($serviceSuggestions as $serviceSuggestion): ?>
                                            <option value="<?= htmlspecialchars($serviceSuggestion, ENT_QUOTES, 'UTF-8') ?>" <?= $bookingFilters['service'] === $serviceSuggestion ? 'selected' : '' ?>><?= htmlspecialchars($serviceSuggestion, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="field-box">
                                    <label>Sumber</label>
                                    <select name="source">
                                        <option value="">Semua sumber</option>
                                        <?php foreach ($bookingSources as $source): ?>
                                            <option value="<?= htmlspecialchars($source, ENT_QUOTES, 'UTF-8') ?>" <?= $bookingFilters['source'] === $source ? 'selected' : '' ?>><?= htmlspecialchars($source, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="field-box">
                                    <label>Dari tanggal</label>
                                    <input type="date" name="date_from" value="<?= htmlspecialchars($bookingFilters['date_from'], ENT_QUOTES, 'UTF-8') ?>">
                                </div>

                                <div class="field-box">
                                    <label>Sampai tanggal</label>
                                    <input type="date" name="date_to" value="<?= htmlspecialchars($bookingFilters['date_to'], ENT_QUOTES, 'UTF-8') ?>">
                                </div>

                                <div class="booking-filter-actions">
                                    <button type="submit" class="btn btn-main">Terapkan Filter</button>
                                    <a href="<?= htmlspecialchars(dashboardTabUrl('bookings'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-admin-soft">Reset Filter</a>
                                </div>
                            </div>
                        </form>

                        <div class="booking-filter-summary">
                            Menampilkan <strong><?= $bookingDisplayCount ?></strong> booking
                            <?= $hasBookingFilters ? 'dengan ' . count($activeBookingFilterParams) . ' filter aktif.' : 'terbaru.' ?>
                            <?php if ($hasBookingFilters): ?>
                                <span class="filter-note">Filter tetap dipertahankan saat Anda membuka panel kelola booking.</span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($bookingRows)): ?>
                            <div class="table-shell booking-table-desktop">
                                <div class="table-scroll">
                                    <table class="table-modern">
                                        <thead>
                                            <tr>
                                                <th class="booking-col-code">Kode</th>
                                                <th class="booking-col-customer">Pelanggan</th>
                                                <th class="booking-col-service">Layanan / Unit</th>
                                                <th class="booking-col-status">Status</th>
                                                <th class="booking-col-amount">Nominal</th>
                                                <th class="table-col-actions">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($bookingRows as $booking): ?>
                                                <?php
                                                $waMessage = buildBookingWhatsappMessage($booking, siteSetting($siteSettings, 'site_name', 'Narasaon Travel'), 'general');
                                                $bookingManageUrl = dashboardTabUrl('bookings', array_merge($activeBookingFilterParams, ['edit_booking' => intval($booking['id'])]));
                                                $bookingDeleteId = intval($booking['id']);
                                                $bookingCode = trim((string) ($booking['kode_booking'] ?? '-'));
                                                $bookingCustomer = trim((string) ($booking['nama'] ?? 'Tanpa Nama'));
                                                $bookingWhatsapp = trim((string) ($booking['whatsapp'] ?? '-'));
                                                $bookingService = trim((string) ($booking['layanan'] ?? '-'));
                                                $bookingVehicle = bookingVehicleMetaLabel($booking);
                                                $bookingSchedule = formatBookingDateTime($booking['tanggal'] ?? null, $booking['jam'] ?? null);
                                                $bookingPaymentText = trim((string) ($booking['payment_status'] ?? '-'));
                                                $bookingSourceText = trim((string) ($booking['sumber'] ?? '-'));
                                                $bookingPackageText = bookingDriverPackageDisplayLabel($booking);
                                                $bookingStatusText = trim((string) ($booking['status'] ?? '-'));
                                                $bookingPaymentSchemeText = trim((string) ($booking['payment_scheme'] ?? '-'));
                                                $bookingTotalText = formatRupiah($booking['total_harga'] ?? 0);
                                                $bookingPaidText = formatRupiah($booking['uang_muka'] ?? 0);
                                                $bookingRemainingText = formatRupiah($booking['sisa_pembayaran'] ?? 0);
                                                $bookingPickupText = trim((string) ($booking['lokasi_jemput'] ?? '')) ?: '-';
                                                $bookingDestinationText = trim((string) ($booking['tujuan'] ?? '')) ?: '-';
                                                $bookingCustomerNote = trim((string) ($booking['catatan'] ?? '')) ?: 'Tidak ada catatan pelanggan.';
                                                $bookingAdminNote = trim((string) ($booking['admin_note'] ?? '')) ?: 'Belum ada catatan admin.';
                                                $bookingWaUrl = whatsappUrl($booking['whatsapp'] ?? '', $waMessage);
                                                ?>
                                                <tr>
                                                    <td class="booking-col-code"><span class="inline-key"><?= htmlspecialchars($bookingCode, ENT_QUOTES, 'UTF-8') ?></span></td>
                                                    <td class="booking-customer-cell booking-col-customer">
                                                        <div class="meta-stack">
                                                            <strong><?= htmlspecialchars($bookingCustomer, ENT_QUOTES, 'UTF-8') ?></strong>
                                                            <small><?= htmlspecialchars($bookingWhatsapp, ENT_QUOTES, 'UTF-8') ?></small>
                                                        </div>
                                                    </td>
                                                    <td class="booking-service-cell booking-col-service">
                                                        <div class="meta-stack">
                                                            <strong><?= htmlspecialchars($bookingService, ENT_QUOTES, 'UTF-8') ?></strong>
                                                            <small><?= htmlspecialchars($bookingVehicle, ENT_QUOTES, 'UTF-8') ?></small>
                                                        </div>
                                                    </td>
                                                    <td class="booking-col-status">
                                                        <span class="badge-soft <?= bookingStatusClass($booking['status'] ?? '') ?>">
                                                            <?= htmlspecialchars($bookingStatusText, ENT_QUOTES, 'UTF-8') ?>
                                                        </span>
                                                    </td>
                                                    <td class="booking-amount-cell booking-col-amount">
                                                        <div class="meta-stack">
                                                            <strong><?= htmlspecialchars($bookingTotalText, ENT_QUOTES, 'UTF-8') ?></strong>
                                                        </div>
                                                    </td>
                                                    <td class="table-col-actions">
                                                        <div class="table-actions booking-icon-actions">
                                                            <button type="button"
                                                                    class="icon-action-btn icon-detail-btn"
                                                                    title="Lihat detail booking"
                                                                    aria-label="Lihat detail booking"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#bookingDetailModal"
                                                                    data-detail-code="<?= htmlspecialchars($bookingCode, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-customer="<?= htmlspecialchars($bookingCustomer, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-whatsapp="<?= htmlspecialchars($bookingWhatsapp, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-service="<?= htmlspecialchars($bookingService, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-vehicle="<?= htmlspecialchars($bookingVehicle, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-package="<?= htmlspecialchars($bookingPackageText, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-schedule="<?= htmlspecialchars($bookingSchedule, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-status="<?= htmlspecialchars($bookingStatusText, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-status-class="<?= htmlspecialchars(bookingStatusClass($booking['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-payment="<?= htmlspecialchars($bookingPaymentText, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-payment-class="<?= htmlspecialchars(paymentStatusClass($booking['payment_status'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-payment-scheme="<?= htmlspecialchars($bookingPaymentSchemeText, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-source="<?= htmlspecialchars($bookingSourceText, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-total="<?= htmlspecialchars($bookingTotalText, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-paid="<?= htmlspecialchars($bookingPaidText, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-remaining="<?= htmlspecialchars($bookingRemainingText, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-pickup="<?= htmlspecialchars($bookingPickupText, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-destination="<?= htmlspecialchars($bookingDestinationText, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-payment-note="<?= htmlspecialchars(bookingPaymentNoteText($booking), ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-customer-note="<?= htmlspecialchars($bookingCustomerNote, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-admin-note="<?= htmlspecialchars($bookingAdminNote, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-edit-url="<?= htmlspecialchars($bookingManageUrl, ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-detail-wa-url="<?= htmlspecialchars($bookingWaUrl, ENT_QUOTES, 'UTF-8') ?>">
                                                                <?= adminActionIcon('detail') ?>
                                                            </button>
                                                            <a href="<?= htmlspecialchars($bookingManageUrl, ENT_QUOTES, 'UTF-8') ?>" class="icon-action-btn icon-edit-btn" title="Edit booking" aria-label="Edit booking">
                                                                <?= adminActionIcon('edit') ?>
                                                            </a>
                                                            <form method="post" class="inline-action-form icon-action-form" data-confirm-form data-confirm-title="Hapus Booking" data-confirm-message="Booking ini akan dihapus dari daftar pesanan. Lanjutkan?">
                                                                <input type="hidden" name="action" value="delete_booking">
                                                                <input type="hidden" name="booking_id" value="<?= $bookingDeleteId ?>">
                                                                <?php foreach (bookingFilterKeys() as $filterKey): ?>
                                                                    <?php if (($bookingFilters[$filterKey] ?? '') !== ''): ?>
                                                                        <input type="hidden" name="<?= htmlspecialchars($filterKey, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($bookingFilters[$filterKey], ENT_QUOTES, 'UTF-8') ?>">
                                                                    <?php endif; ?>
                                                                <?php endforeach; ?>
                                                                <button type="submit" class="icon-action-btn icon-delete-btn" title="Hapus booking" aria-label="Hapus booking">
                                                                    <?= adminActionIcon('delete') ?>
                                                                </button>
                                                            </form>
                                                            <a href="<?= htmlspecialchars($bookingWaUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="icon-action-btn icon-wa-btn" title="Chat WhatsApp" aria-label="Chat WhatsApp">
                                                                <?= adminActionIcon('whatsapp') ?>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="booking-mobile-list">
                                <?php foreach ($bookingRows as $booking): ?>
                                    <?php
                                    $waMessage = buildBookingWhatsappMessage($booking, siteSetting($siteSettings, 'site_name', 'Narasaon Travel'), 'general');
                                    $bookingManageUrl = dashboardTabUrl('bookings', array_merge($activeBookingFilterParams, ['edit_booking' => intval($booking['id'])]));
                                    $bookingDeleteId = intval($booking['id']);
                                    $bookingCode = trim((string) ($booking['kode_booking'] ?? '-'));
                                    $bookingCustomer = trim((string) ($booking['nama'] ?? 'Tanpa Nama'));
                                    $bookingWhatsapp = trim((string) ($booking['whatsapp'] ?? '-'));
                                    $bookingService = trim((string) ($booking['layanan'] ?? '-'));
                                    $bookingVehicle = bookingVehicleMetaLabel($booking);
                                    $bookingSchedule = formatBookingDateTime($booking['tanggal'] ?? null, $booking['jam'] ?? null);
                                    $bookingPaymentText = trim((string) ($booking['payment_status'] ?? '-'));
                                    $bookingPaymentSchemeText = trim((string) ($booking['payment_scheme'] ?? '-'));
                                    $bookingSourceText = trim((string) ($booking['sumber'] ?? '-'));
                                    $bookingPackageText = bookingDriverPackageDisplayLabel($booking);
                                    $bookingStatusText = trim((string) ($booking['status'] ?? '-'));
                                    $bookingTotalText = formatRupiah($booking['total_harga'] ?? 0);
                                    $bookingPaidText = formatRupiah($booking['uang_muka'] ?? 0);
                                    $bookingRemainingText = formatRupiah($booking['sisa_pembayaran'] ?? 0);
                                    $bookingPickupText = trim((string) ($booking['lokasi_jemput'] ?? '')) ?: '-';
                                    $bookingDestinationText = trim((string) ($booking['tujuan'] ?? '')) ?: '-';
                                    $bookingCustomerNote = trim((string) ($booking['catatan'] ?? '')) ?: 'Tidak ada catatan pelanggan.';
                                    $bookingAdminNote = trim((string) ($booking['admin_note'] ?? '')) ?: 'Belum ada catatan admin.';
                                    $bookingWaUrl = whatsappUrl($booking['whatsapp'] ?? '', $waMessage);
                                    ?>
                                    <article class="booking-mobile-card">
                                        <div class="booking-mobile-head">
                                            <span class="inline-key"><?= htmlspecialchars($bookingCode, ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="badge-soft <?= bookingStatusClass($booking['status'] ?? '') ?>">
                                                <?= htmlspecialchars($bookingStatusText, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </div>

                                        <div class="booking-mobile-grid">
                                            <div>
                                                <small>Pelanggan</small>
                                                <strong><?= htmlspecialchars($bookingCustomer, ENT_QUOTES, 'UTF-8') ?></strong>
                                                <span><?= htmlspecialchars($bookingWhatsapp, ENT_QUOTES, 'UTF-8') ?></span>
                                            </div>
                                            <div>
                                                <small>Layanan</small>
                                                <strong><?= htmlspecialchars($bookingService, ENT_QUOTES, 'UTF-8') ?></strong>
                                                <span><?= htmlspecialchars($bookingVehicle, ENT_QUOTES, 'UTF-8') ?></span>
                                            </div>
                                            <div>
                                                <small>Nominal</small>
                                                <strong><?= htmlspecialchars($bookingTotalText, ENT_QUOTES, 'UTF-8') ?></strong>
                                            </div>
                                        </div>

                                        <div class="booking-mobile-actions booking-icon-actions">
                                            <button type="button"
                                                    class="icon-action-btn icon-detail-btn"
                                                    title="Lihat detail booking"
                                                    aria-label="Lihat detail booking"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#bookingDetailModal"
                                                    data-detail-code="<?= htmlspecialchars($bookingCode, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-customer="<?= htmlspecialchars($bookingCustomer, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-whatsapp="<?= htmlspecialchars($bookingWhatsapp, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-service="<?= htmlspecialchars($bookingService, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-vehicle="<?= htmlspecialchars($bookingVehicle, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-package="<?= htmlspecialchars($bookingPackageText, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-schedule="<?= htmlspecialchars($bookingSchedule, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-status="<?= htmlspecialchars($bookingStatusText, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-status-class="<?= htmlspecialchars(bookingStatusClass($booking['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-payment="<?= htmlspecialchars($bookingPaymentText, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-payment-class="<?= htmlspecialchars(paymentStatusClass($booking['payment_status'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-payment-scheme="<?= htmlspecialchars($bookingPaymentSchemeText, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-source="<?= htmlspecialchars($bookingSourceText, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-total="<?= htmlspecialchars($bookingTotalText, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-paid="<?= htmlspecialchars($bookingPaidText, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-remaining="<?= htmlspecialchars($bookingRemainingText, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-pickup="<?= htmlspecialchars($bookingPickupText, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-destination="<?= htmlspecialchars($bookingDestinationText, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-payment-note="<?= htmlspecialchars(bookingPaymentNoteText($booking), ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-customer-note="<?= htmlspecialchars($bookingCustomerNote, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-admin-note="<?= htmlspecialchars($bookingAdminNote, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-edit-url="<?= htmlspecialchars($bookingManageUrl, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-detail-wa-url="<?= htmlspecialchars($bookingWaUrl, ENT_QUOTES, 'UTF-8') ?>">
                                                <?= adminActionIcon('detail') ?>
                                                <span class="booking-mobile-action-text">Lihat</span>
                                            </button>
                                            <a href="<?= htmlspecialchars($bookingManageUrl, ENT_QUOTES, 'UTF-8') ?>" class="icon-action-btn icon-edit-btn" title="Edit booking" aria-label="Edit booking">
                                                <?= adminActionIcon('edit') ?>
                                                <span class="booking-mobile-action-text">Edit</span>
                                            </a>
                                            <form method="post" class="inline-action-form booking-mobile-action-form icon-action-form" data-confirm-form data-confirm-title="Hapus Booking" data-confirm-message="Booking ini akan dihapus dari daftar pesanan. Lanjutkan?">
                                                <input type="hidden" name="action" value="delete_booking">
                                                <input type="hidden" name="booking_id" value="<?= $bookingDeleteId ?>">
                                                <?php foreach (bookingFilterKeys() as $filterKey): ?>
                                                    <?php if (($bookingFilters[$filterKey] ?? '') !== ''): ?>
                                                        <input type="hidden" name="<?= htmlspecialchars($filterKey, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($bookingFilters[$filterKey], ENT_QUOTES, 'UTF-8') ?>">
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                                <button type="submit" class="icon-action-btn icon-delete-btn" title="Hapus booking" aria-label="Hapus booking">
                                                    <?= adminActionIcon('delete') ?>
                                                    <span class="booking-mobile-action-text">Hapus</span>
                                                </button>
                                            </form>
                                            <a href="<?= htmlspecialchars($bookingWaUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="icon-action-btn icon-wa-btn" title="Chat WhatsApp" aria-label="Chat WhatsApp">
                                                <?= adminActionIcon('whatsapp') ?>
                                                <span class="booking-mobile-action-text">WhatsApp</span>
                                            </a>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-card">
                                Belum ada booking yang cocok dengan filter ini. Coba ubah filter atau reset pencarian.
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="modal fade booking-detail-modal" id="bookingDetailModal" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-scrollable booking-detail-dialog">
                            <div class="modal-content booking-detail-content">
                                <div class="modal-header booking-detail-header">
                                    <div>
                                        <span class="section-kicker">Detail Booking</span>
                                        <h2 data-detail-code-text>Kode Booking</h2>
                                        <div class="booking-detail-badges">
                                            <span class="badge-soft soft-muted" data-detail-status-badge>Status</span>
                                            <span class="badge-soft soft-muted" data-detail-payment-badge>Pembayaran</span>
                                        </div>
                                    </div>
                                    <button type="button" class="btn-close booking-editor-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>

                                <div class="modal-body booking-detail-body">
                                    <div class="booking-detail-grid">
                                        <div class="booking-detail-item">
                                            <small>Pelanggan</small>
                                            <strong data-detail-customer-text>-</strong>
                                            <span data-detail-whatsapp-text>-</span>
                                        </div>
                                        <div class="booking-detail-item">
                                            <small>Layanan</small>
                                            <strong data-detail-service-text>-</strong>
                                            <span data-detail-vehicle-text>-</span>
                                        </div>
                                        <div class="booking-detail-item">
                                            <small>Paket Armada</small>
                                            <strong data-detail-package-text>-</strong>
                                            <span data-detail-source-text>-</span>
                                        </div>
                                        <div class="booking-detail-item">
                                            <small>Jadwal</small>
                                            <strong data-detail-schedule-text>-</strong>
                                            <span data-detail-destination-text>-</span>
                                        </div>
                                        <div class="booking-detail-item">
                                            <small>Total Booking</small>
                                            <strong data-detail-total-text>-</strong>
                                            <span data-detail-payment-scheme-text>-</span>
                                        </div>
                                        <div class="booking-detail-item">
                                            <small>Sudah Dibayar / Sisa</small>
                                            <strong data-detail-paid-text>-</strong>
                                            <span data-detail-remaining-text>-</span>
                                        </div>
                                        <div class="booking-detail-item booking-detail-item-full">
                                            <small>Lokasi Jemput</small>
                                            <strong data-detail-pickup-text>-</strong>
                                        </div>
                                    </div>

                                    <div class="booking-detail-notes">
                                        <div class="booking-detail-note-card">
                                            <small>Keterangan Pembayaran</small>
                                            <strong data-detail-payment-note-text>-</strong>
                                        </div>
                                        <div class="booking-detail-note-card">
                                            <small>Catatan Pelanggan</small>
                                            <strong data-detail-customer-note-text>-</strong>
                                        </div>
                                        <div class="booking-detail-note-card">
                                            <small>Catatan Admin</small>
                                            <strong data-detail-admin-note-text>-</strong>
                                        </div>
                                    </div>
                                </div>

                                <div class="modal-footer booking-detail-footer">
                                    <a href="#" class="btn btn-admin-soft" data-detail-edit-link>Edit Booking</a>
                                    <a href="#" target="_blank" class="btn btn-wa" data-detail-wa-link>Chat WhatsApp</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="content-card compact-card booking-editor-hint">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Editor Booking</span>
                                <h3>Kelola Booking Lewat Modal</h3>
                                <p>
                                    Klik tombol <b>Edit</b> pada salah satu booking untuk membuka editor dalam modal.
                                    <?php if ($selectedBooking): ?>
                                        Editor untuk kode <?= htmlspecialchars($selectedBooking['kode_booking'], ENT_QUOTES, 'UTF-8') ?> sudah disiapkan dan akan langsung terbuka.
                                    <?php else: ?>
                                        Jadi admin bisa tetap melihat daftar pesanan tanpa perlu turun ke bagian bawah halaman.
                                    <?php endif; ?>
                                </p>
                            </div>
                            <?php if ($selectedBooking): ?>
                                <a href="<?= htmlspecialchars($bookingModalCloseUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-admin-soft">Tutup Editor</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($selectedBooking): ?>
                        <div class="modal fade booking-editor-modal" id="bookingEditorModal" tabindex="-1" aria-hidden="true" data-booking-editor-modal data-close-url="<?= htmlspecialchars($bookingModalCloseUrl, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="modal-dialog modal-xl modal-dialog-scrollable booking-editor-dialog">
                                <div class="modal-content booking-editor-content">
                                    <div class="modal-header booking-editor-header">
                                        <div>
                                            <span class="section-kicker">Editor Booking</span>
                                            <h2>Kelola Booking <?= htmlspecialchars($selectedBooking['kode_booking'], ENT_QUOTES, 'UTF-8') ?></h2>
                                            <p>Perbarui status operasional, nominal pembayaran, catatan admin, dan armada agar tim selalu memiliki data terbaru.</p>
                                        </div>
                                        <div class="booking-editor-header-actions">
                                            <a href="<?= htmlspecialchars($trackingBaseUrl . '?kode=' . urlencode($selectedBooking['kode_booking']), ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-admin-soft btn-sm">Lihat Tracking</a>
                                            <button type="button" class="btn-close booking-editor-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                        </div>
                                    </div>

                                    <div class="modal-body booking-editor-body">
                                        <div class="booking-editor-layout">
                                            <div class="content-card booking-editor-pane">
                                                <form method="post" data-payment-group>
                                                    <input type="hidden" name="action" value="update_booking">
                                                    <input type="hidden" name="booking_id" value="<?= intval($selectedBooking['id']) ?>">
                                                    <?php foreach (bookingFilterKeys() as $filterKey): ?>
                                                        <?php if (($bookingFilters[$filterKey] ?? '') !== ''): ?>
                                                            <input type="hidden" name="<?= htmlspecialchars($filterKey, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($bookingFilters[$filterKey], ENT_QUOTES, 'UTF-8') ?>">
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>

                                                    <div class="booking-editor-section">
                                                        <span class="section-kicker">Data Booking</span>
                                                        <h3>Informasi Dasar</h3>
                                                    </div>

                                                    <div class="form-grid">
                                                        <div class="field-box">
                                                            <label>Kode Booking</label>
                                                            <input type="text" value="<?= htmlspecialchars($selectedBooking['kode_booking'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                                                        </div>
                                                        <div class="field-box">
                                                            <label>Sumber Booking</label>
                                                            <select name="sumber">
                                                                <?php foreach ($bookingSources as $source): ?>
                                                                    <option value="<?= htmlspecialchars($source, ENT_QUOTES, 'UTF-8') ?>" <?= ($selectedBooking['sumber'] ?? '') === $source ? 'selected' : '' ?>><?= htmlspecialchars($source, ENT_QUOTES, 'UTF-8') ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>

                                                        <div class="field-box">
                                                            <label>Layanan</label>
                                                            <input type="text" name="layanan" value="<?= htmlspecialchars($selectedBooking['layanan'] ?? '', ENT_QUOTES, 'UTF-8') ?>" list="serviceSuggestions">
                                                        </div>
                                                        <div class="field-box">
                                                            <label>Armada Terhubung</label>
                                                            <select name="armada_id">
                                                                <option value="0">Belum ditentukan</option>
                                                                <?php foreach ($armadaRows as $armada): ?>
                                                                    <option value="<?= intval($armada['id']) ?>" <?= intval($selectedBooking['armada_id'] ?? 0) === intval($armada['id']) ? 'selected' : '' ?>>
                                                                        <?= htmlspecialchars($armada['mobil'], ENT_QUOTES, 'UTF-8') ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>

                                                        <div class="field-box">
                                                            <label>Nama Pemesan</label>
                                                            <input type="text" name="nama" value="<?= htmlspecialchars($selectedBooking['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                        </div>
                                                        <div class="field-box">
                                                            <label>Nomor WhatsApp</label>
                                                            <input type="text" name="whatsapp" value="<?= htmlspecialchars($selectedBooking['whatsapp'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                        </div>

                                                        <div class="field-box">
                                                            <label>Jenis Mobil</label>
                                                            <input type="text" name="jenis_mobil" value="<?= htmlspecialchars($selectedBooking['jenis_mobil'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                        </div>
                                                        <div class="field-box">
                                                            <label>Durasi</label>
                                                            <input type="text" name="durasi" value="<?= htmlspecialchars($selectedBooking['durasi'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                        </div>

                                                        <div class="field-box">
                                                            <label>Paket Armada</label>
                                                            <input type="text" value="<?= htmlspecialchars(bookingDriverPackageDisplayLabel($selectedBooking), ENT_QUOTES, 'UTF-8') ?>" readonly>
                                                        </div>

                                                        <div class="field-box">
                                                            <label>Tanggal Mulai</label>
                                                            <input type="date" name="tanggal" value="<?= htmlspecialchars($selectedBooking['tanggal'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                        </div>
                                                        <div class="field-box">
                                                            <label>Jam Mulai</label>
                                                            <input type="time" name="jam" value="<?= htmlspecialchars($selectedBooking['jam'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                        </div>

                                                        <div class="field-box">
                                                            <label>Tanggal Selesai</label>
                                                            <input type="date" name="tanggal_selesai" value="<?= htmlspecialchars($selectedBooking['tanggal_selesai'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                        </div>
                                                        <div class="field-box">
                                                            <label>Jam Selesai</label>
                                                            <input type="time" name="jam_selesai" value="<?= htmlspecialchars($selectedBooking['jam_selesai'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                        </div>

                                                        <div class="field-box">
                                                            <label>Jumlah Penumpang</label>
                                                            <input type="number" name="jumlah_penumpang" min="0" value="<?= intval($selectedBooking['jumlah_penumpang'] ?? 0) ?>">
                                                        </div>
                                                        <div class="field-box">
                                                            <label>Jumlah Barang</label>
                                                            <input type="number" name="jumlah_barang" min="0" value="<?= intval($selectedBooking['jumlah_barang'] ?? 0) ?>">
                                                        </div>

                                                        <div class="field-box full-span">
                                                            <label>Lokasi Jemput</label>
                                                            <input type="text" name="lokasi_jemput" value="<?= htmlspecialchars($selectedBooking['lokasi_jemput'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                        </div>

                                                        <div class="field-box full-span">
                                                            <label>Tujuan / Area Penggunaan</label>
                                                            <input type="text" name="tujuan" value="<?= htmlspecialchars($selectedBooking['tujuan'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                        </div>
                                                    </div>

                                                    <div class="booking-editor-section">
                                                        <span class="section-kicker">Status & Pembayaran</span>
                                                        <h3>Update Workflow</h3>
                                                    </div>

                                                    <div class="form-grid">
                                                        <div class="field-box">
                                                            <label>Status Booking</label>
                                                            <select name="status">
                                                                <?php foreach ($bookingStatuses as $status): ?>
                                                                    <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= ($selectedBooking['status'] ?? '') === $status ? 'selected' : '' ?>><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <div class="field-box">
                                                            <label>Skema Pembayaran</label>
                                                            <select name="payment_scheme">
                                                                <?php foreach ($paymentSchemes as $scheme): ?>
                                                                    <option value="<?= htmlspecialchars($scheme, ENT_QUOTES, 'UTF-8') ?>" <?= ($selectedBooking['payment_scheme'] ?? '') === $scheme ? 'selected' : '' ?>><?= htmlspecialchars($scheme, ENT_QUOTES, 'UTF-8') ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>

                                                        <div class="field-box">
                                                            <label>Status Pembayaran</label>
                                                            <select name="payment_status">
                                                                <?php foreach ($paymentStatuses as $paymentStatus): ?>
                                                                    <option value="<?= htmlspecialchars($paymentStatus, ENT_QUOTES, 'UTF-8') ?>" <?= ($selectedBooking['payment_status'] ?? '') === $paymentStatus ? 'selected' : '' ?>><?= htmlspecialchars($paymentStatus, ENT_QUOTES, 'UTF-8') ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>

                                                        <div class="field-box full-span">
                                                            <label>Aksi Cepat Status Booking</label>
                                                            <div class="payment-quick-actions">
                                                                <button type="button" class="btn btn-admin-soft btn-sm" data-status-action="waiting-payment">Menunggu Pembayaran</button>
                                                                <button type="button" class="btn btn-admin-soft btn-sm" data-payment-action="dp">Tandai DP Masuk</button>
                                                                <button type="button" class="btn btn-admin-soft btn-sm" data-status-action="confirmed">Terkonfirmasi</button>
                                                                <button type="button" class="btn btn-admin-soft btn-sm" data-status-action="running">Berjalan</button>
                                                                <button type="button" class="btn btn-admin-soft btn-sm" data-payment-action="full">Tandai Lunas</button>
                                                                <button type="button" class="btn btn-admin-soft btn-sm" data-status-action="finished">Selesai</button>
                                                                <button type="button" class="btn btn-admin-soft btn-sm" data-status-action="cancelled">Dibatalkan</button>
                                                            </div>
                                                            <small>Pilih aksi cepat untuk memperbarui status yang nanti juga akan terlihat di halaman tracking pelanggan.</small>
                                                        </div>

                                                        <div class="field-box">
                                                            <label>Total Harga</label>
                                                            <input type="text" name="total_harga" value="<?= intval($selectedBooking['total_harga'] ?? 0) ?>" inputmode="numeric" data-total-harga data-money-input>
                                                        </div>

                                                        <div class="field-box">
                                                            <label>Nominal Sudah Dibayar</label>
                                                            <input type="text" name="uang_muka" value="<?= intval($selectedBooking['uang_muka'] ?? 0) ?>" inputmode="numeric" data-uang-muka data-money-input>
                                                            <small>Isi nominal yang sudah masuk. Jika baru DP, isi nominal DP. Jika sudah lunas, isi sama dengan total harga.</small>
                                                        </div>
                                                        <div class="field-box">
                                                            <label>Sisa Pembayaran</label>
                                                            <input type="text" name="sisa_pembayaran" value="<?= intval($selectedBooking['sisa_pembayaran'] ?? 0) ?>" inputmode="numeric" data-sisa-pembayaran data-money-input readonly>
                                                        </div>

                                                        <div class="field-box payment-summary-card">
                                                            <label>Ringkasan Pembayaran</label>
                                                            <div class="payment-summary-panel">
                                                                <strong data-payment-summary-text><?= htmlspecialchars(bookingPaymentNoteText($selectedBooking), ENT_QUOTES, 'UTF-8') ?></strong>
                                                                <span>Skema dan status akan disesuaikan otomatis saat data pembayaran diperbarui.</span>
                                                            </div>
                                                        </div>

                                                        <div class="field-box full-span">
                                                            <label>Keterangan Pembayaran</label>
                                                            <textarea name="payment_note" data-payment-note placeholder="Contoh: Total Rp 500.000, sudah masuk DP Rp 200.000, sisa Rp 300.000 dibayar saat penjemputan."><?= htmlspecialchars(bookingPaymentNoteText($selectedBooking), ENT_QUOTES, 'UTF-8') ?></textarea>
                                                            <small>Keterangan ini akan membantu admin saat follow-up dan bisa tampil saat pelanggan melacak booking.</small>
                                                        </div>

                                                        <div class="field-box full-span">
                                                            <label>Aksi Cepat Pembayaran</label>
                                                            <div class="payment-quick-actions">
                                                                <button type="button" class="btn btn-admin-soft btn-sm" data-payment-action="dp">Gunakan Sebagai DP</button>
                                                                <button type="button" class="btn btn-admin-soft btn-sm" data-payment-action="full">Tandai Lunas</button>
                                                            </div>
                                                        </div>

                                                        <div class="field-box full-span">
                                                            <label>Catatan Pelanggan</label>
                                                            <textarea name="catatan"><?= htmlspecialchars($selectedBooking['catatan'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                                        </div>

                                                        <div class="field-box full-span">
                                                            <label>Catatan Admin</label>
                                                            <textarea name="admin_note"><?= htmlspecialchars($selectedBooking['admin_note'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                                        </div>
                                                    </div>

                                                    <div class="action-group">
                                                        <button type="submit" class="btn btn-main">Simpan Update Booking</button>
                                                        <a href="<?= htmlspecialchars(whatsappUrl($selectedBooking['whatsapp'] ?? '', buildBookingWhatsappMessage($selectedBooking, siteSetting($siteSettings, 'site_name', 'Narasaon Travel'), 'general')), ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-wa">Chat Umum</a>
                                                        <a href="<?= htmlspecialchars(whatsappUrl($selectedBooking['whatsapp'] ?? '', buildPaymentMessage($selectedBooking, 'dp', siteSetting($siteSettings, 'site_name', 'Narasaon Travel'), $activeBankAccounts)), ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-admin-soft">Kirim Instruksi DP</a>
                                                        <a href="<?= htmlspecialchars(whatsappUrl($selectedBooking['whatsapp'] ?? '', buildPaymentMessage($selectedBooking, 'full', siteSetting($siteSettings, 'site_name', 'Narasaon Travel'), $activeBankAccounts)), ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-admin-soft">Kirim Pelunasan</a>
                                                    </div>
                                                </form>
                                            </div>

                                            <div class="content-card booking-editor-pane booking-editor-side">
                                                <div class="booking-editor-section">
                                                    <span class="section-kicker">Arah Kerja Admin</span>
                                                    <h3>Checklist Operasional</h3>
                                                </div>

                                                <div class="notice-banner mb-3">
                                                    Tracking pelanggan untuk kode ini dapat dibuka di:
                                                    <a href="<?= htmlspecialchars($trackingBaseUrl . '?kode=' . urlencode($selectedBooking['kode_booking']), ENT_QUOTES, 'UTF-8') ?>" target="_blank">halaman lacak booking</a>.
                                                </div>

                                                <div class="timeline-mini">
                                                    <div>
                                                        <strong>1. Pastikan data pelanggan lengkap</strong>
                                                        <p>Nomor WhatsApp, jadwal, titik jemput, dan layanan harus sudah benar sebelum follow-up pembayaran.</p>
                                                    </div>
                                                    <div>
                                                        <strong>2. Kirim instruksi DP atau pelunasan</strong>
                                                        <p>Gunakan tombol WhatsApp di panel kiri untuk mengirim pesan pembayaran sesuai kondisi booking.</p>
                                                    </div>
                                                    <div>
                                                        <strong>3. Update status setiap perubahan</strong>
                                                        <p>Begitu DP masuk atau perjalanan berjalan, ubah status booking agar pelanggan juga bisa melihat progresnya saat tracking.</p>
                                                    </div>
                                                    <div>
                                                        <strong>4. Tutup booking saat unit selesai</strong>
                                                        <p>Ketika mobil sudah kembali dan pembayaran selesai, ubah status menjadi <b>Selesai</b>.</p>
                                                    </div>
                                                </div>

                                                <div class="metric-line mt-4">
                                                    <span>Kode booking</span>
                                                    <strong><?= htmlspecialchars($selectedBooking['kode_booking'] ?? '-', ENT_QUOTES, 'UTF-8') ?></strong>
                                                </div>
                                                <div class="metric-line">
                                                    <span>Paket armada</span>
                                                    <strong><?= htmlspecialchars(bookingDriverPackageDisplayLabel($selectedBooking), ENT_QUOTES, 'UTF-8') ?></strong>
                                                </div>
                                                <div class="metric-line">
                                                    <span>Status sekarang</span>
                                                    <strong><?= htmlspecialchars($selectedBooking['status'] ?? '-', ENT_QUOTES, 'UTF-8') ?></strong>
                                                </div>
                                                <div class="metric-line">
                                                    <span>Status pembayaran</span>
                                                    <strong><?= htmlspecialchars($selectedBooking['payment_status'] ?? '-', ENT_QUOTES, 'UTF-8') ?></strong>
                                                </div>
                                                <div class="metric-line">
                                                    <span>Sisa pembayaran</span>
                                                    <strong><?= formatRupiah($selectedBooking['sisa_pembayaran'] ?? 0) ?></strong>
                                                </div>
                                                <div class="payment-summary-block">
                                                    <span>Keterangan pembayaran</span>
                                                    <p><?= htmlspecialchars(bookingPaymentNoteText($selectedBooking), ENT_QUOTES, 'UTF-8') ?></p>
                                                </div>
                                                <div class="payment-summary-block">
                                                    <span>Status yang dilihat pelanggan</span>
                                                    <p><?= htmlspecialchars(bookingStatusSummary($selectedBooking), ENT_QUOTES, 'UTF-8') ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if ($tab === 'create-booking'): ?>
                <section class="split-layout">
                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Tambah Pesanan</span>
                                <h2>Input Booking Manual</h2>
                                <p>Gunakan form ini saat pesanan datang lewat telepon, WhatsApp, atau saat admin ingin memasukkan booking langsung dari dashboard.</p>
                            </div>
                        </div>

                        <form method="post" data-payment-group>
                            <input type="hidden" name="action" value="create_manual_booking">

                            <div class="form-grid">
                                <div class="field-box">
                                    <label>Layanan</label>
                                    <input type="text" name="layanan" list="serviceSuggestions" placeholder="Contoh: Rental / Carter Mobil" required>
                                </div>
                                <div class="field-box">
                                    <label>Armada</label>
                                    <select name="armada_id">
                                        <option value="0">Belum ditentukan</option>
                                        <?php foreach ($armadaRows as $armada): ?>
                                            <option value="<?= intval($armada['id']) ?>"><?= htmlspecialchars($armada['mobil'], ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="field-box">
                                    <label>Nama Pemesan</label>
                                    <input type="text" name="nama" required>
                                </div>
                                <div class="field-box">
                                    <label>Nomor WhatsApp</label>
                                    <input type="text" name="whatsapp" required>
                                </div>

                                <div class="field-box">
                                    <label>Jenis Mobil Manual</label>
                                    <input type="text" name="jenis_mobil" placeholder="Isi jika unit belum ada di daftar armada">
                                </div>
                                <div class="field-box">
                                    <label>Durasi</label>
                                    <input type="text" name="durasi" placeholder="Contoh: 2 hari / sekali jalan">
                                </div>

                                <div class="field-box">
                                    <label>Tanggal Mulai</label>
                                    <input type="date" name="tanggal">
                                </div>
                                <div class="field-box">
                                    <label>Jam Mulai</label>
                                    <input type="time" name="jam">
                                </div>

                                <div class="field-box">
                                    <label>Tanggal Selesai</label>
                                    <input type="date" name="tanggal_selesai">
                                </div>
                                <div class="field-box">
                                    <label>Jam Selesai</label>
                                    <input type="time" name="jam_selesai">
                                </div>

                                <div class="field-box">
                                    <label>Jumlah Penumpang</label>
                                    <input type="number" name="jumlah_penumpang" min="0" value="0">
                                </div>
                                <div class="field-box">
                                    <label>Jumlah Barang</label>
                                    <input type="number" name="jumlah_barang" min="0" value="0">
                                </div>

                                <div class="field-box full-span">
                                    <label>Lokasi Jemput</label>
                                    <input type="text" name="lokasi_jemput">
                                </div>

                                <div class="field-box full-span">
                                    <label>Tujuan / Area</label>
                                    <input type="text" name="tujuan">
                                </div>

                                <div class="field-box">
                                    <label>Sumber</label>
                                    <select name="sumber">
                                        <?php foreach ($bookingSources as $source): ?>
                                            <option value="<?= htmlspecialchars($source, ENT_QUOTES, 'UTF-8') ?>" <?= $source === 'Admin' ? 'selected' : '' ?>><?= htmlspecialchars($source, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="field-box">
                                    <label>Status Booking</label>
                                    <select name="status">
                                        <?php foreach ($bookingStatuses as $status): ?>
                                            <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="field-box">
                                    <label>Skema Pembayaran</label>
                                    <select name="payment_scheme">
                                        <?php foreach ($paymentSchemes as $scheme): ?>
                                            <option value="<?= htmlspecialchars($scheme, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($scheme, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="field-box">
                                    <label>Status Pembayaran</label>
                                    <select name="payment_status">
                                        <?php foreach ($paymentStatuses as $paymentStatus): ?>
                                            <option value="<?= htmlspecialchars($paymentStatus, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($paymentStatus, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="field-box full-span">
                                    <label>Aksi Cepat Status Booking</label>
                                    <div class="payment-quick-actions">
                                        <button type="button" class="btn btn-admin-soft btn-sm" data-status-action="waiting-payment">Menunggu Pembayaran</button>
                                        <button type="button" class="btn btn-admin-soft btn-sm" data-payment-action="dp">Tandai DP Masuk</button>
                                        <button type="button" class="btn btn-admin-soft btn-sm" data-status-action="confirmed">Terkonfirmasi</button>
                                        <button type="button" class="btn btn-admin-soft btn-sm" data-status-action="running">Berjalan</button>
                                        <button type="button" class="btn btn-admin-soft btn-sm" data-payment-action="full">Tandai Lunas</button>
                                        <button type="button" class="btn btn-admin-soft btn-sm" data-status-action="finished">Selesai</button>
                                        <button type="button" class="btn btn-admin-soft btn-sm" data-status-action="cancelled">Dibatalkan</button>
                                    </div>
                                    <small>Tombol ini membantu admin mengisi status secara cepat sejak booking pertama kali dimasukkan.</small>
                                </div>

                                <div class="field-box">
                                    <label>Total Harga</label>
                                    <input type="text" name="total_harga" value="0" inputmode="numeric" data-total-harga data-money-input>
                                </div>
                                <div class="field-box">
                                    <label>Nominal Sudah Dibayar</label>
                                    <input type="text" name="uang_muka" value="0" inputmode="numeric" data-uang-muka data-money-input>
                                    <small>Untuk DP isi nominal yang sudah dibayar. Jika sudah lunas, isi sama dengan total harga.</small>
                                </div>
                                <div class="field-box">
                                    <label>Sisa Pembayaran</label>
                                    <input type="text" name="sisa_pembayaran" value="0" inputmode="numeric" data-sisa-pembayaran data-money-input readonly>
                                </div>

                                <div class="field-box payment-summary-card">
                                    <label>Ringkasan Pembayaran</label>
                                    <div class="payment-summary-panel">
                                        <strong data-payment-summary-text>Total booking masih menunggu penetapan harga dari admin. Belum ada pembayaran yang dicatat.</strong>
                                        <span>Ringkasan ini akan ikut berubah saat Anda mengisi total harga dan nominal yang sudah dibayar.</span>
                                    </div>
                                </div>

                                <div class="field-box full-span">
                                    <label>Keterangan Pembayaran</label>
                                    <textarea name="payment_note" data-payment-note placeholder="Contoh: Total Rp 500.000, baru bayar DP Rp 200.000, sisa Rp 300.000 dibayar sebelum keberangkatan."></textarea>
                                    <small>Biarkan kosong jika ingin sistem membuat keterangan otomatis berdasarkan total dan nominal yang sudah dibayar.</small>
                                </div>

                                <div class="field-box full-span">
                                    <label>Aksi Cepat Pembayaran</label>
                                    <div class="payment-quick-actions">
                                        <button type="button" class="btn btn-admin-soft btn-sm" data-payment-action="dp">Gunakan Sebagai DP</button>
                                        <button type="button" class="btn btn-admin-soft btn-sm" data-payment-action="full">Tandai Lunas</button>
                                    </div>
                                </div>

                                <div class="field-box full-span">
                                    <label>Catatan Pelanggan</label>
                                    <textarea name="catatan"></textarea>
                                </div>

                                <div class="field-box full-span">
                                    <label>Catatan Admin</label>
                                    <textarea name="admin_note" placeholder="Contoh: pelanggan minta driver standby, transfer menyusul malam ini"></textarea>
                                </div>
                            </div>

                            <div class="action-group">
                                <button type="submit" class="btn btn-main">Simpan Pesanan Baru</button>
                                <a href="dashboard.php?tab=bookings" class="btn btn-admin-soft">Buka Daftar Pesanan</a>
                            </div>
                        </form>
                    </div>

                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Tujuan Form</span>
                                <h2>Kapan Dipakai</h2>
                            </div>
                        </div>

                        <div class="timeline-mini">
                            <div>
                                <strong>Pesanan datang via telepon</strong>
                                <p>Admin bisa langsung input tanpa menyuruh pelanggan isi form dari website.</p>
                            </div>
                            <div>
                                <strong>Follow-up dari WhatsApp</strong>
                                <p>Jika pelanggan booking lewat chat, admin tinggal input manual lalu status booking tetap bisa dilacak via kode booking.</p>
                            </div>
                            <div>
                                <strong>Pencatatan uang muka</strong>
                                <p>Admin bisa langsung mengisi total harga dan nominal DP agar progres pembayaran lebih rapi sejak awal.</p>
                            </div>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($tab === 'armada'): ?>
                <section class="split-layout">
                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Daftar Armada</span>
                                <h2>Unit yang Tampil di Website</h2>
                                <p>Kelola harga dasar, biaya include supir, minimal DP, fasilitas, kategori, dan status tayang armada dari satu daftar yang lebih ringkas.</p>
                            </div>
                            <a href="dashboard.php?tab=armada&manage_armada=1" class="btn btn-main">Tambah Armada</a>
                        </div>

                        <div class="table-shell">
                            <div class="table-scroll">
                                <table class="table-modern">
                                    <thead>
                                        <tr>
                                            <th>Armada</th>
                                            <th>Layanan</th>
                                            <th>Harga</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($armadaRows as $armada): ?>
                                            <tr>
                                                <td>
                                                    <div class="meta-stack">
                                                        <strong><?= htmlspecialchars($armada['mobil'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                        <small><?= htmlspecialchars($armada['nama'], ENT_QUOTES, 'UTF-8') ?></small>
                                                    </div>
                                                </td>
                                                <td><?= htmlspecialchars($armada['service'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td>
                                                    <div class="meta-stack">
                                                        <strong><?= htmlspecialchars(($armada['harga'] > 0 ? formatRupiah($armada['harga']) : ($armada['harga_label'] ?: 'Custom')) . ' ' . ($armada['price_note'] ?: ''), ENT_QUOTES, 'UTF-8') ?></strong>
                                                        <small>Biaya Include Supir: <?= intval($armada['driver_package_price'] ?? 0) > 0 ? formatRupiah($armada['driver_package_price']) : 'Belum diatur' ?></small>
                                                        <small>Minimal DP: <?= intval($armada['minimal_dp'] ?? 0) > 0 ? formatRupiah($armada['minimal_dp']) : 'Belum diatur' ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge-soft <?= !empty($armada['is_active']) ? 'soft-success' : 'soft-muted' ?>">
                                                        <?= !empty($armada['is_active']) ? 'Tayang' : 'Disembunyikan' ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="table-actions">
                                                        <a href="dashboard.php?tab=armada&edit_armada=<?= intval($armada['id']) ?>&manage_armada=1" class="btn btn-admin-soft btn-sm">Edit</a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Arah Pengelolaan</span>
                                <h2>Kenapa Harga Paket Perlu Lengkap</h2>
                                <p>Harga dasar, biaya include supir, dan minimal DP dari armada akan dipakai langsung untuk hitung booking serta instruksi pembayaran via WhatsApp.</p>
                            </div>
                        </div>

                        <div class="timeline-mini">
                            <div>
                                <strong>Tambah lewat modal</strong>
                                <p>Admin cukup tekan tombol `Tambah Armada` atau `Edit` dari daftar tanpa pindah ke form panjang di bawah.</p>
                            </div>
                            <div>
                                <strong>Biaya tambahan tersimpan per unit</strong>
                                <p>Setiap armada bisa punya harga dasar, biaya include supir, dan minimal DP sendiri sesuai kebijakan travel.</p>
                            </div>
                            <div>
                                <strong>Pesan WhatsApp lebih rapi</strong>
                                <p>Instruksi DP dan pelunasan sekarang dikirim dalam format detail per baris agar lebih jelas dibaca pelanggan.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <?php if ($armadaModalOpen): ?>
                    <div class="modal fade booking-editor-modal armada-editor-modal" id="armadaEditorModal" tabindex="-1" aria-hidden="true" data-armada-editor-modal data-close-url="<?= htmlspecialchars($armadaModalCloseUrl, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="modal-dialog modal-xl modal-dialog-scrollable booking-editor-dialog armada-editor-dialog">
                            <div class="modal-content booking-editor-content armada-editor-content">
                                <div class="modal-header booking-editor-header">
                                    <div>
                                        <span class="section-kicker">Manajemen Armada</span>
                                        <h2><?= $selectedArmada ? 'Edit Armada' : 'Tambah Armada Baru' ?></h2>
                                        <p>Lengkapi harga dasar, biaya include supir, minimal DP, deskripsi, dan status tayang armada dalam satu editor yang lebih fokus.</p>
                                    </div>

                                    <div class="booking-editor-header-actions">
                                        <?php if ($selectedArmada): ?>
                                            <a href="dashboard.php?tab=armada&manage_armada=1" class="btn btn-admin-soft">Armada Baru</a>
                                        <?php endif; ?>
                                        <button type="button" class="btn-close booking-editor-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                    </div>
                                </div>

                                <div class="modal-body booking-editor-body">
                                    <div class="booking-editor-layout">
                                        <div class="content-card booking-editor-pane">
                                            <form method="post">
                                                <input type="hidden" name="action" value="save_armada">
                                                <input type="hidden" name="armada_id" value="<?= intval($selectedArmada['id'] ?? 0) ?>">

                                                <div class="form-grid">
                                                    <div class="field-box">
                                                        <label>Nama Paket</label>
                                                        <input type="text" name="nama" value="<?= htmlspecialchars($selectedArmada['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                                                    </div>
                                                    <div class="field-box">
                                                        <label>Nama Mobil</label>
                                                        <input type="text" name="mobil" value="<?= htmlspecialchars($selectedArmada['mobil'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                                                    </div>

                                                    <div class="field-box">
                                                        <label>Harga</label>
                                                        <input type="text" name="harga" value="<?= intval($selectedArmada['harga'] ?? 0) ?>" inputmode="numeric" data-money-input>
                                                    </div>
                                                    <div class="field-box">
                                                        <label>Biaya Include Supir</label>
                                                        <input type="text" name="driver_package_price" value="<?= intval($selectedArmada['driver_package_price'] ?? 0) ?>" placeholder="Contoh: 750000" inputmode="numeric" data-money-input>
                                                        <small>Nominal ini akan dijumlahkan ke tarif dasar saat pelanggan memilih include supir di booking armada.</small>
                                                    </div>

                                                    <div class="field-box">
                                                        <label>Minimal DP</label>
                                                        <input type="text" name="minimal_dp" value="<?= intval($selectedArmada['minimal_dp'] ?? 0) ?>" placeholder="Contoh: 200000" inputmode="numeric" data-money-input>
                                                        <small>Nominal ini dipakai otomatis untuk pesan instruksi DP ke WhatsApp.</small>
                                                    </div>

                                                    <div class="field-box">
                                                        <label>Label Harga</label>
                                                        <input type="text" name="harga_label" value="<?= htmlspecialchars($selectedArmada['harga_label'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: Rp 450K">
                                                    </div>
                                                    <div class="field-box">
                                                        <label>Catatan Harga</label>
                                                        <input type="text" name="price_note" value="<?= htmlspecialchars($selectedArmada['price_note'] ?? '/ Hari', ENT_QUOTES, 'UTF-8') ?>">
                                                    </div>

                                                    <div class="field-box">
                                                        <label>Badge Status</label>
                                                        <input type="text" name="status_badge" value="<?= htmlspecialchars($selectedArmada['status_badge'] ?? 'Tersedia', ENT_QUOTES, 'UTF-8') ?>">
                                                    </div>
                                                    <div class="field-box">
                                                        <label>Kategori Filter</label>
                                                        <input type="text" name="category" value="<?= htmlspecialchars($selectedArmada['category'] ?? 'all', ENT_QUOTES, 'UTF-8') ?>" placeholder="family premium rombongan">
                                                    </div>

                                                    <div class="field-box">
                                                        <label>Layanan Terkait</label>
                                                        <input type="text" name="service" value="<?= htmlspecialchars($selectedArmada['service'] ?? 'Rental / Carter Mobil', ENT_QUOTES, 'UTF-8') ?>">
                                                    </div>
                                                    <div class="field-box">
                                                        <label>Urutan Tampil</label>
                                                        <input type="number" name="sort_order" value="<?= intval($selectedArmada['sort_order'] ?? 0) ?>">
                                                    </div>

                                                    <div class="field-box">
                                                        <label>Kapasitas</label>
                                                        <input type="text" name="capacity" value="<?= htmlspecialchars($selectedArmada['capacity'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                    </div>
                                                    <div class="field-box">
                                                        <label>Bahan Bakar</label>
                                                        <input type="text" name="fuel" value="<?= htmlspecialchars($selectedArmada['fuel'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                    </div>

                                                    <div class="field-box">
                                                        <label>Transmisi</label>
                                                        <input type="text" name="transmission" value="<?= htmlspecialchars($selectedArmada['transmission'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                    </div>
                                                    <div class="field-box">
                                                        <label>Tampilkan di Website</label>
                                                        <div class="checkbox-row">
                                                            <input type="checkbox" name="is_active" value="1" <?= !isset($selectedArmada['is_active']) || !empty($selectedArmada['is_active']) ? 'checked' : '' ?>>
                                                            <span>Aktifkan armada ini</span>
                                                        </div>
                                                    </div>

                                                    <div class="field-box full-span">
                                                        <label>URL Gambar</label>
                                                        <input type="text" name="gambar" value="<?= htmlspecialchars($selectedArmada['gambar'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                    </div>

                                                    <div class="field-box full-span">
                                                        <label>Deskripsi Singkat</label>
                                                        <textarea name="deskripsi"><?= htmlspecialchars($selectedArmada['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                                    </div>

                                                    <div class="field-box full-span">
                                                        <label>Detail Armada</label>
                                                        <textarea name="detail"><?= htmlspecialchars($selectedArmada['detail'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                                    </div>

                                                    <div class="field-box full-span">
                                                        <label>Fasilitas</label>
                                                        <textarea name="fasilitas"><?= htmlspecialchars($selectedArmada['fasilitas'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                                        <small>Pisahkan dengan koma. Contoh: AC dingin, Bagasi luas, Driver profesional</small>
                                                    </div>

                                                    <div class="field-box full-span">
                                                        <label>Hot Sale</label>
                                                        <div class="checkbox-row">
                                                            <input type="checkbox" name="hot_sale" value="1" <?= !empty($selectedArmada['hot_sale']) ? 'checked' : '' ?>>
                                                            <span>Tandai sebagai unit favorit</span>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="action-group">
                                                    <button type="submit" class="btn btn-main">Simpan Armada</button>
                                                    <?php if ($selectedArmada): ?>
                                                        <button type="submit" formaction="dashboard.php?tab=armada" formmethod="post" name="action" value="delete_armada" class="btn btn-admin-danger" data-confirm-button data-confirm-title="Hapus Armada" data-confirm-message="Armada ini akan dihapus dari dashboard. Lanjutkan?">Hapus Armada</button>
                                                    <?php endif; ?>
                                                </div>
                                            </form>
                                        </div>

                                        <div class="content-card booking-editor-side armada-editor-side">
                                            <div class="armada-preview-card">
                                                <?php if (!empty($selectedArmada['gambar'])): ?>
                                                    <div class="armada-preview-media" style="background-image: url('<?= htmlspecialchars($selectedArmada['gambar'], ENT_QUOTES, 'UTF-8') ?>');"></div>
                                                <?php else: ?>
                                                    <div class="armada-preview-media armada-preview-placeholder">
                                                        <span>Preview Armada</span>
                                                    </div>
                                                <?php endif; ?>

                                                <div class="armada-preview-copy">
                                                    <span><?= htmlspecialchars($selectedArmada['service'] ?? 'Rental / Carter Mobil', ENT_QUOTES, 'UTF-8') ?></span>
                                                    <h3><?= htmlspecialchars($selectedArmada['mobil'] ?? 'Unit Baru', ENT_QUOTES, 'UTF-8') ?></h3>
                                                    <p><?= htmlspecialchars($selectedArmada['deskripsi'] ?? 'Isi data armada agar harga, minimal DP, dan detail unit bisa langsung dipakai untuk operasional dan tindak lanjut WhatsApp.', ENT_QUOTES, 'UTF-8') ?></p>
                                                </div>

                                                    <div class="armada-preview-metrics">
                                                    <div>
                                                        <strong><?= !empty($selectedArmada['harga']) ? formatRupiah($selectedArmada['harga']) : (($selectedArmada['harga_label'] ?? 'Custom') ?: 'Custom') ?></strong>
                                                        <span>Tarif utama</span>
                                                    </div>
                                                    <div>
                                                        <strong><?= !empty($selectedArmada['driver_package_price']) ? formatRupiah($selectedArmada['driver_package_price']) : 'Belum diatur' ?></strong>
                                                        <span>Biaya Include Supir</span>
                                                    </div>
                                                    <div>
                                                        <strong><?= !empty($selectedArmada['minimal_dp']) ? formatRupiah($selectedArmada['minimal_dp']) : 'Belum diatur' ?></strong>
                                                        <span>Minimal DP</span>
                                                    </div>
                                                    <div>
                                                        <strong><?= htmlspecialchars($selectedArmada['capacity'] ?? '-', ENT_QUOTES, 'UTF-8') ?></strong>
                                                        <span>Kapasitas</span>
                                                    </div>
                                                </div>

                                                <div class="payment-summary-block">
                                                    <span>Catatan Operasional</span>
                                                    <p>Jika biaya include supir atau minimal DP belum diisi, website dan pesan WhatsApp akan menandainya sebagai menunggu konfirmasi admin agar tidak muncul nominal anomali.</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($tab === 'layanan'): ?>
                <section class="split-layout">
                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Paket Layanan</span>
                                <h2>Konten Layanan untuk Homepage</h2>
                                <p>Data di sini dipakai untuk menyusun pilihan layanan yang tampil di homepage dan area informasi layanan.</p>
                            </div>
                            <a href="dashboard.php?tab=layanan" class="btn btn-admin-soft">Reset Form</a>
                        </div>

                        <div class="table-shell">
                            <div class="table-scroll">
                                <table class="table-modern">
                                    <thead>
                                        <tr>
                                            <th>Layanan</th>
                                            <th>CTA</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($serviceRows as $service): ?>
                                            <tr>
                                                <td>
                                                    <div class="meta-stack">
                                                        <strong><?= htmlspecialchars($service['nama'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                        <small><?= htmlspecialchars($service['ringkas'], ENT_QUOTES, 'UTF-8') ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="meta-stack">
                                                        <strong><?= htmlspecialchars($service['cta_label'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                        <small><?= htmlspecialchars($service['cta_url'], ENT_QUOTES, 'UTF-8') ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge-soft <?= !empty($service['is_active']) ? 'soft-success' : 'soft-muted' ?>">
                                                        <?= !empty($service['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="table-actions">
                                                        <a href="dashboard.php?tab=layanan&edit_service=<?= intval($service['id']) ?>" class="btn btn-admin-soft btn-sm">Edit</a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Form Layanan</span>
                                <h2><?= $selectedServicePackage ? 'Edit Paket Layanan' : 'Tambah Paket Layanan' ?></h2>
                            </div>
                        </div>

                        <form method="post">
                            <input type="hidden" name="action" value="save_service_package">
                            <input type="hidden" name="service_id" value="<?= intval($selectedServicePackage['id'] ?? 0) ?>">

                            <div class="form-grid">
                                <div class="field-box">
                                    <label>Nama Layanan</label>
                                    <input type="text" name="nama" value="<?= htmlspecialchars($selectedServicePackage['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                                </div>
                                <div class="field-box">
                                    <label>Icon HTML Entity</label>
                                    <input type="text" name="icon" value="<?= htmlspecialchars($selectedServicePackage['icon'] ?? '&#128664;', ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: &#9992;">
                                </div>

                                <div class="field-box full-span">
                                    <label>Ringkasan</label>
                                    <input type="text" name="ringkas" value="<?= htmlspecialchars($selectedServicePackage['ringkas'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                </div>

                                <div class="field-box full-span">
                                    <label>Deskripsi</label>
                                    <textarea name="deskripsi"><?= htmlspecialchars($selectedServicePackage['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="field-box">
                                    <label>Label Tombol</label>
                                    <input type="text" name="cta_label" value="<?= htmlspecialchars($selectedServicePackage['cta_label'] ?? 'Lihat Detail', ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="field-box">
                                    <label>URL Tombol</label>
                                    <input type="text" name="cta_url" value="<?= htmlspecialchars($selectedServicePackage['cta_url'] ?? '#', ENT_QUOTES, 'UTF-8') ?>">
                                </div>

                                <div class="field-box">
                                    <label>Badge</label>
                                    <input type="text" name="badge" value="<?= htmlspecialchars($selectedServicePackage['badge'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="field-box">
                                    <label>Urutan</label>
                                    <input type="number" name="sort_order" value="<?= intval($selectedServicePackage['sort_order'] ?? 0) ?>">
                                </div>

                                <div class="field-box full-span">
                                    <label>Tampilkan di Website</label>
                                    <div class="checkbox-row">
                                        <input type="checkbox" name="is_active" value="1" <?= !isset($selectedServicePackage['is_active']) || !empty($selectedServicePackage['is_active']) ? 'checked' : '' ?>>
                                        <span>Aktifkan paket layanan ini</span>
                                    </div>
                                </div>
                            </div>

                            <div class="action-group">
                                <button type="submit" class="btn btn-main">Simpan Paket Layanan</button>
                                <?php if ($selectedServicePackage): ?>
                                    <button type="submit" formaction="dashboard.php?tab=layanan" formmethod="post" name="action" value="delete_service_package" class="btn btn-admin-danger" data-confirm-button data-confirm-title="Hapus Layanan" data-confirm-message="Paket layanan ini akan dihapus. Lanjutkan?">Hapus Layanan</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($tab === 'social'): ?>
                <section class="split-layout">
                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Sosial & Kontak</span>
                                <h2>Kelola Semua Tautan Publik</h2>
                                <p>Atur telepon, WhatsApp, email, Instagram, TikTok, Facebook, YouTube, dan Google Maps dari satu form yang rapi.</p>
                            </div>
                        </div>

                        <form method="post">
                            <input type="hidden" name="action" value="save_social_links">

                            <div class="form-grid">
                                <div class="form-section-title full-span">
                                    <strong>Kontak Utama</strong>
                                    <span>Data ini dipakai di beranda, footer, tombol WhatsApp mengambang, dan bagian kontak website.</span>
                                </div>

                                <div class="field-box">
                                    <label>Nomor Telepon</label>
                                    <input type="text" name="contact_phone" value="<?= htmlspecialchars(siteSetting($siteSettings, 'contact_phone', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="field-box">
                                    <label>Nomor WhatsApp</label>
                                    <input type="text" name="contact_whatsapp" value="<?= htmlspecialchars(siteSetting($siteSettings, 'contact_whatsapp', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="field-box full-span">
                                    <label>Email Bisnis</label>
                                    <input type="text" name="contact_email" value="<?= htmlspecialchars(siteSetting($siteSettings, 'contact_email', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>

                                <div class="form-section-title full-span">
                                    <strong>Social Media</strong>
                                    <span>Isi label yang ingin tampil di website dan tautan lengkap untuk masing-masing channel.</span>
                                </div>

                                <div class="field-box">
                                    <label>Label Instagram</label>
                                    <input type="text" name="instagram_label" value="<?= htmlspecialchars(siteSetting($siteSettings, 'instagram_label', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="field-box">
                                    <label>URL Instagram</label>
                                    <input type="text" name="instagram_url" value="<?= htmlspecialchars(siteSetting($siteSettings, 'instagram_url', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>

                                <div class="field-box">
                                    <label>Label TikTok</label>
                                    <input type="text" name="tiktok_label" value="<?= htmlspecialchars(siteSetting($siteSettings, 'tiktok_label', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="field-box">
                                    <label>URL TikTok</label>
                                    <input type="text" name="tiktok_url" value="<?= htmlspecialchars(siteSetting($siteSettings, 'tiktok_url', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>

                                <div class="field-box">
                                    <label>Label Facebook</label>
                                    <input type="text" name="facebook_label" value="<?= htmlspecialchars(siteSetting($siteSettings, 'facebook_label', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="field-box">
                                    <label>URL Facebook</label>
                                    <input type="text" name="facebook_url" value="<?= htmlspecialchars(siteSetting($siteSettings, 'facebook_url', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>

                                <div class="field-box">
                                    <label>Label YouTube</label>
                                    <input type="text" name="youtube_label" value="<?= htmlspecialchars(siteSetting($siteSettings, 'youtube_label', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="field-box">
                                    <label>URL YouTube</label>
                                    <input type="text" name="youtube_url" value="<?= htmlspecialchars(siteSetting($siteSettings, 'youtube_url', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>

                                <div class="field-box">
                                    <label>Label Google Maps</label>
                                    <input type="text" name="maps_label" value="<?= htmlspecialchars(siteSetting($siteSettings, 'maps_label', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="field-box">
                                    <label>URL Google Maps</label>
                                    <input type="text" name="maps_url" value="<?= htmlspecialchars(siteSetting($siteSettings, 'maps_url', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                            </div>

                            <div class="action-group">
                                <button type="submit" class="btn btn-main">Simpan Tautan Sosial</button>
                            </div>
                        </form>
                    </div>

                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Preview Tautan</span>
                                <h2>Channel yang Sedang Aktif</h2>
                                <p>Website akan menampilkan hanya channel yang punya tautan valid. Rekening aktif juga dipakai otomatis untuk instruksi pembayaran lewat WhatsApp.</p>
                            </div>
                        </div>

                        <?php if (!empty($siteSocialChannels)): ?>
                            <div class="timeline-mini">
                                <?php foreach ($siteSocialChannels as $channel): ?>
                                    <div>
                                        <strong><?= htmlspecialchars($channel['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <p><?= htmlspecialchars($channel['label'], ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-card">Belum ada tautan sosial yang aktif.</div>
                        <?php endif; ?>

                        <div class="payment-summary-block">
                            <span>Rekening Aktif</span>
                            <p><?= $bankAccountCount > 0 ? $bankAccountCount . ' rekening aktif siap dipakai untuk pesan WA DP dan pelunasan.' : 'Belum ada rekening aktif. Pesan WhatsApp pembayaran akan menampilkan catatan bahwa nomor rekening dikirim terpisah.' ?></p>
                        </div>

                        <?php if (!empty($activeBankAccounts)): ?>
                            <ul class="stack-list">
                                <?php foreach ($activeBankAccounts as $account): ?>
                                    <li>
                                        <div>
                                            <strong><?= htmlspecialchars(trim(($account['bank_name'] ?? '') . ' - ' . ($account['account_number'] ?? '')), ENT_QUOTES, 'UTF-8') ?></strong>
                                            <small><?= htmlspecialchars('a.n. ' . ($account['account_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></small>
                                        </div>
                                        <span class="badge-soft soft-success">Aktif</span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="split-layout">
                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Rekening Pembayaran</span>
                                <h2>Kelola Rekening Transfer</h2>
                                <p>Tambahkan lebih dari satu rekening agar admin bisa memilih opsi transfer yang paling sesuai. Semua rekening aktif akan ikut tampil di pesan WhatsApp instruksi pembayaran.</p>
                            </div>
                        </div>

                        <?php if (!empty($bankAccountRows)): ?>
                            <div class="bank-account-admin-list">
                                <?php foreach ($bankAccountRows as $bankAccount): ?>
                                    <article class="bank-account-admin-card<?= !empty($bankAccount['is_active']) ? ' is-active' : ' is-inactive' ?>">
                                        <div class="bank-account-admin-top">
                                            <div class="bank-account-admin-meta">
                                                <strong><?= htmlspecialchars($bankAccount['bank_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                <span><?= htmlspecialchars($bankAccount['account_number'], ENT_QUOTES, 'UTF-8') ?></span>
                                                <small><?= htmlspecialchars('a.n. ' . ($bankAccount['account_name'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></small>
                                                <?php if (!empty($bankAccount['account_note'])): ?>
                                                    <small><?= htmlspecialchars($bankAccount['account_note'], ENT_QUOTES, 'UTF-8') ?></small>
                                                <?php endif; ?>
                                            </div>

                                            <div class="table-actions">
                                                <span class="badge-soft <?= !empty($bankAccount['is_active']) ? 'soft-success' : 'soft-muted' ?>">
                                                    <?= !empty($bankAccount['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                                                </span>
                                                <a href="dashboard.php?tab=social&edit_bank_account=<?= intval($bankAccount['id']) ?>" class="btn btn-admin-soft btn-sm">Edit</a>
                                                <form method="post" class="inline-action-form" data-confirm-form data-confirm-title="Hapus Rekening" data-confirm-message="Rekening ini akan dihapus dari daftar pembayaran. Lanjutkan?">
                                                    <input type="hidden" name="action" value="delete_bank_account">
                                                    <input type="hidden" name="bank_account_id" value="<?= intval($bankAccount['id']) ?>">
                                                    <button type="submit" class="btn btn-admin-danger btn-sm">Hapus</button>
                                                </form>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-card">Belum ada rekening pembayaran yang ditambahkan.</div>
                        <?php endif; ?>
                    </div>

                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Form Rekening</span>
                                <h2><?= $selectedBankAccount ? 'Edit Rekening Pembayaran' : 'Tambah Rekening Pembayaran' ?></h2>
                                <p>Isi data rekening yang ingin dipakai untuk instruksi DP atau pelunasan di WhatsApp.</p>
                            </div>
                        </div>

                        <form method="post">
                            <input type="hidden" name="action" value="save_bank_account">
                            <input type="hidden" name="bank_account_id" value="<?= intval($selectedBankAccount['id'] ?? 0) ?>">

                            <div class="form-grid">
                                <div class="field-box">
                                    <label>Nama Bank</label>
                                    <input type="text" name="bank_name" value="<?= htmlspecialchars($selectedBankAccount['bank_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: BCA" required>
                                </div>
                                <div class="field-box">
                                    <label>Nomor Rekening</label>
                                    <input type="text" name="account_number" value="<?= htmlspecialchars($selectedBankAccount['account_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: 1234567890" required>
                                </div>

                                <div class="field-box full-span">
                                    <label>Nama Pemilik Rekening</label>
                                    <input type="text" name="account_name" value="<?= htmlspecialchars($selectedBankAccount['account_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: PT Narasaon Travel" required>
                                </div>

                                <div class="field-box full-span">
                                    <label>Catatan Tambahan</label>
                                    <input type="text" name="account_note" value="<?= htmlspecialchars($selectedBankAccount['account_note'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: Konfirmasi maksimal 10 menit setelah transfer">
                                </div>

                                <div class="field-box">
                                    <label>Urutan Tampil</label>
                                    <input type="number" name="sort_order" value="<?= intval($selectedBankAccount['sort_order'] ?? 0) ?>">
                                </div>
                                <div class="field-box">
                                    <label>Status Rekening</label>
                                    <div class="checkbox-row">
                                        <input type="checkbox" name="is_active" value="1" <?= !isset($selectedBankAccount['is_active']) || !empty($selectedBankAccount['is_active']) ? 'checked' : '' ?>>
                                        <span>Aktifkan rekening ini</span>
                                    </div>
                                </div>
                            </div>

                            <div class="action-group">
                                <button type="submit" class="btn btn-main">Simpan Rekening</button>
                                <?php if ($selectedBankAccount): ?>
                                    <a href="dashboard.php?tab=social" class="btn btn-admin-soft">Rekening Baru</a>
                                    <button type="submit" formaction="dashboard.php?tab=social" formmethod="post" name="action" value="delete_bank_account" class="btn btn-admin-danger" data-confirm-button data-confirm-title="Hapus Rekening" data-confirm-message="Rekening ini akan dihapus dari daftar pembayaran. Lanjutkan?">Hapus Rekening</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($tab === 'testimonials'): ?>
                <section class="stats-grid">
                    <div class="stat-card">
                        <span>Total Testimoni</span>
                        <strong><?= intval($testimonialStats['total_testimonials'] ?? 0) ?></strong>
                        <small>Semua testimoni dari admin maupun kiriman pelanggan website.</small>
                    </div>
                    <div class="stat-card">
                        <span>Siap Tayang</span>
                        <strong><?= intval($testimonialStats['published_testimonials'] ?? 0) ?></strong>
                        <small>Testimoni yang sudah dipublikasikan dan tampil di homepage.</small>
                    </div>
                    <div class="stat-card">
                        <span>Disembunyikan</span>
                        <strong><?= intval($testimonialStats['pending_testimonials'] ?? 0) ?></strong>
                        <small>Testimoni yang saat ini tidak tampil di homepage dan masih disimpan sebagai draft atau nonaktif.</small>
                    </div>
                    <div class="stat-card">
                        <span>Dari Website</span>
                        <strong><?= intval($testimonialStats['website_testimonials'] ?? 0) ?></strong>
                        <small>Jumlah testimoni yang sumbernya berasal dari form publik pelanggan.</small>
                    </div>
                </section>

                <section class="split-layout">
                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Section Testimoni</span>
                                <h2>Atur Heading Beranda</h2>
                                <p>Bagian ini mengatur judul dan pengantar section testimoni yang tampil di homepage.</p>
                            </div>
                        </div>

                        <form method="post">
                            <input type="hidden" name="action" value="save_testimonial_section">

                            <div class="form-grid">
                                <div class="field-box">
                                    <label>Kicker Testimoni</label>
                                    <input type="text" name="testimonials_kicker" value="<?= htmlspecialchars(siteSetting($siteSettings, 'testimonials_kicker', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="field-box full-span">
                                    <label>Judul Testimoni</label>
                                    <input type="text" name="testimonials_title" value="<?= htmlspecialchars(siteSetting($siteSettings, 'testimonials_title', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="field-box full-span">
                                    <label>Deskripsi Testimoni</label>
                                    <textarea name="testimonials_description"><?= htmlspecialchars(siteSetting($siteSettings, 'testimonials_description', ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>
                            </div>

                            <div class="action-group">
                                <button type="submit" class="btn btn-main">Simpan Heading Testimoni</button>
                            </div>
                        </form>
                    </div>

                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Alur Tayang</span>
                                <h2>Bagaimana Testimoni Dikelola</h2>
                                <p>Kiriman dari website sekarang langsung tayang, tetapi admin tetap punya kontrol penuh untuk mengubah status tampilnya kapan saja.</p>
                            </div>
                        </div>

                        <div class="timeline-mini">
                            <div>
                                <strong>Form Website</strong>
                                <p>Pelanggan mengirim testimoni dari homepage dan data langsung masuk ke dashboard sekaligus tayang di website.</p>
                            </div>
                            <div>
                                <strong>Kontrol Admin</strong>
                                <p>Admin bisa edit tulisan, rapikan meta layanan, ubah rating, lalu menonaktifkan atau menampilkan lagi sesuai kebutuhan.</p>
                            </div>
                            <div>
                                <strong>Tayang di Homepage</strong>
                                <p>Hanya testimoni dengan status tayang yang akan muncul di section testimoni beranda.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="split-layout">
                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Daftar Testimoni</span>
                                <h2>Semua Testimoni Masuk</h2>
                                <p>Gunakan daftar ini untuk melihat kiriman website, testimoni aktif, dan menyembunyikan atau menghapus data yang tidak dipakai.</p>
                            </div>
                        </div>

                        <?php if (!empty($testimonialRows)): ?>
                            <div class="testimonial-admin-list">
                                <?php foreach ($testimonialRows as $testimonial): ?>
                                    <?php
                                        $ratingValue = max(1, min(5, intval($testimonial['rating'] ?? 5)));
                                        $isPublished = !empty($testimonial['is_published']);
                                        $sourceLabel = trim((string) ($testimonial['source'] ?? 'Admin'));
                                        $createdAtLabel = !empty($testimonial['created_at']) ? date('d M Y H:i', strtotime($testimonial['created_at'])) : '-';
                                    ?>
                                    <article class="testimonial-admin-card<?= $isPublished ? ' is-published' : ' is-pending' ?>">
                                        <div class="testimonial-admin-top">
                                            <div class="testimonial-admin-badges">
                                                <span class="badge-soft <?= $isPublished ? 'soft-success' : 'soft-warning' ?>">
                                                    <?= $isPublished ? 'Tayang' : 'Disembunyikan' ?>
                                                </span>
                                                <span class="badge-soft <?= $sourceLabel === 'Website' ? 'soft-info' : 'soft-muted' ?>">
                                                    <?= htmlspecialchars($sourceLabel, ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                                <div class="testimonial-admin-stars" aria-hidden="true">
                                                    <?php for ($star = 1; $star <= 5; $star++): ?>
                                                        <span class="<?= $star <= $ratingValue ? '' : 'is-off' ?>">&#9733;</span>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>

                                            <div class="table-actions">
                                                <a href="dashboard.php?tab=testimonials&edit_testimonial=<?= intval($testimonial['id']) ?>" class="btn btn-admin-soft btn-sm">Edit</a>
                                                <form method="post" class="inline-action-form" data-confirm-form data-confirm-title="Hapus Testimoni" data-confirm-message="Testimoni ini akan dihapus dari dashboard. Lanjutkan?">
                                                    <input type="hidden" name="action" value="delete_testimonial">
                                                    <input type="hidden" name="testimonial_id" value="<?= intval($testimonial['id']) ?>">
                                                    <button type="submit" class="btn btn-admin-danger btn-sm">Hapus</button>
                                                </form>
                                            </div>
                                        </div>

                                        <p class="testimonial-admin-quote"><?= htmlspecialchars($testimonial['quote'], ENT_QUOTES, 'UTF-8') ?></p>

                                        <div class="testimonial-admin-meta">
                                            <strong><?= htmlspecialchars($testimonial['customer_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <span><?= htmlspecialchars($testimonial['customer_meta'] !== '' ? $testimonial['customer_meta'] : 'Tanpa keterangan layanan', ENT_QUOTES, 'UTF-8') ?></span>
                                            <small>Dibuat <?= htmlspecialchars($createdAtLabel, ENT_QUOTES, 'UTF-8') ?> • Urutan <?= intval($testimonial['sort_order']) ?></small>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-card">Belum ada testimoni yang tersimpan.</div>
                        <?php endif; ?>
                    </div>

                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Form Testimoni</span>
                                <h2><?= $selectedTestimonial ? 'Edit Testimoni' : 'Tambah Testimoni' ?></h2>
                                <p>Anda bisa menambahkan testimoni manual dari admin atau mengubah status tayang kiriman pelanggan yang sudah masuk.</p>
                            </div>
                        </div>

                        <form method="post">
                            <input type="hidden" name="action" value="save_testimonial">
                            <input type="hidden" name="testimonial_id" value="<?= intval($selectedTestimonial['id'] ?? 0) ?>">

                            <div class="form-grid">
                                <div class="field-box">
                                    <label>Nama Pelanggan</label>
                                    <input type="text" name="customer_name" value="<?= htmlspecialchars($selectedTestimonial['customer_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                                </div>
                                <div class="field-box">
                                    <label>Layanan / Meta</label>
                                    <input type="text" name="customer_meta" value="<?= htmlspecialchars($selectedTestimonial['customer_meta'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: Rental Mobil Keluarga">
                                </div>

                                <div class="field-box full-span">
                                    <label>Isi Testimoni</label>
                                    <textarea name="quote" required><?= htmlspecialchars($selectedTestimonial['quote'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="field-box">
                                    <label>Rating</label>
                                    <select name="rating">
                                        <?php for ($ratingOption = 5; $ratingOption >= 1; $ratingOption--): ?>
                                            <option value="<?= $ratingOption ?>" <?= intval($selectedTestimonial['rating'] ?? 5) === $ratingOption ? 'selected' : '' ?>><?= $ratingOption ?> Bintang</option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="field-box">
                                    <label>Sumber</label>
                                    <select name="source">
                                        <?php foreach (['Admin', 'Website', 'WhatsApp'] as $testimonialSource): ?>
                                            <option value="<?= htmlspecialchars($testimonialSource, ENT_QUOTES, 'UTF-8') ?>" <?= ($selectedTestimonial['source'] ?? 'Admin') === $testimonialSource ? 'selected' : '' ?>><?= htmlspecialchars($testimonialSource, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="field-box">
                                    <label>Urutan Tampil</label>
                                    <input type="number" name="sort_order" value="<?= intval($selectedTestimonial['sort_order'] ?? 0) ?>">
                                </div>
                                <div class="field-box">
                                    <label>Status Tayang</label>
                                    <div class="checkbox-row">
                                        <input type="checkbox" name="is_published" value="1" <?= !isset($selectedTestimonial['is_published']) || !empty($selectedTestimonial['is_published']) ? 'checked' : '' ?>>
                                        <span>Tampilkan testimoni ini di homepage</span>
                                    </div>
                                </div>
                            </div>

                            <div class="action-group">
                                <button type="submit" class="btn btn-main">Simpan Testimoni</button>
                                <?php if ($selectedTestimonial): ?>
                                    <a href="dashboard.php?tab=testimonials" class="btn btn-admin-soft">Testimoni Baru</a>
                                    <button type="submit" formaction="dashboard.php?tab=testimonials" formmethod="post" name="action" value="delete_testimonial" class="btn btn-admin-danger" data-confirm-button data-confirm-title="Hapus Testimoni" data-confirm-message="Testimoni ini akan dihapus dari dashboard. Lanjutkan?">Hapus Testimoni</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($tab === 'website'): ?>
                <section class="split-layout">
                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Informasi Website</span>
                                <h2>Perbarui Konten Inti Website</h2>
                                <p>Perubahan di sini dipakai untuk hero homepage, sesi perkenalan, footer, dan halaman lacak booking.</p>
                            </div>
                        </div>

                        <form method="post">
                            <input type="hidden" name="action" value="save_settings">

                            <div class="form-grid">
                                <div class="field-box">
                                    <label>Nama Website</label>
                                    <input type="text" name="site_name" value="<?= htmlspecialchars(siteSetting($siteSettings, 'site_name', 'Narasaon Travel'), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="field-box">
                                    <label>Tagline</label>
                                    <input type="text" name="site_tagline" value="<?= htmlspecialchars(siteSetting($siteSettings, 'site_tagline', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>

                                <div class="field-box full-span">
                                    <label>Judul Hero Homepage</label>
                                    <input type="text" name="hero_title" value="<?= htmlspecialchars(siteSetting($siteSettings, 'hero_title', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>

                                <div class="field-box full-span">
                                    <label>Deskripsi Hero Homepage</label>
                                    <textarea name="hero_description"><?= htmlspecialchars(siteSetting($siteSettings, 'hero_description', ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="field-box full-span">
                                    <label>Catatan Panel Hero</label>
                                    <textarea name="hero_panel_note"><?= htmlspecialchars(siteSetting($siteSettings, 'hero_panel_note', ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="form-section-title full-span">
                                    <strong>Sesi Perkenalan / About</strong>
                                    <span>Bagian ini tampil setelah hero beranda sebagai sambutan dan pengantar singkat tentang travel Anda.</span>
                                </div>

                                <div class="field-box">
                                    <label>Kicker About</label>
                                    <input type="text" name="about_kicker" value="<?= htmlspecialchars(siteSetting($siteSettings, 'about_kicker', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="field-box full-span">
                                    <label>Judul About</label>
                                    <input type="text" name="about_title" value="<?= htmlspecialchars(siteSetting($siteSettings, 'about_title', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="field-box full-span">
                                    <label>Deskripsi About</label>
                                    <textarea name="about_description"><?= htmlspecialchars(siteSetting($siteSettings, 'about_description', ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>
                                <div class="field-box">
                                    <label>Judul Highlight About</label>
                                    <input type="text" name="about_highlight_title" value="<?= htmlspecialchars(siteSetting($siteSettings, 'about_highlight_title', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="field-box full-span">
                                    <label>Teks Highlight About</label>
                                    <textarea name="about_highlight_text"><?= htmlspecialchars(siteSetting($siteSettings, 'about_highlight_text', ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>
                                <div class="field-box full-span">
                                    <label>Poin Keunggulan About</label>
                                    <textarea name="about_points"><?= htmlspecialchars(siteSetting($siteSettings, 'about_points', ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                                    <small>Tulis satu poin per baris agar tampil sebagai daftar keunggulan di homepage.</small>
                                </div>

                                <div class="field-box full-span">
                                    <label>Judul Kontak</label>
                                    <input type="text" name="contact_heading" value="<?= htmlspecialchars(siteSetting($siteSettings, 'contact_heading', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>

                                <div class="field-box full-span">
                                    <label>Deskripsi Kontak</label>
                                    <textarea name="contact_description"><?= htmlspecialchars(siteSetting($siteSettings, 'contact_description', ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="field-box full-span">
                                    <label>Deskripsi Footer</label>
                                    <textarea name="footer_description"><?= htmlspecialchars(siteSetting($siteSettings, 'footer_description', ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="field-box full-span">
                                    <label>Judul Halaman Tracking</label>
                                    <input type="text" name="tracking_heading" value="<?= htmlspecialchars(siteSetting($siteSettings, 'tracking_heading', ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>

                                <div class="field-box full-span">
                                    <label>Deskripsi Halaman Tracking</label>
                                    <textarea name="tracking_description"><?= htmlspecialchars(siteSetting($siteSettings, 'tracking_description', ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="field-box full-span">
                                    <label>Catatan Admin Sidebar</label>
                                    <textarea name="admin_notice"><?= htmlspecialchars(siteSetting($siteSettings, 'admin_notice', ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>
                            </div>

                            <div class="action-group">
                                <button type="submit" class="btn btn-main">Simpan Informasi Website</button>
                            </div>
                        </form>
                    </div>

                    <div class="content-card">
                        <div class="card-heading">
                            <div>
                                <span class="section-kicker">Preview Arah Konten</span>
                                <h2>Bagian yang Akan Terpengaruh</h2>
                            </div>
                        </div>

                        <div class="timeline-mini">
                            <div>
                                <strong>Homepage</strong>
                                <p>Hero dan sesi perkenalan di beranda akan mengikuti pengaturan yang Anda simpan di sini.</p>
                            </div>
                            <div>
                                <strong>Footer & Kontak</strong>
                                <p>Judul kontak, deskripsi kontak, dan deskripsi footer akan menyesuaikan pengaturan terbaru. Tautan sosial dikelola dari tab terpisah.</p>
                            </div>
                            <div>
                                <strong>Testimoni</strong>
                                <p>Heading dan daftar testimoni pelanggan sekarang dikelola dari tab Testimoni agar status tayang dan isi testimoni lebih mudah diatur.</p>
                            </div>
                            <div>
                                <strong>Halaman Lacak Booking</strong>
                                <p>Judul dan deskripsi halaman pelacakan pelanggan juga akan memakai pengaturan yang sama agar konsisten.</p>
                            </div>
                        </div>
                    </div>
                </section>
            <?php endif; ?>
        </main>
    </div>

    <datalist id="serviceSuggestions">
        <?php foreach ($serviceSuggestions as $serviceSuggestion): ?>
            <option value="<?= htmlspecialchars($serviceSuggestion, ENT_QUOTES, 'UTF-8') ?>"></option>
        <?php endforeach; ?>
    </datalist>

    <?php if ($flash): ?>
        <div class="admin-toast-layer" data-admin-toast-layer>
            <div class="admin-toast admin-toast-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>" data-admin-toast>
                <div class="admin-toast-mark"><?= $flash['type'] === 'error' ? '!' : 'OK' ?></div>
                <div class="admin-toast-copy">
                    <strong><?= $flash['type'] === 'error' ? 'Proses Belum Berhasil' : 'Berhasil Disimpan' ?></strong>
                    <span><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="modal fade admin-confirm-modal" id="adminConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered admin-confirm-dialog">
            <div class="modal-content admin-confirm-content">
                <div class="modal-body admin-confirm-body">
                    <div class="admin-confirm-badge">!</div>
                    <span class="section-kicker">Konfirmasi Aksi</span>
                    <h3 id="adminConfirmTitle">Lanjutkan penghapusan?</h3>
                    <p id="adminConfirmMessage">Data yang dihapus tidak dapat dikembalikan lagi dari dashboard.</p>

                    <div class="admin-confirm-actions">
                        <button type="button" class="btn btn-admin-soft" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-admin-danger" id="adminConfirmSubmit">Ya, Hapus</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin.js"></script>
</body>
</html>
