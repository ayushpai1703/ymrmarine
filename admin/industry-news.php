<?php

require_once __DIR__ . '/includes/workflow.php';

adm_start_session();
$user = adm_require('publish');
require_once __DIR__ . '/includes/industry-news.php';
$dashboardPath = is_file(__DIR__ . '/../maritime-industry-news.php') ? '../maritime-industry-news.php'
    : (is_file(__DIR__ . '/../website-v2/maritime-industry-news.php') ? '../website-v2/maritime-industry-news.php' : null);
$db = cms_db();
$canManageSources = adm_can($user, 'settings');
$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
try {
    foreach (['cms_industry_sources', 'cms_industry_articles', 'cms_industry_fetch_log'] as $table) {
        $db->query("SELECT id FROM $table WHERE 1 = 0");
    }
} catch (PDOException $error) {
    http_response_code(503);
    cms_begin_page('Maritime Industry News', $user);
    ?>
    <header class="work-title"><div><h1>Maritime Industry News</h1></div></header>
    <p class="work-toast is-error" role="status"><?= $error->getCode() === '42S02'
        ? 'Apply website CMS migration 006 before managing the Industry News sources and articles.'
        : 'Industry News management is temporarily unavailable.' ?></p>
    <?php
    cms_end_page();
    exit;
}

