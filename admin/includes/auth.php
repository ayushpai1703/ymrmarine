<?php

// Permit the staging and production services and keep the existing local test restrictions.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}
$ymrService = (string) getenv('K_SERVICE');
if ($ymrService !== '' && !in_array($ymrService, ['ymrmarine-staging', 'ymrmarine'], true)) {
    http_response_code(403);
    exit;
}
if ($ymrService === '' && (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)
    || !preg_match('/\A(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?\z/i', $_SERVER['HTTP_HOST'] ?? ''))) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
if (!function_exists('cms_db')) {
    adm_abort(503, 'CMS database configuration unavailable.');
}
if ($ymrService === '' && (!defined('LOCAL_DEV') || !LOCAL_DEV || DB_NAME !== 'ymr_marine'
    || !in_array(DB_HOST, ['127.0.0.1','localhost','::1'], true))) {
    adm_abort(503, 'Local CMS configuration unavailable.');
}

const ADM_IDLE_SECONDS = 1800;
const ADM_PASSWORD_MIN_LENGTH = 10;
const ADM_ROLES = ['super_admin' => 'Super Admin', 'admin' => 'Admin', 'editor' => 'Editor'];
const ADM_PERMISSIONS = [
    'super_admin' => ['legacy', 'dashboard', 'drafts', 'media', 'publish', 'users', 'settings'],
    'admin' => ['dashboard', 'drafts', 'media', 'publish'],
    'editor' => ['dashboard', 'drafts', 'media'],
];
// A random hash used only to give failed lookups the same verification work.
const ADM_DUMMY_HASH = '$2y$12$MP6qVoC9QEta6d26v4m0I.wxuqFGgw99mo/9QjcN6HJhH.8BHPjH2';

function adm_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function adm_abort(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($message);
}

function adm_redirect(string $page): never
{
    header('Location: ' . $page, true, 303);
    exit;
}

function adm_secure_request(): bool
{
    $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));

    if ($https === 'on' || $https === '1') {
        return true;
    }

    // Google Cloud Run terminates HTTPS at its proxy.
    if (getenv('K_SERVICE')) {
        $forwardedProto = strtolower(trim(
            (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')
        ));

        return $forwardedProto === 'https';
    }

    return false;
}

function adm_start_session(): void
{
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");

    $loopback = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && preg_match('/\A(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?\z/i', $_SERVER['HTTP_HOST'] ?? '') === 1;
    if (!adm_secure_request() && (getenv('K_SERVICE') || !$loopback)) {
        adm_abort(403, 'Open the CMS over HTTPS or from localhost.');
    }

    session_name(getenv('K_SERVICE') ? 'YMR_ADMIN_STAGING' : 'YMR_ADMIN_PREVIEW');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/',
        'secure' => adm_secure_request(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    if (!session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1, 'use_trans_sid' => 0])) {
        adm_abort(503, 'The CMS is temporarily unavailable.');
    }
}

function adm_destroy_session(): void
{
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    unset($cookie['lifetime']);
    $cookie['expires'] = time() - 3600;
    setcookie(session_name(), '', $cookie);
    session_destroy();
}

function adm_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function adm_check_csrf(): void
{
    $token = $_POST['csrf'] ?? null;
    if (!is_string($token) || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        adm_abort(403, 'This form expired. Return to the previous page and try again.');
    }
}

function adm_can(array $user, string $permission): bool
{
    return in_array($permission, ADM_PERMISSIONS[$user['role']] ?? [], true);
}

function adm_current_user(): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    if (time() - ($_SESSION['last_seen'] ?? 0) >= ADM_IDLE_SECONDS) {
        adm_destroy_session();
        return null;
    }

    $statement = cms_db()->prepare('SELECT id, full_name, role, email, username, auth_version FROM cms_users WHERE id = ? AND is_active = 1');
    $statement->execute([$_SESSION['user_id']]);
    $user = $statement->fetch();
    if (!$user || !adm_can($user, 'dashboard') || (int) $user['auth_version'] !== ($_SESSION['auth_version'] ?? null)) {
        adm_destroy_session();
        return null;
    }

    $_SESSION['last_seen'] = time();
    return $user;
}

