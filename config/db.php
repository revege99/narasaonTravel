<?php
// Koneksi Database
$host = '10.147.19.189';
$user = 'root';
$pass = 's1ntluc14';

$conn = new mysqli($host, $user, $pass);

if ($conn->connect_error) {
    die('Koneksi gagal: ' . $conn->connect_error);
}

$conn->set_charset('utf8mb4');

// Buat database jika belum ada
$conn->query('CREATE DATABASE IF NOT EXISTS narasaon_travel');
$conn->select_db('narasaon_travel');

function addColumnIfMissing($conn, $table, $column, $definition) {
    $stmt = $conn->prepare('SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    if (!$stmt) {
        return;
    }

    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$row || intval($row['total']) === 0) {
        $conn->query("ALTER TABLE `$table` ADD COLUMN $column $definition");
    }
}

function tableRowCount($conn, $table) {
    $result = $conn->query("SELECT COUNT(*) AS total FROM `$table`");
    if (!$result) {
        return 0;
    }

    $row = $result->fetch_assoc();
    return $row ? intval($row['total']) : 0;
}

function seedSetting($conn, $key, $value) {
    $stmt = $conn->prepare('SELECT setting_key FROM website_settings WHERE setting_key = ? LIMIT 1');
    if (!$stmt) {
        return;
    }

    $stmt->bind_param('s', $key);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result && $result->fetch_assoc();
    $stmt->close();

    if ($exists) {
        return;
    }

    $insert = $conn->prepare('INSERT INTO website_settings (setting_key, setting_value) VALUES (?, ?)');
    if (!$insert) {
        return;
    }

    $insert->bind_param('ss', $key, $value);
    $insert->execute();
    $insert->close();
}

function readSettingValue($conn, $key, $default = '') {
    $stmt = $conn->prepare('SELECT setting_value FROM website_settings WHERE setting_key = ? LIMIT 1');
    if (!$stmt) {
        return $default;
    }

    $stmt->bind_param('s', $key);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if ($row && array_key_exists('setting_value', $row) && $row['setting_value'] !== '') {
        return $row['setting_value'];
    }

    return $default;
}

