<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/site.php';

$testimonialToastMessage = '';
$testimonialFormStatus = null;
$testimonialFormValues = [
    'customer_name' => '',
    'customer_meta' => '',
    'quote' => '',
    'rating' => '5',
];

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($requestMethod === 'POST' && ($_POST['action'] ?? '') === 'submit_testimonial') {
    $testimonialFormValues = [
        'customer_name' => trim((string) ($_POST['customer_name'] ?? '')),
        'customer_meta' => trim((string) ($_POST['customer_meta'] ?? '')),
        'quote' => trim((string) ($_POST['quote'] ?? '')),
        'rating' => trim((string) ($_POST['rating'] ?? '5')),
    ];

    $customerName = $testimonialFormValues['customer_name'];
    $customerMeta = $testimonialFormValues['customer_meta'];
    $quote = $testimonialFormValues['quote'];
    $rating = max(1, min(5, intval($testimonialFormValues['rating'] !== '' ? $testimonialFormValues['rating'] : '5')));
    $source = 'Website';
    $isPublished = 1;
    $sortOrder = 0;

    if ($customerName === '' || $quote === '') {
        $testimonialFormStatus = [
            'type' => 'error',
            'message' => 'Nama dan isi testimoni wajib diisi sebelum dikirim.',
        ];
    } else {
        $stmt = $conn->prepare('INSERT INTO testimonials (customer_name, customer_meta, quote, rating, source, is_published, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)');
        if ($stmt) {
            $stmt->bind_param('sssisii', $customerName, $customerMeta, $quote, $rating, $source, $isPublished, $sortOrder);
            $stmt->execute();
            $stmt->close();

            header('Location: index.php?testimonial=success#kirim-testimoni');
            exit;
        }

        $testimonialFormStatus = [
            'type' => 'error',
            'message' => 'Testimoni belum berhasil dikirim. Silakan coba beberapa saat lagi.',
        ];
    }
}

if (trim((string) ($_GET['testimonial'] ?? '')) === 'success') {
    $testimonialToastMessage = 'Testimoni berhasil dikirim dan langsung tampil di website.';
}

$siteSettings = loadSiteSettings($conn);
$siteName = siteSetting($siteSettings, 'site_name', 'Narasaon Travel');
$siteTagline = siteSetting($siteSettings, 'site_tagline', 'Travel • Rental Mobil • Danau Toba • Acara');
$heroTitle = siteSetting($siteSettings, 'hero_title', 'Pesan Travel dan Rental Mobil Jadi Lebih Mudah');
$heroDescription = siteSetting($siteSettings, 'hero_description', 'Narasaon Travel melayani antar jemput Bandara Silangit, perjalanan Danau Toba, mobil pengantin dan pesta, serta rental mobil dari armada yang dipilih langsung.');
$heroPanelNote = siteSetting($siteSettings, 'hero_panel_note', 'Untuk rental mobil, pilih kendaraan dari Armada. Untuk layanan lain, cukup isi form booking umum.');
$aboutKicker = siteSetting($siteSettings, 'about_kicker', 'Selamat Datang');
$aboutTitle = siteSetting($siteSettings, 'about_title', 'Narasaon Travel hadir untuk perjalanan yang lebih tertata, hangat, dan sesuai kebutuhan Anda.');
$aboutDescription = siteSetting($siteSettings, 'about_description', 'Kami membedakan alur booking layanan dan armada agar pelanggan lebih cepat masuk ke form yang tepat, lebih mudah berdiskusi dengan admin, dan lebih tenang saat menunggu konfirmasi perjalanan.');
$aboutHighlightTitle = siteSetting($siteSettings, 'about_highlight_title', 'Travel lokal dengan alur yang lebih profesional');
$aboutHighlightText = siteSetting($siteSettings, 'about_highlight_text', 'Mulai dari pilih layanan, cek unit, follow-up WhatsApp, sampai tracking kode booking, semuanya dibuat lebih rapi agar pelanggan merasa dibantu sejak awal.');
$testimonialsKicker = siteSetting($siteSettings, 'testimonials_kicker', 'Testimoni Pelanggan');
$testimonialsTitle = siteSetting($siteSettings, 'testimonials_title', 'Cerita Singkat dari Pelanggan Kami');
$testimonialsDescription = siteSetting($siteSettings, 'testimonials_description', 'Kami ingin pelanggan merasa dipandu dengan tenang, bukan sekadar melakukan pemesanan.');
$contactPhone = siteSetting($siteSettings, 'contact_phone', '+6282289444330');
$contactWhatsapp = siteSetting($siteSettings, 'contact_whatsapp', '6282289444330');
$contactHeading = siteSetting($siteSettings, 'contact_heading', 'Butuh Bantuan Cepat?');
$contactDescription = siteSetting($siteSettings, 'contact_description', 'Hubungi admin untuk cek unit, jadwal, dan estimasi biaya perjalanan.');

