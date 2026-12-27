<?php
// Included only for BQS and ROB. The shared route supplies $key, $selected, $svcEscape and $svcUrl.
$isBqs = $key === 'bunker-quantity-survey';
$grades = [
 ['VLSFO','Very Low Sulphur Fuel Oil',320,'80%'],
 ['LSMGO','Low Sulphur Marine Gas Oil',80,'20%'],
];
?>
<nav class="ys-section-nav" aria-label="On this page"><div class="ys-wrap">
 <a href="#service-overview">Overview</a><a href="#survey-process"><?= $isBqs ? 'Delivery journey' : 'Fuel inventory' ?></a><a href="#survey-scope">Scope</a><a href="#client-reviews">Client reviews</a><a href="#survey-faq">FAQs</a>
</div></nav>
<div class="yfs">
<section class="ys-wrap yfs-intro" id="service-overview">
 <h2><?= $svcEscape($selected['headline']) ?></h2>
 <p><?= $svcEscape($selected['overview']) ?></p>
</section>
<section class="ys-wrap yfs-feature" id="survey-process">
<?php if ($isBqs): ?>
 <div class="yfs-feature-heading"><h2>Follow the fuel delivery.</h2><p>Explore how the evidence changes across the three stages of a bunker quantity survey.</p></div>
 <div class="yfs-journey" data-yfs-switch>
  <div class="yfs-controls" role="group" aria-label="Delivery stage" hidden>
   <?php foreach ($selected['process'] as $i => [$title,$copy]): ?>
    <button type="button" aria-pressed="false" aria-controls="yfs-stage-<?= $i ?>"><span class="yfs-dot" aria-hidden="true"></span><?= $svcEscape($title) ?></button>
   <?php endforeach; ?>
  </div>
  <div class="yfs-panels">
   <?php foreach ($selected['process'] as $i => [$title,$copy]): [$question,$record,$output] = $selected['evidence'][$i]; ?>
    <article id="yfs-stage-<?= $i ?>" data-yfs-panel class="yfs-stage">
     <div class="yfs-stage-visual">
      <div class="yfs-evidence-sheet"><span><?= $svcEscape($title) ?></span><h3><?= $svcEscape($question) ?></h3><div class="yfs-paper-line"></div><p><?= $svcEscape($record) ?></p></div>
      <div class="yfs-sheet-caption">Evidence reviewed · indicative</div>
     </div>
     <div class="yfs-stage-copy"><h3><?= $svcEscape($title) ?></h3><p><?= $svcEscape($copy) ?></p><div class="yfs-output"><strong>Documented output</strong><p><?= $svcEscape($output) ?></p></div></div>
    </article>
   <?php endforeach; ?>
  </div>
 </div>
 <p class="yfs-note">The actual measurement method, attendance and documentation depend on the instruction and local requirements.</p>
<?php else: ?>
 <div class="yfs-feature-heading"><h2>Fuel inventory, at a glance.</h2><p>A remaining-on-board assessment produces a snapshot of fuel quantities at an agreed time, not a record of a delivery.</p></div>
 <div class="yfs-inventory" data-yfs-switch>
  <div class="yfs-inventory-main">
   <div class="yfs-total"><div><span>Illustrative total fuel on board</span><strong>400 <small>MT</small></strong></div><span class="yfs-example">Hypothetical example<br>No live vessel data</span></div>
   <div class="yfs-ship" role="img" aria-label="Conceptual ship-shaped graphic showing 80 percent VLSFO and 20 percent LSMGO; not a real tank arrangement">
    <div class="yfs-ship-hull"><div class="yfs-ship-deck"><span class="yfs-accommodation"></span><span class="yfs-grade-zone yfs-zone-a" data-yfs-zone="0">VLSFO</span><span class="yfs-grade-zone yfs-zone-b" data-yfs-zone="1">LSMGO</span></div></div>
   </div>
   <div class="yfs-proportion" aria-hidden="true"><span></span><span></span></div>
   <div class="yfs-grade-buttons" role="group" aria-label="Illustrative fuel grades">
    <?php foreach ($grades as $i=>[$abbr,$name,$qty,$share]): ?>
    <button type="button" disabled aria-pressed="false" aria-controls="yfs-grade-<?= $i ?>"><span class="yfs-swatch"></span><span><?= $svcEscape($abbr) ?><small><?= $svcEscape($name) ?></small></span><strong><?= $qty ?> MT</strong></button>
    <?php endforeach; ?>
   </div>
  </div>
  <div class="yfs-grade-details">
   <?php foreach ($grades as $i=>[$abbr,$name,$qty,$share]): ?>
    <article data-yfs-panel id="yfs-grade-<?= $i ?>"><span class="yfs-grade-share"><?= $svcEscape($share) ?></span><h3><?= $svcEscape($name) ?></h3><p>In this example, <?= $qty ?> metric tonnes of the total inventory are recorded as <?= $svcEscape($abbr) ?> at the reference time.</p></article>
   <?php endforeach; ?>
   <div class="yfs-output"><strong>Documented output</strong><p>Fuel inventory by grade, reference time and supporting observations, subject to the agreed scope.</p></div>
  </div>
 </div>
 <p class="yfs-note">Conceptual illustration only. The graphic is not a vessel tank plan; quantities and proportions are fictional, not survey results.</p>
<?php endif; ?>
</section>
<section id="survey-scope" class="yfs-scope">
 <div class="ys-wrap yfs-scope-grid">
  <div><h2>What the survey covers.</h2><div class="yfs-scope-list"><?php foreach ($selected['scope'] as [$title,$copy]): ?><article><h3><?= $svcEscape($title) ?></h3><p><?= $svcEscape($copy) ?></p></article><?php endforeach; ?></div></div>
  <aside class="yfs-reports"><h3>Survey findings</h3><ul><?php foreach ($selected['deliverables'] as $item): ?><li><?= $svcEscape($item) ?></li><?php endforeach; ?></ul><h3>Who uses this service?</h3><ul><?php foreach ($selected['clients'] as $client): ?><li><?= $svcEscape($client) ?></li><?php endforeach; ?></ul>
  <?php if ($isBqs && ymr_section_visible('commercial')): ?><a href="commercial-offerings.php">Explore published commercial offerings →</a><?php else: ?><a href="<?= $svcEscape($svcUrl('on-hire-survey')) ?>">Explore on-hire surveys →</a><?php endif; ?></aside>
 </div>
</section>
</div>
