<?php
// Cargo content for the shared service.php route. Each stage stands on its own.
$cargoJourney = [
    ['Before loading', 'preloading', 'Workers inspecting a shipment at a container terminal',
     'How did the goods look before loading?',
     'A surveyor checks the accessible goods, packaging and identifying marks against the available shipment records. Visible dents, tears or moisture are recorded before handling begins.',
     'Dated photographs and notes on any existing damage, linked to package marks where possible.'],
    ['Loading', 'loading', 'Cargo vessel alongside gantry cranes during port operations',
     'What went on board?',
     'For a shipment of crates, the surveyor can tally units as they move aboard and record visible handling damage. For bulk cargo, the agreed measurement method takes the place of a piece count.',
     'A loading tally or quantity record, with observations about handling and any exceptions.'],
    ['Discharge', 'discharge', 'Container handling equipment moving through a terminal',
     'What arrived at the other end?',
     'At the receiving port, the surveyor checks the quantity landed and the visible condition of the goods. Package marks help match individual items to earlier records when these are available.',
     'A discharge tally and a separate list of affected items, supported by photographs where permitted.'],
    ['Reporting', 'report', 'Two port workers reviewing documents beside shipping containers',
     'Where do the records differ?',
     'The surveyor compares the available records, identifies differences and explains any gaps in access or evidence. This helps the parties decide what to check with the vessel, terminal or receiver.',
     'A report showing what was observed, which records were compared and which questions remain open.']
];
$cargoGroups = [
    'Quantity checks' => ['tally-survey','draft-survey','ullage-survey'],
    'Cargo condition' => ['pre-loading-cargo-condition','cargo-contamination-water-ingress','damage-survey'],
    'Holds & hatches' => ['hold-inspection','hold-cleanliness','unsealing-of-hatches'],
    'Port operations' => ['loading-supervision','discharge-supervision','port-captaincy']
];
?>
<nav class="ys-section-nav" aria-label="On this page"><div class="ys-wrap">
 <a href="#service-overview">Cargo journey</a>
 <a href="#cargo-tally">Tally example</a>
 <a href="#survey-scope">Related surveys</a>
 <a href="#client-reviews">Client reviews</a>
 <a href="#survey-faq">FAQs</a>
</div></nav>
<div class="ycargo">
<section class="ys-section ys-wrap" id="service-overview">
 <header class="yc-intro">
   <h2>Follow the cargo<br>from port to port.</h2>
   <p>When goods arrive damaged or short, the first question is often what changed along the way. Explore the records a surveyor can collect at each stage. You can arrange attendance at one stage or several.</p>
 </header>
 <div id="survey-process">
  <div class="yc-route" role="group" aria-label="Cargo survey stages" hidden>
  <?php foreach ($cargoJourney as $i => $item): ?>
   <button type="button" aria-pressed="false" aria-controls="yc-panel-<?= $i ?>">
     <span class="yc-point" aria-hidden="true"></span><?= $svcEscape($item[0]) ?>
   </button>
  <?php endforeach; ?>
  </div>
  <div class="yc-panels" aria-live="polite">
  <?php foreach ($cargoJourney as $i => [$stage,$image,$alt,$question,$explanation,$record]): ?>
   <article id="yc-panel-<?= $i ?>">
     <div class="yc-photo"><img src="assets/images/cargo/<?= $svcEscape($image) ?>.jpg" alt="<?= $svcEscape($alt) ?>" loading="<?= $i ? 'lazy' : 'eager' ?>"></div>
     <div class="yc-detail">
       <span class="yc-label yc-fallback"><?= $svcEscape($stage) ?></span>
       <h3><?= $svcEscape($question) ?></h3>
       <p><?= $svcEscape($explanation) ?></p>
       <div class="yc-record"><span class="yc-label">Survey record</span><p><?= $svcEscape($record) ?></p></div>
     </div>
   </article>
  <?php endforeach; ?>
  </div>
 </div>
</section>
<section id="cargo-tally">
 <div class="ys-section ys-wrap yc-tally-layout">
   <div class="yc-context"><span class="yc-label">Illustrative shipment</span>
     <h2>Did every crate arrive?</h2>
     <p>Imagine a ship loads 500 crates. The receiving team counts 496 at discharge, including 12 with damaged packaging.</p>
     <p>Those 12 crates are already in the discharge count. The difference to check is <strong>four crates</strong>. The packaging damage belongs in a separate condition record.</p>
     <p class="yc-assumption">This example assumes the same counting unit at both ports. A difference between tallies alone does not establish a loss or its cause.</p>
   </div>
   <div class="yc-sheet">
     <div class="yc-sheet-heading"><h3>Compare the tallies</h3><button type="button" class="yc-reset" hidden>Reset example <span aria-hidden="true">↺</span></button></div>
     <div class="yc-fields">
      <label>Loaded<input id="yc-loaded" type="text" inputmode="numeric" value="500" maxlength="9" readonly></label>
      <label>Discharged<input id="yc-landed" type="text" inputmode="numeric" value="496" maxlength="9" readonly></label>
      <label>Packaging damage<input id="yc-damaged" type="text" inputmode="numeric" value="12" maxlength="9" readonly></label>
     </div>
     <p class="yc-help">Counts in crates. Include crates with damaged packaging in the discharged total.</p>
     <div role="status" aria-atomic="true">
       <p class="yc-error" hidden></p>
       <div class="yc-results">
         <div><span id="yc-delta-label">Fewer discharged</span><strong id="yc-delta">4</strong></div>
         <div><span>Damaged packaging</span><strong id="yc-count">12</strong></div>
       </div>
       <p class="yc-action">Compare the loading tally with terminal receipts and the final discharge record. Check the 12 affected crates separately.</p>
     </div>
   </div>
 </div>
</section>
<section class="ys-section ys-wrap" id="survey-scope">
 <h2>Which survey do you need?</h2>
 <div class="yc-groups">
 <?php foreach ($cargoGroups as $category => $slugs): ?>
   <div><h3><?= $svcEscape($category) ?></h3>
   <?php foreach ($slugs as $slug): if (empty($catalogue[$slug])) continue; ?>
   <a href="<?= $svcEscape($svcUrl($slug)) ?>"><?= $svcEscape($catalogue[$slug]['name']) ?> <span aria-hidden="true">→</span></a>
   <?php endforeach; ?>
   </div>
 <?php endforeach; ?>
 </div>
</section>
</div>
