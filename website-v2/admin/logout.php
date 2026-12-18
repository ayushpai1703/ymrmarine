<?php

require_once __DIR__ . '/includes/auth.php';
adm_start_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    adm_abort(405, 'Submit the sign-out form to end your session.');
}
adm_check_csrf();
try {
    $user = adm_current_user();
    if ($user) {
        adm_log(cms_db(), (int) $user['id'], 'logout');
    }
} catch (RuntimeException) {
    error_log('YMR CMS could not record the sign-out.');
} finally {
    if (session_status() === PHP_SESSION_ACTIVE) {
        adm_destroy_session();
    }
}
adm_redirect('login.php');
