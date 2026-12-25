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
<?php $newsPage = in_array($current, ['articles','article-edit','article-preview','article-revisions','media','homepage','regulatory','industry-news','activity','cms-settings'], true); ?>
<title><?= $newsPage ? cms_e($title . ' | ' . cms_settings()['display_name']) : 'Admin | YMR Marine' ?></title>
<?php if (!$newsPage): ?><link rel="stylesheet" href="preview.css"><?php endif; ?><script src="preview.js" defer></script>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="assets/admin.css">
<?php if ($newsPage): ?>
<script defer src="assets/news/workflow.js"></script>
<?php if (!empty($richEditor)): ?>
<link rel="stylesheet" href="assets/news/quill/quill.snow.css">
<script defer src="assets/news/quill/quill.js"></script>
<script defer src="assets/news/article-editor.js"></script>
<?php endif; ?>
<link rel="stylesheet" href="assets/news/news.css">
<?php endif; ?>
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
      <a href="team.php" class="<?= $current==='team'?'active':'' ?>"><i class="fas fa-users"></i> Team</a>
      <a href="ports.php" class="<?= $current==='ports'?'active':'' ?>"><i class="fas fa-anchor"></i> Ports</a>
      <a href="testimonials.php" class="<?= $current==='testimonials'?'active':'' ?>"><i class="fas fa-quote-left"></i> Testimonials</a>
      <a href="messages.php" class="<?= $current==='messages'?'active':'' ?>"><i class="fas fa-envelope"></i> Messages</a>
    <?php endif; ?>
    <?php if (adm_can($user,'drafts')):
      $newsFilter = $current === 'articles' && is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
      $newsTab = $current === 'articles' ? $newsFilter : ($current === 'article-edit' && empty($_GET['id']) ? 'new' : '');
    ?>
      <a href="articles.php" class="<?= in_array($current,['articles','article-edit','article-revisions','article-preview'],true) && $newsTab===''?'active':'' ?>"><i class="fas fa-newspaper"></i> All Articles</a>
      <a href="article-edit.php" class="<?= $current==='article-edit' && $newsTab==='new'?'active':'' ?>"><i class="fas fa-pen"></i> Create Article</a>
      <a href="articles.php?status=draft" class="<?= $newsFilter==='draft'?'active':'' ?>"><i class="fas fa-file-pen"></i> Drafts</a>
    <?php if (adm_can($user,'publish')): ?>
      <a href="articles.php?status=scheduled" class="<?= $newsFilter==='scheduled'?'active':'' ?>"><i class="fas fa-clock"></i> Scheduled</a>
      <a href="articles.php?status=archived" class="<?= $newsFilter==='archived'?'active':'' ?>"><i class="fas fa-box-archive"></i> Archived</a>
    <?php endif; endif; ?>
    <?php if (adm_can($user,'media')): ?>
      <a href="media.php" class="<?= $current==='media'?'active':'' ?>"><i class="fas fa-images"></i> Media Library</a>
    <?php endif; ?>
    <?php if (adm_can($user,'publish')): ?>
      <a href="homepage.php" class="<?= $current==='homepage'?'active':'' ?>"><i class="fas fa-layer-group"></i> Homepage Management</a>
      <a href="regulatory.php" class="<?= $current==='regulatory'?'active':'' ?>"><i class="fas fa-scale-balanced"></i> Regulatory Management</a>
      <a href="industry-news.php" class="<?= $current==='industry-news'?'active':'' ?>"><i class="fas fa-globe"></i> Maritime Industry News</a>
    <?php endif; ?>
    <?php if (adm_can($user,'users')): ?>
      <a href="users.php" class="<?= $current==='users'?'active':'' ?>"><i class="fas fa-user-cog"></i> User Management</a>
      <a href="activity.php" class="<?= $current==='activity'?'active':'' ?>"><i class="fas fa-clock-rotate-left"></i> Activity Logs</a>
    <?php endif; ?>
    <?php if (adm_can($user,'settings')): ?>
      <a href="cms-settings.php" class="<?= $current==='cms-settings'?'active':'' ?>"><i class="fas fa-sliders"></i> CMS Settings</a>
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
