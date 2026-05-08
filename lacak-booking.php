<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/site.php';

$siteSettings = loadSiteSettings($conn);
$siteName = siteSetting($siteSettings, 'site_name', 'Narasaon Travel');
$contactWhatsapp = siteSetting($siteSettings, 'contact_whatsapp', '6281234567890');
$trackingHeading = siteSetting($siteSettings, 'tracking_heading', 'Lacak Status Booking Anda');
$trackingDescription = siteSetting($siteSettings, 'tracking_description', 'Masukkan kode booking untuk melihat status pemesanan, pembayaran, dan progres perjalanan Anda.');

$bookingCode = trim($_GET['kode'] ?? '');
$searched = $bookingCode !== '';
$booking = null;

if ($searched) {
    $stmt = $conn->prepare('SELECT b.*, p.nama AS armada_nama, p.mobil AS armada_label FROM bookings b LEFT JOIN paket p ON p.id = b.armada_id WHERE b.kode_booking = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('s', $bookingCode);
        $stmt->execute();
        $result = $stmt->get_result();
        $booking = $result ? $result->fetch_assoc() : null;
        $stmt->close();
    }
}

$statusClassMap = [
    'soft-warning' => 'warning',
    'soft-orange' => 'orange',
    'soft-info' => 'info',
    'soft-primary' => 'primary',
    'soft-success' => 'success',
    'soft-danger' => 'danger',
    'soft-muted' => 'muted',
];

