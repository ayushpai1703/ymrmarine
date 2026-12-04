<?php
$networkLinks = require __DIR__ . '/nav.php';
$networkPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$networkTitle = htmlspecialchars($page_title ?? 'Bidding', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0c304b">
    <title><?= $networkTitle ?> · YGSN</title>
    <link rel="stylesheet" href="../network/ygsn_shell.css?v=<?= filemtime(__DIR__ . '/../../network/ygsn_shell.css') ?>">
</head>
<body class="network-app">
<a href="#workspace" class="network-skip">Skip to content</a>
<header class="network-masthead">
    <div class="network-masthead-inner">
        <a class="network-brand" href="index.php" aria-label="YGSN home">
            <span class="network-globe" aria-hidden="true"></span>
            <span><strong>YGSN</strong><span class="network-brand-name">YMR Global Surveyor Network</span></span>
        </a>
        <?php if ($networkLinks): ?>
        <nav aria-label="Bidding workspace" class="network-links">
            <?php foreach ($networkLinks as $networkRoute => $networkLabel): ?>
            <a href="<?= $networkRoute ?>" <?= $networkPage === $networkRoute ? 'aria-current="page"' : '' ?>><?= $networkLabel ?></a>
            <?php endforeach; ?>
        </nav>
        <form action="logout.php" method="post" class="network-session">
            <?= csrf_field() ?>
            <button type="submit">Sign out</button>
        </form>
        <?php endif; ?>
    </div>
</header>
<div id="workspace" class="network-workspace" tabindex="-1">
