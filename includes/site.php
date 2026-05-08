<?php

function loadSiteSettings($conn) {
    $settings = [];
    $result = $conn->query('SELECT setting_key, setting_value FROM website_settings');

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }

    return $settings;
}

function siteSetting($settings, $key, $default = '') {
    return isset($settings[$key]) && $settings[$key] !== '' ? $settings[$key] : $default;
}

function normalizePhoneNumber($value) {
    $digits = preg_replace('/[^0-9+]/', '', (string) $value);

    if ($digits === '') {
        return '';
    }

    if (strpos($digits, '+') === 0) {
        $digits = substr($digits, 1);
    }

    if (strpos($digits, '0') === 0) {
        return '62' . substr($digits, 1);
    }

    return $digits;
}

function whatsappUrl($value, $message = '') {
    $number = normalizePhoneNumber($value);
    if ($number === '') {
        return '#';
    }

    $url = 'https://wa.me/' . $number;

    if ($message !== '') {
        $url .= '?text=' . rawurlencode($message);
    }

    return $url;
}

function normalizeExternalUrl($value) {
    $url = trim((string) $value);

    if ($url === '' || $url === '#') {
        return '';
    }

    if (preg_match('~^(https?://|mailto:|tel:)~i', $url)) {
        return $url;
    }

    return 'https://' . ltrim($url, '/');
}

if (!function_exists('socialIconSvg')) {
    function socialIconSvg($type) {
        switch ($type) {
            case 'phone':
                return <<<'SVG'
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.78 19.78 0 0 1-8.63-3.07 19.3 19.3 0 0 1-6-6A19.78 19.78 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.9.35 1.78.68 2.61a2 2 0 0 1-.45 2.11L8.1 9.91a16 16 0 0 0 6 6l1.47-1.24a2 2 0 0 1 2.11-.45c.83.33 1.71.56 2.61.68A2 2 0 0 1 22 16.92z"/>
</svg>
SVG;
            case 'whatsapp':
                return <<<'SVG'
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M20 11.5a8.5 8.5 0 0 1-12.39 7.55L4 20l.97-3.45A8.5 8.5 0 1 1 20 11.5z"/>
    <path d="M9 8.8c.22 2.06 2.14 3.98 4.2 4.2l1.2-1.2c.2-.2.5-.26.76-.16.84.31 1.74.48 2.64.48.41 0 .75.34.75.75V15a1 1 0 0 1-1 1C12.3 16 8 11.7 8 6.45a1 1 0 0 1 1-1h2.13c.41 0 .75.34.75.75 0 .9.17 1.8.48 2.64.1.26.04.56-.16.76L11 10.8"/>
</svg>
SVG;
            case 'email':
                return <<<'SVG'
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <rect x="3" y="5" width="18" height="14" rx="2"/>
    <path d="M3 7l9 6 9-6"/>
</svg>
SVG;
            case 'instagram':
                return <<<'SVG'
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <rect x="3" y="3" width="18" height="18" rx="5"/>
    <circle cx="12" cy="12" r="4"/>
    <path d="M17.5 6.5h.01"/>
</svg>
SVG;
            case 'tiktok':
                return <<<'SVG'
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M14 3v9.5a3.5 3.5 0 1 1-3.5-3.5"/>
    <path d="M14 3c.95 2.26 2.54 3.62 5 4.08"/>
</svg>
SVG;
            case 'facebook':
                return <<<'SVG'
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M15 8h3V3h-3a5 5 0 0 0-5 5v3H7v5h3v5h5v-5h3l1-5h-4V8a1 1 0 0 1 1-1z"/>
</svg>
SVG;
            case 'youtube':
                return <<<'SVG'
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M22 12s0-3.2-.4-4.7a2.5 2.5 0 0 0-1.8-1.8C18.3 5 12 5 12 5s-6.3 0-7.8.5A2.5 2.5 0 0 0 2.4 7.3C2 8.8 2 12 2 12s0 3.2.4 4.7a2.5 2.5 0 0 0 1.8 1.8C5.7 19 12 19 12 19s6.3 0 7.8-.5a2.5 2.5 0 0 0 1.8-1.8C22 15.2 22 12 22 12z"/>
    <path d="M10 9.5l5 2.5-5 2.5v-5z"/>
</svg>
SVG;
            case 'maps':
                return <<<'SVG'
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M12 21s7-4.35 7-11a7 7 0 1 0-14 0c0 6.65 7 11 7 11z"/>
    <circle cx="12" cy="10" r="2.5"/>
</svg>
SVG;
            default:
                return '';
        }
    }
}

