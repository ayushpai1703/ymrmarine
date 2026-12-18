<?php
$operations = require __DIR__ . '/../config/field-operations.php';
$actionBase = isset($baseUrl) ? $baseUrl : './';
$escapeAction = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<section class="ymr-action" id="ymr-in-action" aria-labelledby="ymr-action-heading">
  <div class="ymr-action__wrap">
    <header class="ymr-action__header">
      <div><p class="ymr-action__eyebrow">BEYOND THE SURVEY</p><h2 id="ymr-action-heading">YMR <strong>IN ACTION.</strong></h2></div>
      <p>Explore the work, people and technical expertise behind marine surveying and inspection.</p>
    </header>
    <?php if (!empty($operations)): $featured = $operations[0]; ?>
    <article class="ymr-action__featured">
      <div class="ymr-action__visual"><img src="<?= $escapeAction($actionBase . $featured['image']) ?>" alt="<?= $escapeAction($featured['image_alt']) ?>" loading="lazy" onerror="this.classList.add('image-unavailable')"></div>
      <div class="ymr-action__story"><span class="ymr-action__category"><?= $escapeAction($featured['category']) ?></span><h3><?= $escapeAction($featured['title']) ?></h3><p><?= $escapeAction($featured['description']) ?></p><a href="<?= $escapeAction($actionBase . $featured['link']) ?>"><?= $escapeAction($featured['link_label']) ?> <span aria-hidden="true">↗</span></a></div>
    </article>
    <?php endif; ?>
    <?php if (count($operations) > 1): ?>
    <div class="ymr-action__subheading"></div>
    <div class="ymr-action__grid">
      <?php foreach (array_slice($operations, 1, 2) as $operation): ?>
      <article class="ymr-action__tile"><div class="ymr-action__tile-image"><img src="<?= $escapeAction($actionBase . $operation['image']) ?>" alt="<?= $escapeAction($operation['image_alt']) ?>" loading="lazy"></div><div class="ymr-action__tile-body"><span class="ymr-action__category"><?= $escapeAction($operation['category']) ?></span><h4><?= $escapeAction($operation['title']) ?></h4><p><?= $escapeAction($operation['description']) ?></p><a href="<?= $escapeAction($actionBase . $operation['link']) ?>"><?= $escapeAction($operation['link_label']) ?> <span aria-hidden="true">↗</span></a></div></article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
