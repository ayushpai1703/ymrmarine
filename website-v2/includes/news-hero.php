<?php
require_once __DIR__ . '/homepage-cms.php';
$heroStories = hp_stories('slideshow');
$usingHomepagePreviews = !$heroStories;
if ($usingHomepagePreviews) {
    $heroStories = (static function (): array {
        require __DIR__ . '/../config/homepage-news.php';
        return $newsPreviews;
    })();
}
$carousel = count($heroStories) > 1;
?>
<section class="news-hero" id="news-hero" aria-label="What’s new at YMR"<?= $carousel ? ' aria-roledescription="carousel"' : '' ?> data-news-hero>
    <h1 class="news-visually-hidden">YMR Marine Solutions LLP — Independent marine surveying and inspection</h1>
    <div class="news-hero-stage">
        <?php foreach ($heroStories as $i => $story): ?>
            <?php
            $photo = $usingHomepagePreviews ? (cms_image_path($story['image']) ?? CMS_IMAGE_FALLBACK) : nr_image($story, 'slideshow');
            $destination = $usingHomepagePreviews ? $story['url'] : nr_link($story);
            $category = $usingHomepagePreviews ? $story['category'] : $story['category_name'];
            ?>
            <article class="news-slide<?= $i === 0 ? ' is-active' : '' ?>" data-news-slide<?= $carousel ? ' role="group" aria-roledescription="slide" aria-label="' . ($i + 1) . ' of ' . count($heroStories) . '"' : '' ?> <?= $i !== 0 ? 'aria-hidden="true" inert' : '' ?>>
                <img class="news-slide-image" src="<?= nr_h($baseUrl . $photo) ?>" alt="<?= nr_h($photo === CMS_IMAGE_FALLBACK ? '' : ($story['alt'] ?? '')) ?>" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
                <div class="news-slide-shade"></div>
                <div class="wrap news-slide-layout">
                    <div class="news-slide-copy">
                        <p class="news-hero-label"><span></span> WHAT'S NEW AT YMR</p>
                        <p class="news-story-meta"><?= nr_h($category) ?> <span>·</span> <?= $usingHomepagePreviews ? 'Illustrative preview' : nr_h(nr_date($story)) ?></p>
                        <h2><?= nr_h($story['title']) ?></h2>
                        <p class="news-story-summary"><?= nr_h($story['summary']) ?></p>
                        <a class="button button-primary news-story-link" href="<?= nr_h($baseUrl . $destination) ?>"><?= $usingHomepagePreviews ? 'Read more' : 'Read full story' ?> <span aria-hidden="true">↗</span></a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
        <div class="news-hero-controls" data-news-controls hidden>
            <button class="news-side-arrow news-side-prev" type="button" data-news-prev aria-label="Previous story">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M15 5l-7 7 7 7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <button class="news-side-arrow news-side-next" type="button" data-news-next aria-label="Next story">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 5l7 7-7 7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <button class="news-play-toggle" type="button" data-news-play data-state="playing" aria-label="Pause slideshow">
                <svg class="news-pause-icon" viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><rect x="8" y="5" width="3" height="14" rx="1"/><rect x="14" y="5" width="3" height="14" rx="1"/></svg>
                <svg class="news-play-icon" viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><path d="M8 5v14l12-7z"/></svg>
            </button>
        </div>
            <a href="#core-services"
           class="hero-scroll-down"
           aria-label="Scroll to our core services">

            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M5 9L12 16L19 9"
                      stroke="currentColor"
                      stroke-width="1.8"
                      stroke-linecap="round"
                      stroke-linejoin="round"/>
            </svg>

        </a>

    </div>
    <span class="news-visually-hidden" data-news-status aria-live="polite"></span>
</section>
