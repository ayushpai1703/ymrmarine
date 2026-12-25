<?php
require_once __DIR__ . '/ymr-site.php';
$ymrSite = ymr_public_site();
$baseUrl ??= './';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? $ymrSite['site_name']) ?></title>
    <meta name="description" content="<?= e($pageDescription ?? ($ymrSite['site_name'] . ' — ' . $ymrSite['site_tagline'])) ?>">
    <?php if (!empty($yaKeywords)): ?><meta name="keywords" content="<?= e($yaKeywords) ?>"><?php endif; ?>
    <link rel="stylesheet" href="<?= $baseUrl ?>assets/css/global.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>assets/css/navigation.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>assets/css/homepage.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>assets/css/core-services.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>assets/css/ymr-in-action.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>assets/css/footer.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>assets/css/service.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>assets/css/bunker-calculator.css">
    <link rel="stylesheet" href="<?= e($baseUrl) ?>assets/css/ymr-site.css">
    <script src="<?= e($baseUrl) ?>assets/js/ymr-site.js" data-accent="<?= e($ymrSite['primary_color']) ?>"></script>
    <script defer src="<?= $baseUrl ?>assets/js/footer.js"></script>
    <script defer src="<?= $baseUrl ?>assets/js/navigation.js"></script>
</head>
<body>
<a class="skip-link" href="#main-content">Skip to content</a>
