<?php
require_once __DIR__ . '/includes/media.php';
adm_start_session();
$user = adm_require('media');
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
$manager = adm_can($user, 'publish');
$picker = isset($_GET['picker']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    adm_check_csrf();
    $action = cms_input('action', $_POST);
    if ($action === 'upload') {
        $files = $_FILES['images'] ?? [];
        $names = $files['name'] ?? [];
        $uploaded = [];
        $errors = [];
        if (!is_array($names) || !$names || count($names) > 20) $errors[] = 'Select between one and twenty images per upload.';
        else foreach ($names as $index => $name) {
            try {
                $uploaded[] = cms_media_upload(array_map(static fn($column) => $column[$index] ?? null, $files), $user);
            } catch (DomainException $error) {
                $errors[] = $error->getMessage();
            } catch (Throwable) {
                $errors[] = 'An image could not be saved.';
            }
        }
        $message = count($uploaded) . ' image(s) uploaded.' . ($errors ? ' ' . implode(' ', array_unique($errors)) : '');
        if ($picker || isset($_POST['json'])) {
            header('Content-Type: application/json');
            http_response_code($uploaded ? 200 : 422);
            echo json_encode(['message'=>$message,'ids'=>$uploaded]);
            exit;
        }
        cms_flash($message, (bool) $errors);
        adm_redirect('media.php');
    }
    if (!$manager) adm_abort(403, 'Media changes require administrator permission.');
    $id = cms_id($_POST['id'] ?? null);
    try {
        if ($action === 'remove') {
            $selected = $_POST['selected'] ?? [];
            $ids = $id ? [$id] : (is_array($selected) ? array_values(array_filter(array_unique(array_map('cms_id', $selected)))) : []);
            if (!$ids || count($ids) > 100) throw new DomainException('Select images to remove.');
            cms_media_remove($ids, $user);
            cms_flash('The images were removed from the library.');
            adm_redirect('media.php');
        }
        if ($action !== 'metadata' || !$id) throw new DomainException('Unknown media action.');
        $alt = cms_input('alt_text', $_POST);
        $credit = cms_input('credit', $_POST);
        $caption = cms_input('caption', $_POST);
        if (mb_strlen($alt) > 255 || mb_strlen($credit) > 255 || mb_strlen($caption) > 5000) throw new DomainException('Image metadata exceeds its field limit.');
        cms_transaction(function (PDO $db) use ($id, $user, $alt, $credit, $caption): void {
            $statement = $db->prepare('SELECT id FROM cms_media WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
            $statement->execute([$id]);
            if (!$statement->fetchColumn()) throw new DomainException('This image is unavailable.');
            $db->prepare('UPDATE cms_media SET alt_text = ?, credit = ?, caption = ? WHERE id = ?')->execute([$alt, $credit ?: null, $caption ?: null, $id]);
            adm_log($db, (int) $user['id'], 'media_updated', 'media', $id);
        });
        cms_flash('Image details saved.');
    } catch (DomainException $error) {
        cms_flash($error->getMessage(), true);
    } catch (RuntimeException) {
        cms_flash('The media change could not be saved.', true);
    }
    adm_redirect('media.php' . ($id ? '?id=' . $id : ''));
}

$search = mb_substr(cms_input('q', $_GET), 0, 150);
$from = cms_input('from', $_GET);
$to = cms_input('to', $_GET);
$sort = cms_input('sort', $_GET);
$orders = ['date'=>'created_at DESC, id DESC','name'=>'original_filename, id','size'=>'file_size DESC, id DESC'];
$order = $orders[$sort] ?? $orders['date'];
$view = cms_input('view', $_GET) === 'list' ? 'list' : 'grid';
$where = ['deleted_at IS NULL'];
$args = [];
if ($search !== '') {
    $where[] = '(LOCATE(?, original_filename) > 0 OR LOCATE(?, alt_text) > 0)';
    array_push($args, $search, $search);
}
if ($date = cms_date_input($from, 'Y-m-d')) {
    $where[] = 'created_at >= ?';
    $args[] = $date->format('Y-m-d H:i:s');
}
if (cms_date_input($to, 'Y-m-d')) {
    $end = (new DateTimeImmutable($to, new DateTimeZone(cms_settings()['timezone'])))->modify('+1 day')->setTimezone(new DateTimeZone('Asia/Kolkata'));
    $where[] = 'created_at < ?';
    $args[] = $end->format('Y-m-d H:i:s');
}
$condition = implode(' AND ', $where);
$statement = $db->prepare("SELECT COUNT(*) FROM cms_media WHERE $condition");
$statement->execute($args);
$total = (int) $statement->fetchColumn();
[$page,$last,$offset] = cms_paging($total, 24);
$statement = $db->prepare("SELECT * FROM cms_media WHERE $condition ORDER BY $order LIMIT 24 OFFSET $offset");
$statement->execute($args);
$media = $statement->fetchAll();
if ($picker) {
    header('Content-Type: application/json');
    echo json_encode(['items'=>array_map(static fn(array $row): array => [
        'id'=>(int) $row['id'],'name'=>$row['original_filename'],'alt'=>$row['alt_text'],
        'path'=>cms_image_path($row['file_path']),'thumb'=>cms_media_variant($row, 'thumb'),
    ], $media), 'page'=>$page,'pages'=>$last], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
$chosen = null;
if ($id = cms_id($_GET['id'] ?? null)) {
    $statement = $db->prepare('SELECT * FROM cms_media WHERE id = ? AND deleted_at IS NULL');
    $statement->execute([$id]);
    $chosen = $statement->fetch();
    if (!$chosen) adm_abort(404, 'Image unavailable.');
    [$references, $savedReferences] = cms_media_usage($db, $chosen);
    $width = $chosen['width']; $height = $chosen['height'];
    $original = cms_image_path($chosen['file_path']);
    if (!$width && $original && ($info = @getimagesize(__DIR__ . '/../' . $original))) [$width,$height] = $info;
}
cms_begin_page('Media Library', $user);
?>
<header class="work-title"><div><h1>Media Library</h1><p>Website photography</p></div><a class="work-btn work-primary" href="#upload">Upload media</a></header>
<?php if ($chosen): ?>
<section class="cms-panel work-editor-grid">
 <div><h2><?= cms_e($chosen['original_filename']) ?></h2>
  <?php if ($original): ?><a href="../<?= cms_e($original) ?>" target="_blank" rel="noopener"><img class="work-cover" src="../<?= cms_e(cms_media_variant($chosen,'hero')) ?>" alt="<?= cms_e($chosen['alt_text']) ?>"></a>
   <button class="work-btn" type="button" data-copy="../<?= cms_e($original) ?>">Copy image URL</button><?php endif; ?>
  <p class="cms-empty"><?= cms_e($chosen['mime_type']) ?> · <?= number_format($chosen['file_size'] / 1024) ?> KB · <?= $width ? "$width × $height px" : 'Dimensions unavailable' ?> · <?= cms_e(cms_display_time($chosen['created_at'])) ?></p>
  <h3>Usage</h3>
  <?php if (!$references && !$savedReferences): ?><p class="cms-empty">No CMS references.</p><?php endif; ?>
  <ul><?php foreach ($references as $reference): ?>
   <li><?php if ($manager || ((int) $reference['owner_id'] === (int) $user['id'] && $reference['status'] === 'draft')): ?><a href="article-edit.php?id=<?= $reference['id'] ?>"><?= cms_e($reference['title']) ?></a><?php else: ?>Restricted article<?php endif; ?></li>
  <?php endforeach; ?></ul>
  <?php if ($savedReferences): ?><p class="cms-empty"><?= $savedReferences ?> saved version(s) reference this image.</p><?php endif; ?>
 </div>
 <form method="post" class="work-stack">
  <?php cms_csrf_field(); ?><input type="hidden" name="id" value="<?= (int) $chosen['id'] ?>">
  <label>Alternative text <input name="alt_text" maxlength="255" value="<?= cms_e($chosen['alt_text']) ?>" <?= $manager ? '' : 'readonly' ?>></label>
  <label>Caption <textarea name="caption" maxlength="5000" <?= $manager ? '' : 'readonly' ?>><?= cms_e($chosen['caption'] ?? '') ?></textarea></label>
  <label>Image credit <input name="credit" maxlength="255" value="<?= cms_e($chosen['credit'] ?? '') ?>" <?= $manager ? '' : 'readonly' ?>></label>
  <?php if ($manager): ?><div class="work-actions"><button class="work-btn work-primary" name="action" value="metadata">Save details</button>
  <?php if (!$references && !$savedReferences && str_starts_with($chosen['file_path'], 'assets/uploads/news/')): ?><button class="work-btn" name="action" value="remove" data-confirm="Remove this unused image from the library?">Remove</button><?php endif; ?></div><?php endif; ?>
 </form>
</section>
<?php endif; ?>
<form id="upload" class="cms-panel work-drop" method="post" enctype="multipart/form-data" data-upload-form>
 <?php cms_csrf_field(); ?><input type="hidden" name="action" value="upload">
 <label>Drop images here or choose files<input name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required></label>
 <small>JPG, PNG and WebP · <?= round(cms_upload_limit()/1048576, 1) ?> MB per image</small>
 <button class="work-btn" type="submit">Upload images</button><progress max="100" value="0" hidden></progress><span data-upload-result role="status"></span>
</form>
<form class="work-filters" method="get">
 <input type="hidden" name="view" value="<?= $view ?>">
 <label>Search<input type="search" name="q" placeholder="Filename or alt text" value="<?= cms_e($search) ?>"></label>
 <label>Uploaded from<input type="date" name="from" value="<?= cms_e($from) ?>"></label>
 <label>Uploaded to<input type="date" name="to" value="<?= cms_e($to) ?>"></label>
 <label>Sort<select name="sort"><?php foreach (['date'=>'Newest','name'=>'Filename','size'=>'File size'] as $key=>$label): ?><option value="<?= $key ?>" <?= $key === $sort ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
 <button class="work-btn">Filter</button><a href="media.php">Clear filters</a>
 <a class="work-btn" href="<?= cms_e(cms_query_link(['view'=>$view==='grid'?'list':'grid'])) ?>"><?= $view==='grid'?'List view':'Grid view' ?></a>
</form>
<form method="post" class="cms-panel">
 <?php cms_csrf_field(); ?>
 <?php if ($manager && $media): ?><div class="work-bulk"><label><input type="checkbox" data-select-all> Select visible images</label><button class="work-btn" name="action" value="remove" data-confirm="Remove the selected unused images from the library?">Remove selected</button></div><?php endif; ?>
 <?php if (!$media): ?><p class="cms-empty">No images match your filters.</p><?php endif; ?>
 <div class="<?= $view==='grid'?'work-media-grid':'work-media-list' ?>">
  <?php foreach ($media as $row): ?><div class="work-media-item">
   <a href="<?= cms_e(cms_query_link(['id'=>$row['id']])) ?>"><img src="../<?= cms_e(cms_media_variant($row,'thumb')) ?>" alt="<?= cms_e($row['alt_text']) ?>" loading="lazy"><span><?= cms_e($row['original_filename']) ?> <small><?= number_format($row['file_size']/1024) ?> KB</small></span></a>
   <?php if ($manager && str_starts_with($row['file_path'],'assets/uploads/news/')): ?><label><input type="checkbox" name="selected[]" value="<?= $row['id'] ?>"> Select</label><?php endif; ?>
  </div><?php endforeach; ?>
 </div>
 <?php cms_pager($page,$last,$total); ?>
</form>
<?php cms_end_page(); ?>