$tab = cms_input('view', $_GET) === 'sources' ? 'sources' : 'articles';
$id = cms_id($_GET['id'] ?? null);
$errorMessage = '';
$formInput = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    adm_check_csrf();
    $action = cms_input('action', $_POST);
    $id = cms_id($_POST['id'] ?? null);
    $tab = in_array($action, ['save-source', 'refresh', 'fetch-one'], true) ? 'sources' : 'articles';
    try {
        if ($action === 'save-source') {
            if (!$canManageSources) {
                adm_abort(403, 'Source configuration requires Super Admin access.');
            }
            $id = cms_transaction(static function (PDO $database) use ($id, $user): int {
                $existing = [];
                if ($id) {
                    $row = $database->prepare('SELECT * FROM cms_industry_sources WHERE id = ? FOR UPDATE');
                    $row->execute([$id]);
                    $existing = $row->fetch();
                    if (!$existing) {
                        throw new DomainException('That source is unavailable.');
                    }
                }
                $input = $existing ? ['slug' => $existing['slug']] + $_POST : $_POST;
                $sourceId = mn_save_source($database, mn_source_values($input), $existing);
                adm_log($database, (int) $user['id'], $id ? 'industry_source_updated' : 'industry_source_created', 'industry_source', $sourceId);
                return $sourceId;
            });
            cms_flash('Source saved.');
        } elseif ($action === 'fetch-one') {
            if (!$canManageSources) {
                adm_abort(403, 'Only a Super Admin can run collection.');
            }
            $id = 0;
            try {
                $ready = (int) $db->query("SELECT COUNT(*) FROM cms_industry_sources
                    WHERE state='active' AND feed_url IS NOT NULL")->fetchColumn();
                if (!$ready) {
                    cms_flash('Activate an approved source with a feed URL first.', true);
                } else {
                    adm_log($db, (int)$user['id'], 'industry_fetch_requested', 'industry_source', null);
                    $batch = mn_run_due($db, 1);
                    if (!$batch) {
                        cms_flash('No feeds are due yet, or collection is already running. Check the next fetch time.');
                    } else {
                        $run = reset($batch);
                        cms_flash(sprintf('%s — %s. Received %d items, added %d. See Articles for review or open the source for its log.',
                            array_key_first($batch), $run['outcome'], $run['received'], $run['inserted']));
                    }
                }
            } catch (Throwable $failure) {
                error_log('Industry collection failed: '.get_class($failure).' in '.basename($failure->getFile()).':'.$failure->getLine().' code '.$failure->getCode());
                cms_flash('Collection failed. Check the Cloud Run PHP logs and feed dependencies.', true);
            }
        } elseif ($action === 'refresh') {
            cms_transaction(static function (PDO $database) use ($id, $user): void {
                $selection = $id ? ' AND id = ?' : '';
                $query = $database->prepare("UPDATE cms_industry_sources SET requested_at = COALESCE(requested_at, UTC_TIMESTAMP())
                    WHERE state = 'active' AND feed_url IS NOT NULL$selection");
                $query->execute($id ? [$id] : []);
                adm_log($database, (int) $user['id'], 'industry_refresh_queued', 'industry_source', $id ?: null);
            });
            cms_flash('Refresh requested. The worker will pick up eligible sources after their polling or retry window.');
        } elseif ($action === 'save-article' && $id) {
            cms_transaction(static function (PDO $database) use ($id, $user): void {
                $row = $database->prepare('SELECT id FROM cms_industry_articles WHERE id = ? FOR UPDATE');
                $row->execute([$id]);
                if (!$row->fetchColumn()) {
                    throw new DomainException('That article is unavailable.');
                }
                $database->prepare('UPDATE cms_industry_articles SET status=?, featured=?, editor_score=?, editor_summary=?,
                    editorial_category=?, editorial_region=? WHERE id=?')->execute([...mn_editorial_values($_POST), $id]);
                adm_log($database, (int) $user['id'], 'industry_article_reviewed', 'industry_article', $id);
            });
            cms_flash('Editorial changes saved.');
        } else {
            throw new DomainException('Choose a valid Industry News action.');
        }
        adm_redirect('industry-news.php?view=' . $tab . ($id ? '&id=' . $id : ''));
    } catch (DomainException $error) {
        $errorMessage = $error->getMessage();
        $formInput = $_POST;
    } catch (PDOException $error) {
        $errorMessage = $error->getCode() === '23000' ? 'The registry slug is already in use.' : 'The changes could not be saved.';
        $formInput = $_POST;
    }
}

$editing = [];
if ($id) {
    $table = $tab === 'sources' ? 'cms_industry_sources' : 'cms_industry_articles';
    $query = $db->prepare("SELECT * FROM $table WHERE id = ?");
    $query->execute([$id]);
    $editing = $query->fetch() ?: adm_abort(404, 'This item is unavailable.');
}
$addSource = $tab === 'sources' && $canManageSources && (isset($_GET['add']) || ($formInput && !$id && ($formInput['action'] ?? null) === 'save-source'));
$values = ($formInput ?? []) + $editing;
if ($formInput) {
    $checkbox = $tab === 'sources' ? 'review_first' : 'featured';
    $values[$checkbox] = $formInput[$checkbox] ?? 0;
}
$fieldValue = static function (array $values, string $name): string {
    $value = $values[$name] ?? '';
    return is_scalar($value) ? (string) $value : '';
};
$textInput = static function (string $name, string $label, array $values, string $type = 'text', string $attrs = '') use ($fieldValue): void {
    ?>
    <label><?= cms_e($label) ?><input name="<?= cms_e($name) ?>" type="<?= cms_e($type) ?>" value="<?= cms_e($fieldValue($values, $name)) ?>" <?= $attrs ?>></label>
    <?php
};
$selectInput = static function (string $name, string $label, array $choices, array $values) use ($fieldValue): void {
    ?>
    <label><?= cms_e($label) ?><select name="<?= cms_e($name) ?>">
      <?php foreach ($choices as $key => $choice): ?><option value="<?= cms_e($key) ?>"<?= (string) $key === $fieldValue($values, $name) ? ' selected' : '' ?>><?= cms_e($choice) ?></option><?php endforeach; ?>
    </select></label>
    <?php
};

cms_begin_page('Maritime Industry News', $user);
?>
<header class="work-title">
  <div><h1>Maritime Industry News</h1><p>Review coverage, feature stories and monitor publisher feeds.</p></div>
  <div class="work-actions"><?php if ($dashboardPath !== null): ?><a class="work-btn" href="<?= cms_e($dashboardPath) ?>">View news dashboard</a><?php endif; ?>
  <?php if ($tab === 'sources' && $canManageSources && !$addSource): ?><a class="work-btn work-primary" href="industry-news.php?view=sources&amp;add=1">Add source</a><?php endif; ?></div>
</header>
<nav class="work-actions" aria-label="Industry News management">
  <a class="work-btn<?= $tab === 'articles' ? ' work-primary' : '' ?>" href="industry-news.php"<?= $tab === 'articles' ? ' aria-current="page"' : '' ?>>Articles</a>
  <a class="work-btn<?= $tab === 'sources' ? ' work-primary' : '' ?>" href="industry-news.php?view=sources"<?= $tab === 'sources' ? ' aria-current="page"' : '' ?>>Sources &amp; health</a>
</nav>
<?php if ($errorMessage): ?><p class="work-toast is-error" role="alert"><?= cms_e($errorMessage) ?></p><?php endif; ?>

<?php if ($tab === 'articles' && $editing): ?>
  <?php
  $relatedQuery = $db->prepare('SELECT id, title, publisher, status FROM cms_industry_articles WHERE story_key = ? AND id <> ? ORDER BY published_at DESC LIMIT 15');
  $relatedQuery->execute([$editing['story_key'], $id]);
  $related = $relatedQuery->fetchAll();
  ?>
  <section class="cms-panel work-stack">
    <h2><?= cms_e($editing['title']) ?></h2>
    <p><?= cms_e($editing['publisher']) ?> · <?= cms_e($editing['published_at']) ?> UTC</p>
    <?php if (mn_https($editing['original_url'])): ?><p><a class="work-btn" href="<?= cms_e($editing['original_url']) ?>">Read original article ↗</a></p><?php endif; ?>
    <?php if ($editing['summary'] !== ''): ?><p><?= cms_e($editing['summary']) ?></p><?php endif; ?>
    <?php if ($related): ?>
      <details><summary>Overlapping coverage (<?= count($related) ?> shown)</summary><ul>
      <?php foreach ($related as $row): ?><li><a href="industry-news.php?id=<?= (int) $row['id'] ?>"><?= cms_e($row['publisher'] . ' · ' . $row['title']) ?></a> (<?= cms_e(MN_ARTICLE_STATES[$row['status']]) ?>)</li><?php endforeach; ?>
      </ul></details>
    <?php endif; ?>
    <form method="post" action="industry-news.php" class="work-stack">
      <?php cms_csrf_field(); ?><input type="hidden" name="action" value="save-article"><input type="hidden" name="id" value="<?= $id ?>">
      <div class="work-inline">
        <?php $selectInput('status', 'Visibility', MN_ARTICLE_STATES, $values);
        $selectInput('editorial_category', 'Category', ['' => 'Automatic · ' . MN_CATEGORIES[$editing['category']]] + MN_CATEGORIES, $values);
        $selectInput('editorial_region', 'Geography', ['' => 'Automatic · ' . MN_REGIONS[$editing['region']]] + MN_REGIONS, $values);
        $textInput('editor_score', 'Importance adjustment (−50 to 50)', $values, 'number', 'min="-50" max="50"'); ?>
      </div>
      <label class="work-check"><input type="checkbox" name="featured" value="1"<?= !empty($values['featured']) ? ' checked' : '' ?>> Feature this story when public</label>
      <label>Original editorial summary (optional)<textarea name="editor_summary" maxlength="500" rows="3"><?= cms_e($fieldValue($values, 'editor_summary')) ?></textarea></label>
      <div class="work-actions"><button class="work-btn work-primary">Save editorial changes</button><a class="work-btn" href="industry-news.php">All articles</a></div>
    </form>
  </section>
<?php elseif ($tab === 'articles'): ?>
  <?php
  $status = cms_input('status', $_GET);
  $search = mb_substr(cms_input('q', $_GET), 0, 100);
  $hasFilters = $search !== '' || isset(MN_ARTICLE_STATES[$status]);
  $pending = (int) $db->query("SELECT COUNT(*) FROM cms_industry_articles WHERE status = 'pending'")->fetchColumn();
  $where = 'LOCATE(?, CONCAT_WS(\' \', a.title, a.publisher)) > 0';
  $params = [$search];
  if (isset(MN_ARTICLE_STATES[$status])) {
      $where .= ' AND a.status = ?';
      $params[] = $status;
  }
  $count = $db->prepare("SELECT COUNT(*) FROM cms_industry_articles a WHERE $where");
  $count->execute($params);
  $total = (int) $count->fetchColumn();
  [$page, $last, $offset] = cms_paging($total, 25);
  $query = $db->prepare("SELECT a.id, a.publisher, a.title, a.published_at, a.date_basis, a.status, a.featured, a.relevance, s.state AS source_state,
      COALESCE(a.editorial_category, a.category) AS category, COALESCE(a.editorial_region, a.region) AS region
      FROM cms_industry_articles a JOIN cms_industry_sources s ON s.id = a.source_id
      WHERE $where ORDER BY a.status = 'pending' DESC, a.published_at DESC, a.id DESC LIMIT 25 OFFSET $offset");
  $query->execute($params);
  $rows = $query->fetchAll();
  $collection = !$rows && !$hasFilters ? $db->query("SELECT COUNT(*) AS sources, COUNT(last_checked_at) AS checked
      FROM cms_industry_sources WHERE state = 'active' AND feed_url IS NOT NULL")->fetch() : null;
  ?>
  <section class="cms-panel work-stack">
    <form method="get" class="work-filters">
      <?php $textInput('q', 'Search articles', ['q' => $search], 'search', 'maxlength="100"');
      $selectInput('status', 'Status', ['' => 'All statuses'] + MN_ARTICLE_STATES, ['status' => $status]); ?>
      <button class="work-btn">Filter</button>
      <?php if ($pending): ?><a href="industry-news.php?status=pending"><?= $pending ?> pending review</a><?php endif; ?>
    </form>
    <?php if (!$rows): ?>
      <?php if ($hasFilters): ?><p class="cms-empty">No articles match these filters.</p>
      <?php elseif (!(int) $collection['sources']): ?><p class="cms-empty">Add or import an approved feed to start collecting articles. <a href="industry-news.php?view=sources">Open Sources &amp; health</a></p>
      <?php elseif (!(int) $collection['checked']): ?><p class="cms-empty">Sources are ready for their first worker run. <a href="industry-news.php?view=sources">Check collection status</a></p>
      <?php else: ?><p class="cms-empty">The worker has checked the feeds. <a href="industry-news.php?view=sources">Review feed activity and errors</a> to see why there are no articles yet.</p><?php endif; ?>
    <?php else: ?>
      <div class="work-table-scroll"><table class="work-table">
        <thead><tr><th scope="col">Story</th><th scope="col">Category and region</th><th scope="col">Publisher date (UTC)</th><th scope="col">Visibility</th></tr></thead>
        <tbody><?php foreach ($rows as $item): ?><tr>
          <td><a href="industry-news.php?id=<?= (int) $item['id'] ?>"><?= cms_e($item['title']) ?></a><br><small><?= cms_e($item['publisher']) ?></small></td>
          <td><?= cms_e(MN_CATEGORIES[$item['category']]) ?><br><small><?= cms_e(MN_REGIONS[$item['region']]) ?></small></td>
          <td><?= $item['date_basis'] === 'updated' ? 'Updated ' : '' ?><?= cms_e($item['published_at']) ?></td>
          <td><?= cms_e(MN_ARTICLE_STATES[$item['status']]) ?><?= $item['featured'] ? ' · Featured' : '' ?><?= $item['source_state'] !== 'active' ? ' · Source offline' : '' ?></td>
        </tr><?php endforeach; ?></tbody>
      </table></div>
      <?php cms_pager($page, $last, $total); ?>
    <?php endif; ?>
  </section>
<?php else: ?>
  <?php if ($canManageSources && ($editing || $addSource)): ?>
    <?php $values += ['source_group' => 'trade-press', 'format' => 'xml', 'default_category' => 'shipping', 'default_region' => 'global',
        'priority' => 3, 'poll_minutes' => 120, 'stale_days' => 21, 'reuse_policy' => 'headlines', 'state' => 'candidate', 'date_basis' => 'published'];
    if ($formInput === null && !$editing) $values['review_first'] = 1;
    ?>
    <section class="cms-panel work-stack">
      <h2><?= $editing ? 'Edit publisher source' : 'Add publisher source' ?></h2>
      <form method="post" action="industry-news.php?view=sources" class="work-stack">
        <?php cms_csrf_field(); ?><input type="hidden" name="action" value="save-source"><input type="hidden" name="id" value="<?= $id ?>">
        <div class="work-inline">
          <?php $textInput('name', 'Publisher name', $values, 'text', 'required maxlength="150"');
          $textInput('slug', 'Registry slug', $editing ? ['slug' => $editing['slug']] : $values, 'text', $editing ? 'readonly' : 'required maxlength="100"');
          $selectInput('source_group', 'Source type', MN_SOURCE_GROUPS, $values);
          $selectInput('state', 'Source state', MN_STATES, $values); ?>
        </div>
        <div class="work-inline">
          <?php $textInput('website_url', 'Publisher website', $values, 'url', 'required maxlength="2048"');
          $textInput('feed_url', 'Feed or API URL', $values, 'url', 'maxlength="2048"');
          $selectInput('format', 'Feed format', MN_FORMATS, $values); ?>
        </div>
        <div class="work-inline">
          <?php $textInput('documentation_url', 'Feed documentation URL', $values, 'url', 'maxlength="2048"');
          $textInput('terms_url', 'Reuse terms URL', $values, 'url', 'maxlength="2048"');
          $selectInput('reuse_policy', 'Permitted reuse', MN_POLICIES, $values); ?>
        </div>
        <label>Permission basis<textarea name="permission_note" maxlength="1000" rows="3"><?= cms_e($fieldValue($values, 'permission_note')) ?></textarea></label>
        <div class="work-inline">
          <?php $selectInput('default_category', 'Default category', MN_CATEGORIES, $values);
          $selectInput('default_region', 'Default geography', MN_REGIONS, $values);
          $selectInput('date_basis', 'Feed timestamp represents', MN_DATE_BASES, $values);
          $textInput('priority', 'Source priority', $values, 'number', 'required min="1" max="5"');
          $textInput('poll_minutes', 'Minimum poll interval (minutes)', $values, 'number', 'required min="30" max="10080"');
          $textInput('stale_days', 'Outdated after (days)', $values, 'number', 'required min="1" max="365"'); ?>
        </div>
        <div class="work-inline">
          <?php $textInput('include_terms', 'Required topic terms (comma-separated)', $values, 'text', 'maxlength="500"');
          $textInput('exclude_terms', 'Excluded headline terms (comma-separated)', $values, 'text', 'maxlength="500"'); ?>
        </div>
        <label>JSON API field map (mapped JSON only)<textarea name="field_map" maxlength="2500" rows="2" placeholder='{"items":"results","title":"title","url":"link","date":"published_at","summary":"description"}'><?= cms_e($fieldValue($values, 'field_map')) ?></textarea></label>
        <label class="work-check"><input type="checkbox" name="review_first" value="1"<?= !empty($values['review_first']) ? ' checked' : '' ?>> Require editorial review before publication</label>
        <div class="work-actions"><button class="work-btn work-primary">Save source</button><a class="work-btn" href="industry-news.php?view=sources">All sources</a></div>
      </form>
    </section>
  <?php endif; ?>
  <?php if ($editing): ?>
    <?php
    $log = $db->prepare('SELECT checked_at, outcome, http_status, received, inserted, message FROM cms_industry_fetch_log
        WHERE source_id = ? ORDER BY id DESC LIMIT 15');
    $log->execute([$id]);
    $attempts = $log->fetchAll();
    ?>
    <section class="cms-panel work-stack">
      <h2><?= cms_e($editing['name']) ?> · Source health</h2>
      <p><?= cms_e(ucfirst(mn_health($editing, $now))) ?> · Last success <?= cms_e(($editing['last_success_at'] ?? '—') . ($editing['last_success_at'] ? ' UTC' : '')) ?></p>
      <p>Newest publisher item <?= cms_e($editing['last_item_at'] ?? '—') ?> · Next check <?= cms_e($editing['next_fetch_at'] ?? 'When worker is available') ?></p>
      <?php if ($editing['state'] === 'active'): ?>
        <form method="post" action="industry-news.php?view=sources">
          <?php cms_csrf_field(); ?><input type="hidden" name="id" value="<?= $id ?>"><button class="work-btn" name="action" value="refresh">Queue source update</button>
        </form>
      <?php endif; ?>
      <?php if (!$attempts): ?><p class="cms-empty">No checks recorded.</p>
      <?php else: ?>
      <div class="work-table-scroll"><table class="work-table"><thead><tr><th scope="col">Checked (UTC)</th><th scope="col">Outcome</th><th scope="col">Received / added</th><th scope="col">Message</th></tr></thead>
        <tbody><?php foreach ($attempts as $attempt): ?><tr>
          <td><?= cms_e($attempt['checked_at']) ?></td><td><?= cms_e($attempt['outcome']) ?><?= $attempt['http_status'] ? ' · HTTP ' . (int) $attempt['http_status'] : '' ?></td>
          <td><?= (int) $attempt['received'] ?> / <?= (int) $attempt['inserted'] ?></td><td><?= cms_e($attempt['message']) ?></td>
        </tr><?php endforeach; ?></tbody>
      </table></div>
      <?php endif; ?>
    </section>
  <?php elseif (!$addSource): ?>
    <?php
    $sourceSearch = mb_substr(cms_input('source_q', $_GET), 0, 100);
    $sourceState = cms_input('source_state', $_GET);
    $where = "LOCATE(?, CONCAT_WS(' ', name, slug)) > 0";
    $params = [$sourceSearch];
    if (isset(MN_STATES[$sourceState])) {
        $where .= ' AND state = ?';
        $params[] = $sourceState;
    }
    $sourceCount = $db->prepare("SELECT COUNT(*) FROM cms_industry_sources WHERE $where");
    $sourceCount->execute($params);
    $total = (int) $sourceCount->fetchColumn();
    [$page, $last, $offset] = cms_paging($total, 25);
    $sourceQuery = $db->prepare("SELECT * FROM cms_industry_sources WHERE $where ORDER BY state = 'active' DESC, name LIMIT 25 OFFSET $offset");
    $sourceQuery->execute($params);
    $sources = $sourceQuery->fetchAll();
    ?>
    <section class="cms-panel work-stack">
      <div class="work-actions"><h2>Source registry</h2>
        <?php if ($canManageSources): ?>
        <form method="post" action="industry-news.php?view=sources">
          <?php cms_csrf_field(); ?>
          <button class="work-btn work-primary" name="action" value="fetch-one">Fetch one due feed</button>
        </form>
        <?php endif; ?>
        <?php if ($sources): ?><form method="post" action="industry-news.php?view=sources">
          <?php cms_csrf_field(); ?><button class="work-btn" name="action" value="refresh">Queue active sources</button>
        </form><?php endif; ?>
      </div>
      <p class="cms-empty">Fetch one due feed checks the next eligible active source. Queueing alone does not fetch articles. Candidates stay offline until a Super Admin verifies access and reuse.</p>
      <form method="get" class="work-filters">
        <input type="hidden" name="view" value="sources">
        <?php $textInput('source_q', 'Find a publisher', ['source_q' => $sourceSearch], 'search', 'maxlength="100"');
        $selectInput('source_state', 'Source state', ['' => 'All states'] + MN_STATES, ['source_state' => $sourceState]); ?>
        <button class="work-btn">Filter</button>
      </form>
      <?php if (!$sources): ?><p class="cms-empty"><?= $sourceSearch !== '' || $sourceState !== ''
          ? 'No sources match these filters.' : 'No sources configured. Load the starter registry or add an approved feed.' ?></p>
      <?php else: ?>
        <div class="work-table-scroll"><table class="work-table"><thead><tr><th scope="col">Publisher</th><th scope="col">State</th><th scope="col">Health</th><th scope="col">Last checked (UTC)</th></tr></thead>
        <tbody><?php foreach ($sources as $source): ?><tr>
          <td><a href="industry-news.php?view=sources&amp;id=<?= (int) $source['id'] ?>"><?= cms_e($source['name']) ?></a><br><small><?= cms_e(MN_SOURCE_GROUPS[$source['source_group']]) ?></small></td>
          <td><?= cms_e(MN_STATES[$source['state']]) ?><?= $source['requested_at'] ? ' · Queued' : '' ?></td>
          <td><?= cms_e($source['state'] === 'candidate' ? 'Awaiting review' : ucfirst(mn_health($source, $now))) ?></td>
          <td><?= cms_e($source['last_checked_at'] ?? '—') ?></td>
        </tr><?php endforeach; ?></tbody></table></div>
        <?php cms_pager($page, $last, $total); ?>
      <?php endif; ?>
    </section>
  <?php endif; ?>
<?php endif; ?>
<?php cms_end_page(); ?>
