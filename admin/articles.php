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
if (is_file(__DIR__ . '/../article.php') && is_file(__DIR__ . '/../includes/newsroom-repository.php')) {
    require_once __DIR__ . '/../includes/newsroom-repository.php';
}
$db = cms_db();
$publisher = adm_can($user, 'publish');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    adm_check_csrf();
    $single = explode(':', cms_input('single', $_POST), 2);
    $actions = ['publish', 'archive', 'restore', 'unpublish', 'duplicate'];
    $action = count($single) === 2 ? $single[0] : cms_input('bulk', $_POST);
    $selected = $_POST['selected'] ?? [];
    $ids = count($single) === 2 ? [cms_id($single[1])] : (is_array($selected) ? array_unique(array_map('cms_id', $selected)) : []);
    $ids = array_values(array_filter($ids));
    try {
        if (!$ids || count($ids) > 100 || !in_array($action, $actions, true) || (count($single) !== 2 && !in_array($action, ['publish','archive','restore'], true))) {
            throw new DomainException('Choose articles and a valid action.');
        }
        $newId = cms_article_action($ids, $user, $action);
        cms_flash($newId ? 'Draft copy created.' : 'Article status updated.');
        if ($newId) adm_redirect('article-edit.php?id=' . $newId);
    } catch (DomainException $error) {
        cms_flash($error->getMessage(), true);
    } catch (RuntimeException) {
        cms_flash('The article action could not be saved. Try again.', true);
    }
    adm_redirect('articles.php');
}

$categories = $db->query('SELECT id, name FROM cms_categories ORDER BY display_order, id')->fetchAll(PDO::FETCH_KEY_PAIR);
$status = cms_input('status', $_GET);
$category = cms_id($_GET['category'] ?? null);
$search = mb_substr(cms_input('q', $_GET), 0, 150);
$from = cms_input('from', $_GET);
$to = cms_input('to', $_GET);
$size = cms_id($_GET['size'] ?? cms_settings()['articles_per_page']);
if (!in_array($size, CMS_PAGE_SIZES, true)) $size = 25;
$sorts = ['title'=>'a.title','category'=>'c.name','author'=>'a.author_name','status'=>'effective_status','date'=>'a.published_at','modified'=>'a.updated_at','featured'=>'a.is_featured','home'=>'a.show_on_homepage'];
$sort = cms_input('sort', $_GET);
$order = cms_input('dir', $_GET) === 'asc' ? 'ASC' : 'DESC';
$column = $sorts[$sort] ?? $sorts['modified'];
$where = [];
$args = [];
if (!$publisher) {
    $where[] = "a.owner_id = ? AND a.status = 'draft'";
    $args[] = $user['id'];
}
if (isset(CMS_STATUSES[$status])) {
    $where[] = '(' . CMS_EFFECTIVE_STATUS . ') = ?';
    $args[] = $status;
}
if ($category && isset($categories[$category])) {
    $where[] = 'a.category_id = ?';
    $args[] = $category;
}
if ($search !== '') {
    $where[] = '(LOCATE(?, a.title) > 0 OR LOCATE(?, a.author_name) > 0 OR LOCATE(?, a.summary) > 0)';
    array_push($args, $search, $search, $search);
}
if ($date = cms_date_input($from, 'Y-m-d')) {
    $where[] = 'a.published_at >= ?';
    $args[] = $date->format('Y-m-d H:i:s');
}
if (cms_date_input($to, 'Y-m-d')) {
    $end = (new DateTimeImmutable($to, new DateTimeZone(cms_settings()['timezone'])))->modify('+1 day')->setTimezone(new DateTimeZone('Asia/Kolkata'));
    $where[] = 'a.published_at < ?';
    $args[] = $end->format('Y-m-d H:i:s');
}
$fromSql = ' FROM cms_articles a JOIN cms_categories c ON c.id = a.category_id LEFT JOIN cms_media m ON m.id = a.featured_image_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
$count = $db->prepare('SELECT COUNT(*)' . $fromSql);
$count->execute($args);
$total = (int) $count->fetchColumn();
[$page, $last, $offset] = cms_paging($total, $size);
$query = $db->prepare('SELECT a.*, c.slug AS category_slug, c.is_active AS category_active, c.name AS category_name, m.file_path, ' . CMS_EFFECTIVE_STATUS . " AS effective_status $fromSql ORDER BY $column $order, a.id DESC LIMIT $size OFFSET $offset");
$query->execute($args);
$rows = $query->fetchAll();
cms_begin_page('Articles', $user);
?>
<header class="work-title"><div><h1>Articles</h1><p>News &amp; Insights</p></div><a class="work-btn work-primary" href="article-edit.php">Create article</a></header>
<form class="work-filters" method="get">
 <label>Search<input type="search" name="q" value="<?= cms_e($search) ?>" placeholder="Title, author or summary"></label>
 <label>Category<select name="category"><option value="">All categories</option><?php foreach ($categories as $key => $label): ?><option value="<?= $key ?>" <?= $category === (int) $key ? 'selected' : '' ?>><?= cms_e($label) ?></option><?php endforeach; ?></select></label>
 <label>Status<select name="status"><option value="">All statuses</option><?php foreach ($publisher ? CMS_STATUSES : ['draft'=>'Draft'] as $key => $label): ?><option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
 <label>Published from<input type="date" name="from" value="<?= cms_e($from) ?>"></label><label>Published to<input type="date" name="to" value="<?= cms_e($to) ?>"></label>
 <label>Per page<select name="size"><?php foreach (CMS_PAGE_SIZES as $option): ?><option <?= $size === $option ? 'selected' : '' ?>><?= $option ?></option><?php endforeach; ?></select></label>
 <button class="work-btn">Filter</button><a href="articles.php">Clear filters</a>
