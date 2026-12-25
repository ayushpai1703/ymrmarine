<?php
require_once __DIR__ . '/includes/admin_header.php';
$pdo = getDB();
$yaProfiles = require __DIR__ . '/about-profiles.php';
$yaProfileId = filter_input(INPUT_GET, 'profile', FILTER_VALIDATE_INT);
$yaNormalize = static function (string $name): string {
    return preg_replace('/[^\p{L}\p{N}]+/u', '', preg_replace('/^(?:captain|capt|mr|mrs|ms|dr)\.?\s+/iu', '', mb_strtolower(trim($name))));
};
$yaNameKeys = array_map($yaNormalize, $pdo->query('SELECT name FROM team')->fetchAll(PDO::FETCH_COLUMN));
foreach ($yaProfiles as $key=>$entry) {
    if (in_array($yaNormalize($entry['name']), $yaNameKeys,true)) unset($yaProfiles[$key]);
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['row_action'])) {
    csrf_require();
    $rowId = filter_var($_POST['row_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$rowId || $rowId < 1 || !in_array($_POST['row_action'], ['toggle','delete'], true)) {
        http_response_code(400);
        exit('Invalid row action.');
    }
    if ($_POST['row_action'] === 'toggle') {
        $pdo->prepare('UPDATE team SET is_active = 1 - is_active WHERE id = ?')->execute([$rowId]);
    } else {
        $pdo->prepare('DELETE FROM team WHERE id = ?')->execute([$rowId]);
        flash('success','Record deleted');
    }
    redirect('team.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $initials = trim($_POST['avatar_initials'] ?? 'YM');
    $sort = (int)($_POST['sort_order'] ?? 0);
    $active = isset($_POST['is_active']) ? 1 : 0;
    $photo = null;
    if ($id === 0 && isset($_POST['profile'])) {
        $profile = filter_var($_POST['profile'], FILTER_VALIDATE_INT);
        if ($profile === false || !isset($yaProfiles[$profile]) || in_array($yaNormalize($name), $yaNameKeys, true)) {
            flash('error','Check the existing team list before adding this profile.');
            redirect('team.php');
        }
        $photo = $yaProfiles[$profile]['photo'] ?: null;
    }

    if (!empty($_FILES['photo']['name'])) {
        $photo = uploadImage($_FILES['photo'], 'team');
        if (!$photo) {
            flash('error','Photo upload failed. Check the file type and size before trying again.');
            redirect('team.php' . ($id > 0 ? '?edit=' . $id : ''));
        }
    }

    if ($id > 0) {
        if ($photo) {
            $pdo->prepare('UPDATE team SET name=?, role=?, bio=?, avatar_initials=?, photo=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([$name, $role, $bio, $initials, $photo, $sort, $active, $id]);
        } else {
            $pdo->prepare('UPDATE team SET name=?, role=?, bio=?, avatar_initials=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([$name, $role, $bio, $initials, $sort, $active, $id]);
        }
        flash('success', 'Member updated');
    } else {
        $pdo->prepare('INSERT INTO team (name, role, bio, avatar_initials, photo, sort_order, is_active) VALUES (?,?,?,?,?,?,?)')
            ->execute([$name, $role, $bio, $initials, $photo, $sort, $active]);
        flash('success', 'Member added');
    }
    redirect('team.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM team WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
} elseif (is_int($yaProfileId) && isset($yaProfiles[$yaProfileId])) {
    $edit = $yaProfiles[$yaProfileId];
}
$members = $pdo->query('SELECT * FROM team ORDER BY sort_order, id')->fetchAll();
?>
<link rel="stylesheet" href="assets/community.css">
<div class="card">
  <div class="card-title"><?= !empty($edit['id']) ? 'Edit Member' : 'Add Team Member' ?>
    <?php if ($edit): ?><a href="team.php" class="btn btn-sm-action btn-secondary">Cancel</a><?php endif; ?>
  </div>
  <form method="POST" enctype="multipart/form-data"><?= csrf_field() ?>
    <?php if ($edit && !isset($edit['id'])): ?>
    <input type="hidden" name="profile" value="<?= (int)$yaProfileId ?>">
    <p class="ya-form-note">Review the original profile. Check Active before saving to display it on About.</p>
    <?php endif; ?>
    <input type="hidden" name="id"  value="<?= $edit['id'] ?? 0 ?>">
    <div class="form-grid">
      <div class="form-group">
        <label>Full Name</label>
        <input type="text" name="name" value="<?= e($edit['name'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>Role / Designation</label>
        <input type="text" name="role" value="<?= e($edit['role'] ?? '') ?>">
      </div>
      <div class="form-group full">
        <label>Bio</label>
        <textarea name="bio" rows="3"><?= e($edit['bio'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label>Avatar Initials (fallback)</label>
        <input type="text" name="avatar_initials" value="<?= e($edit['avatar_initials'] ?? '') ?>" maxlength="3">
      </div>
      <div class="form-group">
        <label>Sort Order</label>
        <input type="number" name="sort_order" value="<?= e($edit['sort_order'] ?? 0) ?>">
      </div>
      <div class="form-group">
        <label>Photo</label>
        <input type="file" name="photo" accept="image/*">
        <?php if (!empty($edit['photo'])): ?><img src="../<?= e($edit['photo']) ?>" class="img-preview"><?php endif; ?>
      </div>
      <div class="form-group ya-spaced">
        <label class="ya-switch">
          <input type="checkbox" name="is_active" <?= ($edit['is_active'] ?? 1) ? 'checked' : '' ?>> Active
        </label>
      </div>
    </div>
    <button type="submit" class="btn"><i class="fas fa-save"></i> Save</button>
  </form>
</div>

<div class="card">
  <div class="card-title">Team Members</div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Name</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($members as $m): ?>
        <tr>
          <td><?= $m['sort_order'] ?></td>
          <td><?= e($m['name']) ?></td>
          <td><?= e($m['role']) ?></td>
          <td><form class="ya-action" method="post" action="team.php"><?= csrf_field() ?>
            <input type="hidden" name="row_id" value="<?= (int) $m['id'] ?>">
            <button type="submit" name="row_action" value="toggle" class="btn-sm-action" aria-label="Toggle visibility"><span class="badge <?= $m['is_active']?'badge-success':'badge-muted' ?>"><?= $m['is_active']?'Active':'Hidden' ?></span></button></form></td>
          <td>
            <a href="?edit=<?= $m['id'] ?>" class="btn btn-sm-action btn-secondary"><i class="fas fa-edit"></i></a>
            <form class="ya-action" method="post" action="team.php"><?= csrf_field() ?>
            <input type="hidden" name="row_id" value="<?= (int) $m['id'] ?>">
            <button type="submit" name="row_action" value="delete" class="btn btn-sm-action btn-danger" aria-label="Delete" data-confirm="Delete this record?"><i class="fas fa-trash"></i></button></form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php if ($yaProfiles): ?>
<div class="card">
  <div class="card-title">Profiles from the original About page</div>
  <p class="ya-form-note">These names did not match a team record. Check for different spellings before adding anyone. Review opens a form without saving.</p>
  <div class="table-wrap"><table><thead><tr><th>Name</th><th>Role</th><th>Action</th></tr></thead><tbody>
  <?php foreach ($yaProfiles as $key=>$profile): ?>
    <tr><td><?= e($profile['name']) ?></td><td><?= e($profile['role']) ?></td><td><a class="btn btn-sm-action btn-secondary" href="team.php?profile=<?= (int)$key ?>">Review</a></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
