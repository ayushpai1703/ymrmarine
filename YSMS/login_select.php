<?php
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in | YMR Marine</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/portal-login.css">
</head>
<body>
<main class="portal">
    <a class="back-link" href="../ymr7.html">← Back to website</a>
    <div class="brand"><img src="assets/images/logo.png" alt=""><span>YMR Marine<small>Survey Management</small></span></div>
    <div class="intro"><p class="eyebrow">Welcome to YMR</p><h1>How would you like to sign in?</h1><p>Choose your account to continue to your dashboard.</p></div>
    <div class="choices">
        <a class="choice" href="client_login.php"><span class="choice-icon" aria-hidden="true">C</span><span><strong>Client</strong><small>Track your surveys and access reports.</small></span><span class="arrow" aria-hidden="true">→</span></a>
        <a class="choice" href="surveyor_login.php"><span class="choice-icon" aria-hidden="true">S</span><span><strong>Surveyor</strong><small>Manage assignments and survey reports.</small></span><span class="arrow" aria-hidden="true">→</span></a>
    </div>
    <footer>© <?= date('Y') ?> YMR Marine Solutions LLP</footer>
</main>
</body></html>
