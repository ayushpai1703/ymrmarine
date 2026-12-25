<?php
require_once __DIR__ . '/includes/accounts.php';
adm_start_session();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    adm_check_csrf();
    $token = cms_input('token', $_POST);
    try {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) throw new DomainException('This password setup link is unavailable or expired.');

        cms_transaction(function (PDO $db) use ($token): void {
            $query = $db->prepare('SELECT id, username FROM cms_users WHERE reset_hash = ? AND reset_expires_at > CURRENT_TIMESTAMP AND is_active = 1 FOR UPDATE');
            $query->execute([hash('sha256', $token)]);
            $row = $query->fetch();
            $id = $row['id'] ?? null;
            if (!$id) throw new DomainException('This password setup link is unavailable or expired.');
            $passwordHash = cms_password_hash(['username'=>$row['username']] + $_POST);
            $db->prepare('UPDATE cms_users SET password_hash = ?, reset_hash = NULL, reset_expires_at = NULL, auth_version = auth_version + 1 WHERE id = ?')
                ->execute([$passwordHash,$id]);
            adm_log($db,(int) $id,'password_reset_completed','user',(int) $id);
        });
        adm_destroy_session();
        adm_redirect('login.php');
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
    } catch (RuntimeException) {
        $error = 'Password setup is temporarily unavailable.';
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Set password | YMR Website CMS</title><link rel="stylesheet" href="login.css"><script defer src="preview.js"></script></head>
<body class="cms-login"><main class="login-card"><aside class="login-image" aria-hidden="true"><div class="login-caption"><strong>Website administration</strong></div></aside>
<section class="login-panel"><div class="login-content"><h1>Set your password</h1>
<?php if ($error): ?><p class="login-error" role="alert"><?= cms_e($error) ?></p><?php endif; ?>
<p>Choose a password of at least <?= ADM_PASSWORD_MIN_LENGTH ?> characters including a letter and number, up to 72 bytes.</p>
<form method="post" data-reset-form><?php cms_csrf_field(); ?>
 <input type="hidden" name="token" value="<?= cms_e(cms_input('token', $_POST)) ?>">
 <label for="new-password">New password</label><input id="new-password" name="password" type="password" autocomplete="new-password" minlength="<?= ADM_PASSWORD_MIN_LENGTH ?>" required>
 <label for="confirm-password">Confirm password</label><input id="confirm-password" name="confirmation" type="password" autocomplete="new-password" minlength="<?= ADM_PASSWORD_MIN_LENGTH ?>" required>
 <button class="cms-primary" type="submit">Set password</button>
</form><a class="cms-return" href="login.php">← Back to sign in</a></div></section></main></body></html>
