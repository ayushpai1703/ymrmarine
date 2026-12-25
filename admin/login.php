<?php

require_once __DIR__ . '/includes/auth.php';
adm_start_session();

$error = '';
$identifier = '';
try {
    if (adm_current_user()) {
        adm_redirect('index.php');
    }
    if (session_status() !== PHP_SESSION_ACTIVE) {
        adm_redirect('login.php');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        adm_check_csrf();
        $identifier = is_string($_POST['identifier'] ?? null) ? trim($_POST['identifier']) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (adm_sign_in($identifier, $password)) {
            adm_redirect('index.php');
        }
        $error = 'Sign-in unsuccessful. Check your credentials or try again later.';
    }
} catch (RuntimeException) {
    http_response_code(503);
    $error = 'Sign-in is temporarily unavailable. Please try again later.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login | YMR Marine</title>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="login.css">
</head>
<body>
<div class="login-card">
  <div class="logo"><span class="a">YMR</span> <span class="b">MARINE</span></div>
  <h1>Admin Panel</h1>
  <p class="sub">Sign in to manage website content</p>
  <?php if ($error): ?><div class="error"><i class="fas fa-exclamation-circle"></i> <?= e($error) ?></div><?php endif; ?>
  <form method="POST"><input type="hidden" name="csrf" value="<?= adm_escape(adm_token()) ?>">
    <div class="form-group">
      <label>Username or email</label>
      <input type="text" name="identifier" autocomplete="username" required autofocus placeholder="Username or email">
    </div>
    <div class="form-group">
      <label>Password</label>
      <input type="password" name="password" required placeholder="••••••••">
    </div>
    <button type="submit" class="btn">Sign In <i class="fas fa-arrow-right"></i></button>
  </form>
</div>
</body>
</html>
