<?php
require_once __DIR__ . '/homepage-cms.php';
$operations = hp_stories('in-action');
$actionBase = isset($baseUrl) ? $baseUrl : './';
?>
<section class="ymr-action" id="ymr-in-action" aria-labelledby="ymr-action-heading" data-story-count="<?= count($operations) ?>">
  <div class="ymr-action__wrap">
    <header class="ymr-action__header">
      <div><p class="ymr-action__eyebrow">BEYOND THE SURVEY</p><h2 id="ymr-action-heading">YMR <strong>IN ACTION.</strong></h2></div>
      <div class="ymr-action__intro">
        <p>Explore the work, people and technical expertise behind marine surveying and inspection.</p>
        <a href="<?= nr_h($actionBase . 'newsroom.php#nr-stories') ?>">View all stories <span aria-hidden="true">↗</span></a>
      </div>
    </header>
    <?php if ($operations): $featured = $operations[0]; $image = nr_image($featured, 'hero'); ?>
    <article class="ymr-action__featured">
      <div class="ymr-action__visual"><img src="<?= nr_h($actionBase . $image) ?>" alt="<?= nr_h($image === CMS_IMAGE_FALLBACK ? '' : $featured['alt']) ?>" loading="lazy" decoding="async"></div>
      <div class="ymr-action__story">
        <span class="ymr-action__category"><?= nr_h($featured['category_name']) ?></span>
        <h3><?= nr_h($featured['title']) ?></h3><p><?= nr_h($featured['summary']) ?></p>
        <a href="<?= nr_h($actionBase . nr_link($featured)) ?>">Read full story <span aria-hidden="true">↗</span></a>
      </div>
    </article>
    <?php else: ?>
    <p class="ymr-action__empty">New stories will appear here as they are published.</p>
    <?php endif; ?>
    <?php if (count($operations) > 1): ?>
    <div class="ymr-action__subheading"></div>
    <div class="ymr-action__grid">
      <?php foreach (array_slice($operations, 1, 2) as $operation): $image = nr_image($operation, 'listing'); ?>
      <article class="ymr-action__tile">
        <div class="ymr-action__tile-image"><img src="<?= nr_h($actionBase . $image) ?>" alt="<?= nr_h($image === CMS_IMAGE_FALLBACK ? '' : $operation['alt']) ?>" loading="lazy" decoding="async"></div>
        <div class="ymr-action__tile-body">
          <span class="ymr-action__category"><?= nr_h($operation['category_name']) ?></span>
          <h4><?= nr_h($operation['title']) ?></h4><p><?= nr_h($operation['summary']) ?></p>
          <a href="<?= nr_h($actionBase . nr_link($operation)) ?>">Read full story <span aria-hidden="true">↗</span></a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
