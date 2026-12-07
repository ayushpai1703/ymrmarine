<?php
if (!isset($portalRole) || !in_array($portalRole, ['Client', 'Surveyor'], true)) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/password_check.php';
require_once __DIR__ . '/login_activity_helpers.php';

$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = trim((string)($_POST['password'] ?? ''));
    $db = getDB();
    $stmt = $db->prepare("SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.username = ? AND u.status = 'Active' AND r.name = ?");
    $stmt->execute([$username, $portalRole]);
    $user = $stmt->fetch();
    if ($user && ysmsPasswordMatches($password, (string)$user['password'])) {
        ysmsPasswordUpgrade($db, (int)$user['id'], $password, (string)$user['password']);
        if (!session_regenerate_id(true)) {
            http_response_code(503);
            exit('Unable to start your signed-in session. Please try again.');
        }
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role_name'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['avatar'] = !empty($user['avatar']) ? $user['avatar'] : (!empty($user['profile_pic']) ? $user['profile_pic'] : null);
        recordLoginAttempt($db, $user, $username, true);
        if ($portalRole === 'Surveyor') {
            $formatDirectory = dirname(__DIR__) . '/formats';
            $latestFormat = 0;
            foreach (glob($formatDirectory . '/*') ?: [] as $file) {
                if (is_file($file)) $latestFormat = max($latestFormat, filemtime($file));
            }
            if ($latestFormat > 0 && time() - $latestFormat <= 7 * 86400) $_SESSION['show_format_popup'] = true;
        }
        header('Location: index.php');
        exit;
    }
    recordLoginAttempt($db, $user ?: null, $username, false, 'Invalid credentials or account type');
    $error = 'Unable to sign in. Please check your username and password.';
}
?>
<!doctype html><html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($portalRole, ENT_QUOTES, 'UTF-8') ?> sign in | YMR Marine</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/portal-login.css">
</head>
<body><main class="portal">
<a class="back-link" href="login_select.php">← Choose another account</a>
<div class="brand"><img src="assets/images/logo.png" alt=""><span>YMR Marine<small>Survey Management</small></span></div>
<div class="intro"><p class="eyebrow"><?= htmlspecialchars($portalRole, ENT_QUOTES, 'UTF-8') ?> access</p><h1>Welcome back.</h1><p>Sign in to your <?= strtolower($portalRole) ?> dashboard.</p></div>
<form class="signin" method="post">
<?= csrf_field() ?>
<?php if ($error !== ''): ?><p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<label for="username">Username</label>
<input id="username" name="username" autocomplete="username" required value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>">
<label for="password">Password</label>
<input id="password" name="password" type="password" autocomplete="current-password" required>
<div class="form-links"><a href="forgot_password.php">Forgot password?</a></div>
<button type="submit">Sign in <span aria-hidden="true">→</span></button>
</form>
<footer>© <?= date('Y') ?> YMR Marine Solutions LLP</footer>
</main></body></html>
