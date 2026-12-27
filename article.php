<?php
require_once __DIR__ . '/includes/site-visibility.php';
ymr_require_section('news');
require_once __DIR__.'/includes/newsroom-repository.php';
$slug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
$unavailable = false;
if (nr_demo_enabled()) {
    header('Cache-Control: private, no-store');
}
try {
    $article = nr_find($slug);
    if (!$article) {
        http_response_code(404);
    }
} catch (RuntimeException) {
    http_response_code(503);
    $unavailable = true;
    $article = null;
}
$baseUrl = './';
$pageTitle = ($article['title'] ?? ($unavailable ? 'Story temporarily unavailable' : 'Story not found')) . ' | YMR Marine Solutions LLP';
$services = [
 ['Bunker Survey','bunkersurvey.jpg','Marine fuel quantities','bunker-survey'],
 ['Pre-Purchase Inspection','prepurchase.jpg','Vessel condition','pre-purchase-inspection'],
 ['Cargo Survey','cargosurvey.jpg','Cargo quantity and condition','cargo-survey']
];
require __DIR__.'/includes/header.php';
require __DIR__.'/includes/navigation.php';
?>
<link rel="stylesheet" href="assets/newsroom/newsroom.css">
<main id="main-content"><section id="ymr-newsroom" class="nr-article">
 <div class="nr-article-wrap"><a class="nr-back" href="newsroom.php<?= $article ? '?category='.rawurlencode($article['category']).'#nr-stories' : '' ?>">← Back to newsroom</a>
 <?php if ($unavailable): ?>
  <h1>Story temporarily unavailable.</h1><p>Please try again later.</p>
 <?php elseif (!$article): ?>
  <h1>Story not found.</h1><p>This story may not have been published or may have been removed.</p>
 <?php else: ?>
  <header class="nr-article-header"><p class="nr-article-meta"><?= nr_h($article['category_name']) ?> · <?= nr_h(nr_date($article)) ?></p><h1><?= nr_h($article['title']) ?></h1><p class="nr-deck"><?= nr_h($article['summary']) ?></p></header>
  <?php if ($article['status'] === 'draft'): ?><p class="nr-demo">Illustrative draft — not an actual YMR news announcement or completed assignment.</p><?php endif; ?>
  <?php $image = nr_image($article, 'hero'); ?>
  <img class="nr-article-photo" src="<?= nr_h($image) ?>" alt="<?= nr_h($image !== CMS_IMAGE_FALLBACK || $image === $article['file_path'] ? $article['alt'] : '') ?>">
  <div class="nr-article-body"><?= cms_article_html($article['content']) ?></div>
  <a class="nr-back" href="newsroom.php?category=<?= rawurlencode($article['category']) ?>#nr-stories">← More <?= nr_h($article['category_name']) ?> stories</a>
 <?php endif; ?>
 </div>
</section></main>
<?php require __DIR__.'/includes/footer.php'; ?>
