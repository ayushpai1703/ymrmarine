<?php
require __DIR__ . '/../config/homepage-news.php';
$heroEscape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$heroUrl = static function (string $path) use ($baseUrl): string {
    if (preg_match('~^https://~i', $path)) { return $path; }
    if ($path === '' || preg_match('~^(?:[a-z][a-z0-9+.-]*:|//|/|\\\\)~i', $path)) { return ''; }
    return $baseUrl . $path;
};
?>
<section class="news-hero" id="news-hero" aria-label="What's new at YMR" aria-roledescription="carousel" data-news-hero>
    <h1 class="news-visually-hidden">YMR Marine Solutions LLP — Independent marine surveying and inspection</h1>
    <div class="news-hero-stage">
        <?php foreach ($heroStories as $i => $story): ?>
            <?php $photo = $heroUrl($story['image']); $destination = $heroUrl($story['url']); ?>
            <article class="news-slide<?= $i === 0 ? ' is-active' : '' ?>" data-news-slide role="group" aria-roledescription="slide" aria-label="<?= $i+1 ?> of <?= count($heroStories) ?>" <?= $i !== 0 ? 'aria-hidden="true" inert' : '' ?>>
                <?php if ($photo !== ''): ?><img class="news-slide-image" src="<?= $heroEscape($photo) ?>" alt="" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="eager"' ?> decoding="async"><?php endif; ?>
                <div class="news-slide-shade"></div>
                <div class="wrap news-slide-layout">
                    <div class="news-slide-copy">
                        <p class="news-hero-label"><span></span> WHAT'S NEW AT YMR</p>
                        <p class="news-story-meta"><?= $heroEscape($story['category']) ?><?php if ($isNewsPreview): ?> <span>·</span> Illustrative preview<?php elseif (!empty($story['date'])): ?> <span>·</span> <?= $heroEscape($story['date']) ?><?php endif; ?></p>
                        <h2><?= $heroEscape($story['title']) ?></h2>
                        <p class="news-story-summary"><?= $heroEscape($story['summary']) ?></p>
                        <?php if ($destination !== ''): ?><a class="button button-primary news-story-link" href="<?= $heroEscape($destination) ?>"><?= $isNewsPreview ? 'Read more' : 'Read full story' ?> <span aria-hidden="true">↗</span></a><?php endif; ?>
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
