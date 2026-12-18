<?php
require_once __DIR__ . '/homepage-cms.php';
$heroStories = hp_stories('slideshow');
$isCompanyIntro = !$heroStories;
if ($isCompanyIntro) {
    $heroStories = [[
        'title' => 'Independent marine surveying and inspection',
        'summary' => 'YMR Marine Solutions supports shipowners, charterers and cargo interests with survey and inspection services.',
        'file_path' => 'assets/images/hero.jpg',
        'alt' => '',
    ]];
}
$carousel = count($heroStories) > 1;
?>
<section class="news-hero" id="news-hero" aria-label="<?= $isCompanyIntro ? 'YMR Marine Solutions' : 'What’s new at YMR' ?>"<?= $carousel ? ' aria-roledescription="carousel"' : '' ?> data-news-hero>
    <h1 class="news-visually-hidden">YMR Marine Solutions LLP — Independent marine surveying and inspection</h1>
    <div class="news-hero-stage">
        <?php foreach ($heroStories as $i => $story): ?>
            <?php
            $photo = nr_image($story, 'slideshow');
            $destination = $isCompanyIntro ? 'service.php' : nr_link($story);
            ?>
            <article class="news-slide<?= $i === 0 ? ' is-active' : '' ?>" data-news-slide<?= $carousel ? ' role="group" aria-roledescription="slide" aria-label="' . ($i + 1) . ' of ' . count($heroStories) . '"' : '' ?> <?= $i !== 0 ? 'aria-hidden="true" inert' : '' ?>>
                <img class="news-slide-image" src="<?= nr_h($baseUrl . $photo) ?>" alt="<?= nr_h($photo === CMS_IMAGE_FALLBACK ? '' : $story['alt']) ?>" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
                <div class="news-slide-shade"></div>
                <div class="wrap news-slide-layout">
                    <div class="news-slide-copy">
                        <p class="news-hero-label"><span></span> <?= $isCompanyIntro ? 'YMR MARINE SOLUTIONS LLP' : "WHAT'S NEW AT YMR" ?></p>
                        <?php if (!$isCompanyIntro): ?><p class="news-story-meta"><?= nr_h($story['category_name']) ?> <span>·</span> <?= nr_h(nr_date($story)) ?></p><?php endif; ?>
                        <h2><?= nr_h($story['title']) ?></h2>
                        <p class="news-story-summary"><?= nr_h($story['summary']) ?></p>
                        <a class="button button-primary news-story-link" href="<?= nr_h($baseUrl . $destination) ?>"><?= $isCompanyIntro ? 'Explore services' : 'Read full story' ?> <span aria-hidden="true">↗</span></a>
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
