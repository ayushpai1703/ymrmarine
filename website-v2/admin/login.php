<?php

require_once __DIR__ . '/includes/auth.php';
adm_start_session();

$error = '';
$identifier = '';
try {
    if (adm_current_user()) {
        adm_redirect('dashboard.php');
    }
    if (session_status() !== PHP_SESSION_ACTIVE) {
        adm_redirect('login.php');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        adm_check_csrf();
        $identifier = is_string($_POST['identifier'] ?? null) ? trim($_POST['identifier']) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (adm_sign_in($identifier, $password)) {
            adm_redirect('dashboard.php');
        }
        $error = 'Sign-in unsuccessful. Check your credentials or try again later.';
    }
} catch (RuntimeException) {
    http_response_code(503);
    $error = 'Sign-in is temporarily unavailable. Please try again later.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | YMR Website CMS</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <script defer src="assets/js/admin.js"></script>
</head>
<body class="cms-login">
<main class="login-shell">
    <aside class="login-image" aria-hidden="true">
        <div class="login-caption">
            <p>YMR MARINE SOLUTIONS LLP</p>
            <strong>Website administration</strong>
        </div>
    </aside>
    <section class="login-panel" aria-labelledby="login-title">
        <div class="login-content">
            <div class="cms-brand"><img src="../assets/images/logo.png" alt="" width="36" height="36"><span>YMR Marine<br><small>Website CMS</small></span></div>
            <h1 id="login-title">Sign in</h1>
            <p>Use your administrator account to access the website CMS.</p>
            <?php if ($error): ?><p class="login-error" role="alert"><?= adm_escape($error) ?></p><?php endif; ?>
            <form method="post" action="login.php">
                <input type="hidden" name="csrf" value="<?= adm_escape(adm_token()) ?>">
                <label for="identifier">Username or email</label>
                <input id="identifier" name="identifier" value="<?= adm_escape(substr($identifier, 0, 254)) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="254" required>
                <label for="password">Password</label>
                <div class="password-field">
                    <input id="password" type="password" name="password" autocomplete="current-password" required>
                    <button type="button" data-password-toggle aria-controls="password" aria-label="Show password" hidden>Show</button>
                </div>
                <button type="submit" class="cms-primary">Sign in <span aria-hidden="true">→</span></button>
            </form>
            <a class="cms-return" href="../index.php">← Back to YMR Marine</a>
        </div>
    </section>
</main>
</body>
</html>
