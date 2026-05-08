<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/site.php';
require_once __DIR__ . '/auth.php';

if (adminIsLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$siteSettings = loadSiteSettings($conn);
$loginError = '';
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($requestMethod === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $loginError = 'Username dan password wajib diisi.';
    } elseif (adminAttemptLogin($conn, $username, $password)) {
        header('Location: dashboard.php');
        exit;
    } else {
        $loginError = 'Login gagal. Periksa username dan password Anda.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - <?= htmlspecialchars(siteSetting($siteSettings, 'site_name', 'Narasaon Travel'), ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
    <main class="login-shell">
        <div class="login-card">
            <section class="login-showcase">
                <span class="section-kicker">Admin Travel</span>
                <h1>Kelola Booking, Armada, dan Status Pembayaran dalam Satu Dashboard</h1>
                <p>
                    Dashboard admin dirancang sejalan dengan tema website baru, sehingga pengelolaan pesanan,
                    armada, paket layanan, dan informasi website terasa lebih profesional dan terarah.
                </p>

                <div class="timeline-mini mt-4">
                    <div>
                        <strong>Booking masuk otomatis</strong>
                        <p>Pesanan web akan tercatat dengan kode booking dan bisa dikelola dari dashboard.</p>
                    </div>
                    <div>
                        <strong>Follow-up pembayaran via WhatsApp</strong>
                        <p>Admin dapat membuka chat pelanggan langsung untuk kirim instruksi DP atau pelunasan.</p>
                    </div>
                    <div>
                        <strong>Status perjalanan bertahap</strong>
                        <p>Alur bisa diperbarui dari menunggu konfirmasi, pembayaran, berjalan, hingga selesai.</p>
                    </div>
                </div>
            </section>

            <section class="login-panel">
                <span class="section-kicker">Masuk Dashboard</span>
                <h2><?= htmlspecialchars(siteSetting($siteSettings, 'site_name', 'Narasaon Travel'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p>Masuk sebagai admin untuk mengelola operasional travel, armada, dan informasi website.</p>

                <?php if ($loginError !== ''): ?>
                    <div class="flash-message error mt-4">
                        <?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="mt-4">
                    <div class="field-box">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>

                    <div class="field-box mt-3">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>

                    <div class="action-group">
                        <button type="submit" class="btn btn-main">Masuk ke Dashboard</button>
                        <a href="../index.php" class="btn btn-admin-soft">Kembali ke Website</a>
                    </div>
                </form>

                <div class="login-help">
                    Akun default awal: <strong>admin</strong> dengan password <strong>admin123</strong>.
                    Setelah sistem stabil, akun ini sebaiknya diganti dengan akun produksi.
                </div>
            </section>
        </div>
    </main>
</body>
</html>
