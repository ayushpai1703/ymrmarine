<?php
require_once __DIR__ . '/includes/accounts.php';
adm_start_session();
$user = adm_require('users');
$db = cms_db();
$id = cms_id($_GET['id'] ?? null);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    adm_check_csrf();
    $id = cms_id($_POST['id'] ?? null);
    try {
        $token = cms_account_change($user, $id, cms_input('action', $_POST), $_POST);
        if ($token !== null) $_SESSION['cms_setup_token'] = $token;
        cms_flash($token ? 'The one-time password setup link is ready.' : 'Account updated.');
    } catch (DomainException $error) {
        cms_flash($error->getMessage(), true);
    } catch (RuntimeException $error) {
        cms_flash((string) $error->getCode() === '23000' ? 'That username or email is already in use.' : 'The account change could not be saved.', true);
    }
    adm_redirect('users.php' . ($id ? '?id=' . $id : ''));
}
$chosen = null;
$activity = [];
if ($id) {
    $query = $db->prepare('SELECT id, full_name, username, email, role, is_active FROM cms_users WHERE id = ?');
    $query->execute([$id]);
    $chosen = $query->fetch();
    if (!$chosen) adm_abort(404, 'Account unavailable.');
    $query = $db->prepare("SELECT action,created_at FROM cms_activity_logs WHERE user_id = ? OR (subject_type = 'user' AND subject_id = ?) ORDER BY id DESC LIMIT 12");
    $query->execute([$id,$id]);
    $activity = $query->fetchAll();
}
$search = mb_substr(cms_input('q', $_GET), 0, 150);
$role = cms_input('role', $_GET);
$status = cms_input('status', $_GET);
$params = [$search,$search,$search];
$where = '(LOCATE(?, full_name)>0 OR LOCATE(?, username)>0 OR LOCATE(?, email)>0)';
if (isset(ADM_ROLES[$role])) { $where .= ' AND role=?'; $params[] = $role; }
if (in_array($status,['active','inactive'],true)) { $where .= ' AND is_active=?'; $params[] = (int) ($status === 'active'); }
$query = $db->prepare("SELECT COUNT(*) FROM cms_users WHERE $where");
$query->execute($params);
$total = (int) $query->fetchColumn();
[$page,$last,$offset] = cms_paging($total,25);
$query = $db->prepare("SELECT id,full_name,username,email,role,is_active,last_login,created_at FROM cms_users WHERE $where ORDER BY full_name,id LIMIT 25 OFFSET $offset");
$query->execute($params);
$rows = $query->fetchAll();
$token = $_SESSION['cms_setup_token'] ?? null;
unset($_SESSION['cms_setup_token']);
cms_begin_page('User Management', $user);
?>
<header class="work-title"><div><h1>User Management</h1><p>Manage CMS access and roles.</p></div><a class="work-btn work-primary" href="users.php?add=1">Add user</a></header>
<?php if ($token): ?><section class="cms-panel work-stack"><h2>One-time password setup</h2><p>Share this private link with the intended account holder. It expires in 30 minutes and can be used once.</p>
 <a href="reset-password.php#<?= cms_e($token) ?>">Open password setup</a>
 <button type="button" class="work-btn" data-copy="reset-password.php#<?= cms_e($token) ?>">Copy setup link</button></section><?php endif; ?>
<?php if ($chosen || isset($_GET['add'])): ?>
 <section class="cms-panel work-stack">
  <h2><?= $chosen ? 'Edit user' : 'Add user' ?></h2>
  <form method="post" class="work-stack">
   <?php cms_csrf_field(); ?><input type="hidden" name="id" value="<?= $id ?>">
   <div class="work-inline"><label>Full name<input required maxlength="100" name="full_name" value="<?= cms_e($chosen['full_name'] ?? '') ?>"></label>
   <label>Username<input required maxlength="50" name="username" value="<?= cms_e($chosen['username'] ?? '') ?>"></label>
   <label>Email<input required maxlength="254" type="email" name="email" value="<?= cms_e($chosen['email'] ?? '') ?>"></label>
   <label>Role<select name="role"><?php foreach (ADM_ROLES as $key=>$label): ?>
    <?php if ($id === (int) $user['id'] && $key !== $chosen['role']) continue; ?>
    <option value="<?= $key ?>" <?= ($chosen['role'] ?? 'editor') === $key ? 'selected' : '' ?>><?= $label ?></option>
   <?php endforeach; ?></select></label></div>
   <div class="work-actions"><button class="work-btn work-primary" name="action" value="<?= $chosen ? 'edit' : 'create' ?>"><?= $chosen ? 'Save account' : 'Create and issue setup link' ?></button></div>
  </form>
  <?php if ($chosen && $id !== (int) $user['id']): ?>
   <form method="post" class="work-actions"><?php cms_csrf_field(); ?><input type="hidden" name="id" value="<?= $id ?>">
    <?php if ($chosen['is_active']): ?><button class="work-btn" name="action" value="reset" data-confirm="Reset the password and sign this account out of all sessions?">Issue password reset</button><?php endif; ?>
    <button class="work-btn" name="action" value="<?= $chosen['is_active'] ? 'deactivate' : 'activate' ?>" data-confirm="Change this account’s access?"><?= $chosen['is_active'] ? 'Deactivate' : 'Activate' ?></button>
   </form>
  <?php endif; ?>
  <?php if ($chosen): ?><h3>Recent user activity</h3><?php if (!$activity): ?><p class="cms-empty">No recorded activity.</p><?php endif; ?>
   <ul class="cms-log"><?php foreach ($activity as $event): ?><li><?= cms_e(cms_activity_label($event['action'])) ?><time><?= cms_e(cms_display_time($event['created_at'])) ?></time></li><?php endforeach; ?></ul>
  <?php endif; ?>
 </section>
<?php endif; ?>
<form class="work-filters" method="get">
 <label>Search<input type="search" name="q" value="<?= cms_e($search) ?>"></label>
 <label>Role<select name="role"><option value="">All roles</option><?php foreach (ADM_ROLES as $key=>$label): ?><option value="<?= $key ?>" <?= $role === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
 <label>Status<select name="status"><option value="">All statuses</option><option <?= $status === 'active' ? 'selected' : '' ?> value="active">Active</option><option <?= $status === 'inactive' ? 'selected' : '' ?> value="inactive">Inactive</option></select></label>
 <button class="work-btn">Filter</button><a href="users.php">Clear filters</a>
</form>
<section class="cms-panel work-table-panel">
 <?php if (!$rows): ?><p class="cms-empty">No accounts match your filters.</p><?php else: ?>
 <div class="work-table-scroll"><table class="work-table"><thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Last login</th><th>Created</th><th>Actions</th></tr></thead>
 <tbody><?php foreach ($rows as $row): ?><tr><td><?= cms_e($row['full_name']) ?></td><td><?= cms_e($row['username']) ?></td><td><?= cms_e($row['email']) ?></td><td><?= ADM_ROLES[$row['role']] ?></td>
  <td><?= $row['is_active'] ? 'Active' : 'Inactive' ?></td><td><?= cms_e(cms_display_time($row['last_login'])) ?></td><td><?= cms_e(cms_display_time($row['created_at'])) ?></td><td><a href="users.php?id=<?= $row['id'] ?>">Manage</a></td></tr><?php endforeach; ?></tbody></table></div>
 <?php endif; cms_pager($page,$last,$total); ?>
</section>
<?php cms_end_page(); ?>
