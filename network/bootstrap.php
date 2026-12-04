<?php
const NETWORK_CORE = __DIR__.'/../ygsn';
require_once NETWORK_CORE.'/config/config.php';
require_once NETWORK_CORE.'/includes/ygsn_market_demo.php';

function accountMenu(array $user): void {
    $sitePath = sanitize(rtrim(dirname($_SERVER['SCRIPT_NAME'], 2), '/'));
    ?>
<details class="member-menu"><summary><img src="<?= $sitePath ?>/network/photo.php" alt="" width="34" height="34"><span><?= sanitize($user['name']) ?></span> ▾</summary>
<div class="member-links"><a href="<?= $sitePath ?>/network/profile.php">My details</a>
<?php if ($user['role'] === 'Surveyor'): ?><a href="<?= $sitePath ?>/network/history.php">My bid history</a><?php endif; ?>
<a href="<?= $sitePath ?>/ymr7.html#contact">Contact us</a>
<form action="<?= $sitePath ?>/network/logout.php" method="post"><?=csrf_field()?><button>Sign out</button></form></div></details>
<?php }
function memberHeader(string $title): void {
$user=ygsnCurrentUser(); ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1, viewport-fit=cover"><title><?=sanitize($title)?> · YGSN</title>
<link rel="stylesheet" href="ygsn_shell.css"><link rel="stylesheet" href="member.css"></head><body class="member-page">
<header class="member-bar"><a href="../ygsn.html" class="member-brand"><img src="../LOGO.webp" alt=""> <span>YG<span>SN</span><small>BY YMR MARINE</small></span></a>
<?php if ($user) accountMenu($user); else { ?><a href="../ygsn.html">Back to YGSN</a><?php } ?></header>
<?php }
function memberFooter(): void { echo '</body></html>'; }
