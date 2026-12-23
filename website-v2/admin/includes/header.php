<?php if (!isset($user)) { http_response_code(404); exit; } ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= adm_escape($title ?? 'Dashboard') ?> | YMR Website CMS</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <script defer src="assets/js/admin.js"></script>
    <link rel="stylesheet" href="assets/css/workflow.css">
    <script defer src="assets/js/workflow.js"></script>
    <?php if (!empty($richEditor)): ?>
        <link rel="stylesheet" href="assets/vendor/quill/quill.snow.css">
        <script defer src="assets/vendor/quill/quill.js"></script>
        <script defer src="assets/js/article-editor.js"></script>
    <?php endif; ?>
</head>
<body class="cms-dashboard">
<a class="cms-skip" href="#cms-main">Skip to dashboard</a>
<div class="cms-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="cms-workspace">
        <header class="cms-topbar">
            <div class="cms-topbar-start">
                <button type="button" class="cms-nav-toggle" aria-controls="cms-sidebar" data-nav-toggle hidden><span aria-hidden="true">☰</span> Menu</button>
                <span class="cms-topbar-title"><?= adm_escape(function_exists('cms_settings') ? cms_settings()['display_name'] : 'Website CMS') ?></span>
            </div>
            <details class="cms-profile">
                <summary><span class="cms-profile-name"><?= adm_escape($user['full_name']) ?></span><span class="cms-profile-role"><?= adm_escape(ADM_ROLES[$user['role']]) ?></span><span aria-hidden="true">⌄</span></summary>
                <div class="cms-profile-panel">
                    <a class="work-profile-link" href="profile.php">My Profile</a>
                    <form method="post" action="logout.php">
                        <input type="hidden" name="csrf" value="<?= adm_escape(adm_token()) ?>">
                        <button type="submit">Sign out <span aria-hidden="true">↗</span></button>
                    </form>
                </div>
            </details>
        </header>
