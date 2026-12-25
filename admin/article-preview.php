<?php
require_once __DIR__ . '/includes/articles.php';
adm_start_session();
$user = adm_require('drafts');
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
if (isset($_GET['autosave'])) {
    $query = $db->prepare('SELECT snapshot FROM cms_article_autosaves WHERE article_id = ? AND user_id = ? AND base_version = ?');
    $query->execute([$id, $user['id'], $article['edit_version']]);
    if ($snapshot = $query->fetchColumn()) $article = array_replace($article, json_decode($snapshot, true));
}
if (isset($_GET['revision'])) {
    adm_require('publish');
    $query = $db->prepare('SELECT snapshot FROM cms_article_revisions WHERE id = ? AND article_id = ?');
    $query->execute([cms_id($_GET['revision']), $id]);
    $snapshot = $query->fetchColumn();
    if (!$snapshot) adm_abort(404, 'Revision unavailable.');
    $article = array_replace($article, json_decode($snapshot, true));
}
$image = null;
if ($article['featured_image_id']) {
    $query = $db->prepare('SELECT file_path, alt_text FROM cms_media WHERE id = ?');
    $query->execute([$article['featured_image_id']]);
    $image = $query->fetch();
}
cms_begin_page('Article preview', $user);
?>
<header class="work-title"><div><a href="article-edit.php?id=<?= $id ?>">← Back to editor</a><h1>Article preview</h1></div></header>
<article class="cms-panel work-preview">
 <p class="cms-empty"><?= CMS_STATUSES[$article['status']] ?> · CMS preview</p>
 <h2><?= cms_e($article['title']) ?></h2><p><?= cms_e($article['summary']) ?></p>
 <?php if ($image && ($path = cms_image_path($image['file_path']))): ?><img src="../<?= cms_e($path) ?>" alt="<?= cms_e($image['alt_text']) ?>"><?php endif; ?>
 <div><?= cms_article_html($article['content'], '../') ?></div>
</article>
<?php cms_end_page(); ?>
