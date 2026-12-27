<?php
require_once __DIR__ . '/includes/ymr-site.php';
$ymrSite = ymr_public_site();
$pageTitle = $ymrSite['site_name'] . ($ymrSite['site_tagline'] !== '' ? ' | ' . $ymrSite['site_tagline'] : '');
$baseUrl = './';
$services = [
    ['Bunker Survey', 'bunkersurvey.jpg', 'Independent marine fuel quantity verification to support transparent fuel transactions.', 'bunker-survey'],
    ['Pre-Purchase Inspection', 'prepurchase.jpg', 'Independent vessel condition assessments to support informed acquisition decisions.', 'pre-purchase-inspection'],
    ['Cargo Survey', 'cargosurvey.jpg', 'Independent assessment of cargo quantity and condition to support commercial decisions.', 'cargo-survey'],
];
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navigation.php';
?>
<link rel="stylesheet" href="assets/css/home-testimonials.css">
<main id="main-content">
    <?php require __DIR__ . '/includes/news-hero.php'; ?>
    
    <?php require __DIR__ . '/includes/core-services.php'; ?>
    <?php require __DIR__ . '/includes/ymr-in-action.php'; ?>
    <div class="ymr-home-reviews">
        <?php require __DIR__ . '/includes/client-reviews.php'; ?>
    </div>
</main>
<script defer src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>assets/js/news-hero.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
