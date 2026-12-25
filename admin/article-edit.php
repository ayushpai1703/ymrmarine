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
$publisher = adm_can($user, 'publish');
$id = cms_id($_GET['id'] ?? $_POST['id'] ?? null);
$settings = cms_settings();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    adm_check_csrf();
    $intent = cms_input('intent', $_POST);
    $async = $intent === 'autosave';
    try {
        if (!in_array($intent, ['save','draft','publish','schedule','autosave','preview'], true)) throw new DomainException('Unknown save action.');
        [$savedId, $version] = cms_article_save($id, $_POST, $user, $intent);
        if ($async) {
            header('Content-Type: application/json');
            echo json_encode(['id'=>$savedId,'version'=>$version]);
            exit;
        }
        if ($intent === 'preview') adm_redirect('article-preview.php?id=' . $savedId . '&autosave=1');
        cms_flash('Article saved.');
        adm_redirect('article-edit.php?id=' . $savedId);
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
    } catch (RuntimeException) {
        $error = 'The article could not be saved. Reload the editor or try again.';
    }
    if ($async) {
        http_response_code(422);
        header('Content-Type: application/json');
        echo json_encode(['error'=>$error]);
        exit;
    }
}

try {
    $previous = $id ? cms_article($db, $id, $user) : [];
} catch (DomainException) {
    adm_abort(404, 'Article unavailable.');
}
$version = $previous['edit_version'] ?? 0;
$row = $previous + [
    'title'=>'','slug'=>'','summary'=>'','content'=>'','category_id'=>$settings['default_category'],'featured_image_id'=>null,
    'author_name'=>$settings['default_author'] ?: $user['full_name'],'status'=>'draft','published_at'=>null,
    'is_featured'=>0,'show_on_homepage'=>0,'show_in_action'=>0,'display_order'=>0,'source_name'=>'','source_url'=>'',
];
$hasAutosave = false;
if ($id) {
    $query = $db->prepare('SELECT snapshot FROM cms_article_autosaves WHERE article_id = ? AND user_id = ? AND base_version = ?');
    $query->execute([$id, $user['id'], $version]);
    $snapshot = $query->fetchColumn();
    $hasAutosave = (bool) $snapshot;
    if ($snapshot && isset($_GET['recover'])) $row = array_replace($row, json_decode($snapshot, true));
}
$previewHtml = cms_article_html($row['content'], '../');
if ($error !== '') {
    foreach (['title','slug','summary','author_name','source_name','source_url','category_id','featured_image_id','display_order'] as $key) {
        $row[$key] = cms_input($key, $_POST);
    }
    if ($publisher) foreach (['is_featured','show_on_homepage','show_in_action'] as $key) $row[$key] = isset($_POST[$key]);
    $paths = [];
    $previewHtml = cms_rich_html(cms_input('content', $_POST), $paths, '../');
}
$media = null;
if ($row['featured_image_id']) {
    $query = $db->prepare('SELECT file_path, original_filename FROM cms_media WHERE id = ? AND deleted_at IS NULL');
    $query->execute([$row['featured_image_id']]);
    $media = $query->fetch();
}
$categories = $db->query('SELECT id,name FROM cms_categories WHERE is_active = 1 ORDER BY display_order,id')->fetchAll(PDO::FETCH_KEY_PAIR);
cms_begin_page($id ? 'Edit article' : 'Create article', $user, true);
?>
<header class="work-title">
 <div><a href="articles.php">← All articles</a><h1><?= $id ? 'Edit article' : 'Create article' ?></h1></div>
 <?php if ($id && $publisher): ?><a class="work-btn" href="article-revisions.php?id=<?= $id ?>">Revision history</a><?php endif; ?>