$servicesResult = $conn->query('SELECT * FROM service_packages WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
$servicePackages = $servicesResult ? $servicesResult->fetch_all(MYSQLI_ASSOC) : [];

if (empty($servicePackages)) {
    $servicePackages = [
        [
            'nama' => 'Antar Jemput Bandara',
            'icon' => '&#9992;',
            'ringkas' => 'Silangit dan luar Silangit',
            'deskripsi' => 'Untuk Bandara Silangit dan titik jemput lain di luar Bandara Silangit.',
            'cta_label' => 'Pilih layanan',
            'cta_url' => 'booking.php?service=Antar%20Jemput%20Bandara',
        ],
        [
            'nama' => 'Rental / Carter Mobil',
            'icon' => '&#128664;',
            'ringkas' => 'Pilih unit dulu dari armada',
            'deskripsi' => 'Rental mobil harian, charter keluarga, perjalanan dinas, dan antar kota dengan unit terpilih.',
            'cta_label' => 'Lihat armada',
            'cta_url' => 'armada.php',
        ],
        [
            'nama' => 'Perjalanan Danau Toba',
            'icon' => '&#127966;',
            'ringkas' => 'Paket wisata dan custom trip',
            'deskripsi' => 'Booking perjalanan wisata Danau Toba, Balige, Parapat, Samosir, dan sekitarnya.',
            'cta_label' => 'Pilih layanan',
            'cta_url' => 'booking.php?service=Perjalanan%20Danau%20Toba',
        ],
        [
            'nama' => 'Mobil Pengantin / Pesta',
            'icon' => '&#128141;',
            'ringkas' => 'Acara, pesta, dan kebutuhan seremonial',
            'deskripsi' => 'Unit mobil untuk pengantin, pesta keluarga, acara gereja, dan rombongan.',
            'cta_label' => 'Pilih layanan',
            'cta_url' => 'booking.php?service=Mobil%20Pengantin%20/%20Pesta',
        ],
    ];
}

$aboutPointsRaw = siteSetting($siteSettings, 'about_points', "Alur booking dipisah sesuai kebutuhan perjalanan\nArmada, layanan, dan status booking lebih mudah dipahami\nAdmin lebih cepat follow-up untuk DP, pelunasan, dan progres perjalanan");
$aboutPoints = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $aboutPointsRaw))));

$activeArmadaResult = $conn->query('SELECT COUNT(*) AS total FROM paket WHERE is_active = 1');
$activeArmadaRow = $activeArmadaResult ? $activeArmadaResult->fetch_assoc() : null;
$activeArmadaCount = $activeArmadaRow ? intval($activeArmadaRow['total']) : 0;

$testimonialDefaults = [
    [
        'quote' => 'Proses booking sangat jelas, admin cepat membalas, dan penjemputan ke bandara terasa tepat waktu. Sangat membantu saat keluarga datang dari luar kota.',
        'customer_name' => 'Maria Simanjuntak',
        'customer_meta' => 'Antar Jemput Bandara Silangit',
        'rating' => 5,
    ],
    [
        'quote' => 'Kami pilih Innova dari armada lalu booking untuk beberapa hari. Enak karena unit sudah langsung terkunci dan admin tinggal bantu konfirmasi detail perjalanannya.',
        'customer_name' => 'Daniel Siahaan',
        'customer_meta' => 'Rental Mobil Keluarga',
        'rating' => 5,
    ],
    [
        'quote' => 'Untuk perjalanan Danau Toba, komunikasinya rapi dari awal sampai selesai. Lebih meyakinkan karena status booking dan pembayaran bisa dicek lagi.',
        'customer_name' => 'Ruth Panjaitan',
        'customer_meta' => 'Perjalanan Danau Toba',
        'rating' => 5,
    ],
];

