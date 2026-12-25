<?php
require_once __DIR__ . '/includes/admin_header.php';
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';
    if (!$id || $id < 1 || !in_array($action,['view','delete','read','unread'],true)) {
        http_response_code(400);
        exit('Invalid message action.');
    }
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM contact_submissions WHERE id = ?')->execute([$id]);
        flash('success','Message deleted');
    } else {
        $pdo->prepare('UPDATE contact_submissions SET is_read = ? WHERE id = ?')->execute([$action === 'unread' ? 0 : 1,$id]);
    }
    redirect('messages.php'.($action === 'view' ? '?view='.$id : ''));
}
if (isset($_GET['view'])) {
    $stmt = $pdo->prepare('SELECT * FROM contact_submissions WHERE id = ?');
    $stmt->execute([(int)$_GET['view']]);
    $msg = $stmt->fetch();

}

$messages = $pdo->query('SELECT * FROM contact_submissions ORDER BY created_at DESC,id DESC')->fetchAll();
?>
<link rel="stylesheet" href="assets/community.css">
<?php if (!empty($msg)): ?>
<div class="card">
  <div class="card-title">
    Message from <?= e($msg['name']) ?>
    <a href="messages.php" class="btn btn-sm-action btn-secondary">Back</a>
  </div>
  <div class="ymr-message">
    <p><strong>Company:</strong> <?= e($msg['company']) ?></p>
    <p><strong>Email:</strong> <a href="mailto:<?= e($msg['email']) ?>"><?= e($msg['email']) ?></a></p>
    <p><strong>Phone:</strong> <?= e($msg['phone']) ?></p>
    <p><strong>Service:</strong> <?= e($msg['service']) ?></p>
    <p><strong>Port:</strong> <?= e($msg['port']) ?></p>
    <p><strong>Date:</strong> <?= date('d M Y, H:i', strtotime($msg['created_at'])) ?></p>
    <hr >
    <p><strong>Message:</strong></p>
    <p class="ymr-body"><?= e($msg['message']) ?></p>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-title">Contact Form Submissions (<?= count($messages) ?>)</div>
  <?php if (empty($messages)): ?>
    <div class="empty"><i class="fas fa-inbox"></i><p>No messages yet</p></div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Date</th><th>Name</th><th>Company</th><th>Service</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($messages as $m): ?>
        <tr class="<?= !$m['is_read'] ? 'ymr-new' : '' ?>">
          <td><?= date('d M Y', strtotime($m['created_at'])) ?></td>
          <td><?= e($m['name']) ?></td>
          <td><?= e($m['company']) ?></td>
          <td><?= e($m['service']) ?></td>
          <td><?= $m['is_read'] ? '<span class="badge badge-muted">Read</span>' : '<span class="badge badge-warning">New</span>' ?></td>
          <td>
            <form class="ya-action" method="post" action="messages.php">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
              <button type="submit" class="btn btn-sm-action btn-secondary" name="action" value="view" aria-label="View message"><i class="fas fa-eye"></i></button>
              <button type="submit" class="btn btn-sm-action btn-secondary" name="action" value="<?= $m['is_read']?'unread':'read' ?>"><?= $m['is_read']?'Mark unread':'Mark read' ?></button>
              <button type="submit" class="btn btn-sm-action btn-danger" name="action" value="delete" data-confirm="Delete this message?" aria-label="Delete message"><i class="fas fa-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
