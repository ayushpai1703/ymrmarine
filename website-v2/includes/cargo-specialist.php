<?php
// The shared service.php supplies $selected, $key, $svcEscape, $svcUrl.
// All content below is editorial data from the local cargo-specialists.php configuration.
$cs = $selected;
$csType = $cs['visual'];
?>
<nav class="ys-section-nav" aria-label="On this page"><div class="ys-wrap">
 <a href="#service-overview">Overview</a><a href="#survey-process">Explore the survey</a><a href="#survey-scope">Scope</a><a href="#client-reviews">Client reviews</a><a href="#survey-faq">FAQs</a>
</div></nav>
<div class="ycs ycs-<?= $svcEscape($cs['family']) ?>">
 <section class="ys-wrap ycs-intro" id="service-overview">
  <div><a class="ycs-parent" href="<?= $svcEscape($svcUrl('cargo-survey')) ?>">Cargo survey <span aria-hidden="true">↗</span></a><h2><?= $svcEscape($cs['headline']) ?></h2></div>
  <p><?= $svcEscape($cs['overview']) ?></p>
 </section>
 <section class="ys-wrap ycs-feature" id="survey-process" data-ycs-switch data-type="<?= $svcEscape($csType) ?>" data-stage="0">
  <header class="ycs-feature-title"><h2><?= $svcEscape($cs['feature_heading']) ?></h2><p>Explore the observations and records relevant to the survey.</p></header>
  <div class="ycs-controls" role="group" aria-label="Survey evidence" hidden>
   <?php foreach ($cs['stages'] as $i=>$stage): ?>
    <button type="button" aria-pressed="false" aria-controls="ycs-stage-<?= $i ?>"><span class="ycs-point" aria-hidden="true"></span><?= $svcEscape($stage['label']) ?></button>
   <?php endforeach; ?>
  </div>
  <div class="ycs-interactive">
   <div class="ycs-visual">
    <?php if ($csType === 'tally'): ?>
     <div class="ycs-quantity-top"><span>Illustrative cargo count</span><strong data-ycs-value>500</strong><span data-ycs-caption>units expected</span></div>
     <div class="ycs-tally-graphic" role="img" aria-label="Example tally, 500 expected, 496 recorded, difference of 4 units">
      <div><label>Expected <b>500</b></label><span><i style="--bar:100%"></i></span></div>
      <div><label>Recorded <b>496</b></label><span><i style="--bar:99.2%"></i></span></div>
     </div><p class="ycs-visual-note">Four-unit difference · hypothetical, not a loss determination.</p>
    <?php elseif ($csType === 'draft'): ?>
     <div class="ycs-quantity-top"><span>Conceptual vessel profile</span><strong data-ycs-value>Initial</strong><span data-ycs-caption>displacement record</span></div>
     <div class="ycs-draft-diagram" role="img" aria-label="Conceptual vessel hull relative to a waterline; no draft readings or cargo weight are calculated">
      <div class="ycs-draft-water"></div><div class="ycs-draft-ship"><i></i><i></i><i></i><i></i><div></div></div><div class="ycs-waterline"><span>Waterline</span></div>
     </div><p class="ycs-visual-note">Illustration only. Changes in displacement are not cargo weight without the appropriate assessment and corrections.</p>
    <?php elseif ($csType === 'ullage'): ?>
     <div class="ycs-quantity-top"><span>Conceptual liquid cargo tank</span><strong data-ycs-value>Initial</strong><span data-ycs-caption>tank snapshot</span></div>
     <div class="ycs-tank-graphic" role="img" aria-label="Conceptual tanks with different liquid levels, showing ullage as space above the liquid">
      <div><div class="ycs-tank"><i style="--level:34%"></i><span>Ullage</span></div><b>Initial</b></div>
      <div><div class="ycs-tank"><i style="--level:69%"></i><span>Ullage</span></div><b>Final</b></div>
     </div><p class="ycs-visual-note">Illustrative liquid levels, not actual readings or volume calculations.</p>
    <?php elseif ($csType === 'hold'): ?>
     <div class="ycs-record-heading">Illustrative assessment record</div>
     <div class="ycs-hold-diagram" aria-hidden="true"><div class="ycs-hold-top"></div><div class="ycs-hold-walls"><div></div><div></div><div></div></div></div>
     <div class="ycs-record-index"><?php foreach ($cs['stages'] as $i=>$stage): ?><span data-ycs-zone="<?= $i ?>"><?= $svcEscape($stage['artifact']) ?></span><?php endforeach; ?></div>
     <p class="ycs-visual-note">Conceptual cargo space; not a real vessel plan or entry instruction.</p>
    <?php elseif ($csType === 'seal'): ?>
     <div class="ycs-record-heading">Illustrative witness record</div><div class="ycs-seal-card"><div class="ycs-seal-symbol" aria-hidden="true"><i></i></div><strong data-ycs-value>Identifier</strong><span data-ycs-caption>Earlier record</span></div>
     <div class="ycs-record-index"><?php foreach ($cs['stages'] as $i=>$stage): ?><span data-ycs-zone="<?= $i ?>"><?= $svcEscape($stage['artifact']) ?></span><?php endforeach; ?></div><p class="ycs-visual-note">No actual seal identifier or authorised opening is represented.</p>
    <?php elseif ($csType === 'network'): ?>
     <div class="ycs-record-heading">Illustrative coordination record</div><div class="ycs-network"><div>Vessel</div><div>Terminal</div><strong>Agreed<br>liaison</strong><div>Instructing party</div><div>Other relevant parties</div></div>
     <div class="ycs-record-index"><?php foreach ($cs['stages'] as $i=>$stage): ?><span data-ycs-zone="<?= $i ?>"><?= $svcEscape($stage['artifact']) ?></span><?php endforeach; ?></div><p class="ycs-visual-note">Responsibilities and communication channels depend on the instruction.</p>
    <?php else: ?>
     <div class="ycs-photo"><img src="assets/images/<?= $svcEscape($cs['image']) ?>" alt="" loading="lazy"><div class="ycs-photo-overlay"><span>Illustrative evidence record</span><strong data-ycs-value><?= $svcEscape($cs['stages'][0]['artifact']) ?></strong><span data-ycs-caption><?= $svcEscape($cs['stages'][0]['caption']) ?></span></div></div><p class="ycs-visual-note">Reference photograph, not a documented YMR assignment or incident.</p>
    <?php endif; ?>
   </div>
   <div class="ycs-panels">
    <?php foreach ($cs['stages'] as $i=>$stage): ?>
    <article id="ycs-stage-<?= $i ?>" data-ycs-panel data-value="<?= $svcEscape($stage['artifact']) ?>" data-caption="<?= $svcEscape($stage['caption']) ?>">
     <h3><?= $svcEscape($stage['question']) ?></h3>
     <p><?= $svcEscape($stage['detail']) ?></p>
     <div class="ycs-output"><span>Documented output</span><strong><?= $svcEscape($stage['output']) ?></strong></div>
    </article>
    <?php endforeach; ?>
   </div>
  </div>
 </section>
 <section id="survey-scope" class="ycs-scope"><div class="ys-wrap ycs-scope-layout">
  <div><h2>What the survey covers.</h2><div class="ycs-scope-list"><?php foreach ($cs['scope'] as [$title,$copy]): ?><article><h3><?= $svcEscape($title) ?></h3><p><?= $svcEscape($copy) ?></p></article><?php endforeach; ?></div></div>
  <aside class="ycs-report"><h3>Survey findings</h3><ul><?php foreach ($cs['deliverables'] as $item): ?><li><?= $svcEscape($item) ?></li><?php endforeach; ?></ul><h3>Who uses this service?</h3><ul><?php foreach ($cs['clients'] as $item): ?><li><?= $svcEscape($item) ?></li><?php endforeach; ?></ul><p>Final scope, evidence and deliverables are subject to the agreed instruction and available access.</p></aside>
 </div></section>
 <section class="ys-wrap ycs-method"><h2>From instruction to report.</h2><div><?php foreach ($cs['process'] as $i=>[$title,$copy]): ?><article><span><?= sprintf('%02d',$i+1) ?></span><h3><?= $svcEscape($title) ?></h3><p><?= $svcEscape($copy) ?></p></article><?php endforeach; ?></div></section>
</div>
