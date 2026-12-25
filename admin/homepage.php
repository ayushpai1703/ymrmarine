<?php
require_once __DIR__ . '/includes/articles.php';

adm_start_session();
$user = adm_require('publish');
$hpHelper = dirname(__DIR__) . '/includes/homepage-cms.php';
if (!is_file($hpHelper)) {
    $hpHelper = dirname(__DIR__) . '/website-v2/includes/homepage-cms.php';
}
if (!is_file($hpHelper)) {
    adm_abort(503, 'Homepage Management needs includes/homepage-cms.php in the project root or website-v2.');
}
require_once $hpHelper;
$db = cms_db();
$tab = cms_input('section', $_GET);
if (!isset(HP_SECTIONS[$tab])) $tab = 'slideshow';
$section = HP_SECTIONS[$tab];
$flag = $section['flag'];
$position = $section['position'];
$order = hp_order($section);
$pageUrl = 'homepage.php?section=' . $tab;
$fingerprint = static fn(array $ids): string => hash('sha256', implode(',', $ids));
$eligible = static fn(array $row): bool => (bool) $row['category_active']
    && in_array($row['category_slug'], NR_COMPANY_CATEGORIES, true) && $row['status'] !== 'archived';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    adm_check_csrf();
    try {
        $values = json_decode(cms_input('article_order', $_POST), true);
        if (!is_array($values) || !array_is_list($values)) throw new DomainException('The submitted article order was invalid.');
        $ids = array_map('cms_id', $values);
        if (in_array(0, $ids, true) || count(array_unique($ids)) !== count($ids)) {
            throw new DomainException('Each selected article must appear once.');
        }
        $changed = cms_transaction(function (PDO $db) use ($ids, $position, $flag, $order, $fingerprint, $eligible, $user, $tab): bool {
            $include = $ids ? ' OR a.id IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')' : '';
            $query = $db->prepare("SELECT a.*, c.slug AS category_slug, c.is_active AS category_active
                FROM cms_articles a JOIN cms_categories c ON c.id = a.category_id
                WHERE a.$flag = 1$include ORDER BY $order FOR UPDATE");
            $query->execute($ids);
            $rows = [];
            $saved = [];
            foreach ($query->fetchAll() as $row) {
                $id = (int) $row['id'];
                $rows[$id] = $row;
                if ($row[$flag]) $saved[] = $id;
            }
            if (!hash_equals($fingerprint($saved), cms_input('snapshot', $_POST))) {
                throw new DomainException('This section changed while the page was open. Review the current order and try again.');
            }
            foreach ($ids as $id) {
                if (!isset($rows[$id]) || (!$rows[$id][$flag] && !$eligible($rows[$id]))) {
                    throw new DomainException('A selected article is no longer available to add.');
                }
            }
            $positions = array_flip($ids);
            $update = $db->prepare("UPDATE cms_articles SET $flag = ?, $position = ?,
                edit_version = edit_version + ?, updated_at = IF(? = 1, CURRENT_TIMESTAMP, updated_at) WHERE id = ?");
            $changed = false;
            foreach ($rows as $id => $row) {
                $selected = isset($positions[$id]);
                $rank = $selected ? $positions[$id] + 1 : null;
                $previousRank = $row[$position] === null ? null : (int) $row[$position];
                $toggle = (int) ((bool) $row[$flag] !== $selected);
                if (!$toggle && $rank === $previousRank) continue;
                if ($toggle) cms_article_revision($db, $row, $user);
                $update->execute([(int) $selected, $rank, $toggle, $toggle, $id]);
                $changed = true;
            }
            if ($changed) adm_log($db, (int) $user['id'], $tab === 'slideshow' ? 'homepage_slideshow_updated' : 'homepage_in_action_updated', 'homepage');
            return $changed;
        });
        cms_flash($changed ? 'Homepage selection and order saved.' : 'The homepage selection is already up to date.');
    } catch (DomainException $error) {
        cms_flash($error->getMessage(), true);
    } catch (RuntimeException) {
        cms_flash('The homepage section could not be saved. Try reloading it.', true);
    }
    adm_redirect($pageUrl);
}

