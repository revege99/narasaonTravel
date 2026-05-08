<?php
$siteSettings = $siteSettings ?? [];
$currentPage = basename($_SERVER['PHP_SELF']);
$isArmadaFlow = in_array($currentPage, ['armada.php', 'booking-armada.php'], true);
$isBookingFlow = $currentPage === 'booking.php';
$siteName = siteSetting($siteSettings, 'site_name', 'Narasaon Travel');
$siteNameParts = preg_split('/\s+/', trim($siteName));
$brandAccent = array_pop($siteNameParts);
$brandPrimary = trim(implode(' ', $siteNameParts));
if ($brandPrimary === '') {
    $brandPrimary = $siteName;
    $brandAccent = '';
}
?>

<nav class="navbar navbar-expand-lg fixed-top navbar-dark nav-custom" id="navbar">
    <div class="container">

        <a class="navbar-brand" href="index.php">
            <?= htmlspecialchars($brandPrimary, ENT_QUOTES, 'UTF-8') ?>
            <?php if ($brandAccent !== ''): ?>
                <span><?= htmlspecialchars($brandAccent, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </a>

        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarMenu"
                aria-controls="navbarMenu"
                aria-expanded="false"
                aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav ms-auto align-items-lg-center">

                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'index.php' ? 'active' : ''; ?>"
                       href="index.php">
                        Beranda
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $isArmadaFlow ? 'active' : ''; ?>"
                       href="armada.php">
                        Armada
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $isBookingFlow ? 'active' : ''; ?>"
                       href="booking.php">
                        Booking
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'lacak-booking.php' ? 'active' : ''; ?>"
                       href="lacak-booking.php">
                        Lacak Booking
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'index.php' ? '' : ''; ?>"
                       href="index.php#kontak">
                        Kontak
                    </a>
                </li>

                <li class="nav-item ms-lg-3">
                    <a href="admin/login.php" class="btn btn-admin">
                        Admin
                    </a>
                </li>

            </ul>
        </div>
    </div>
</nav>
