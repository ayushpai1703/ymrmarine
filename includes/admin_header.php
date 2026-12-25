<?php
if (!defined('YMR_PREVIEW_PAGE')) { http_response_code(404); exit; }
$adminName = $user['full_name'];
$current = basename($_SERVER['SCRIPT_FILENAME'], '.php');
?> 
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin | YMR Marine</title>
<link rel="stylesheet" href="preview.css"><script src="preview.js" defer></script>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="../admin/assets/admin.css">
</head>
<body>
<div class="admin-wrap">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <span class="a">YMR</span> <span class="b">Admin</span>
    </div>
    <nav class="sidebar-nav">
    <?php foreach (['index'=>['Dashboard','fa-tachometer-alt','dashboard'], 'users'=>['User Management','fa-users','users'], 'profile'=>['My Profile','fa-user','dashboard']] as $key=>[$label,$icon,$permission]): ?>
    <?php if (adm_can($user,$permission) && (empty($_SESSION['admin_must_change_pw']) || $key==='profile')): ?>
      <a href="<?= $key ?>.php" class="<?= $current===$key?'active':'' ?>"><i class="fas <?= $icon ?>"></i> <?= $label ?></a>
    <?php endif; endforeach; ?>
    </nav>
    <div class="sidebar-footer"><div class="user-info"><?= e($adminName) ?> · <?= e(ADM_ROLES[$user['role']]) ?></div>
    <form method="post" action="logout.php"><?php cms_csrf_field(); ?><button class="logout-btn" type="submit">Logout</button></form></div>
  </aside>
  <div class="main"><header class="topbar"><button class="menu-toggle" id="menuToggle" aria-label="Menu">☰</button>
  <div class="topbar-title"><?= e($title) ?></div><span>Local preview</span></header><div class="content">
