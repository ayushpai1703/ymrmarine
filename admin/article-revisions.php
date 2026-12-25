<?php
require_once __DIR__ . '/includes/articles.php';
adm_start_session();
$user = adm_require('publish');
$newsRoot = dirname(__DIR__);
if (!is_file($newsRoot . '/includes/cms-content.php') || !is_file($newsRoot . '/admin/vendor/ezyang/htmlpurifier/library/HTMLPurifier.php')) {
    $newsRoot .= '/website-v2';
}
if (!is_file($newsRoot . '/includes/cms-content.php') || !is_file($newsRoot . '/admin/vendor/autoload.php')) {
    adm_abort(503, 'Missing CMS content helper or Composer dependencies. Check website-v2/includes and website-v2/admin/vendor.');
}
require_once $newsRoot . '/admin/vendor/autoload.php';
require_once $newsRoot . '/includes/cms-content.php';
$db = cms_db();
$id = cms_id($_GET['id'] ?? null);
try {
    $article = cms_article($db, $id, $user);
} catch (DomainException) {
    adm_abort(404, 'Article unavailable.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    adm_check_csrf();
    try {
        cms_transaction(function (PDO $db) use ($id, $user): void {
            $current = cms_article($db, $id, $user, true);
            $query = $db->prepare('SELECT snapshot FROM cms_article_revisions WHERE id = ? AND article_id = ?');
            $query->execute([cms_id($_POST['revision'] ?? null), $id]);
            $snapshot = $query->fetchColumn();
            if (!$snapshot) throw new DomainException('Revision unavailable.');
            $fields = array_intersect_key(json_decode($snapshot, true), array_flip(CMS_ARTICLE_FIELDS));
            $fields['slug'] = cms_slug($db, $fields['slug'], $id);
            unset($fields['status'], $fields['published_at']);
            $paths = [];
            $body = json_decode($fields['content'], true);
            if (is_array($body) && ($body['format'] ?? '') === 'html') cms_rich_html($body['html'], $paths);
            cms_article_media($db, $fields['featured_image_id'] ? (int) $fields['featured_image_id'] : null, $paths);
            cms_article_write($db, $fields, $current, $user, 'revision_restored');
        });
        cms_flash('Previous content and metadata restored.');
    } catch (DomainException $error) {
        cms_flash($error->getMessage(), true);
    } catch (RuntimeException) {
        cms_flash('The revision could not be restored.', true);
    }
    adm_redirect('article-revisions.php?id=' . $id);
}
$query = $db->prepare('SELECT r.id, r.created_at, u.full_name FROM cms_article_revisions r LEFT JOIN cms_users u ON u.id = r.modified_by WHERE r.article_id = ? ORDER BY r.id DESC');
$query->execute([$id]);
$rows = $query->fetchAll();
cms_begin_page('Revision history', $user);
?>
<header class="work-title"><div><a href="article-edit.php?id=<?= $id ?>">← Back to editor</a><h1>Revision history</h1><p><?= cms_e($article['title']) ?></p></div></header>
<section class="cms-panel"><p>Restoring a revision keeps the article’s current publication status and date.</p>
<?php if (!$rows): ?><p class="cms-empty">No previous versions yet.</p><?php endif; ?>
<ul class="cms-log"><?php foreach ($rows as $row): ?><li><div><strong><?= cms_e(cms_display_time($row['created_at'])) ?></strong><small><?= cms_e($row['full_name'] ?? 'Former administrator') ?></small></div>
 <form method="post" class="work-actions"><?php cms_csrf_field(); ?><a class="work-btn" href="article-preview.php?id=<?= $id ?>&amp;revision=<?= $row['id'] ?>">View version</a><button name="revision" value="<?= $row['id'] ?>" class="work-btn" data-confirm="Restore this revision? Live articles will show the restored content.">Restore</button></form>
</li><?php endforeach; ?></ul>
</section>
<?php cms_end_page(); ?>
