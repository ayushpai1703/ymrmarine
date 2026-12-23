<?php
require_once __DIR__ . '/includes/accounts.php';
adm_start_session();
$user = adm_require('users');
$db = cms_db();
$search = mb_substr(cms_input('q',$_GET),0,100);
$source = ' FROM cms_activity_logs AS l LEFT JOIN cms_users AS u ON u.id=l.user_id
    WHERE LOCATE(?,COALESCE(u.full_name,\'\'))>0 OR LOCATE(?,REPLACE(l.action,\'_\',\' \'))>0 OR LOCATE(?,COALESCE(l.subject_type,\'\'))>0 OR LOCATE(?,COALESCE(l.subject_id,\'\'))>0';
$args = array_fill(0,4,$search);
$query = $db->prepare('SELECT COUNT(*)' . $source);
$query->execute($args);
$total = (int) $query->fetchColumn();
[$page,$last,$offset] = cms_paging($total,25);
$query = $db->prepare("SELECT l.*,u.full_name $source ORDER BY l.id DESC LIMIT 25 OFFSET $offset");
$query->execute($args);
$events = $query->fetchAll();
cms_begin_page('Activity Logs',$user);
?>
<header class="work-title"><div><h1>Activity Logs</h1><p>Administrator and publishing activity.</p></div></header>
<form class="work-filters" method="get"><label>Search activity<input name="q" type="search" value="<?= cms_e($search) ?>" placeholder="Actor, action or record"></label><button class="work-btn">Search</button><a href="activity.php">Clear</a></form>
<section class="cms-panel work-table-panel">
 <?php if (!$events): ?><p class="cms-empty">No matching activity.</p><?php else: ?>
 <div class="work-table-scroll"><table class="work-table"><thead><tr><th>When</th><th>Actor</th><th>Action</th><th>Record</th></tr></thead><tbody>
 <?php foreach ($events as $event): $link=cms_activity_link($event['subject_type'], $event['subject_id'] ? (int) $event['subject_id'] : null); ?>
 <tr><td><?= cms_e(cms_display_time($event['created_at'])) ?></td><td><?= cms_e($event['full_name'] ?? 'Unidentified') ?></td><td><?= cms_e(cms_activity_label($event['action'])) ?></td>
  <td><?php if ($link): ?><a href="<?= cms_e($link) ?>"><?= cms_e(ucfirst($event['subject_type']) . ' #' . $event['subject_id']) ?></a><?php else: ?><?= cms_e(ucfirst($event['subject_type'] ?? '—')) ?><?php endif; ?></td></tr>
 <?php endforeach; ?></tbody></table></div>
 <?php endif; cms_pager($page,$last,$total); ?>
</section>
<?php cms_end_page(); ?>