$statusClass = $booking ? ($statusClassMap[bookingStatusClass($booking['status'] ?? '')] ?? 'muted') : 'muted';
$paymentClass = $booking ? ($statusClassMap[paymentStatusClass($booking['payment_status'] ?? '')] ?? 'muted') : 'muted';
$trackingSteps = $booking ? bookingTrackingSteps($booking) : [];
$showVehiclePackage = $booking
    ? (intval($booking['armada_id'] ?? 0) > 0
        || trim((string) ($booking['jenis_mobil'] ?? '')) !== ''
        || trim((string) ($booking['armada_label'] ?? '')) !== '')
    : false;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') ?> - Lacak Booking</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/tracking.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<main class="tracking-page">
    <section class="tracking-hero">
        <div class="container">
            <div class="row align-items-start g-5">
                <div class="col-lg-6">
                    <div class="tracking-copy">
                        <span class="page-label">Tracking Booking</span>
                        <h1><?= htmlspecialchars($trackingHeading, ENT_QUOTES, 'UTF-8') ?></h1>
                        <p><?= htmlspecialchars($trackingDescription, ENT_QUOTES, 'UTF-8') ?></p>

                        <div class="tracking-empty">
                            Kode booking akan Anda dapatkan setelah form pemesanan berhasil dikirim.
                            Kode ini juga dipakai admin untuk mengelola proses konfirmasi, pembayaran DP atau pelunasan,
                            sampai perjalanan selesai.
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="tracking-search-card">
                        <span class="section-kicker">Cari Booking</span>
                        <h2>Masukkan Kode Booking</h2>
                        <p>Contoh format kode: <strong>NRS-20260508-123456</strong></p>

                        <form method="get" class="tracking-form">
                            <input type="text" name="kode" class="tracking-input" placeholder="Masukkan kode booking" value="<?= htmlspecialchars($bookingCode, ENT_QUOTES, 'UTF-8') ?>" required>
                            <button type="submit" class="btn btn-main">Lacak Sekarang</button>
                        </form>
                    </div>

                    <?php if ($searched && $booking): ?>
                        <div class="tracking-result-card">
                            <span class="section-kicker">Status Booking</span>
                            <h2><?= htmlspecialchars($booking['nama'] ?: 'Pelanggan', ENT_QUOTES, 'UTF-8') ?></h2>
                            <p>Booking Anda ditemukan dan status terbarunya ditampilkan di bawah ini.</p>

                            <div class="result-key"><?= htmlspecialchars($booking['kode_booking'], ENT_QUOTES, 'UTF-8') ?></div>

                            <div class="tracking-status-row">
                                <span class="tracking-badge <?= $statusClass ?>">
                                    <?= htmlspecialchars($booking['status'] ?: '-', ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <span class="tracking-badge <?= $paymentClass ?>">
                                    <?= htmlspecialchars($booking['payment_status'] ?: '-', ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>

                            <div class="tracking-note tracking-note-summary">
                                <small>Status Saat Ini</small>
                                <strong><?= htmlspecialchars(bookingStatusSummary($booking), ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>

                            <div class="tracking-meta-grid">
                                <div class="tracking-meta-card">
                                    <small>Layanan</small>
                                    <strong><?= htmlspecialchars($booking['layanan'] ?: '-', ENT_QUOTES, 'UTF-8') ?></strong>
                                </div>
                                <div class="tracking-meta-card">
                                    <small>Unit</small>
                                    <strong><?= htmlspecialchars($booking['jenis_mobil'] ?: ($booking['armada_label'] ?: 'Akan disesuaikan'), ENT_QUOTES, 'UTF-8') ?></strong>
                                </div>
                                <?php if ($showVehiclePackage): ?>
                                    <div class="tracking-meta-card">
                                        <small>Paket Armada</small>
                                        <strong><?= !empty($booking['include_driver']) ? 'Include Supir' : 'Tanpa Supir' ?></strong>
                                    </div>
                                <?php endif; ?>
                                <div class="tracking-meta-card">
                                    <small>Jadwal Mulai</small>
                                    <strong><?= htmlspecialchars(formatBookingDateTime($booking['tanggal'] ?? null, $booking['jam'] ?? null), ENT_QUOTES, 'UTF-8') ?></strong>
                                </div>
                                <div class="tracking-meta-card">
                                    <small>Jadwal Selesai</small>
                                    <strong><?= htmlspecialchars(formatBookingDateTime($booking['tanggal_selesai'] ?? null, $booking['jam_selesai'] ?? null), ENT_QUOTES, 'UTF-8') ?></strong>
                                </div>
                                <div class="tracking-meta-card">
                                    <small>Total Harga</small>
                                    <strong><?= formatRupiah($booking['total_harga'] ?? 0) ?></strong>
                                </div>
                                <div class="tracking-meta-card">
                                    <small>Sudah Dibayar / Sisa</small>
                                    <strong><?= formatRupiah($booking['uang_muka'] ?? 0) ?> / <?= formatRupiah($booking['sisa_pembayaran'] ?? 0) ?></strong>
                                </div>
                                <div class="tracking-meta-card">
                                    <small>Skema Pembayaran</small>
                                    <strong><?= htmlspecialchars($booking['payment_scheme'] ?: '-', ENT_QUOTES, 'UTF-8') ?></strong>
                                </div>
                                <div class="tracking-meta-card">
                                    <small>Terakhir Diperbarui</small>
                                    <strong><?= htmlspecialchars(date('d M Y H:i', strtotime($booking['updated_at'] ?? $booking['created_at'] ?? 'now')), ENT_QUOTES, 'UTF-8') ?></strong>
                                </div>
                            </div>

                            <?php if (!empty($trackingSteps)): ?>
                                <div class="tracking-progress-card">
                                    <small class="tracking-progress-label">Progres Booking</small>
                                    <div class="tracking-progress-list">
                                        <?php foreach ($trackingSteps as $step): ?>
                                            <article class="tracking-progress-item state-<?= htmlspecialchars($step['state'], ENT_QUOTES, 'UTF-8') ?>">
                                                <span class="tracking-progress-dot"></span>
                                                <div>
                                                    <strong><?= htmlspecialchars($step['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                    <p><?= htmlspecialchars($step['detail'], ENT_QUOTES, 'UTF-8') ?></p>
                                                </div>
                                            </article>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="tracking-note">
                                <small>Keterangan Pembayaran</small>
                                <strong><?= htmlspecialchars(bookingPaymentNoteText($booking), ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>

                            <div class="tracking-note tracking-note-secondary">
                                <small>Catatan Admin</small>
                                <strong><?= htmlspecialchars($booking['admin_note'] ?: 'Admin akan memperbarui status booking Anda secara bertahap. Jika membutuhkan bantuan atau ingin mengirim bukti pembayaran, silakan hubungi admin melalui WhatsApp.', ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>

                            <div class="tracking-actions">
                                <a href="<?= htmlspecialchars(whatsappUrl($contactWhatsapp, 'Halo admin, saya ingin konfirmasi booking dengan kode ' . ($booking['kode_booking'] ?? '-') . '.'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-wa">Hubungi Admin</a>
                                <a href="booking.php" class="btn btn-outline-custom">Booking Layanan</a>
                            </div>
                        </div>
                    <?php elseif ($searched): ?>
                        <div class="tracking-result-card">
                            <span class="section-kicker">Kode Tidak Ditemukan</span>
                            <h2>Booking belum ditemukan</h2>
                            <p>
                                Kami belum menemukan kode booking <strong><?= htmlspecialchars($bookingCode, ENT_QUOTES, 'UTF-8') ?></strong>.
                                Pastikan kode yang Anda masukkan benar, atau hubungi admin bila butuh pengecekan manual.
                            </p>

                            <div class="tracking-actions">
                                <a href="<?= htmlspecialchars(whatsappUrl($contactWhatsapp, 'Halo admin, saya ingin cek booking dengan kode ' . $bookingCode . '.'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-wa">Cek via WhatsApp</a>
                                <a href="booking.php" class="btn btn-outline-custom">Buat Booking Baru</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>
</body>
</html>