function siteSocialChannels($settings) {
    $channels = [];

    $contactPhone = trim((string) siteSetting($settings, 'contact_phone', ''));
    if ($contactPhone !== '') {
        $channels[] = [
            'type' => 'phone',
            'title' => 'Telepon',
            'label' => $contactPhone,
            'href' => 'tel:' . $contactPhone,
            'external' => false,
        ];
    }

    $contactWhatsapp = trim((string) siteSetting($settings, 'contact_whatsapp', ''));
    if ($contactWhatsapp !== '') {
        $channels[] = [
            'type' => 'whatsapp',
            'title' => 'WhatsApp',
            'label' => 'Chat admin booking',
            'href' => whatsappUrl($contactWhatsapp),
            'external' => true,
        ];
    }

    $contactEmail = trim((string) siteSetting($settings, 'contact_email', ''));
    if ($contactEmail !== '') {
        $channels[] = [
            'type' => 'email',
            'title' => 'Email',
            'label' => $contactEmail,
            'href' => 'mailto:' . $contactEmail,
            'external' => false,
        ];
    }

    $socialDefinitions = [
        'instagram' => ['title' => 'Instagram', 'label_key' => 'instagram_label', 'url_key' => 'instagram_url'],
        'tiktok' => ['title' => 'TikTok', 'label_key' => 'tiktok_label', 'url_key' => 'tiktok_url'],
        'facebook' => ['title' => 'Facebook', 'label_key' => 'facebook_label', 'url_key' => 'facebook_url'],
        'youtube' => ['title' => 'YouTube', 'label_key' => 'youtube_label', 'url_key' => 'youtube_url'],
        'maps' => ['title' => 'Google Maps', 'label_key' => 'maps_label', 'url_key' => 'maps_url'],
    ];

    foreach ($socialDefinitions as $type => $definition) {
        $url = normalizeExternalUrl(siteSetting($settings, $definition['url_key'], ''));
        if ($url === '') {
            continue;
        }

        $label = trim((string) siteSetting($settings, $definition['label_key'], ''));
        if ($label === '') {
            $label = $definition['title'];
        }

        $channels[] = [
            'type' => $type,
            'title' => $definition['title'],
            'label' => $label,
            'href' => $url,
            'external' => true,
        ];
    }

    return $channels;
}