$testimonials = loadTestimonials($conn, true, 6);
if (empty($testimonials)) {
    $testimonials = $testimonialDefaults;
}

$socialChannels = siteSocialChannels($siteSettings);
$featuredArmadaResult = $conn->query('SELECT id, nama, mobil, harga, driver_package_price, harga_label, gambar, status_badge, price_note, capacity, transmission, deskripsi FROM paket WHERE is_active = 1 ORDER BY hot_sale DESC, sort_order ASC, id ASC LIMIT 3');
$featuredArmada = $featuredArmadaResult ? $featuredArmadaResult->fetch_all(MYSQLI_ASSOC) : [];

$travelAdvantages = [
    [
        'title' => 'Booking lebih terarah',
        'text' => 'Layanan umum dan rental armada dipisah agar pelanggan langsung masuk ke form yang paling sesuai.',
    ],
    [
        'title' => 'Armada dipilih dari awal',
        'text' => 'Untuk rental mobil, unit bisa dipilih langsung sehingga estimasi, durasi, dan kebutuhan perjalanan lebih jelas.',
    ],
    [
        'title' => 'Status mudah dilacak',
        'text' => 'Kode booking membantu pelanggan mengecek progres konfirmasi, DP, pelunasan, sampai perjalanan selesai.',
    ],
    [
        'title' => 'Konfirmasi cepat via WhatsApp',
        'text' => 'Admin dapat melanjutkan follow-up dari data booking yang sudah rapi tanpa perlu mengulang detail dari awal.',
    ],
];

$coverageHighlights = [
    'Bandara Silangit',
    'Danau Toba',
    'Rental Harian',
    'Perjalanan Keluarga',
    'Acara & Pesta',
    'Rombongan',
];

