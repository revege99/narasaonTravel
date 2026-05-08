<?php
$siteSettings = $siteSettings ?? [];
$siteName = siteSetting($siteSettings, 'site_name', 'Narasaon Travel');
$footerDescription = siteSetting($siteSettings, 'footer_description', 'Antar jemput bandara, rental mobil, perjalanan Danau Toba, mobil pengantin dan pesta.');
$contactWhatsapp = siteSetting($siteSettings, 'contact_whatsapp', '6282289444330');
$socialChannels = siteSocialChannels($siteSettings);
?>

<footer class="footer">
    <div class="container text-center">

        <h5><?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') ?></h5>

        <p>
            <?= htmlspecialchars($footerDescription, ENT_QUOTES, 'UTF-8') ?>
        </p>

        <?php if (!empty($socialChannels)): ?>
            <div class="footer-socials">
                <?php foreach ($socialChannels as $channel): ?>
                    <a href="<?= htmlspecialchars($channel['href'], ENT_QUOTES, 'UTF-8') ?>"
                       class="footer-social-link footer-social-<?= htmlspecialchars($channel['type'], ENT_QUOTES, 'UTF-8') ?>"
                       <?= $channel['external'] ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
                        <span class="footer-social-icon"><?= socialIconSvg($channel['type']) ?></span>
                        <span><?= htmlspecialchars($channel['title'], ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <small>
            &copy; 2026 <?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') ?>.
            All rights reserved.
        </small>

    </div>
</footer>

<a href="<?= htmlspecialchars(whatsappUrl($contactWhatsapp), ENT_QUOTES, 'UTF-8') ?>"
   target="_blank"
   class="floating-wa">
    WA
</a>

<button type="button"
        class="back-to-top"
        id="backToTop">
    &uarr;
</button>
