<?php
// Rendered inside service.php. Coordinates are relative to the ship diagram below.
$areas = [
  'hull' => ['Hull & structure', 85, 'bottom',
    'Look for visible corrosion, distortion, coating breakdown and signs of repairs on accessible steelwork.',
    'A freshly painted section can hide the history of a repair. Ask for the repair record and any recent thickness measurements.'],
  'engine' => ['Engine room', 19, 'bottom',
    'Compare the visible condition of engines, pumps and auxiliary systems with running hours and available maintenance records.',
    'An approaching overhaul can affect the first months of ownership. Ask what work is due and whether the necessary parts are available.'],
  'bridge' => ['Navigation bridge', 27, 'top',
    'Review accessible navigation equipment and available defect and service records. Operational demonstrations depend on permission.',
    'An installed unit may still need service. Establish which functions were demonstrated and what remains to be verified.'],
  'holds' => ['Cargo holds', 52, 'bottom',
    'Where access permits, inspect hold surfaces, hatch covers, seals and closing arrangements for damage or signs of water entry.',
    'A stain does not identify the source of moisture. Ask whether further hatch testing is warranted for the cargo you intend to carry.'],
  'deck' => ['Deck machinery', 70, 'top',
    'Observe fitted cranes, winches and other accessible deck equipment. Compare visible wear or leakage with the service history.',
    'If the intended trade depends on shipboard cranes, ask for the latest test records and details of any operating restrictions.'],
  'safety' => ['Safety equipment', 7, 'top',
    'Review accessible lifesaving and firefighting equipment alongside available inspection and servicing records.',
    'Check which service dates fall shortly after delivery so you can plan for attendance, replacement or further verification.']
];
$stages = [
 ['Buyer brief','Define the purchase priorities','Share the vessel particulars, proposed trade and concerns with the surveyor. Agree what can be accessed, demonstrated and photographed.','Agreed scope and access limits'],
 ['On board','Compare condition with records','Review accessible spaces alongside available class status, statutory certificates, maintenance logs and dry-dock records.','Observations, available photographs and record gaps'],
 ['Findings','Identify what needs follow-up','Discuss the issues that could affect the purchase. Separate visible defects from items that still require a test, repair estimate or specialist opinion.','Questions for the seller and priority checks'],
 ['Report','Review the evidence before committing','The written assessment brings together the observations, supporting evidence and inspection limits. Use it to plan follow-up work and inform purchase discussions.','Prioritised condition report']
];
?>
<nav class="ys-section-nav" aria-label="On this page"><div class="ys-wrap">
  <a href="#service-overview">Vessel explorer</a><a href="#purchase-example">Buyer example</a><a href="#survey-process">Inspection process</a><a href="#client-reviews">Client reviews</a><a href="#survey-faq">FAQs</a>
</div></nav>
<div class="ypi">
<section id="service-overview" class="ys-section ys-wrap">
  <header class="pi-head"><h2>Know the vessel<br>before you commit.</h2>
  <p>An independent inspection helps buyers weigh the condition of a ship against the work it may need. Select an area of this bulk carrier to see what a surveyor can check and what to ask the seller.</p></header>
  <div class="pi-explorer" id="survey-scope">
    <div class="pi-chart">
      <div class="pi-hint">Explore the vessel <span>Bulk carrier</span></div>
      <div class="pi-drawing">
        <?php require __DIR__ . '/purchase-vessel.php'; ?>
        <div class="pi-pins" hidden role="group" aria-label="Inspection areas">
        <?php foreach($areas as $id => [$name,$x,$edge]): ?>
          <button class="pi-pin pi-<?= $edge ?>" type="button" style="--x:<?= $x ?>%" data-zone="<?= $id ?>" aria-controls="pi-<?= $id ?>" aria-pressed="false"><?= $svcEscape($name) ?></button>
        <?php endforeach; ?>
        </div>
      </div>
      <div class="pi-caption">Illustrative vessel <span>Access and equipment vary by ship.</span></div>
    </div>
    <div class="pi-notes">
      <div aria-live="polite" aria-atomic="true">
      <?php foreach($areas as $id => [$name,$x,$edge,$look,$ask]): ?>
        <article id="pi-<?= $id ?>">
          <h3><?= $svcEscape($name) ?></h3>
          <h4>Inspection focus</h4><p><?= $svcEscape($look) ?></p>
          <h4>For the buyer</h4><p><?= $svcEscape($ask) ?></p>
        </article>
      <?php endforeach; ?>
      </div>
      <div class="pi-turn" hidden>
        <button type="button" aria-label="Previous inspection area">←</button>
        <button type="button" aria-label="Next inspection area">Next area <span>→</span></button>
      </div>
    </div>
  </div>
</section>
<section id="purchase-example" class="pi-case">
 <div class="ys-wrap ys-section">
  <figure><img loading="lazy" src="assets/images/inspection/bridge.jpg" alt="Ship’s bridge and enclosed lifeboat"></figure>
  <div><span class="pi-label">Illustrative buyer scenario</span>
  <h2>Installed. But was it tested?</h2>
  <p>A buyer sees two radar units listed in a vessel’s particulars. During the port visit, the crew can demonstrate only one. The second unit’s condition remains unverified.</p>
  <p><strong>Before agreeing a price,</strong> the buyer can request a demonstration and recent service records. If a fault is confirmed, a repair quotation gives both sides a figure to discuss.</p>
  </div>
 </div>
</section>
<section class="ys-section ys-wrap ys-workflow" id="survey-process">
 <div class="ys-workflow-heading"><h2>From buyer brief to condition report.</h2><p>The vessel, intended trade and access arrangements shape the inspection.</p></div>
 <div class="ys-workflow-steps" role="group" aria-label="Inspection stages" hidden>
 <?php foreach ($stages as $i => $stage): ?>
 <button type="button" class="ys-workflow-step" aria-controls="pi-step-<?= $i ?>" aria-pressed="false"><span class="ys-workflow-marker"><?= $i+1 ?></span><strong><?= $svcEscape($stage[0]) ?></strong></button>
 <?php endforeach; ?>
 </div>
 <div aria-live="polite">
 <?php foreach ($stages as $i => [$label,$title,$copy,$record]): ?>
 <article class="ys-workflow-panel" id="pi-step-<?= $i ?>">
 <div><h3><?= $svcEscape($title) ?></h3><p><?= $svcEscape($copy) ?></p></div>
 <div class="ys-workflow-output"><span>Documented output</span><p><?= $svcEscape($record) ?></p></div>
 </article>
 <?php endforeach; ?>
 </div>
</section>
</div>