function loadBankAccounts($conn, $activeOnly = true) {
    $where = $activeOnly ? ' WHERE is_active = 1' : '';
    $result = $conn->query('SELECT * FROM bank_accounts' . $where . ' ORDER BY sort_order ASC, id ASC');
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function loadTestimonials($conn, $publishedOnly = true, $limit = 0) {
    $where = [];
    $types = '';
    $params = [];

    if ($publishedOnly) {
        $where[] = 'is_published = 1';
    }

    $sql = 'SELECT * FROM testimonials';

    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' ORDER BY sort_order ASC, created_at DESC';

    if ($limit > 0) {
        $sql .= ' LIMIT ' . intval($limit);
    }

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return [];
    }

    if ($types !== '' && !empty($params)) {
        $bindParams = [$types];
        foreach (array_keys($params) as $index) {
            $bindParams[] = &$params[$index];
        }
        call_user_func_array([$stmt, 'bind_param'], $bindParams);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();

    return $rows;
}

function formatRupiah($amount) {
    $value = is_numeric($amount) ? (float) $amount : 0;
    return 'Rp ' . number_format($value, 0, ',', '.');
}

function bookingStatusClass($status) {
    $normalized = strtolower(trim((string) $status));

    if (in_array($normalized, ['menunggu konfirmasi', 'baru'], true)) {
        return 'soft-warning';
    }

    if (in_array($normalized, ['menunggu pembayaran', 'dp diminta'], true)) {
        return 'soft-orange';
    }

    if (in_array($normalized, ['terkonfirmasi', 'diproses', 'dp masuk'], true)) {
        return 'soft-info';
    }

    if (in_array($normalized, ['berjalan', 'dalam perjalanan', 'unit di lapangan'], true)) {
        return 'soft-primary';
    }

    if (in_array($normalized, ['selesai', 'completed'], true)) {
        return 'soft-success';
    }

    if (in_array($normalized, ['dibatalkan', 'cancelled'], true)) {
        return 'soft-danger';
    }

    return 'soft-muted';
}

function paymentStatusClass($status) {
    $normalized = strtolower(trim((string) $status));

    if (in_array($normalized, ['menunggu pembayaran', 'belum bayar'], true)) {
        return 'soft-warning';
    }

    if (in_array($normalized, ['dp masuk', 'sebagian dibayar'], true)) {
        return 'soft-info';
    }

    if (in_array($normalized, ['lunas', 'paid'], true)) {
        return 'soft-success';
    }

    return 'soft-muted';
}

function formatBookingDateTime($date, $time = null) {
    if (!$date) {
        return '-';
    }

    $display = date('d M Y', strtotime($date));

    if ($time && $time !== '00:00:00') {
        $display .= ' • ' . substr($time, 0, 5);
    }

    return $display;
}

function generateBookingCode($prefix = 'NRS') {
    $now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
    return sprintf('%s-%s-%s-%04d', $prefix, $now->format('Ymd'), $now->format('His'), random_int(1000, 9999));
}

function deriveBookingPaymentState($paymentScheme, $paymentStatus, $bookingStatus, $totalAmount, $paidAmount) {
    $paymentScheme = trim((string) $paymentScheme);
    $paymentStatus = trim((string) $paymentStatus);
    $bookingStatus = trim((string) $bookingStatus);
    $totalAmount = max(0, intval($totalAmount));
    $paidAmount = max(0, intval($paidAmount));
    $remaining = max($totalAmount - $paidAmount, 0);

    if ($totalAmount > 0) {
        if ($paidAmount === 0) {
            $paymentStatus = 'Menunggu Pembayaran';

            if ($paymentScheme === '') {
                $paymentScheme = 'Belum Ditentukan';
            }
        } elseif ($remaining > 0) {
            $paymentScheme = 'DP';
            $paymentStatus = 'DP Masuk';

            if ($bookingStatus === '' || in_array($bookingStatus, ['Menunggu Konfirmasi', 'Menunggu Pembayaran'], true)) {
                $bookingStatus = 'DP Masuk';
            }
        } else {
            $paymentScheme = 'Full Payment';
            $paymentStatus = 'Lunas';

            if ($bookingStatus === '' || in_array($bookingStatus, ['Menunggu Konfirmasi', 'Menunggu Pembayaran', 'DP Masuk'], true)) {
                $bookingStatus = 'Terkonfirmasi';
            }
        }
    } elseif ($paidAmount > 0) {
        if ($paymentScheme === '' || $paymentScheme === 'Belum Ditentukan') {
            $paymentScheme = 'DP';
        }

        if ($paymentStatus === '' || $paymentStatus === 'Menunggu Pembayaran') {
            $paymentStatus = 'DP Masuk';
        }

        if ($bookingStatus === '' || in_array($bookingStatus, ['Menunggu Konfirmasi', 'Menunggu Pembayaran'], true)) {
            $bookingStatus = 'DP Masuk';
        }
    }

    if ($paymentScheme === '') {
        $paymentScheme = 'Belum Ditentukan';
    }

    if ($paymentStatus === '') {
        $paymentStatus = 'Menunggu Pembayaran';
    }

    if ($bookingStatus === '') {
        $bookingStatus = 'Menunggu Konfirmasi';
    }

    return [
        'payment_scheme' => $paymentScheme,
        'payment_status' => $paymentStatus,
        'status' => $bookingStatus,
        'total_harga' => $totalAmount,
        'uang_muka' => $paidAmount,
        'sisa_pembayaran' => $remaining,
    ];
}

function buildBookingPaymentNote($totalAmount, $paidAmount, $remainingAmount = null, $paymentScheme = '', $paymentStatus = '') {
    $totalAmount = max(0, intval($totalAmount));
    $paidAmount = max(0, intval($paidAmount));
    $remainingAmount = $remainingAmount === null ? max($totalAmount - $paidAmount, 0) : max(0, intval($remainingAmount));
    $paymentScheme = trim((string) $paymentScheme);
    $paymentStatus = trim((string) $paymentStatus);

    if ($totalAmount <= 0 && $paidAmount <= 0) {
        return 'Total booking masih menunggu penetapan harga dari admin. Belum ada pembayaran yang dicatat.';
    }

    if ($totalAmount <= 0 && $paidAmount > 0) {
        return 'Sudah ada pembayaran masuk sebesar ' . formatRupiah($paidAmount) . '. Total akhir booking masih menunggu penetapan harga dari admin.';
    }

    if ($paidAmount <= 0) {
        return 'Total booking ' . formatRupiah($totalAmount) . '. Belum ada pembayaran masuk.';
    }

    if ($remainingAmount > 0) {
        $label = $paymentScheme === 'DP' || $paymentStatus === 'DP Masuk'
            ? 'Pelanggan sudah membayar uang muka sebesar '
            : 'Pembayaran masuk saat ini sebesar ';

        return $label . formatRupiah($paidAmount) . ' dari total ' . formatRupiah($totalAmount) . '. Sisa pembayaran ' . formatRupiah($remainingAmount) . '.';
    }

    return 'Pembayaran booking sudah lunas sebesar ' . formatRupiah($totalAmount) . '.';
}

function bookingPaymentNoteText($booking) {
    $paymentNote = trim((string) ($booking['payment_note'] ?? ''));

    if ($paymentNote !== '') {
        return $paymentNote;
    }

    return buildBookingPaymentNote(
        $booking['total_harga'] ?? 0,
        $booking['uang_muka'] ?? 0,
        $booking['sisa_pembayaran'] ?? null,
        $booking['payment_scheme'] ?? '',
        $booking['payment_status'] ?? ''
    );
}

function bookingStatusSummary($booking) {
    $status = strtolower(trim((string) ($booking['status'] ?? '')));
    $paymentStatus = strtolower(trim((string) ($booking['payment_status'] ?? '')));
    $remaining = max(0, intval($booking['sisa_pembayaran'] ?? 0));

    if (in_array($status, ['dibatalkan', 'cancelled'], true)) {
        return 'Booking ini sudah dibatalkan. Silakan hubungi admin bila membutuhkan penjadwalan ulang atau pengecekan lanjutan.';
    }

    if (in_array($status, ['selesai', 'completed'], true)) {
        if ($remaining > 0) {
            return 'Perjalanan sudah selesai, tetapi masih ada sisa pembayaran yang perlu ditindaklanjuti kepada admin.';
        }

        return 'Perjalanan atau masa sewa sudah selesai dan booking telah ditutup oleh admin.';
    }

    if (in_array($status, ['berjalan', 'dalam perjalanan', 'unit di lapangan'], true)) {
        return 'Unit sedang berjalan sesuai jadwal. Jika ada perubahan titik jemput, tujuan, atau kebutuhan tambahan, silakan hubungi admin.';
    }

    if (in_array($status, ['terkonfirmasi', 'diproses'], true)) {
        return 'Booking sudah dikonfirmasi admin. Jadwal, unit, dan kebutuhan perjalanan sedang disiapkan.';
    }

    if (in_array($paymentStatus, ['dp masuk', 'sebagian dibayar'], true) || in_array($status, ['dp masuk'], true)) {
        return 'Uang muka sudah diterima. Booking sedang menunggu proses keberangkatan atau konfirmasi akhir dari admin.';
    }

    if (in_array($paymentStatus, ['lunas', 'paid'], true)) {
        return 'Pembayaran booking sudah lunas. Admin akan melanjutkan proses operasional sesuai jadwal yang telah disepakati.';
    }

    if (in_array($status, ['menunggu pembayaran'], true) || in_array($paymentStatus, ['menunggu pembayaran', 'belum bayar'], true)) {
        return 'Booking sudah masuk dan sedang menunggu pembayaran dari pelanggan agar proses bisa dilanjutkan.';
    }

    return 'Booking sudah diterima dan sedang menunggu konfirmasi lanjutan dari admin.';
}

function bookingTrackingSteps($booking) {
    $status = strtolower(trim((string) ($booking['status'] ?? '')));
    $paymentStatus = strtolower(trim((string) ($booking['payment_status'] ?? '')));
    $paidAmount = max(0, intval($booking['uang_muka'] ?? 0));
    $totalAmount = max(0, intval($booking['total_harga'] ?? 0));
    $remaining = max(0, intval($booking['sisa_pembayaran'] ?? max($totalAmount - $paidAmount, 0)));

    if (in_array($status, ['dibatalkan', 'cancelled'], true)) {
        return [
            [
                'title' => 'Booking Masuk',
                'detail' => 'Data pemesanan berhasil diterima ke sistem travel.',
                'state' => 'done',
            ],
            [
                'title' => 'Booking Dibatalkan',
                'detail' => 'Pemesanan dibatalkan. Hubungi admin jika ingin menjadwalkan ulang atau meminta bantuan lebih lanjut.',
                'state' => 'current',
            ],
        ];
    }

    $currentStep = 1;

    if (in_array($status, ['selesai', 'completed'], true)) {
        $currentStep = 5;
    } elseif (in_array($status, ['berjalan', 'dalam perjalanan', 'unit di lapangan'], true)) {
        $currentStep = 4;
    } elseif (in_array($status, ['terkonfirmasi', 'diproses'], true)) {
        $currentStep = 3;
    } elseif (in_array($paymentStatus, ['dp masuk', 'sebagian dibayar', 'lunas', 'paid'], true) || in_array($status, ['dp masuk'], true)) {
        $currentStep = 3;
    } elseif ($totalAmount > 0 || in_array($status, ['menunggu pembayaran'], true) || in_array($paymentStatus, ['menunggu pembayaran', 'belum bayar'], true)) {
        $currentStep = 2;
    }

    $paymentStepDetail = $remaining > 0
        ? 'Pembayaran awal atau uang muka dicatat oleh admin sebelum keberangkatan.'
        : 'Pembayaran booking dicatat dan diverifikasi oleh admin.';

    $steps = [
        [
            'title' => 'Booking Masuk',
            'detail' => 'Pemesanan berhasil diterima dan kode booking sudah dibuat.',
        ],
        [
            'title' => 'Pembayaran',
            'detail' => $paymentStepDetail,
        ],
        [
            'title' => 'Dikonfirmasi Admin',
            'detail' => 'Jadwal, unit, dan kebutuhan perjalanan dikonfirmasi admin.',
        ],
        [
            'title' => 'Perjalanan Berjalan',
            'detail' => 'Unit sedang digunakan atau perjalanan sedang berlangsung.',
        ],
        [
            'title' => 'Selesai',
            'detail' => 'Booking ditutup setelah perjalanan selesai dan unit kembali.',
        ],
    ];

    foreach ($steps as $index => $step) {
        $position = $index + 1;

        if ($position < $currentStep) {
            $steps[$index]['state'] = 'done';
        } elseif ($position === $currentStep) {
            $steps[$index]['state'] = 'current';
        } else {
            $steps[$index]['state'] = 'pending';
        }
    }

    return $steps;
}