$bookingJourney = [
    [
        'label' => '01',
        'title' => 'Pilih layanan atau armada',
        'text' => 'Masuk ke jalur booking yang tepat, baik untuk antar jemput, wisata, acara, maupun rental unit.',
    ],
    [
        'label' => '02',
        'title' => 'Lengkapi kebutuhan perjalanan',
        'text' => 'Isi tanggal, durasi, jumlah penumpang, barang, dan opsi include supir sesuai kebutuhan perjalanan Anda.',
    ],
    [
        'label' => '03',
        'title' => 'Terima kode booking dan follow-up',
        'text' => 'Setelah data terkirim, admin menindaklanjuti lewat WhatsApp dan status dapat dicek kembali kapan saja.',
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') ?> - Booking Travel & Rental Mobil</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<section id="home" class="hero-section hero-travel-home">
    <div class="hero-bg"></div>
    <div class="hero-grid-lines"></div>

    <div class="container">
        <div class="row align-items-center g-4 g-xl-5">
            <div class="col-lg-6">
                <div class="hero-copy">
                    <div class="hero-badge"><?= htmlspecialchars($siteTagline, ENT_QUOTES, 'UTF-8') ?></div>
                    <h1><?= htmlspecialchars($heroTitle, ENT_QUOTES, 'UTF-8') ?></h1>

                    <p class="hero-desc">
                        <?= htmlspecialchars($heroDescription, ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <div class="hero-route-chips">
                        <?php foreach (array_slice($coverageHighlights, 0, 4) as $coverage): ?>
                            <span><?= htmlspecialchars($coverage, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endforeach; ?>
                    </div>

                    <div class="hero-actions">
                        <a href="booking.php" class="btn btn-main">Booking Layanan</a>
                        <a href="armada.php" class="btn btn-outline-custom">Lihat Armada</a>
                    </div>

                    <a href="lacak-booking.php" class="hero-secondary-link">Sudah punya kode booking? Cek status perjalanan di sini.</a>

                    <div class="hero-trust-bar">
                        <div class="hero-trust-item">
                            <strong><?= $activeArmadaCount > 0 ? $activeArmadaCount . '+' : '0' ?></strong>
                            <span>Armada aktif siap dipilih langsung</span>
                        </div>
                        <div class="hero-trust-item">
                            <strong><?= count($servicePackages) ?></strong>
                            <span>Jalur layanan utama untuk travel dan acara</span>
                        </div>
                        <div class="hero-trust-item">
                            <strong>1 kode</strong>
                            <span>Lacak status booking, DP, dan progres perjalanan</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="hero-command-card">
                    <div class="hero-command-head">
                        <span>Travel Planner</span>
                        <h3>Mulai dari jalur booking yang paling tepat</h3>
                        <p>Pilih layanan umum untuk kebutuhan travel, bandara, dan acara. Untuk rental mobil, langsung pilih unit agar estimasi perjalanan terasa lebih jelas sejak awal.</p>
                    </div>

                    <div class="hero-premium-note">
                        <strong>Perjalanan yang paling sering dipesan</strong>
                        <span>Airport transfer, perjalanan Danau Toba, rental keluarga, unit acara, dan perjalanan rombongan.</span>
                    </div>

                    <div class="travel-service-stack">
                        <?php foreach (array_slice($servicePackages, 0, 4) as $service): ?>
                            <a href="<?= htmlspecialchars($service['cta_url'], ENT_QUOTES, 'UTF-8') ?>" class="travel-service-item">
                                <div class="travel-service-icon"><?= html_entity_decode($service['icon'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="travel-service-copy">
                                    <strong><?= htmlspecialchars($service['nama'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <small><?= htmlspecialchars($service['ringkas'], ENT_QUOTES, 'UTF-8') ?></small>
                                </div>
                                <span class="travel-service-arrow">&#8599;</span>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <div class="hero-command-foot">
                        <div class="hero-command-note">
                            <strong>Booking lebih rapi, follow-up lebih cepat</strong>
                            <span><?= htmlspecialchars($heroPanelNote, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <a href="lacak-booking.php" class="btn btn-light-custom hero-tracking-btn">Lacak Booking</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="tentang" class="section-padding travel-story-section">
    <div class="container">
        <div class="story-shell">
            <div class="story-copy-card">
                <span><?= htmlspecialchars($aboutKicker, ENT_QUOTES, 'UTF-8') ?></span>
                <h2><?= htmlspecialchars($aboutTitle, ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars($aboutDescription, ENT_QUOTES, 'UTF-8') ?></p>

                <?php if (!empty($aboutPoints)): ?>
                    <div class="story-points">
                        <?php foreach ($aboutPoints as $point): ?>
                            <div class="story-point">
                                <strong class="story-point-mark">&#10003;</strong>
                                <span><?= htmlspecialchars($point, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="story-highlight-panel">
                <div class="story-highlight-card">
                    <span>Narasaon Travel</span>
                    <h3><?= htmlspecialchars($aboutHighlightTitle, ENT_QUOTES, 'UTF-8') ?></h3>
                    <p><?= htmlspecialchars($aboutHighlightText, ENT_QUOTES, 'UTF-8') ?></p>
                </div>

                <div class="story-stat-grid">
                    <div>
                        <strong><?= $activeArmadaCount > 0 ? $activeArmadaCount . '+' : '0' ?></strong>
                        <span>Unit aktif</span>
                    </div>
                    <div>
                        <strong><?= count($servicePackages) ?></strong>
                        <span>Layanan utama</span>
                    </div>
                    <div>
                        <strong><?= count($testimonials) ?>+</strong>
                        <span>Ulasan tampil</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="travel-advantage-grid">
            <?php foreach ($travelAdvantages as $index => $advantage): ?>
                <article class="travel-advantage-card">
                    <span>Keunggulan <?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                    <h3><?= htmlspecialchars($advantage['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p><?= htmlspecialchars($advantage['text'], ENT_QUOTES, 'UTF-8') ?></p>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="coverage-ribbon">
            <div class="coverage-ribbon-copy">
                <strong>Dirancang untuk kebutuhan travel lokal, wisata, acara, dan rental yang lebih tertata.</strong>
                <span>Website ini membantu pelanggan memahami jalur booking, memilih unit yang pas, dan tetap tenang saat menunggu konfirmasi perjalanan.</span>
            </div>

            <div class="coverage-chip-list">
                <?php foreach ($coverageHighlights as $coverage): ?>
                    <span class="coverage-chip"><?= htmlspecialchars($coverage, ENT_QUOTES, 'UTF-8') ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<section id="layanan" class="section-padding travel-service-section">
    <div class="container">
        <div class="section-heading">
            <span>Layanan Travel</span>
            <h2>Semua kebutuhan perjalanan tersusun lebih jelas</h2>
            <p>Mulai dari antar jemput bandara sampai rental unit dan perjalanan keluarga, setiap jalur dibuat lebih relevan dengan kebutuhan pemesanan Anda.</p>
        </div>

        <div class="row g-4">
            <?php foreach ($servicePackages as $service): ?>
                <div class="col-md-6 col-xl-3">
                    <article class="home-service-card">
                        <div class="home-service-card-top">
                            <div class="home-service-icon"><?= html_entity_decode($service['icon'], ENT_QUOTES, 'UTF-8') ?></div>
                            <span class="home-service-kicker"><?= htmlspecialchars($service['ringkas'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>

                        <h3><?= htmlspecialchars($service['nama'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p><?= htmlspecialchars($service['deskripsi'], ENT_QUOTES, 'UTF-8') ?></p>

                        <div class="home-service-card-footer">
                            <span>Pilihan booking yang lebih fokus</span>
                            <a href="<?= htmlspecialchars($service['cta_url'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($service['cta_label'], ENT_QUOTES, 'UTF-8') ?></a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if (!empty($featuredArmada)): ?>
    <section id="armada-unggulan" class="section-padding fleet-highlight-section">
        <div class="container">
            <div class="section-heading">
                <span>Armada Unggulan</span>
                <h2>Preview unit favorit untuk kebutuhan travel dan rental</h2>
                <p>Beberapa armada yang paling sering dipilih pelanggan untuk perjalanan keluarga, bandara, tamu penting, dan rombongan.</p>
            </div>

            <div class="fleet-preview-grid">
                <?php foreach ($featuredArmada as $armada): ?>
                    <?php
                    $armadaImage = trim((string) ($armada['gambar'] ?? ''));
                    if ($armadaImage === '') {
                        $armadaImage = 'https://images.unsplash.com/photo-1542362567-b07e54358753?auto=format&fit=crop&w=1200&q=80';
                    }

                    $armadaPriceText = intval($armada['harga'] ?? 0) > 0
                        ? trim(formatRupiah($armada['harga']) . ' ' . ($armada['price_note'] ?? ''))
                        : (trim((string) ($armada['harga_label'] ?? '')) !== '' ? trim($armada['harga_label'] . ' ' . ($armada['price_note'] ?? '')) : 'Harga menyesuaikan');

                    $driverPackageText = intval($armada['driver_package_price'] ?? 0) > 0
                        ? trim(formatRupiah($armada['driver_package_price']) . ' ' . ($armada['price_note'] ?? ''))
                        : 'Disesuaikan dengan kebutuhan perjalanan';
                    ?>
                    <article class="fleet-preview-card">
                        <div class="fleet-preview-media" style="background-image: url('<?= htmlspecialchars($armadaImage, ENT_QUOTES, 'UTF-8') ?>');">
                            <span class="fleet-preview-badge"><?= htmlspecialchars(($armada['status_badge'] ?? '') !== '' ? $armada['status_badge'] : 'Tersedia', ENT_QUOTES, 'UTF-8') ?></span>
                        </div>

                        <div class="fleet-preview-body">
                            <div class="fleet-preview-line">
                                <div>
                                    <small><?= htmlspecialchars($armada['nama'] ?? 'Armada', ENT_QUOTES, 'UTF-8') ?></small>
                                    <h3><?= htmlspecialchars($armada['mobil'] ?? '-', ENT_QUOTES, 'UTF-8') ?></h3>
                                </div>
                                <strong><?= htmlspecialchars($armadaPriceText, ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>

                            <p><?= htmlspecialchars(($armada['deskripsi'] ?? '') !== '' ? $armada['deskripsi'] : 'Armada ini siap dipakai untuk berbagai kebutuhan perjalanan sesuai ketersediaan unit dan jadwal.', ENT_QUOTES, 'UTF-8') ?></p>

                            <div class="fleet-preview-tags">
                                <span><?= htmlspecialchars(($armada['capacity'] ?? '') !== '' ? $armada['capacity'] : 'Kapasitas menyesuaikan', ENT_QUOTES, 'UTF-8') ?></span>
                                <span><?= htmlspecialchars(($armada['transmission'] ?? '') !== '' ? $armada['transmission'] : 'Transmisi fleksibel', ENT_QUOTES, 'UTF-8') ?></span>
                                <span><?= htmlspecialchars(($armada['price_note'] ?? '') !== '' ? $armada['price_note'] : 'Harga fleksibel', ENT_QUOTES, 'UTF-8') ?></span>
                            </div>

                            <div class="fleet-preview-driver">
                                <strong>Opsi include supir</strong>
                                <span><?= htmlspecialchars($driverPackageText, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>

                            <div class="fleet-preview-actions">
                                <a href="armada.php" class="btn btn-surface">Lihat Armada</a>
                                <a href="booking-armada.php?armada=<?= intval($armada['id']) ?>" class="btn btn-main">Pesan Unit</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<section id="cara-pesan" class="section-padding booking-path-section">
    <div class="container">
        <div class="booking-path-shell">
            <div class="booking-path-copy">
                <span>Alur Booking</span>
                <h2>Pemesanan dibuat lebih rapi agar perjalanan terasa lebih aman</h2>
                <p>Setelah data terkirim, pelanggan menerima kode booking untuk memantau status konfirmasi, pembayaran, dan progres layanan. Admin kemudian melanjutkan detail perjalanan lewat WhatsApp dengan format yang lebih jelas.</p>

                <div class="booking-path-actions">
                    <a href="booking.php" class="btn btn-main">Mulai Booking</a>
                    <a href="lacak-booking.php" class="btn btn-surface">Cek Status</a>
                </div>
            </div>

            <div class="booking-step-grid">
                <?php foreach ($bookingJourney as $step): ?>
                    <article class="booking-step-card">
                        <b><?= htmlspecialchars($step['label'], ENT_QUOTES, 'UTF-8') ?></b>
                        <h3><?= htmlspecialchars($step['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p><?= htmlspecialchars($step['text'], ENT_QUOTES, 'UTF-8') ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<section id="testimoni" class="section-padding testimonial-section">
    <div class="container">
        <div class="section-heading">
            <span><?= htmlspecialchars($testimonialsKicker, ENT_QUOTES, 'UTF-8') ?></span>
            <h2><?= htmlspecialchars($testimonialsTitle, ENT_QUOTES, 'UTF-8') ?></h2>
            <p><?= htmlspecialchars($testimonialsDescription, ENT_QUOTES, 'UTF-8') ?></p>
        </div>

        <div class="row g-4">
            <?php foreach ($testimonials as $index => $testimonial): ?>
                <?php $ratingValue = max(1, min(5, intval($testimonial['rating'] ?? 5))); ?>
                <div class="col-md-6 col-lg-4">
                    <article class="testimonial-card<?= $index === 1 ? ' featured' : '' ?>">
                        <div class="testimonial-stars" aria-hidden="true">
                            <?php for ($star = 1; $star <= 5; $star++): ?>
                                <span class="<?= $star <= $ratingValue ? '' : 'is-off' ?>">&#9733;</span>
                            <?php endfor; ?>
                        </div>

                        <p class="testimonial-quote"><?= htmlspecialchars($testimonial['quote'], ENT_QUOTES, 'UTF-8') ?></p>

                        <div class="testimonial-meta">
                            <strong><?= htmlspecialchars($testimonial['customer_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <span><?= htmlspecialchars(($testimonial['customer_meta'] ?? '') !== '' ? $testimonial['customer_meta'] : 'Pelanggan Narasaon Travel', ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="kirim-testimoni" class="testimonial-submit-shell">
            <div class="testimonial-submit-copy">
                <span>Kirim Testimoni</span>
                <h3>Ceritakan pengalaman perjalanan Anda</h3>
                <p>Testimoni yang jujur membantu calon pelanggan lain memahami kualitas layanan sebelum booking, baik untuk bandara, rental keluarga, perjalanan wisata, maupun acara khusus.</p>

                <div class="testimonial-submit-points">
                    <div>
                        <strong>Bagikan pengalaman yang paling berkesan</strong>
                        <small>Ceritakan kenyamanan perjalanan, ketepatan waktu, atau kemudahan proses booking sesuai pengalaman Anda.</small>
                    </div>
                    <div>
                        <strong>Bantu pelanggan lain merasa lebih yakin</strong>
                        <small>Ulasan pelanggan yang nyata membuat website travel terasa lebih meyakinkan dan lebih mudah dipercaya.</small>
                    </div>
                </div>
            </div>

            <div class="testimonial-submit-card">
                <?php if ($testimonialFormStatus): ?>
                    <div class="form-feedback form-feedback-<?= htmlspecialchars($testimonialFormStatus['type'], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($testimonialFormStatus['message'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="testimonial-submit-form">
                    <input type="hidden" name="action" value="submit_testimonial">

                    <div class="testimonial-submit-grid">
                        <div class="public-field">
                            <label>Nama Anda</label>
                            <input type="text" name="customer_name" value="<?= htmlspecialchars($testimonialFormValues['customer_name'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="public-field">
                            <label>Layanan / Perjalanan</label>
                            <input type="text" name="customer_meta" value="<?= htmlspecialchars($testimonialFormValues['customer_meta'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: Rental Mobil Keluarga">
                        </div>

                        <div class="public-field">
                            <label>Rating</label>
                            <select name="rating">
                                <?php for ($ratingOption = 5; $ratingOption >= 1; $ratingOption--): ?>
                                    <option value="<?= $ratingOption ?>" <?= intval($testimonialFormValues['rating']) === $ratingOption ? 'selected' : '' ?>><?= $ratingOption ?> Bintang</option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="public-field full-span">
                            <label>Ceritakan Pengalaman Anda</label>
                            <textarea name="quote" required><?= htmlspecialchars($testimonialFormValues['quote'], ENT_QUOTES, 'UTF-8') ?></textarea>
                            <small>Bagikan pengalaman yang singkat, jelas, dan jujur agar calon pelanggan lain lebih mudah mengenal kualitas layanan kami.</small>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-main">Kirim Testimoni</button>
                </form>
            </div>
        </div>
    </div>
</section>

<section id="kontak" class="contact-section travel-contact-section">
    <div class="container">
        <div class="contact-shell">
            <div class="contact-box">
                <div class="contact-copy">
                    <span>Kontak Admin</span>
                    <h2><?= htmlspecialchars($contactHeading, ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars($contactDescription, ENT_QUOTES, 'UTF-8') ?></p>

                    <div class="contact-actions">
                        <a href="tel:<?= htmlspecialchars($contactPhone, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-light-custom">Telepon</a>
                        <a href="<?= htmlspecialchars(whatsappUrl($contactWhatsapp), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-wa">WhatsApp</a>
                    </div>
                </div>

                <div class="contact-quick-card">
                    <span>Lacak Booking</span>
                    <strong>Sudah memesan dan ingin cek progresnya?</strong>
                    <p>Masukkan kode booking untuk melihat status konfirmasi, pembayaran, sampai perjalanan selesai tanpa perlu menunggu balasan chat.</p>
                    <a href="lacak-booking.php" class="btn btn-light-custom">Cek Status Booking</a>
                </div>
            </div>

            <div class="contact-social-grid">
                <?php foreach ($socialChannels as $channel): ?>
                    <a href="<?= htmlspecialchars($channel['href'], ENT_QUOTES, 'UTF-8') ?>"
                       class="contact-social-card contact-social-<?= htmlspecialchars($channel['type'], ENT_QUOTES, 'UTF-8') ?>"
                       <?= $channel['external'] && $channel['href'] !== '#' ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
                        <span class="contact-social-icon"><?= socialIconSvg($channel['type']) ?></span>
                        <div>
                            <strong><?= htmlspecialchars($channel['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <small><?= htmlspecialchars($channel['label'], ENT_QUOTES, 'UTF-8') ?></small>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>

<?php if ($testimonialToastMessage !== ''): ?>
    <div class="toast-custom" id="toastCustom">
        <?= htmlspecialchars($testimonialToastMessage, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>
</body>
</html>
