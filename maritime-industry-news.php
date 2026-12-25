<?php

require_once __DIR__ . '/includes/industry-news-repository.php';

$baseUrl = './';
$pageTitle = 'Maritime Industry News | YMR Marine Solutions LLP';
$newsFilters = mn_public_filters($_GET);
$newsDashboard = mn_dashboard($newsFilters);
if ($newsDashboard['mode'] === 'unavailable') {
    http_response_code(503);
}
$newsStories = $newsDashboard['stories'];
$newsFeatured = $newsDashboard['page'] === 1 && $newsFilters['q'] === '' && $newsFilters['sort'] === 'importance'
    ? mn_pick_features($newsStories) : [];
$newsLatest = array_diff_key($newsStories, $newsFeatured);
$newsLink = static function (array $changes = []) use ($newsFilters): string {
    $params = array_filter(array_replace($newsFilters, $changes), static fn(mixed $value, string $key): bool =>
        $value !== '' && !($key === 'page' && $value === 1) && !($key === 'sort' && $value === 'importance'), ARRAY_FILTER_USE_BOTH);
    return 'maritime-industry-news.php' . ($params ? '?' . http_build_query($params) : '') . '#industry-stories';
};
$newsRenderStory = static function (array $story, string $class, bool $eager = false): void {
    $link = $story['original_url'];
    if (!mn_https($link)) {
        return;
    }
    $topic = $story['category'];
    $image = $story['image_url'] ?? '';
    $licensedImage = is_string($image) && mn_https($image);
    // Default category-specific photograph
    $fallbackImage = MN_VISUALS[$topic]
        ?? MN_VISUALS['shipping'];

    $fallbackCredit = null;

    // Reuse licensed harbour photography from Global Presence
    $photoDirectory = 'assets/port-directory/country-photos/';

    $topicLabel = strtolower(
        MN_CATEGORIES[$topic] ?? $topic
    );

    if (
        str_contains($topicLabel, 'shipping') ||
        str_contains($topicLabel, 'ports')
    ) {
        $indexFile = __DIR__ . '/' . $photoDirectory . 'index.json';

        if (is_readable($indexFile)) {

            $photoIndex = json_decode(
                file_get_contents($indexFile),
                true
            );

            $countries = [
                'Australia',
                'Belgium',
                'Brazil',
                'Canada',
                'China',
                'Djibouti',
                'Germany',
                'India',
                'Jordan',
                'Malaysia',
                'Netherlands',
                'Singapore',
                'South Korea',
                'United Arab Emirates',
                'United Kingdom',
                'United States'
            ];

            $available = [];

            foreach ($countries as $country) {

                $photo = $photoIndex[$country] ?? null;

                if (
                    !empty($photo['file']) &&
                    is_file(
                        __DIR__ . '/' .
                        $photoDirectory .
                        basename($photo['file'])
                    )
                ) {
                    $available[] = $photo;
                }
            }

            if ($available) {

                $imageIndex = hexdec(substr(
                    hash('sha256', $story['original_url']),
                    0, 7
                )) % count($available);

                $fallbackCredit = $available[$imageIndex];

                $fallbackImage = $photoDirectory .
                    basename($fallbackCredit['file']);
            }
        }
    }
    $date = new DateTimeImmutable($story['published_at'], new DateTimeZone('UTC'));
    ?>
    <article class="mn-story <?= mn_h($class) ?>">
      <figure class="mn-photo mn-photo--<?= mn_h($topic) ?>">
        <?php if ($licensedImage): ?>
          <img src="<?= mn_h($image) ?>" alt="<?= mn_h($story['image_alt']) ?>" <?= $eager ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async" referrerpolicy="no-referrer" data-mn-photo>
        <?php else: ?>
          <img src="<?= mn_h($fallbackImage) ?>" alt="" <?= $eager ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
            <?php endif; ?>
            <figcaption<?= $licensedImage ? ' hidden' : '' ?>>

        Illustrative photo

        <?php if ($fallbackCredit && !$licensedImage): ?>

            · <a href="<?= mn_h($fallbackCredit['source']) ?>"
                target="_blank"
                rel="noopener noreferrer">
                <?= mn_h($fallbackCredit['author']) ?>
            </a>

            <?php if (!empty($fallbackCredit['licenseUrl'])): ?>

                · <a href="<?= mn_h($fallbackCredit['licenseUrl']) ?>"
                    target="_blank"
                    rel="noopener noreferrer">
                    <?= mn_h($fallbackCredit['license']) ?>
                </a>

            <?php else: ?>

                · <?= mn_h($fallbackCredit['license']) ?>

            <?php endif; ?>

        <?php endif; ?>

    </figcaption>
      </figure>
      <div class="mn-story-body">
        <p class="mn-topic"><?= mn_h(MN_CATEGORIES[$topic] ?? MN_CATEGORIES['shipping']) ?> <span>·</span> <?= mn_h(MN_REGIONS[$story['region']] ?? MN_REGIONS['global']) ?></p>
        <h3><a href="<?= mn_h($link) ?>"><?= mn_h($story['title']) ?><span aria-hidden="true">↗</span></a></h3>
        <?php if ($story['summary'] !== ''): ?><p class="mn-summary"><?= mn_h($story['summary']) ?></p><?php endif; ?>
        <div class="mn-credit"><span><?= mn_h($story['publisher']) ?></span><time datetime="<?= $date->format(DATE_ATOM) ?>"><?= ($story['date_basis'] ?? '') === 'updated' ? 'Updated ' : '' ?><?= $date->format('j M Y') ?></time>
          <?php if ((int) $story['coverage'] > 1): ?><span class="mn-coverage"><?= (int) $story['coverage'] ?> reports grouped</span><?php endif; ?>
        </div>
      </div>
    </article>
    <?php
};
$newsLicense = array_filter($newsStories, static fn(array $story): bool => str_contains($story['terms_url'] ?? '', 'open-government-licence'));

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navigation.php';
?>
<link rel="stylesheet" href="assets/industry-news/industry-news.css">
<script defer src="assets/industry-news/industry-news.js"></script>
<main class="mn-page" id="main-content">
  <section class="mn-hero" aria-labelledby="mn-title">
    <div class="mn-wrap">
      <p class="mn-eyebrow">Maritime Intelligence</p>
      <h1 id="mn-title">Maritime<br><span>Industry News.</span></h1>
      <p>Developments shaping shipping, ports, marine fuels and trade, with links to the original reporting.</p>
      <a href="#industry-stories">Browse industry news <span aria-hidden="true">↓</span></a>
    </div>
  </section>
  <div class="mn-wrap mn-body" id="industry-stories">
  <?php if ($newsDashboard['mode'] === 'unavailable'): ?>
    <p class="mn-notice" role="status">Maritime Industry News is temporarily unavailable.</p>
  <?php else: ?>
    <form class="mn-filters" method="get" action="maritime-industry-news.php#industry-stories" aria-label="Filter maritime news">
      <label class="mn-search">Search headlines <input type="search" name="q" placeholder="e.g. bunker fuel, India, port operations" value="<?= mn_h($newsFilters['q']) ?>" maxlength="100"></label>
      <label>Category <select name="category"><option value="">All categories</option>
        <?php foreach (MN_CATEGORIES as $key => $label): ?><option value="<?= $key ?>"<?= $newsFilters['category'] === $key ? ' selected' : '' ?>><?= mn_h($label) ?></option><?php endforeach; ?>
      </select></label>
      <label>Geography <select name="region"><option value="">All regions</option>
        <?php foreach (MN_REGIONS as $key => $label): ?><option value="<?= $key ?>"<?= $newsFilters['region'] === $key ? ' selected' : '' ?>><?= mn_h($label) ?></option><?php endforeach; ?>
      </select></label>
      <label>Sort by <select name="sort"><option value="importance">Importance</option><option value="latest"<?= $newsFilters['sort'] === 'latest' ? ' selected' : '' ?>>Latest</option></select></label>
      <div class="mn-filter-actions"><button type="submit">Apply</button><a href="maritime-industry-news.php#industry-stories">Reset</a></div>
    </form>
    <?php if ($newsDashboard['mode'] === 'local'): ?><p class="mn-notice">Local preview of dated publisher coverage. Live collection requires the CMS migration, source import and worker.</p><?php endif; ?>
    <?php if ($newsFeatured): ?>
      <section class="mn-featured" aria-labelledby="mn-featured-title">
        <header class="mn-section-heading"><h2 id="mn-featured-title">Featured stories</h2><p>Selected for maritime impact</p></header>
        <div class="mn-feature-grid mn-feature-grid--<?= count($newsFeatured) ?>">
          <?php foreach (array_values($newsFeatured) as $index => $story) { $newsRenderStory($story, $index === 0 ? 'mn-story--lead' : 'mn-story--secondary', $index === 0); } ?>
        </div>
      </section>
    <?php endif; ?>
    <section class="mn-latest" aria-labelledby="mn-latest-title">
      <header class="mn-section-heading">
        <h2 id="mn-latest-title"><?= $newsFeatured ? 'More industry news' : ($newsFilters['q'] !== '' ? 'Search results' : 'Industry news') ?></h2>
        <p><?= $newsDashboard['total'] ?> <?= $newsDashboard['total'] === 1 ? 'story' : 'stories' ?> · <?= $newsFilters['sort'] === 'latest' ? 'Newest first' : 'Ranked by importance' ?></p>
      </header>
      <?php if (!$newsStories): ?>
        <p class="mn-empty"><?= $newsFilters['q'] !== '' || $newsFilters['category'] !== '' || $newsFilters['region'] !== ''
          ? 'No stories match these filters.' : 'There are no published stories yet.' ?></p>
      <?php elseif (!$newsLatest): ?>
        <p class="mn-empty">All matching stories are featured above.</p>
      <?php else: ?>
        <div class="mn-news-grid"><?php foreach ($newsLatest as $story) { $newsRenderStory($story, 'mn-story--compact'); } ?></div>
      <?php endif; ?>
      <?php if ($newsDashboard['last'] > 1): ?>
        <nav class="mn-pager" aria-label="News pages">
          <?php if ($newsDashboard['page'] > 1): ?><a href="<?= mn_h($newsLink(['page' => $newsDashboard['page'] - 1])) ?>">← Previous</a><?php endif; ?>
          <span>Page <?= $newsDashboard['page'] ?> of <?= $newsDashboard['last'] ?></span>
          <?php if ($newsDashboard['page'] < $newsDashboard['last']): ?><a href="<?= mn_h($newsLink(['page' => $newsDashboard['page'] + 1])) ?>">Next →</a><?php endif; ?>
        </nav>
      <?php endif; ?>
    </section>
    <?php if ($newsLicense): ?><p class="mn-licence">Contains public sector information licensed under the <a href="https://www.nationalarchives.gov.uk/doc/open-government-licence/version/3/">Open Government Licence v3.0</a>.</p><?php endif; ?>
  <?php endif; ?>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
