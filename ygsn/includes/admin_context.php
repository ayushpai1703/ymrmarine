<?php
// The YSMS entry points supply their own shell and authenticated session.
$inYsms = defined('YGSN_YSMS_ROOT');
$adminShell = $inYsms ? YGSN_YSMS_ROOT : dirname(__DIR__);
if ($inYsms) {
    // Match the standalone demo's local-only Apache access.
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!in_array($remote, ['127.0.0.1', '::1'], true) &&
        ($remote === '' || $remote !== ($_SERVER['SERVER_ADDR'] ?? null))) {
        http_response_code(403);
        exit('Local demo access required.');
    }
}
require_once $adminShell.'/config/config.php';
checkAuth();
$allowedRoles = $inYsms ? ['Admin', 'Super Admin'] : ['Admin'];
if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', $allowedRoles, true)) {
    http_response_code(403);
    exit('Administrator access required.');
}
