<?php
require_once __DIR__ . '/includes/site-visibility.php';
ymr_require_section('news');
require_once __DIR__.'/includes/newsroom-repository.php';
$baseUrl = './';
$pageTitle = 'Newsroom | YMR Marine Solutions LLP';
$services = [
 ['Bunker Survey','bunkersurvey.jpg','Marine fuel quantities','bunker-survey'],
 ['Pre-Purchase Inspection','prepurchase.jpg','Vessel condition','pre-purchase-inspection'],
 ['Cargo Survey','cargosurvey.jpg','Cargo quantity and condition','cargo-survey']
];
$unavailable = false;
if (nr_demo_enabled()) {
    header('Cache-Control: private, no-store');
}
try {
    $categories = nr_categories();
    $articles = nr_articles();
} catch (RuntimeException) {
    http_response_code(503);
    $unavailable = true;
    $categories = [];
    $articles = [];
}
$category = is_string($_GET['category'] ?? null) && isset($categories[$_GET['category']]) ? $_GET['category'] : 'all';
$clientArticles = array_map(static function (array $article): array {
    $image = nr_image($article, 'listing');
    return [
        'title' => $article['title'],
        'summary' => $article['summary'],
        'category' => $article['category'],
        'featured' => (bool) $article['featured'],
        'is_preview' => $article['status'] === 'draft',
        'image' => $image,
        'alt' => $image !== CMS_IMAGE_FALLBACK || $image === $article['file_path'] ? $article['alt'] : '',
        'date_label' => nr_date($article),
        'url' => nr_link($article),
    ];
}, $articles);
$initialArticles = $category === 'all'
    ? $articles
    : array_filter($articles, static fn(array $article): bool => $article['category'] === $category);
require __DIR__.'/includes/header.php';
require __DIR__.'/includes/navigation.php';
?>
<link rel="stylesheet" href="assets/newsroom/newsroom.css">
<main id="main-content">
<section id="ymr-newsroom" aria-labelledby="nr-title">
 <section id="nr-stories" aria-labelledby="nr-title">
  <div class="nr-section-head"><div><p class="nr-path">News &amp; Insights</p><h1 id="nr-title">YMR <b>Newsroom.</b></h1></div><span id="nr-count" role="status"></span></div>
  <div class="nr-controls"<?= $unavailable ? ' hidden' : '' ?>>
   <div id="nr-filters" class="nr-filters" aria-label="Filter stories"></div>
   <label class="nr-search"><span aria-hidden="true">⌕</span><input type="search" id="nr-search" placeholder="Search stories" aria-label="Search stories"></label>
  </div>
  <p id="nr-demo" hidden>Illustrative previews · Pending YMR approval</p>
  <div id="nr-stories-list" class="nr-list"></div>
  <div id="nr-empty"<?= $unavailable ? '' : ' hidden' ?> class="nr-empty">
   <h3><?= $unavailable ? 'Newsroom temporarily unavailable.' : 'No stories found.' ?></h3>
   <p id="nr-empty-message"><?= $unavailable ? 'Please try again later.' : 'Try another category or search term.' ?></p>
   <button type="button" id="nr-reset"<?= $unavailable ? ' hidden' : '' ?>>Show all stories ↗</button>
  </div>
 </section>
 <section class="nr-follow"><div><h2>Follow YMR.</h2><p>Connect with us for company updates and maritime industry insights.</p></div><a href="https://www.linkedin.com/company/ymr-marine-solutions-llp/" target="_blank" rel="noopener noreferrer">LinkedIn <span aria-hidden="true">↗</span></a></section>
 <?php if (!$unavailable): ?>
 <noscript><div class="nr-noscript"><h2>Stories</h2><?php foreach ($initialArticles as $a): ?><p><a href="<?= nr_h(nr_link($a)) ?>"><?= nr_h($a['title']) ?> — <?= nr_h(nr_date($a)) ?></a></p><?php endforeach; if (!$initialArticles): ?><p>No stories are available in this category.</p><?php endif; ?></div></noscript>
 <?php endif; ?>
</section>
</main>
<script id="nr-data" type="application/json"><?= nr_json(['articles'=>$clientArticles,'categories'=>$categories,'initialCategory'=>$category,'unavailable'=>$unavailable]) ?></script>
<script defer src="assets/newsroom/newsroom.js"></script>
<?php require __DIR__.'/includes/footer.php'; ?>