// Tabel armada / paket
$conn->query("CREATE TABLE IF NOT EXISTS paket (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(255) NOT NULL,
    mobil VARCHAR(255) NOT NULL,
    harga INT NOT NULL DEFAULT 0,
    minimal_dp INT NOT NULL DEFAULT 0,
    driver_package_price INT NOT NULL DEFAULT 0,
    harga_label VARCHAR(100) NOT NULL DEFAULT '',
    gambar VARCHAR(255) NOT NULL DEFAULT '',
    status_badge VARCHAR(100) NOT NULL DEFAULT 'Tersedia',
    category VARCHAR(100) NOT NULL DEFAULT 'all',
    service VARCHAR(100) NOT NULL DEFAULT 'Rental / Carter Mobil',
    price_note VARCHAR(100) NOT NULL DEFAULT '/ Hari',
    capacity VARCHAR(100) NOT NULL DEFAULT '',
    fuel VARCHAR(100) NOT NULL DEFAULT '',
    transmission VARCHAR(100) NOT NULL DEFAULT '',
    deskripsi TEXT NOT NULL,
    detail TEXT NOT NULL,
    fasilitas TEXT NOT NULL,
    hot_sale TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

addColumnIfMissing($conn, 'paket', 'harga_label', "VARCHAR(100) NOT NULL DEFAULT ''");
addColumnIfMissing($conn, 'paket', 'minimal_dp', 'INT NOT NULL DEFAULT 0');
addColumnIfMissing($conn, 'paket', 'driver_package_price', 'INT NOT NULL DEFAULT 0');
addColumnIfMissing($conn, 'paket', 'gambar', "VARCHAR(255) NOT NULL DEFAULT ''");
addColumnIfMissing($conn, 'paket', 'status_badge', "VARCHAR(100) NOT NULL DEFAULT 'Tersedia'");
addColumnIfMissing($conn, 'paket', 'category', "VARCHAR(100) NOT NULL DEFAULT 'all'");
addColumnIfMissing($conn, 'paket', 'service', "VARCHAR(100) NOT NULL DEFAULT 'Rental / Carter Mobil'");
addColumnIfMissing($conn, 'paket', 'price_note', "VARCHAR(100) NOT NULL DEFAULT '/ Hari'");
addColumnIfMissing($conn, 'paket', 'capacity', "VARCHAR(100) NOT NULL DEFAULT ''");
addColumnIfMissing($conn, 'paket', 'fuel', "VARCHAR(100) NOT NULL DEFAULT ''");
addColumnIfMissing($conn, 'paket', 'transmission', "VARCHAR(100) NOT NULL DEFAULT ''");
addColumnIfMissing($conn, 'paket', 'deskripsi', 'TEXT NOT NULL');
addColumnIfMissing($conn, 'paket', 'detail', 'TEXT NOT NULL');
addColumnIfMissing($conn, 'paket', 'fasilitas', 'TEXT NOT NULL');
addColumnIfMissing($conn, 'paket', 'hot_sale', 'TINYINT(1) NOT NULL DEFAULT 0');
addColumnIfMissing($conn, 'paket', 'is_active', 'TINYINT(1) NOT NULL DEFAULT 1');
addColumnIfMissing($conn, 'paket', 'sort_order', 'INT NOT NULL DEFAULT 0');
addColumnIfMissing($conn, 'paket', 'created_at', 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP');

// Tabel booking
$conn->query("CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_booking VARCHAR(50) NOT NULL,
    layanan VARCHAR(255) NOT NULL,
    nama VARCHAR(255) NOT NULL,
    whatsapp VARCHAR(50) NOT NULL,
    tanggal DATE DEFAULT NULL,
    jam TIME DEFAULT NULL,
    tanggal_selesai DATE DEFAULT NULL,
    jam_selesai TIME DEFAULT NULL,
    lokasi_jemput VARCHAR(255) DEFAULT '',
    tujuan VARCHAR(255) DEFAULT '',
    jumlah_penumpang INT DEFAULT NULL,
    jumlah_barang INT DEFAULT NULL,
    jenis_mobil VARCHAR(255) DEFAULT '',
    armada_id INT DEFAULT NULL,
    include_driver TINYINT(1) NOT NULL DEFAULT 0,
    durasi VARCHAR(255) DEFAULT '',
    sumber VARCHAR(50) NOT NULL DEFAULT 'Website',
    payment_scheme VARCHAR(50) NOT NULL DEFAULT 'Belum Ditentukan',
    payment_status VARCHAR(50) NOT NULL DEFAULT 'Menunggu Pembayaran',
    total_harga BIGINT NOT NULL DEFAULT 0,
    uang_muka BIGINT NOT NULL DEFAULT 0,
    sisa_pembayaran BIGINT NOT NULL DEFAULT 0,
    payment_note TEXT,
    catatan TEXT,
    admin_note TEXT,
    status VARCHAR(100) NOT NULL DEFAULT 'Menunggu Konfirmasi',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

addColumnIfMissing($conn, 'bookings', 'tanggal_selesai', 'DATE DEFAULT NULL');
addColumnIfMissing($conn, 'bookings', 'jam_selesai', 'TIME DEFAULT NULL');
addColumnIfMissing($conn, 'bookings', 'jumlah_barang', 'INT DEFAULT NULL');
addColumnIfMissing($conn, 'bookings', 'armada_id', 'INT DEFAULT NULL');
addColumnIfMissing($conn, 'bookings', 'include_driver', 'TINYINT(1) NOT NULL DEFAULT 0');
addColumnIfMissing($conn, 'bookings', 'sumber', "VARCHAR(50) NOT NULL DEFAULT 'Website'");
addColumnIfMissing($conn, 'bookings', 'payment_scheme', "VARCHAR(50) NOT NULL DEFAULT 'Belum Ditentukan'");
addColumnIfMissing($conn, 'bookings', 'payment_status', "VARCHAR(50) NOT NULL DEFAULT 'Menunggu Pembayaran'");
addColumnIfMissing($conn, 'bookings', 'total_harga', 'BIGINT NOT NULL DEFAULT 0');
addColumnIfMissing($conn, 'bookings', 'uang_muka', 'BIGINT NOT NULL DEFAULT 0');
addColumnIfMissing($conn, 'bookings', 'sisa_pembayaran', 'BIGINT NOT NULL DEFAULT 0');
addColumnIfMissing($conn, 'bookings', 'payment_note', 'TEXT');
addColumnIfMissing($conn, 'bookings', 'admin_note', 'TEXT');
addColumnIfMissing($conn, 'bookings', 'updated_at', 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');

$conn->query("UPDATE bookings SET status = 'Menunggu Konfirmasi' WHERE status = '' OR status = 'pending'");
$conn->query("UPDATE bookings SET payment_scheme = 'Belum Ditentukan' WHERE payment_scheme = ''");
$conn->query("UPDATE bookings SET payment_status = 'Menunggu Pembayaran' WHERE payment_status = ''");
$conn->query("UPDATE bookings SET sumber = 'Website' WHERE sumber = ''");
$conn->query('UPDATE bookings SET sisa_pembayaran = GREATEST(total_harga - uang_muka, 0) WHERE total_harga >= 0');

// Tabel paket layanan untuk website
$conn->query("CREATE TABLE IF NOT EXISTS service_packages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(255) NOT NULL,
    icon VARCHAR(50) NOT NULL DEFAULT '&#128663;',
    ringkas VARCHAR(255) NOT NULL DEFAULT '',
    deskripsi TEXT NOT NULL,
    cta_label VARCHAR(100) NOT NULL DEFAULT 'Lihat Detail',
    cta_url VARCHAR(255) NOT NULL DEFAULT '#',
    badge VARCHAR(100) NOT NULL DEFAULT '',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Tabel pengaturan website
$conn->query("CREATE TABLE IF NOT EXISTS website_settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Tabel rekening pembayaran
$conn->query("CREATE TABLE IF NOT EXISTS bank_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bank_name VARCHAR(100) NOT NULL,
    account_name VARCHAR(255) NOT NULL,
    account_number VARCHAR(100) NOT NULL,
    account_note VARCHAR(255) NOT NULL DEFAULT '',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

addColumnIfMissing($conn, 'bank_accounts', 'account_note', "VARCHAR(255) NOT NULL DEFAULT ''");
addColumnIfMissing($conn, 'bank_accounts', 'is_active', 'TINYINT(1) NOT NULL DEFAULT 1');
addColumnIfMissing($conn, 'bank_accounts', 'sort_order', 'INT NOT NULL DEFAULT 0');
addColumnIfMissing($conn, 'bank_accounts', 'updated_at', 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');

// Tabel testimoni pelanggan
$conn->query("CREATE TABLE IF NOT EXISTS testimonials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(255) NOT NULL,
    customer_meta VARCHAR(255) NOT NULL DEFAULT '',
    quote TEXT NOT NULL,
    rating TINYINT UNSIGNED NOT NULL DEFAULT 5,
    source VARCHAR(50) NOT NULL DEFAULT 'Admin',
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

addColumnIfMissing($conn, 'testimonials', 'customer_meta', "VARCHAR(255) NOT NULL DEFAULT ''");
addColumnIfMissing($conn, 'testimonials', 'rating', 'TINYINT UNSIGNED NOT NULL DEFAULT 5');
addColumnIfMissing($conn, 'testimonials', 'source', "VARCHAR(50) NOT NULL DEFAULT 'Admin'");
addColumnIfMissing($conn, 'testimonials', 'is_published', 'TINYINT(1) NOT NULL DEFAULT 1');
addColumnIfMissing($conn, 'testimonials', 'sort_order', 'INT NOT NULL DEFAULT 0');
addColumnIfMissing($conn, 'testimonials', 'updated_at', 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');

// Tabel admin users
$conn->query("CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Seed armada
if (tableRowCount($conn, 'paket') === 0) {
    $conn->query("INSERT INTO paket (nama, mobil, harga, minimal_dp, driver_package_price, harga_label, gambar, status_badge, category, service, price_note, capacity, fuel, transmission, deskripsi, detail, fasilitas, hot_sale, sort_order) VALUES
        ('MPV Family', 'Avanza / Xenia', 450000, 150000, 600000, 'Rp 450K', 'https://images.unsplash.com/photo-1542362567-b07e54358753?auto=format&fit=crop&w=900&q=80', 'Tersedia', 'family', 'Rental / Carter Mobil', '/ Hari', '5-6 Orang', 'Bensin', 'Manual/Matic', 'Cocok untuk keluarga kecil, antar jemput bandara, dan perjalanan harian.', 'Armada ekonomis untuk keluarga kecil, bandara, dan perjalanan harian. Harga dapat berubah sesuai rute dan durasi.', 'AC dingin, Bagasi standar, Driver profesional', 0, 1),
        ('MPV Premium', 'Toyota Innova', 650000, 200000, 850000, 'Rp 650K', 'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?auto=format&fit=crop&w=900&q=80', 'Favorit', 'family premium', 'Rental / Carter Mobil', '/ Hari', '6 Orang', 'Solar/Bensin', 'Manual/Matic', 'Nyaman untuk keluarga, perjalanan jauh, Danau Toba, dan antar kota.', 'Armada nyaman untuk keluarga, tamu penting, perjalanan jauh, dan rute wisata Danau Toba.', 'Kabin nyaman, Bagasi luas, Cocok perjalanan jauh', 1, 2),
        ('Van Travel', 'Toyota Hiace', 1200000, 400000, 1500000, 'Rp 1.2JT', 'https://images.unsplash.com/photo-1570125909232-eb263c188f7e?auto=format&fit=crop&w=900&q=80', 'Rombongan', 'rombongan', 'Rental / Carter Mobil', '/ Hari', '12-14 Orang', 'Solar', 'Manual', 'Pilihan terbaik untuk rombongan, wisata keluarga besar, dan perjalanan Danau Toba.', 'Cocok untuk rombongan wisata, keluarga besar, acara gereja, dan perjalanan grup.', 'Kursi nyaman, AC double blower, Bagasi luas', 0, 3),
        ('SUV Premium', 'Fortuner / Pajero', 1000000, 300000, 1250000, 'Rp 1JT', 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=900&q=80', 'Premium', 'premium', 'Rental / Carter Mobil', '/ Hari', '5-6 Orang', 'Solar', 'Matic', 'Cocok untuk tamu VIP, perjalanan premium, medan jauh, dan kebutuhan eksekutif.', 'Unit premium untuk perjalanan eksekutif, tamu VIP, acara keluarga, dan perjalanan dengan kenyamanan ekstra.', 'Unit premium, Kabin lega, Nyaman untuk tamu khusus', 0, 4),
        ('Wedding Car', 'Mobil Pengantin', 0, 0, 0, 'Custom', 'https://images.unsplash.com/photo-1523983303491-2d6fdb3ac0b8?auto=format&fit=crop&w=900&q=80', 'Acara', 'acara premium', 'Mobil Pengantin / Pesta', 'By Request', '2-4 Orang', 'Bensin', 'Opsional', 'Untuk pengantin, pesta keluarga, acara gereja, dan kebutuhan seremonial.', 'Unit khusus untuk pengantin dan pesta. Dekorasi dapat disesuaikan berdasarkan kebutuhan acara.', 'Unit bersih, Dekorasi opsional, Cocok acara formal', 0, 5),
        ('Group Trip', 'Elf / Minibus', 0, 0, 0, 'Custom', 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=900&q=80', 'Rombongan', 'rombongan', 'Rental / Carter Mobil', 'By Request', '15+ Orang', 'Solar', 'Manual', 'Untuk perjalanan rombongan besar, acara keluarga, wisata sekolah, dan grup khusus.', 'Armada untuk grup besar. Cocok untuk wisata rombongan, acara sekolah, keluarga besar, dan perjalanan komunitas.', 'Kapasitas besar, Cocok rombongan, Harga menyesuaikan rute', 0, 6)
    ");
}

// Seed paket layanan
if (tableRowCount($conn, 'service_packages') === 0) {
    $conn->query("INSERT INTO service_packages (nama, icon, ringkas, deskripsi, cta_label, cta_url, badge, sort_order) VALUES
        ('Antar Jemput Bandara', '&#9992;', 'Silangit dan luar Silangit', 'Layanan antar jemput bandara dengan fokus pada titik jemput, tujuan, jumlah penumpang, dan barang bawaan.', 'Pilih layanan', 'booking.php?service=Antar%20Jemput%20Bandara', 'Bandara', 1),
        ('Rental / Carter Mobil', '&#128664;', 'Pilih unit dulu dari armada', 'Rental mobil harian, charter keluarga, perjalanan dinas, dan antar kota dengan kendaraan yang dipilih langsung dari katalog armada.', 'Lihat armada', 'armada.php', 'Armada', 2),
        ('Perjalanan Danau Toba', '&#127966;', 'Paket wisata dan custom trip', 'Booking perjalanan wisata Danau Toba, Balige, Parapat, Samosir, dan area sekitar dengan alur pemesanan yang lebih rapi.', 'Pilih layanan', 'booking.php?service=Perjalanan%20Danau%20Toba', 'Wisata', 3),
        ('Mobil Pengantin / Pesta', '&#128141;', 'Acara, pesta, dan kebutuhan seremonial', 'Layanan untuk pengantin, pesta keluarga, acara gereja, dan kebutuhan kendaraan seremonial lainnya.', 'Pilih layanan', 'booking.php?service=Mobil%20Pengantin%20/%20Pesta', 'Acara', 4)
    ");
}

// Seed website settings
seedSetting($conn, 'site_name', 'Narasaon Travel');
seedSetting($conn, 'site_tagline', 'Travel • Rental Mobil • Danau Toba • Acara');
seedSetting($conn, 'hero_title', 'Pesan Travel dan Rental Mobil Jadi Lebih Mudah');
seedSetting($conn, 'hero_description', 'Narasaon Travel melayani antar jemput Bandara Silangit, perjalanan Danau Toba, mobil pengantin dan pesta, serta rental mobil dari armada yang dipilih langsung.');
seedSetting($conn, 'hero_panel_note', 'Untuk rental mobil, pilih kendaraan dari Armada. Untuk layanan lain, cukup isi form booking umum.');
seedSetting($conn, 'about_kicker', 'Selamat Datang');
seedSetting($conn, 'about_title', 'Narasaon Travel hadir untuk perjalanan yang lebih tertata, hangat, dan sesuai kebutuhan Anda.');
seedSetting($conn, 'about_description', 'Kami membedakan alur booking layanan dan armada agar pelanggan lebih cepat masuk ke form yang tepat, lebih mudah berdiskusi dengan admin, dan lebih tenang saat menunggu konfirmasi perjalanan.');
seedSetting($conn, 'about_highlight_title', 'Travel lokal dengan alur yang lebih profesional');
seedSetting($conn, 'about_highlight_text', 'Mulai dari pilih layanan, cek unit, follow-up WhatsApp, sampai tracking kode booking, semuanya dibuat lebih rapi agar pelanggan merasa dibantu sejak awal.');
seedSetting($conn, 'about_points', "Alur booking dipisah sesuai kebutuhan perjalanan\nArmada, layanan, dan status booking lebih mudah dipahami\nAdmin lebih cepat follow-up untuk DP, pelunasan, dan progres perjalanan");
seedSetting($conn, 'testimonials_kicker', 'Testimoni Pelanggan');
seedSetting($conn, 'testimonials_title', 'Cerita Singkat dari Pelanggan Kami');
seedSetting($conn, 'testimonials_description', 'Kami ingin pelanggan merasa dipandu dengan tenang, bukan sekadar melakukan pemesanan. Berikut beberapa jenis pengalaman yang paling sering dirasakan pelanggan kami.');
seedSetting($conn, 'testimonial_1_quote', 'Proses booking sangat jelas, admin cepat membalas, dan penjemputan ke bandara terasa tepat waktu. Sangat membantu saat keluarga datang dari luar kota.');
seedSetting($conn, 'testimonial_1_name', 'Maria Simanjuntak');
seedSetting($conn, 'testimonial_1_meta', 'Antar Jemput Bandara Silangit');
seedSetting($conn, 'testimonial_2_quote', 'Kami pilih Innova dari armada lalu booking untuk beberapa hari. Enak karena unit sudah langsung terkunci dan admin tinggal bantu konfirmasi detail perjalanannya.');
seedSetting($conn, 'testimonial_2_name', 'Daniel Siahaan');
seedSetting($conn, 'testimonial_2_meta', 'Rental Mobil Keluarga');
seedSetting($conn, 'testimonial_3_quote', 'Untuk perjalanan Danau Toba, komunikasinya rapi dari awal sampai selesai. Lebih meyakinkan karena status booking dan pembayaran bisa dicek lagi.');
seedSetting($conn, 'testimonial_3_name', 'Ruth Panjaitan');
seedSetting($conn, 'testimonial_3_meta', 'Perjalanan Danau Toba');
seedSetting($conn, 'contact_phone', '+6281234567890');
seedSetting($conn, 'contact_whatsapp', '6281234567890');
seedSetting($conn, 'contact_email', 'halo@narasaontravel.com');
seedSetting($conn, 'contact_heading', 'Butuh Bantuan Cepat?');
seedSetting($conn, 'contact_description', 'Hubungi admin untuk cek unit, jadwal, status booking, dan estimasi biaya perjalanan.');
seedSetting($conn, 'instagram_label', '@narasaontravel');
seedSetting($conn, 'instagram_url', 'https://www.instagram.com/narasaontravel');
seedSetting($conn, 'tiktok_label', '@narasaontravel');
seedSetting($conn, 'tiktok_url', 'https://www.tiktok.com/@narasaontravel');
seedSetting($conn, 'facebook_label', 'Narasaon Travel');
seedSetting($conn, 'facebook_url', '');
seedSetting($conn, 'youtube_label', 'Narasaon Travel Channel');
seedSetting($conn, 'youtube_url', '');
seedSetting($conn, 'maps_label', 'Lokasi Kantor / Meeting Point');
seedSetting($conn, 'maps_url', '');
seedSetting($conn, 'footer_description', 'Antar jemput bandara, rental mobil, perjalanan Danau Toba, mobil pengantin dan pesta.');
seedSetting($conn, 'tracking_heading', 'Lacak Status Booking Anda');
seedSetting($conn, 'tracking_description', 'Masukkan kode booking untuk melihat status pemesanan, pembayaran, dan progres perjalanan Anda.');
seedSetting($conn, 'admin_notice', 'Gunakan dashboard untuk mengelola armada, layanan, pesanan, pembayaran, dan informasi website dalam satu tempat.');
seedSetting($conn, 'testimonials_seeded', '0');

if (tableRowCount($conn, 'testimonials') === 0 && readSettingValue($conn, 'testimonials_seeded', '0') !== '1') {
    $testimonialSeeds = [
        [
            'customer_name' => readSettingValue($conn, 'testimonial_1_name', 'Maria Simanjuntak'),
            'customer_meta' => readSettingValue($conn, 'testimonial_1_meta', 'Antar Jemput Bandara Silangit'),
            'quote' => readSettingValue($conn, 'testimonial_1_quote', 'Proses booking sangat jelas, admin cepat membalas, dan penjemputan ke bandara terasa tepat waktu. Sangat membantu saat keluarga datang dari luar kota.'),
            'sort_order' => 1,
        ],
        [
            'customer_name' => readSettingValue($conn, 'testimonial_2_name', 'Daniel Siahaan'),
            'customer_meta' => readSettingValue($conn, 'testimonial_2_meta', 'Rental Mobil Keluarga'),
            'quote' => readSettingValue($conn, 'testimonial_2_quote', 'Kami pilih Innova dari armada lalu booking untuk beberapa hari. Enak karena unit sudah langsung terkunci dan admin tinggal bantu konfirmasi detail perjalanannya.'),
            'sort_order' => 2,
        ],
        [
            'customer_name' => readSettingValue($conn, 'testimonial_3_name', 'Ruth Panjaitan'),
            'customer_meta' => readSettingValue($conn, 'testimonial_3_meta', 'Perjalanan Danau Toba'),
            'quote' => readSettingValue($conn, 'testimonial_3_quote', 'Untuk perjalanan Danau Toba, komunikasinya rapi dari awal sampai selesai. Lebih meyakinkan karena status booking dan pembayaran bisa dicek lagi.'),
            'sort_order' => 3,
        ],
    ];

    $stmt = $conn->prepare('INSERT INTO testimonials (customer_name, customer_meta, quote, rating, source, is_published, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)');
    if ($stmt) {
        foreach ($testimonialSeeds as $seed) {
            $customerName = $seed['customer_name'];
            $customerMeta = $seed['customer_meta'];
            $quote = $seed['quote'];
            $rating = 5;
            $source = 'Admin';
            $isPublished = 1;
            $sortOrder = intval($seed['sort_order']);

            $stmt->bind_param('sssisii', $customerName, $customerMeta, $quote, $rating, $source, $isPublished, $sortOrder);
            $stmt->execute();
        }
        $stmt->close();
    }

    $conn->query("UPDATE website_settings SET setting_value = '1' WHERE setting_key = 'testimonials_seeded'");
}

if (tableRowCount($conn, 'testimonials') > 0 && readSettingValue($conn, 'testimonials_seeded', '0') !== '1') {
    $conn->query("UPDATE website_settings SET setting_value = '1' WHERE setting_key = 'testimonials_seeded'");
}

// Seed admin user
if (tableRowCount($conn, 'admin_users') === 0) {
    $defaultPasswordHash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare('INSERT INTO admin_users (full_name, username, password_hash) VALUES (?, ?, ?)');
    if ($stmt) {
        $fullName = 'Administrator Narasaon';
        $username = 'admin';
        $stmt->bind_param('sss', $fullName, $username, $defaultPasswordHash);
        $stmt->execute();
        $stmt->close();
    }
}
?>