</form>
<form method="post" class="cms-panel work-table-panel">
 <?php cms_csrf_field(); ?>
 <?php if ($publisher && $rows): ?><div class="work-bulk"><label for="article-bulk">Selected articles</label><select name="bulk" id="article-bulk"><option value="">Choose an action</option><option value="publish">Publish</option><option value="archive">Archive</option><option value="restore">Restore as draft</option></select><button class="work-btn" data-confirm="Apply this action to all selected articles?">Apply</button></div><?php endif; ?>
 <?php if (!$rows): ?><p class="cms-empty">No articles match your filters.</p><?php else: ?>
 <div class="work-table-scroll"><table class="work-table">
  <thead><tr><?php if ($publisher): ?><th><input type="checkbox" data-select-all aria-label="Select all visible articles"></th><?php endif; ?>
  <?php foreach (['title'=>'Article','category'=>'Category','author'=>'Author','status'=>'Status','date'=>'Publication','modified'=>'Modified','featured'=>'Featured','home'=>'Homepage'] as $key=>$label): ?>
   <th aria-sort="<?= $sort === $key ? ($order === 'ASC' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= cms_e(cms_query_link(['sort'=>$key,'dir'=>$sort === $key && $order === 'ASC' ? 'desc' : 'asc','page'=>1])) ?>"><?= $label ?></a></th>
  <?php endforeach; ?><th>Actions</th></tr></thead>
  <tbody><?php foreach ($rows as $row): $id = (int) $row['id']; $state = $row['effective_status']; ?>
   <tr>
    <?php if ($publisher): ?><td><input type="checkbox" name="selected[]" value="<?= $id ?>" aria-label="Select <?= cms_e($row['title']) ?>"></td><?php endif; ?>
    <td><a class="work-title-cell" href="article-edit.php?id=<?= $id ?>"><img src="../<?= cms_e(cms_image_path($row['file_path'] ?? '') ?? CMS_IMAGE_FALLBACK) ?>" alt="" width="57" height="40" loading="lazy"><?= cms_e($row['title']) ?></a></td>
    <td><?= cms_e($row['category_name']) ?></td><td><?= cms_e($row['author_name'] ?: '—') ?></td>
    <td><span class="cms-status" data-status="<?= cms_e($state) ?>"><?= CMS_STATUSES[$state] ?></span></td>
    <td><?= cms_e(cms_display_time($row['published_at'])) ?></td><td><?= cms_e(cms_display_time($row['updated_at'])) ?></td>
    <td><?= $row['is_featured'] ? 'Yes' : '—' ?></td><td><?= $row['show_on_homepage'] ? 'Yes' : '—' ?></td>
    <td><details class="work-menu"><summary>Actions</summary><div>
      <?php if (defined('NR_COMPANY_CATEGORIES') && $state === 'published' && $row['category_active'] && in_array($row['category_slug'], NR_COMPANY_CATEGORIES, true)): ?><a href="../article.php?slug=<?= rawurlencode($row['slug']) ?>">View live</a><?php endif; ?>
      <a href="article-preview.php?id=<?= $id ?>">Preview</a><a href="article-edit.php?id=<?= $id ?>">Edit</a>
      <button name="single" value="duplicate:<?= $id ?>">Duplicate as draft</button>
      <?php if ($publisher): ?>
        <?php if ($state === 'archived'): ?><button name="single" value="restore:<?= $id ?>" data-confirm="Restore this article as a draft?">Restore as draft</button>
        <?php else: ?>
          <?php if ($state !== 'published'): ?><button name="single" value="publish:<?= $id ?>" data-confirm="Publish this article now?">Publish</button><?php endif; ?>
          <?php if (in_array($state, ['published','scheduled'], true)): ?><button name="single" value="unpublish:<?= $id ?>" data-confirm="Return this article to draft?">Unpublish</button><?php endif; ?>
          <a href="article-edit.php?id=<?= $id ?>#publication">Schedule</a>
          <button name="single" value="archive:<?= $id ?>" data-confirm="Archive this article?">Archive</button>
        <?php endif; ?>
      <?php endif; ?>
    </div></details></td>
   </tr>
  <?php endforeach; ?></tbody>
 </table></div>
 <?php endif; ?>
 <?php cms_pager($page, $last, $total); ?>
</form>
<?php cms_end_page(); ?>
