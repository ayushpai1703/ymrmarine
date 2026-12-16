<?php
require_once 'config/config.php';
require_once 'includes/admin_access.php';
checkAuth();
if (($_SESSION['role'] ?? '') !== 'Super Admin') {
    http_response_code(403);
    exit('Access denied.');
}

$db = getDB();
$message = '';
$error = '';
$admins = $db->query("SELECT u.id, u.full_name, u.username, u.status FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'Admin' ORDER BY u.full_name, u.username")->fetchAll(PDO::FETCH_ASSOC);
$adminIds = array_map('intval', array_column($admins, 'id'));
$selectedId = (int)($_POST['admin_id'] ?? $_GET['admin_id'] ?? ($adminIds[0] ?? 0));
if (!in_array($selectedId, $adminIds, true)) $selectedId = $adminIds[0] ?? 0;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if ($selectedId <= 0 || (int)($_POST['admin_id'] ?? 0) !== $selectedId) {
        $error = 'Select a valid Admin account.';
    } else {
        try {
            ysmsEnsureAdminAccessTable($db);
            $save = $db->prepare('INSERT INTO admin_access_permissions (user_id, permission_key, is_allowed, updated_by) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE is_allowed = VALUES(is_allowed), updated_by = VALUES(updated_by)');
            $db->beginTransaction();
            foreach (ysmsAdminAccessOptions() as $key => $option) {
                $save->execute([$selectedId, $key, isset($_POST['permissions'][$key]) ? 1 : 0, (int)$_SESSION['user_id']]);
            }
            $db->commit();
            header('Location: super_admin_access.php?admin_id=' . $selectedId . '&saved=1');
            exit;
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('save admin access: ' . $e->getMessage());
            $error = 'Could not save access settings. Please try again.';
        }
    }
}

$access = array_fill_keys(array_keys(ysmsAdminAccessOptions()), true);
if ($selectedId > 0) {
    try { $access = ysmsAdminAccessForUser($db, $selectedId); }
    catch (Throwable $e) { error_log('load admin access: ' . $e->getMessage()); $error = 'Could not load access settings.'; }
}
if (isset($_GET['saved'])) $message = 'Admin access updated. Changes take effect on the next page request.';
include 'includes/header.php';
?>
<style>
.access-wrap{max-width:860px;margin:22px auto;padding:0 16px 35px}
.access-card{background:#fff;border:1px solid #dce8ef;border-radius:16px;padding:24px;box-shadow:0 8px 25px rgba(8,43,74,.04)}
.access-card h1{font-size:22px;color:#082b4a;margin:0 0 8px}.access-intro{color:#526b7d;font-size:13px;line-height:1.6;margin-bottom:20px}
.access-select{width:100%;max-width:440px;padding:12px;border:1px solid #b9ceda;border-radius:9px;color:#082b4a;background:#fff}
.access-group-title{font-size:16px;color:#082b4a;margin:26px 0 10px}.access-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:22px 0}
.access-item{display:flex;justify-content:space-between;gap:16px;align-items:center;border:1px solid #dce8ef;border-radius:12px;padding:16px;cursor:pointer}
.access-item strong{display:block;color:#082b4a;font-size:14px}.access-item small{display:block;color:#526b7d;margin-top:5px;line-height:1.5}
.access-item input{appearance:none;flex:none;width:44px;height:26px;border-radius:20px;background:#a9b9c4;position:relative;cursor:pointer;transition:background .2s}
.access-item input:before{content:'';position:absolute;left:4px;top:4px;width:18px;height:18px;border-radius:50%;background:#fff;transition:transform .2s}
.access-item input:checked{background:#009bd3}.access-item input:checked:before{transform:translateX(18px)}
.access-item input:focus-visible{outline:3px solid #075e85;outline-offset:3px}
.access-save{background:#007ea9;color:#fff;border:0;border-radius:9px;padding:12px 20px;font-weight:700;cursor:pointer}
@media(max-width:640px){.access-list{grid-template-columns:1fr}.access-card{padding:18px}}
</style>
<div class="scroll-content">
<?php $page_title = 'Admin Access'; $back_url = 'index.php'; $page_testid = 'super-admin-access'; include 'includes/top_app_bar.php'; ?>
<main class="access-wrap"><div class="access-card">
    <h1>Admin access</h1>
    <p class="access-intro">Select an Admin account and choose which pages and dashboard sections it can see. Existing Admin accounts start with every option enabled. Pages blocked in Navigation are also hidden from dashboard links. These settings do not change a Surveyor or Client role.</p>
    <?php if ($message): ?><div class="alert alert-success"><?= sanitize($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>
    <?php if ($admins): ?>
    <label for="adminPicker" class="form-label">Admin account</label>
    <select class="access-select" id="adminPicker" onchange="location.href='super_admin_access.php?admin_id='+encodeURIComponent(this.value)">
        <?php foreach ($admins as $admin): ?><option value="<?= (int)$admin['id'] ?>" <?= (int)$admin['id'] === $selectedId ? 'selected' : '' ?>><?= sanitize($admin['full_name']) ?> (<?= sanitize($admin['username']) ?>)<?= $admin['status'] !== 'Active' ? ' — Inactive' : '' ?></option><?php endforeach; ?>
    </select>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="admin_id" value="<?= $selectedId ?>">
        <?php $accessGroup = null; foreach (ysmsAdminAccessOptions() as $key => $option): ?>
        <?php if ($accessGroup !== $option['group']): if ($accessGroup !== null): ?></div><?php endif; $accessGroup = $option['group']; ?>
        <h2 class="access-group-title"><?= sanitize($accessGroup) ?></h2><div class="access-list">
        <?php endif; ?>
            <label class="access-item"><span><strong><?= sanitize($option['label']) ?></strong><small><?= sanitize($option['help']) ?></small></span><input type="checkbox" name="permissions[<?= sanitize($key) ?>]" value="1" <?= $access[$key] ? 'checked' : '' ?> aria-label="Allow <?= sanitize($option['label']) ?>"></label>
            <?php endforeach; ?>
        </div>
        <button class="access-save" type="submit">Save access</button>
    </form>
    <?php else: ?><p>No Admin accounts found. Create one using Add Admin first.</p><?php endif; ?>
</div></main></div>
<?php include 'includes/nav.php'; include 'includes/footer.php'; ?>