function adm_require(string $permission): array
{
    try {
        $user = adm_current_user();
    } catch (RuntimeException) {
        adm_abort(503, 'The CMS is temporarily unavailable.');
    }
    if (!$user) {
        adm_redirect('login.php');
    }
    if (!empty($_SESSION['admin_must_change_pw']) && basename($_SERVER['SCRIPT_FILENAME']) !== 'profile.php') {
        adm_redirect('profile.php');
    }
    if (!adm_can($user, $permission)) {
        adm_abort(403, 'Your role does not permit this action.');
    }
    return $user;
}

function adm_log(PDO $database, ?int $userId, string $action, ?string $subject = null, ?int $subjectId = null): void
{
    $database->prepare('INSERT INTO cms_activity_logs (user_id, action, subject_type, subject_id) VALUES (?, ?, ?, ?)')
        ->execute([$userId, $action, $subject, $subjectId]);
}

function adm_reserve_attempt(PDO $database, string $ipBucket, string $accountBucket): bool
{
    $database->beginTransaction();
    try {
        $claim = $database->prepare(
            'INSERT INTO cms_login_attempts (bucket, attempts, window_started_at)
             VALUES (?, 1, CURRENT_TIMESTAMP)
             ON DUPLICATE KEY UPDATE
                attempts = IF(window_started_at <= CURRENT_TIMESTAMP - INTERVAL 15 MINUTE, 1, LEAST(attempts + 1, 26)),
                window_started_at = IF(window_started_at <= CURRENT_TIMESTAMP - INTERVAL 15 MINUTE, CURRENT_TIMESTAMP, window_started_at)'
        );
        $count = $database->prepare('SELECT attempts FROM cms_login_attempts WHERE bucket = ?');
        $allowed = true;
        foreach ([$ipBucket => 25, $accountBucket => 5] as $bucket => $limit) {
            $claim->execute([$bucket]);
            $count->execute([$bucket]);
            if ((int) $count->fetchColumn() > $limit) {
                $allowed = false;
                break;
            }
        }
        $database->commit();
        return $allowed;
    } catch (Throwable $exception) {
        $database->rollBack();
        throw $exception;
    }
}

function adm_sign_in(string $identifier, #[SensitiveParameter] string $password): bool
{
    $database = cms_db();
    $identifier = strtolower($identifier);
    if (strlen($identifier) > 254) {
        $identifier = '';
    }
    $statement = $database->prepare('SELECT id, username, password_hash, role, auth_version FROM cms_users WHERE '
        . (str_contains($identifier, '@') ? 'email' : 'username') . ' = ? AND is_active = 1');
    $statement->execute([$identifier]);
    $user = $statement->fetch();
    $ipKey = hash('sha256', 'ip:' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    $accountKey = hash('sha256', $user ? 'user:' . $user['id'] : 'unknown:' . $identifier);
    $database->exec('DELETE FROM cms_login_attempts WHERE window_started_at < CURRENT_TIMESTAMP - INTERVAL 1 DAY LIMIT 100');
    if (!adm_reserve_attempt($database, $ipKey, $accountKey)) {
        adm_log($database, $user ? (int) $user['id'] : null, 'login_throttled');
        return false;
    }
    if (strlen($password) > 72 || str_contains($password, "\0")) {
        adm_log($database, $user ? (int) $user['id'] : null, 'login_failed');
        return false;
    }
    if (!password_verify($password, $user['password_hash'] ?? ADM_DUMMY_HASH) || !$user || !adm_can($user, 'dashboard')) {
        adm_log($database, $user ? (int) $user['id'] : null, 'login_failed');
        return false;
    }

    $database->beginTransaction();
    try {
        $updated = $database->prepare('UPDATE cms_users SET last_login = CURRENT_TIMESTAMP WHERE id = ? AND is_active = 1');
        $updated->execute([$user['id']]);
        adm_log($database, (int) $user['id'], 'login');
        $database->prepare('DELETE FROM cms_login_attempts WHERE bucket = ?')->execute([$accountKey]);
        $database->commit();
    } catch (Throwable $exception) {
        $database->rollBack();
        throw $exception;
    }

    if (!session_regenerate_id(true)) {
        return false;
    }
    $_SESSION = ['admin_must_change_pw' => admin_password_is_weak($password) || mb_strlen($password) < ADM_PASSWORD_MIN_LENGTH || strcasecmp($password, $user['username']) === 0, 'user_id' => (int) $user['id'], 'auth_version' => (int) $user['auth_version'],
        'last_seen' => time(), 'csrf' => bin2hex(random_bytes(32))];
    return true;
}
