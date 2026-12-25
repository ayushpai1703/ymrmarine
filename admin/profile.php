<?php
require_once __DIR__ . '/includes/accounts.php';
adm_start_session();
$user = adm_require('dashboard');
$db = cms_db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    adm_check_csrf();
    if (!empty($_SESSION['admin_must_change_pw']) && empty($_POST['password'])) {
        cms_flash('Choose a new password to continue.', true);
        adm_redirect('profile.php');
    }
    try {
        [$name, , $email] = cms_identity($_POST);
        $version = cms_transaction(function (PDO $db) use ($user,$name,$email): int {
            $q = $db->prepare('SELECT email,password_hash,auth_version FROM cms_users WHERE id = ? AND is_active = 1 FOR UPDATE');
            $q->execute([$user['id']]);
            $row = $q->fetch();
            if (!$row || (int) $row['auth_version'] !== (int) $user['auth_version']) throw new DomainException('Your session changed. Sign in again.');
            $new = $_POST['password'] ?? '';
            $changing = $new !== '' || ($_POST['confirmation'] ?? '') !== '';
            $sensitive = $changing || $email !== $row['email'];
            $current = $_POST['current_password'] ?? null;
            if ($sensitive && (!is_string($current) || strlen($current) > 72 || !password_verify($current,$row['password_hash']))) {
                throw new DomainException('Enter your current password to change your email or password.');
            }
            if ($changing && is_string($new) && hash_equals($current, $new)) throw new DomainException('Choose a different password.');
            $hash = $changing ? cms_password_hash(['username'=>$user['username']] + $_POST) : $row['password_hash'];
            $increment = (int) $sensitive;
            $db->prepare('UPDATE cms_users SET full_name=?, email=?, password_hash=?, auth_version=auth_version+?,
                reset_hash=IF(?=1,NULL,reset_hash),reset_expires_at=IF(?=1,NULL,reset_expires_at) WHERE id=?')
                ->execute([$name,$email,$hash,$increment,$increment,$increment,$user['id']]);
            adm_log($db,(int) $user['id'],$changing?'password_changed':'profile_updated','user',(int) $user['id']);
            return (int) $row['auth_version'] + $increment;
        });
        if ($version !== (int) $user['auth_version']) {
            if (!session_regenerate_id(true)) { adm_destroy_session(); adm_redirect('login.php'); }
            $_SESSION['auth_version'] = $version;
            unset($_SESSION['csrf']);
            if (!empty($_POST['password'])) unset($_SESSION['admin_must_change_pw']);
        }
        cms_flash('Profile saved.');
    } catch (DomainException $error) {
        cms_flash($error->getMessage(),true);
    } catch (RuntimeException $error) {
        cms_flash((string) $error->getCode() === '23000' ? 'That email is already in use.' : 'The profile change could not be saved.',true);
    }
    adm_redirect('profile.php');
}
$query = $db->prepare('SELECT action,created_at FROM cms_activity_logs WHERE user_id=? ORDER BY id DESC LIMIT 12');
$query->execute([$user['id']]);
$activity = $query->fetchAll();
cms_begin_page('My Profile',$user);
?>
<header class="work-title"><div><h1>My Profile</h1><p><?= cms_e($user['username']) ?> · <?= ADM_ROLES[$user['role']] ?></p></div></header>
<div class="work-editor-grid"><form class="cms-panel work-stack" method="post">
 <?php cms_csrf_field(); ?>
 <h2>Account details</h2>
 <label>Full name<input name="full_name" maxlength="100" required value="<?= cms_e($user['full_name']) ?>"></label>
 <label>Email<input type="email" name="email" maxlength="254" required value="<?= cms_e($user['email']) ?>"></label>
 <h2>Change password</h2><?php if (!empty($_SESSION["admin_must_change_pw"])): ?><p role="alert">Change your password to continue.</p><?php endif; ?><p>Use at least 10 characters with a letter and number, up to 72 bytes.</p><p class="cms-empty">Use your current password to change your email or password. A password change signs out your other sessions.</p>
 <label>Current password<input name="current_password" type="password" autocomplete="current-password"></label>
 <label>New password<input name="password" type="password" autocomplete="new-password" minlength="<?= ADM_PASSWORD_MIN_LENGTH ?>"></label>
 <label>Confirm password<input name="confirmation" type="password" autocomplete="new-password" minlength="<?= ADM_PASSWORD_MIN_LENGTH ?>"></label>
 <div><button class="work-btn work-primary">Save profile</button></div>
</form><section class="cms-panel"><h2>Your recent activity</h2>
 <?php if (!$activity): ?><p class="cms-empty">No recorded activity.</p><?php endif; ?>
 <ul class="cms-log"><?php foreach ($activity as $event): ?><li><?= cms_e(cms_activity_label($event['action'])) ?><time><?= cms_e(cms_display_time($event['created_at'])) ?></time></li><?php endforeach; ?></ul>
</section></div>
<?php cms_end_page(); ?>
