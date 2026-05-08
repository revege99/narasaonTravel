<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/site.php';

$siteSettings = loadSiteSettings($conn);
$siteName = siteSetting($siteSettings, 'site_name', 'Narasaon Travel');

$armadaResult = $conn->query('SELECT * FROM paket WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
$armadaItems = $armadaResult ? $armadaResult->fetch_all(MYSQLI_ASSOC) : [];
$armadaCount = count($armadaItems);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') ?> - Armada</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/armada.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<main class="armada-page">

    <section class="armada-hero">
        <div class="armada-bg"></div>
        <div class="container position-relative">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <span class="page-label">Katalog Armada</span>
                    <h1>Pilih Mobil yang Sesuai dengan Kebutuhan Anda</h1>
                    <p>
                        Lihat kapasitas, bahan bakar, fasilitas, dan estimasi harga.
                        Setelah memilih mobil, Anda akan diarahkan ke halaman booking armada dengan unit langsung terkunci.
                    </p>
                </div>

                <div class="col-lg-5">
                    <div class="hero-filter-card">
                        <h5>Cari Armada</h5>
                        <p>Filter cepat berdasarkan kebutuhan perjalanan.</p>

                        <div class="filter-grid">
                            <button class="filter-btn active" data-filter="all">Semua</button>
                            <button class="filter-btn" data-filter="family">Keluarga</button>
                            <button class="filter-btn" data-filter="premium">Premium</button>
                            <button class="filter-btn" data-filter="rombongan">Rombongan</button>
                            <button class="filter-btn" data-filter="acara">Acara</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="armada-summary">
                <div>
                    <strong><?= $armadaCount ?>+</strong>
                    <span>Pilihan Armada</span>
                </div>
                <div>
                    <strong>2-14</strong>
                    <span>Kapasitas Penumpang</span>
                </div>
                <div>
                    <strong>Driver</strong>
                    <span>Profesional</span>
                </div>
                <div>
                    <strong>Booking</strong>
                    <span>Langsung ke Form Armada</span>
                </div>
            </div>
        </div>
    </section>

    <section class="armada-list-section">
        <div class="container">
            <div class="section-heading">
                <span>Daftar Armada</span>
                <h2>Armada Pilihan <?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') ?></h2>
                <p>Pilih mobil berdasarkan jumlah penumpang, kenyamanan, dan kebutuhan acara.</p>
            </div>

            <div class="row g-4" id="armadaGrid">
                <?php foreach ($armadaItems as $item): ?>
                    <?php
                        $categories = trim($item['category'] ?: 'all');
                        $priceLabel = $item['harga'] > 0
                            ? formatRupiah($item['harga'])
                            : ($item['harga_label'] ?: 'Custom');
                        $driverPackageLabel = intval($item['driver_package_price'] ?? 0) > 0
                            ? '+ ' . formatRupiah($item['driver_package_price'])
                            : 'Konfirmasi admin';
                        $priceNote = $item['price_note'] ?: '/ Hari';
                        $imageUrl = $item['gambar'] ?: 'https://images.unsplash.com/photo-1542362567-b07e54358753?auto=format&fit=crop&w=900&q=80';
                        $facilities = array_filter(array_map('trim', explode(',', $item['fasilitas'])));
                        $detailText = $item['detail'] ?: $item['deskripsi'];
                    ?>
                    <div class="col-md-6 col-lg-4 armada-item" data-category="<?= htmlspecialchars($categories, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="armada-card">
                            <div class="armada-img" style="background-image: url('<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>');">
                                <span class="status-badge"><?= htmlspecialchars($item['status_badge'] ?: 'Tersedia', ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="armada-body">
                                <div class="armada-title">
                                    <div>
                                        <span><?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <h5><?= htmlspecialchars($item['mobil'], ENT_QUOTES, 'UTF-8') ?></h5>
                                    </div>
                                    <strong><?= htmlspecialchars($priceLabel, ENT_QUOTES, 'UTF-8') ?></strong>
                                </div>

                                <div class="spec-grid">
                                    <div><small>Kapasitas</small><b><?= htmlspecialchars($item['capacity'] ?: '-', ENT_QUOTES, 'UTF-8') ?></b></div>
                                    <div><small>Bahan Bakar</small><b><?= htmlspecialchars($item['fuel'] ?: '-', ENT_QUOTES, 'UTF-8') ?></b></div>
                                    <div><small>Transmisi</small><b><?= htmlspecialchars($item['transmission'] ?: '-', ENT_QUOTES, 'UTF-8') ?></b></div>
                                    <div><small>Harga</small><b><?= htmlspecialchars($priceNote, ENT_QUOTES, 'UTF-8') ?></b></div>
                                </div>

                                <p class="armada-desc"><?= htmlspecialchars($item['deskripsi'] ?: '', ENT_QUOTES, 'UTF-8') ?></p>

                                <div class="armada-driver-package">
                                    <strong>Biaya Include Supir</strong>
                                    <small><?= htmlspecialchars(trim($driverPackageLabel . ' ' . $priceNote), ENT_QUOTES, 'UTF-8') ?></small>
                                </div>

                                <?php if (!empty($facilities)): ?>
                                    <ul class="facility-list">
                                        <?php foreach ($facilities as $facility): ?>
                                            <li><?= htmlspecialchars($facility, ENT_QUOTES, 'UTF-8') ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>

                                <div class="armada-actions">
                                    <button class="btn btn-outline-detail btn-detail" type="button"
                                            data-bs-toggle="modal"
                                            data-bs-target="#detailModal"
                                            data-title="<?= htmlspecialchars($item['mobil'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-description="<?= htmlspecialchars($detailText, ENT_QUOTES, 'UTF-8') ?>">
                                        Detail
                                    </button>
                                    <a href="booking-armada.php?armada=<?= intval($item['id']) ?>" class="btn btn-main">Pesan Unit Ini</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="empty-state d-none" id="emptyState">
                Armada untuk kategori ini belum tersedia.
            </div>
        </div>
    </section>

</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content armada-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="detailModalTitle">Detail Armada</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailModalBody">
                Informasi detail armada akan muncul di sini.
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>
<script src="assets/js/armada.js"></script>
</body>
</html>