</header>
<?php if ($error): ?><p class="work-toast is-error" role="alert"><?= cms_e($error) ?></p><?php endif; ?>
<?php if ($hasAutosave && !isset($_GET['recover'])): ?><p class="work-toast">An autosave is available. <a href="?id=<?= $id ?>&amp;recover=1">Recover autosave</a></p><?php endif; ?>
<form action="article-edit.php" method="post" data-article-form data-autosave="<?= cms_e($settings['autosave_seconds']) ?>" class="work-editor-grid">
 <?php cms_csrf_field(); ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="version" value="<?= (int) $version ?>">
 <section class="cms-panel work-stack" aria-label="Article content">
  <label>Title <input required maxlength="255" name="title" value="<?= cms_e($row['title']) ?>"></label>
  <label>URL slug <input maxlength="170" name="slug" value="<?= cms_e($row['slug']) ?>" placeholder="Generated from the title"></label>
  <label>Short description <textarea name="summary" maxlength="500" rows="3"><?= cms_e($row['summary']) ?></textarea><small data-summary-count></small></label>
  <div><label for="cms-article-content">Article content</label>
   <div data-quill hidden><?= $previewHtml ?></div>
   <textarea name="content" id="cms-article-content" rows="12"><?= cms_e($previewHtml) ?></textarea>
  </div>
  <button class="work-btn" type="button" data-media-open="inline">Insert library image</button>
  <div class="work-inline">
   <label>Source name <input name="source_name" maxlength="255" value="<?= cms_e($row['source_name'] ?? '') ?>"></label>
   <label>Source URL <input name="source_url" type="url" maxlength="2048" value="<?= cms_e($row['source_url'] ?? '') ?>"></label>
  </div>
 </section>
 <section class="cms-panel work-stack" aria-labelledby="publication">
  <h2 id="publication">Publication</h2>
  <label>Category <select name="category_id" required><option value="">Select category</option><?php foreach ($categories as $key=>$label): ?><option value="<?= $key ?>" <?= (int) $row['category_id'] === (int) $key ? 'selected' : '' ?>><?= cms_e($label) ?></option><?php endforeach; ?></select></label>
  <label>Author <input name="author_name" maxlength="191" value="<?= cms_e($row['author_name']) ?>"></label>
  <div>
   <strong>Featured image</strong>
   <input type="hidden" name="featured_image_id" value="<?= cms_e($row['featured_image_id'] ?? '') ?>">
   <img class="work-cover" data-featured-preview src="../<?= cms_e(cms_image_path($media['file_path'] ?? '') ?? CMS_IMAGE_FALLBACK) ?>" alt="" <?= $media ? '' : 'hidden' ?>>
   <div class="work-actions"><button class="work-btn" type="button" data-media-open="featured">Select or upload</button><button class="work-btn" type="button" data-featured-remove>Remove</button></div>
  </div>
  <div>Current status <strong><?= CMS_STATUSES[$previous['status'] ?? 'draft'] ?></strong></div>
  <?php if ($publisher): ?>
   <label>Schedule time (<?= cms_e($settings['timezone']) ?>)<input type="datetime-local" name="published_at" value="<?= cms_e($error ? cms_input('published_at', $_POST) : ($row['published_at'] ? cms_display_time($row['published_at'], 'Y-m-d\TH:i') : '')) ?>"></label>
   <fieldset class="work-stack"><legend>Display preferences</legend>
    <?php foreach (['is_featured'=>'Feature in Newsroom','show_on_homepage'=>'Homepage slideshow','show_in_action'=>'YMR in Action'] as $key=>$label): ?>
        <label class="work-check work-switch"><input type="checkbox" role="switch" name="<?= $key ?>" <?= $row[$key] ? 'checked' : '' ?>><?= $label ?></label>
    <?php endforeach; ?>
    <label>Display order <input type="number" name="display_order" min="0" max="100000" value="<?= (int) $row['display_order'] ?>"></label>
   </fieldset>
  <?php endif; ?>
  <div class="work-actions">
   <button class="work-btn work-primary" name="intent" value="save">Save</button>
   <?php if ($publisher || $row['status'] === 'draft'): ?><button class="work-btn" name="intent" value="draft" <?= $row['status'] === 'draft' ? '' : 'data-confirm="Return this article to draft?"' ?>>Save as draft</button><?php endif; ?>
   <button class="work-btn" name="intent" value="preview">Preview</button>
   <?php if ($publisher): ?>
    <button class="work-btn" name="intent" value="publish" data-confirm="Publish this article now?">Publish now</button>
    <button class="work-btn" name="intent" value="schedule" data-confirm="Schedule this article for publication?">Schedule</button>
   <?php endif; ?>
  </div>
  <p class="cms-empty" data-autosave-status role="status"></p>
 </section>
</form>
<dialog class="work-dialog" data-media-dialog>
 <div class="work-title"><h2>Choose an image</h2><button class="work-btn" type="button" data-media-close>Close</button></div>
 <label>Search images <input type="search" data-media-search></label>
 <label>Upload images <input type="file" data-media-upload accept="image/jpeg,image/png,image/webp" multiple></label>
 <p class="cms-empty" data-media-message role="status"></p><div class="work-media-grid" data-media-items></div>
 <div class="work-actions"><button class="work-btn" type="button" data-media-prev>Previous</button><button class="work-btn" type="button" data-media-next>Next</button></div>
</dialog>
<?php cms_end_page(); ?>
