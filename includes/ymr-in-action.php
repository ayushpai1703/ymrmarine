<?php
require_once __DIR__ . '/homepage-cms.php';
require_once __DIR__ . '/site-visibility.php';
$actionBase = isset($baseUrl) ? $baseUrl : './';
$operations = hp_action_cards($actionBase);
?>
<section class="ymr-action" id="ymr-in-action" aria-labelledby="ymr-action-heading" data-story-count="<?= count($operations) ?>">
  <div class="ymr-action__wrap">
    <header class="ymr-action__header">
      <div><p class="ymr-action__eyebrow">BEYOND THE SURVEY</p><h2 id="ymr-action-heading">YMR <strong>IN ACTION.</strong></h2></div>
      <div class="ymr-action__intro">
        <p>Explore the work, people and technical expertise behind marine surveying and inspection.</p>
        <?php if (ymr_section_visible('news')): ?><a href="<?= nr_h($actionBase . 'newsroom.php#nr-stories') ?>">View all stories <span aria-hidden="true">↗</span></a><?php endif; ?>
      </div>
    </header>
    <?php if ($operations): $featured = $operations[0]; ?>
    <article class="ymr-action__featured">
      <div class="ymr-action__visual"><img src="<?= nr_h($featured['image']) ?>" alt="<?= nr_h($featured['alt']) ?>" loading="lazy" decoding="async"></div>
      <div class="ymr-action__story">
        <span class="ymr-action__category"><?= nr_h($featured['category']) ?></span>
        <h3><?= nr_h($featured['title']) ?></h3><p><?= nr_h($featured['summary']) ?></p>
        <a href="<?= nr_h($featured['url']) ?>"><?= nr_h($featured['label']) ?> <span aria-hidden="true">↗</span></a>
      </div>
    </article>
    <?php else: ?>
    <p class="ymr-action__empty">New stories will appear here as they are published.</p>
    <?php endif; ?>
    <?php if (count($operations) > 1): ?>
    <div class="ymr-action__subheading"></div>
    <div class="ymr-action__grid">
      <?php foreach (array_slice($operations, 1) as $operation): ?>
      <article class="ymr-action__tile">
        <div class="ymr-action__tile-image"><img src="<?= nr_h($operation['image']) ?>" alt="<?= nr_h($operation['alt']) ?>" loading="lazy" decoding="async"></div>
        <div class="ymr-action__tile-body">
          <span class="ymr-action__category"><?= nr_h($operation['category']) ?></span>
          <h4><?= nr_h($operation['title']) ?></h4><p><?= nr_h($operation['summary']) ?></p>
          <a href="<?= nr_h($operation['url']) ?>"><?= nr_h($operation['label']) ?> <span aria-hidden="true">↗</span></a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
