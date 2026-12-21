<?php

require_once __DIR__ . '/includes/articles.php';
require_once __DIR__ . '/includes/accounts.php';
require_once __DIR__ . '/includes/media.php';
require_once __DIR__ . '/../includes/newsroom-repository.php';
adm_start_session();
$user = adm_require('dashboard');

$statuses = ['published' => 'Published', 'draft' => 'Draft', 'scheduled' => 'Scheduled', 'archived' => 'Archived'];
try {
    $database = cms_db();
    $counts = $database->query('SELECT ' . CMS_EFFECTIVE_STATUS . ' AS effective_status, COUNT(*) FROM cms_articles a GROUP BY effective_status')->fetchAll(PDO::FETCH_KEY_PAIR);
    $mediaTotal = (int) $database->query('SELECT COUNT(*) FROM cms_media WHERE deleted_at IS NULL')->fetchColumn();
    $recent = $database->query(
        'SELECT a.id, a.owner_id, a.title, ' . CMS_EFFECTIVE_STATUS . ' AS status, a.updated_at, c.name AS category, m.file_path, m.variants
         FROM cms_articles AS a
         JOIN cms_categories AS c ON c.id = a.category_id
         LEFT JOIN cms_media AS m ON m.id = a.featured_image_id
         ORDER BY a.updated_at DESC, a.id DESC LIMIT 5'
    )->fetchAll();
    $distribution = $database->query(
        'SELECT c.name, COUNT(a.id) AS total
         FROM cms_categories AS c LEFT JOIN cms_articles AS a ON a.category_id = c.id
         GROUP BY c.id, c.name, c.display_order ORDER BY c.display_order, c.id'
    )->fetchAll();
    $activity = $database->query(
        'SELECT u.full_name, l.action, l.created_at, l.subject_type, l.subject_id
         FROM cms_activity_logs AS l LEFT JOIN cms_users AS u ON u.id = l.user_id
         ORDER BY l.created_at DESC, l.id DESC LIMIT 5'
    )->fetchAll();
    $scheduled = $database->query(
        "SELECT id, title, published_at FROM cms_articles
         WHERE status = 'scheduled' AND published_at > CURRENT_TIMESTAMP
         ORDER BY published_at, id LIMIT 5"
    )->fetchAll();
} catch (RuntimeException) {
    adm_abort(503, 'The dashboard is temporarily unavailable.');
}
$total = (int) array_sum($counts);
$metrics = [
    'Total articles' => $total,
    'Published' => (int) ($counts['published'] ?? 0),
    'Drafts' => (int) ($counts['draft'] ?? 0),
    'Scheduled' => (int) ($counts['scheduled'] ?? 0),
    'Archived' => (int) ($counts['archived'] ?? 0),
    'Media files' => $mediaTotal,
];
$formatDate = static fn(string $date): string => cms_display_time($date, 'j M Y');
$metricLinks = ['Total articles'=>'articles.php','Published'=>'articles.php?status=published','Drafts'=>'articles.php?status=draft','Scheduled'=>'articles.php?status=scheduled','Archived'=>'articles.php?status=archived','Media files'=>'media.php'];
require __DIR__ . '/includes/header.php';
?>
<main class="cms-main" id="cms-main">
    <section class="cms-hero" aria-labelledby="dashboard-title">
        <div>
            <p>YMR MARINE SOLUTIONS LLP</p>
            <h1 id="dashboard-title">Dashboard</h1>
            <p>Review the website’s articles, media and publishing activity.</p>
        </div>
        <a href="../newsroom.php">View newsroom <span aria-hidden="true">↗</span></a>
    </section>

    <section aria-labelledby="cms-overview">
        <h2 id="cms-overview">Content overview</h2>
        <dl class="cms-metrics">
            <?php foreach ($metrics as $label => $value): ?>
                <div><dt><?php if (adm_can($user, 'publish') || in_array($label, ['Drafts','Media files'], true)): ?><a href="<?= cms_e($metricLinks[$label]) ?>"><?= adm_escape($label) ?> ↗</a><?php else: ?><?= adm_escape($label) ?><?php endif; ?></dt><dd><?= number_format($value) ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </section>

    <div class="cms-grid">
        <section class="cms-panel" aria-labelledby="recent-title">
            <h2 id="recent-title">Recently modified</h2>
            <?php if (!$recent): ?><p class="cms-empty">There are no articles yet.</p><?php endif; ?>
            <ul class="cms-articles">
                <?php foreach ($recent as $article): ?>
                    <li>
                        <img src="../<?= adm_escape(cms_media_variant($article,'thumb')) ?>" alt="" width="58" height="42" loading="lazy">
                        <div><strong><?php if (adm_can($user,'publish') || ($article['status'] === 'draft' && (int)$article['owner_id'] === (int)$user['id'])): ?><a href="article-edit.php?id=<?= $article['id'] ?>"><?= adm_escape($article['title']) ?></a><?php else: ?><?= adm_escape($article['title']) ?><?php endif; ?></strong><small><?= adm_escape($article['category']) ?> · <?= $formatDate($article['updated_at']) ?></small></div>
                        <span class="cms-status" data-status="<?= adm_escape($article['status']) ?>"><?= adm_escape($statuses[$article['status']]) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="cms-panel" aria-labelledby="categories-title">
            <h2 id="categories-title">Articles by category</h2>
            <?php if (!$distribution): ?><p class="cms-empty">There are no categories yet.</p><?php else: ?>
                <div class="cms-chart" data-chart>
                    <p class="cms-chart-summary" data-chart-summary aria-live="polite"><?= number_format($total) ?> articles across <?= count($distribution) ?> categories</p>
                    <?php foreach ($distribution as $row): ?>
                        <button type="button" class="cms-chart-row" aria-pressed="false" data-chart-category="<?= adm_escape($row['name']) ?>" data-chart-count="<?= (int) $row['total'] ?>">
                            <span><?= adm_escape($row['name']) ?></span>
                            <meter min="0" max="<?= max(1, $total) ?>" value="<?= (int) $row['total'] ?>" aria-hidden="true"></meter>
                            <strong><?= (int) $row['total'] ?></strong>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="cms-panel" aria-labelledby="activity-title">
            <h2 id="activity-title">Recent administrator activity</h2>
            <?php if (!$activity): ?><p class="cms-empty">No activity has been recorded yet.</p><?php endif; ?>
            <ul class="cms-log">
                <?php foreach ($activity as $event): ?>
                    <li><div><strong><?= adm_escape($event['full_name'] ?? 'Unidentified administrator') ?></strong><small><?= adm_escape(cms_activity_label($event['action'])) ?></small></div><time><?= $formatDate($event['created_at']) ?></time></li>
                <?php endforeach; ?>
            </ul>
        </section>

        <div class="cms-panel-stack">
            <section class="cms-panel" aria-labelledby="scheduled-title">
                <h2 id="scheduled-title">Upcoming publications</h2>
                <?php if (!$scheduled): ?><p class="cms-empty">No articles are scheduled for publication.</p><?php endif; ?>
                <ul class="cms-log">
                    <?php foreach ($scheduled as $article): ?>
                        <li><strong><?php if (adm_can($user,'publish')): ?><a href="article-edit.php?id=<?= $article['id'] ?>"><?= adm_escape($article['title']) ?></a><?php else: ?><?= adm_escape($article['title']) ?><?php endif; ?></strong><time><?= cms_e(cms_display_time($article['published_at'])) ?></time></li>
                    <?php endforeach; ?>
                </ul>
            </section>
            <section class="cms-panel" aria-labelledby="actions-title">
                <h2 id="actions-title">Quick actions</h2>
                <div class="cms-quick-actions">
                    <a href="../index.php">View website <span aria-hidden="true">↗</span></a>
                    <a href="article-edit.php">Create article ↗</a>
                    <a href="media.php#upload">Upload media ↗</a>
                    <?php if (adm_can($user,'publish')): ?><a href="homepage.php?section=in-action">Choose YMR in Action stories ↗</a><?php endif; ?>
                    <?php if (adm_can($user,'users')): ?><a href="users.php">Manage users ↗</a><a href="activity.php">Activity logs ↗</a><?php endif; ?>
                </div>
            </section>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
