<?php
require_once __DIR__ . '/../includes/ygsn_data.php';
require_once __DIR__ . '/../includes/surveyor_network_demo.php';
require_once __DIR__ . '/../includes/ygsn_accounts.php';

if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('YGSNSESSION');
    $sessionDir = ygsnDataDirectory() . DIRECTORY_SEPARATOR . 'sessions';
    if (!is_dir($sessionDir) && !mkdir($sessionDir, 0700) && !is_dir($sessionDir)) {
        throw new RuntimeException('Unable to create YGSN session storage.');
    }
    session_save_path($sessionDir);
    $cookieDirectory = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';
    session_set_cookie_params([
        'path' => $cookieDirectory,
        'secure' => !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    header('Cache-Control: private, no-store');
}

function sanitize($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string {
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function csrf_require(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(403);
        exit('Your session has changed. Reload the form and try again.');
    }
}

function ygsnCurrentUser(): ?array {
    if (empty($_SESSION['account_id'])) {
        return null;
    }
    $id = $_SESSION['account_id'];
    $account = ygsnDemoRead()['market_accounts'][$id] ?? null;
    if (!$account) {
        unset($_SESSION['account_id'], $_SESSION['user_id'], $_SESSION['role']);
        return null;
    }
    $user = ygsnAccountProfile($account);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = $user['role'];
    return $user;
}

function checkAuth(): void {
    if (!ygsnCurrentUser()) {
        header('Location: login.php', true, 303);
        exit;
    }
}

function ygsnSignIn(array $account): void {
    session_regenerate_id(true);
    $_SESSION = ['account_id' => $account['id']];
    $user = ygsnAccountProfile($account);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = $user['role'];
}

function ygsnHome(string $role): string {
    if ($role === 'Admin') return 'surveyor_network.php';
    // The legacy login shares the account session with the public Surveyor Network.
    $sitePath = rtrim(dirname($_SERVER['SCRIPT_NAME'], 2), '/');
    $params = session_get_cookie_params();
    setcookie(session_name(), session_id(), [
        'path' => $sitePath.'/network/', 'secure' => $params['secure'],
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    return $sitePath.'/ygsn.html';
}
