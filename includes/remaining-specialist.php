<?php
// Shared service.php supplies the validated route, selected record and escape helpers.
$rs = $selected;
$rsProvisional = !empty($rs['provisional']);
?>
<nav class="ys-section-nav" aria-label="On this page"><div class="ys-wrap">
 <a href="#service-overview">Overview</a>
 <?php if ($rsProvisional): ?><a href="#survey-enquiry">Enquiry details</a><?php else: ?><a href="#survey-process">Explore the survey</a><a href="#survey-scope">Scope</a><a href="#client-reviews">Client reviews</a><?php endif; ?>
 <a href="#survey-faq">FAQs</a>
</div></nav>
<div class="yrs">
 <section class="ys-wrap yrs-intro" id="service-overview">
  <div><a class="yrs-parent" href="service.php#survey-directory">All services <span aria-hidden="true">↗</span></a><h2><?= $svcEscape($rs['headline']) ?></h2></div>
  <p><?= $svcEscape($rs['overview']) ?></p>
 </section>
 <?php if ($rsProvisional): ?>
 <section class="ys-wrap yrs-enquiry" id="survey-enquiry">
  <div><h2>Tell us about your requirement.</h2><p>Provide the information available to you. Our operations team can then discuss the applicable survey scope.</p><a class="yrs-cta" href="contact.php?service=<?= $svcEscape(rawurlencode($key)) ?>">Contact YMR operations →</a></div>
  <aside><h3>Useful information to share</h3><ul><?php foreach ($rs['enquiry_details'] as $item): ?><li><?= $svcEscape($item) ?></li><?php endforeach; ?></ul></aside>
 </section>
 <?php else: ?>
 <section class="ys-wrap yrs-feature" id="survey-process" data-yrs-switch data-stage="0">
  <header class="yrs-feature-title"><h2><?= $svcEscape($rs['feature_heading']) ?></h2><p>Explore the relevant survey evidence and expected record.</p></header>
  <div class="yrs-controls" role="group" aria-label="Survey evidence" hidden>
   <?php foreach ($rs['stages'] as $i=>$stage): ?><button type="button" aria-pressed="false" aria-controls="yrs-stage-<?= $i ?>"><span class="yrs-point" aria-hidden="true"></span><?= $svcEscape($stage['label']) ?></button><?php endforeach; ?>
  </div>
  <div class="yrs-interactive">
   <div class="yrs-visual">
    <?php if ($rs['visual'] === 'photo'): ?>
     <div class="yrs-photo"><img src="assets/images/<?= $svcEscape($rs['image']) ?>" alt="" loading="lazy"><div class="yrs-photo-overlay"><span>Illustrative survey record</span><strong data-yrs-value><?= $svcEscape($rs['stages'][0]['artifact']) ?></strong></div></div>
     <p class="yrs-note">Reference photograph, not a documented YMR assignment.</p>
    <?php elseif ($rs['visual'] === 'map'): ?>
     <div class="yrs-record-heading">Illustrative record references</div>
     <div class="yrs-map" aria-label="Conceptual measurement record references; no actual readings"><?php foreach ($rs['stages'] as $i=>$stage): ?><span data-yrs-zone="<?= $i ?>"><?= $svcEscape($stage['artifact']) ?></span><?php endforeach; ?></div>
     <strong class="yrs-visual-value" data-yrs-value><?= $svcEscape($rs['stages'][0]['artifact']) ?></strong>
     <p class="yrs-note">Conceptual references only; no measurement plan, thickness readings or fitness assessment.</p>
    <?php else: ?>
     <div class="yrs-record-heading">Illustrative evidence register</div>
     <div class="yrs-record-index"><?php foreach ($rs['stages'] as $i=>$stage): ?><div data-yrs-zone="<?= $i ?>"><span><?= sprintf('%02d',$i+1) ?></span><strong><?= $svcEscape($stage['artifact']) ?></strong></div><?php endforeach; ?></div>
     <p class="yrs-note">Example record categories only; no actual equipment, claims or inspection results.</p>
    <?php endif; ?>
   </div>
   <div class="yrs-panels">
    <?php foreach ($rs['stages'] as $i=>$stage): ?><article id="yrs-stage-<?= $i ?>" data-yrs-panel data-value="<?= $svcEscape($stage['artifact']) ?>">
     <h3><?= $svcEscape($stage['artifact']) ?></h3><p><?= $svcEscape($stage['detail']) ?></p><div class="yrs-output"><span>Record</span><strong><?= $svcEscape($stage['output']) ?></strong></div>
    </article><?php endforeach; ?>
   </div>
  </div>
 </section>
 <section id="survey-scope" class="yrs-scope"><div class="ys-wrap yrs-scope-layout">
  <div><h2>What the survey covers.</h2><div class="yrs-scope-list"><?php foreach ($rs['scope'] as [$title,$copy]): ?><article><h3><?= $svcEscape($title) ?></h3><p><?= $svcEscape($copy) ?></p></article><?php endforeach; ?></div></div>
  <aside class="yrs-report"><h3>Survey findings</h3><ul><?php foreach ($rs['deliverables'] as $item): ?><li><?= $svcEscape($item) ?></li><?php endforeach; ?></ul><h3>Who uses this service?</h3><ul><?php foreach ($rs['clients'] as $item): ?><li><?= $svcEscape($item) ?></li><?php endforeach; ?></ul><p>Final scope, attendance and deliverables depend on the agreed instruction and available access.</p></aside>
 </div></section>
 <section class="ys-wrap yrs-method"><h2>From instruction to report.</h2><div><?php foreach ($rs['process'] as $i=>[$title,$copy]): ?><article><span><?= sprintf('%02d',$i+1) ?></span><h3><?= $svcEscape($title) ?></h3><p><?= $svcEscape($copy) ?></p></article><?php endforeach; ?></div></section>
 <?php endif; ?>
</div>
