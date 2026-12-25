<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/workflow.php';
require_once __DIR__ . '/../../includes/csrf.php';
$current = basename($_SERVER['SCRIPT_FILENAME'], '.php');
if (!defined('YMR_PREVIEW_PAGE')) {
    // Legacy pages include this file directly. Authorize before any page output.
    ob_start();
    if (session_status() !== PHP_SESSION_NONE) {
        adm_abort(503, 'This module started a separate session. Check its first include.');
    }
    adm_start_session();
    $user = adm_require('legacy');
    csrf_require();
    $title = ['whyus'=>'Why Us','pages'=>'Static Pages','callbacks'=>'Callback Requests',
        'settings'=>'Site Settings','hero'=>'Hero Section'][$current] ?? ucfirst($current);
}
$adminName = $user['full_name'];
$flash = getFlash();
$showLegacy = empty($_SESSION['admin_must_change_pw']) && adm_can($user,'legacy');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<link rel="stylesheet" href="admin-merge.css">
<script src="admin-merge.js"></script>
<title>Admin | YMR Marine</title>
<link rel="stylesheet" href="preview.css"><script src="preview.js" defer></script>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<div class="admin-wrap">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <span class="a">YMR</span> <span class="b">Admin</span>
    </div>
    <nav class="sidebar-nav">
    <?php if (empty($_SESSION['admin_must_change_pw'])): ?>
      <a href="index.php" class="<?= $current==='index'?'active':'' ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <?php if ($showLegacy): ?>
      <a href="analytics.php" class="<?= $current==='analytics'?'active':'' ?>"><i class="fas fa-chart-line"></i> Analytics</a>
      <a href="settings.php" class="<?= $current==='settings'?'active':'' ?>"><i class="fas fa-cog"></i> Site Settings</a>
      <a href="hero.php" class="<?= $current==='hero'?'active':'' ?>"><i class="fas fa-home"></i> Hero Section</a>
      <a href="about.php" class="<?= $current==='about'?'active':'' ?>"><i class="fas fa-info-circle"></i> About</a>
      <a href="services.php" class="<?= $current==='services'?'active':'' ?>"><i class="fas fa-ship"></i> Services</a>
      <a href="pages.php" class="<?= $current==='pages'?'active':'' ?>"><i class="fas fa-file-alt"></i> Static Pages</a>
      <a href="whyus.php" class="<?= $current==='whyus'?'active':'' ?>"><i class="fas fa-star"></i> Why Us</a>
      <a href="team.php" class="<?= $current==='team'?'active':'' ?>"><i class="fas fa-users"></i> Team</a>
      <a href="ports.php" class="<?= $current==='ports'?'active':'' ?>"><i class="fas fa-anchor"></i> Ports</a>
      <a href="testimonials.php" class="<?= $current==='testimonials'?'active':'' ?>"><i class="fas fa-quote-left"></i> Testimonials</a>
      <a href="messages.php" class="<?= $current==='messages'?'active':'' ?>"><i class="fas fa-envelope"></i> Messages</a>
      <a href="callbacks.php" class="<?= $current==='callbacks'?'active':'' ?>"><i class="fas fa-phone-volume"></i> Callback Requests</a>
    <?php endif; ?>
    <?php if (adm_can($user,'users')): ?>
      <a href="users.php" class="<?= $current==='users'?'active':'' ?>"><i class="fas fa-user-cog"></i> User Management</a>
    <?php endif; ?>
      <a href="profile.php#password"><i class="fas fa-key"></i> Change Password</a>
      <a href="../index.php" target="_blank" rel="noopener"><i class="fas fa-external-link-alt"></i> View Website</a>
    <?php endif; ?>
      <a href="profile.php" class="<?= $current==='profile'?'active':'' ?>"><i class="fas fa-user"></i> My Profile</a>
    </nav>
    <div class="sidebar-footer"><div class="user-info"><?= e($adminName) ?> · <?= e(ADM_ROLES[$user['role']]) ?></div>
    <form method="post" action="logout.php"><?php cms_csrf_field(); ?><button class="logout-btn" type="submit">Logout</button></form></div>
  </aside>
  <div class="main"><header class="topbar"><button class="menu-toggle" id="menuToggle" aria-label="Menu">☰</button>
  <div class="topbar-title"><?= e($title) ?></div><div class="topbar-right"><a href="../index.php" target="_blank" rel="noopener" class="btn-sm"><i class="fas fa-eye"></i> Preview</a></div></header><div class="content">
<?php if ($flash): ?>
<div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div>
<?php endif; ?>