$public = NR_PUBLIC_ARTICLE;
$rows = $db->query("SELECT a.id, a.title, a.status, a.$flag AS selected,
    c.name AS category_name, c.slug AS category_slug, c.is_active AS category_active,
    ($public) AS public_now, m.file_path, m.variants
    FROM cms_articles a JOIN cms_categories c ON c.id = a.category_id
    LEFT JOIN cms_media m ON m.id = a.featured_image_id AND m.deleted_at IS NULL
    ORDER BY $order")->fetchAll();
$selected = array_values(array_filter($rows, static fn(array $row): bool => (bool) $row['selected']));
$choices = array_values(array_filter($rows, $eligible));
usort($choices, static fn(array $left, array $right): int => strcasecmp($left['title'], $right['title']));
$ids = array_map('intval', array_column($selected, 'id'));
$status = static function (array $row) use ($eligible): string {
    if ($row['status'] === 'archived') return 'Archived';
    if (!$eligible($row)) return 'Outside the public Newsroom';
    if ($row['public_now']) return 'Published';
    return $row['status'] === 'draft' ? 'Draft' : 'Awaiting publication';
};

cms_begin_page('Homepage Management', $user);
?>
<header class="work-title">
    <div><h1>Homepage Management</h1><p>Choose which articles appear in each homepage section and set their order.</p></div>
    <a class="work-btn" href="../index.php#<?= cms_e($section['anchor']) ?>" target="_blank" rel="noopener">Preview live section ↗</a>
</header>
<nav class="work-home-tabs" aria-label="Homepage sections">
    <?php foreach (HP_SECTIONS as $key => $item): ?>
        <a class="work-btn<?= $key === $tab ? ' work-primary' : '' ?>" href="homepage.php?section=<?= cms_e($key) ?>"<?= $key === $tab ? ' aria-current="page"' : '' ?>><?= cms_e($item['label']) ?></a>
    <?php endforeach; ?>
</nav>
<form method="post" class="cms-panel work-home-editor" data-homepage-form>
    <?php cms_csrf_field(); ?>
    <input type="hidden" name="snapshot" value="<?= cms_e($fingerprint($ids)) ?>">
    <input type="hidden" name="article_order" value="<?= cms_e(json_encode($ids, JSON_THROW_ON_ERROR)) ?>">
    <h2><?= cms_e($section['label']) ?></h2>
    <?php if ($tab === 'in-action'): ?>
        <p class="cms-empty">The first three eligible selections appear here, with the first as the large story. With no selections, the latest published Newsroom stories fill the section. Illustrative previews fill any remaining slots.</p>
    <?php else: ?>
        <p class="cms-empty">Published stories appear in this order. Drafts and future publications stay hidden until they become public.</p>
    <?php endif; ?>
    <noscript><p class="cms-empty">Enable JavaScript to change the selection or order.</p></noscript>
    <div class="work-home-picker work-actions">
        <label for="homepage-picker">Choose an existing article</label>
        <select id="homepage-picker" data-homepage-picker>
            <option value="">Select article</option>
            <?php foreach ($choices as $row): ?>
                <option value="<?= (int) $row['id'] ?>" data-title="<?= cms_e($row['title']) ?>" data-meta="<?= cms_e($row['category_name'] . ' · ' . $status($row)) ?>" data-image="<?= cms_e(nr_image($row, 'thumb')) ?>"><?= cms_e($row['title'] . ' · ' . $status($row)) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="work-btn" type="button" data-homepage-add disabled>Add article</button>
        <button class="work-btn" type="button" data-homepage-cancel hidden>Cancel replacement</button>
    </div>
    <p class="cms-empty" data-homepage-empty<?= $selected ? ' hidden' : '' ?>>No articles selected for this section.</p>
    <ol class="work-home-list" data-homepage-list>
        <?php foreach ($selected as $row): ?>
            <li class="work-home-row" data-article-id="<?= (int) $row['id'] ?>">
                <span data-drag-handle draggable="true" aria-hidden="true">⋮⋮</span>
                <img class="work-home-thumb" src="../<?= cms_e(nr_image($row, 'thumb')) ?>" width="68" height="48" alt="" loading="lazy">
                <div><strong data-homepage-title><?= cms_e($row['title']) ?></strong><small data-homepage-meta><?= cms_e($row['category_name'] . ' · ' . $status($row)) ?></small></div>
                <div class="work-actions work-home-actions">
                    <a class="work-btn" href="article-preview.php?id=<?= (int) $row['id'] ?>" data-homepage-preview target="_blank" rel="noopener">Preview</a>
                    <button class="work-btn" type="button" data-homepage-action="up" aria-label="Move up">↑</button>
                    <button class="work-btn" type="button" data-homepage-action="down" aria-label="Move down">↓</button>
                    <button class="work-btn" type="button" data-homepage-action="replace">Replace</button>
                    <button class="work-btn" type="button" data-homepage-action="remove">Remove</button>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
    <div class="work-actions"><button class="work-btn work-primary" type="submit">Save section</button><p class="cms-empty" data-homepage-status role="status"></p></div>
</form>
<template id="homepage-row-template">
    <li class="work-home-row">
        <span data-drag-handle draggable="true" aria-hidden="true">⋮⋮</span>
        <img class="work-home-thumb" width="68" height="48" alt="" loading="lazy">
        <div><strong data-homepage-title></strong><small data-homepage-meta></small></div>
        <div class="work-actions work-home-actions">
            <a class="work-btn" data-homepage-preview target="_blank" rel="noopener">Preview</a>
            <button class="work-btn" type="button" data-homepage-action="up" aria-label="Move up">↑</button>
            <button class="work-btn" type="button" data-homepage-action="down" aria-label="Move down">↓</button>
            <button class="work-btn" type="button" data-homepage-action="replace">Replace</button>
            <button class="work-btn" type="button" data-homepage-action="remove">Remove</button>
        </div>
    </li>
</template>
<script defer src="assets/news/homepage-management.js"></script>
<?php cms_end_page(); ?>
