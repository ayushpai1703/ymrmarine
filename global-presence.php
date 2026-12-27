<?php
// The shared navigation reads these three core service entries.
$baseUrl = './';
$pageTitle = 'Global Presence | YMR Marine Solutions LLP';
$services = [
 ['Bunker Survey','bunkersurvey.jpg','Marine fuel quantities','bunker-survey'],
 ['Pre-Purchase Inspection','prepurchase.jpg','Vessel condition','pre-purchase-inspection'],
 ['Cargo Survey','cargosurvey.jpg','Cargo quantity and condition','cargo-survey']
];
require __DIR__.'/includes/header.php';
require __DIR__.'/includes/navigation.php';
$portRows=$profiles=[];
$directoryUnavailable=false;
require __DIR__ . '/includes/service-ports.php';
?>
<link rel="stylesheet" href="assets/coverage/coverage.css">
<link rel="stylesheet" href="assets/port-directory/directory.css">
<style>
#coverage-map #yc-regions {
  --yc-line: 1px solid rgba(165,207,226,.24);
  display:grid;
  gap:0;
  border:var(--yc-line);
}
#coverage-map #yc-regions > button.yc-region {
  box-sizing:border-box;
  margin:0;
  border:0;
}
#coverage-map #yc-regions {grid-template-columns:repeat(3,minmax(0,1fr))}
#coverage-map #yc-regions > button.yc-region:nth-child(n) {
  border-top:var(--yc-line);
  border-left:var(--yc-line);
}
#coverage-map #yc-regions > button.yc-region:nth-child(-n+3) {border-top:0}
#coverage-map #yc-regions > button.yc-region:nth-child(3n+1) {border-left:0}
@media (max-width:850px) {
#coverage-map #yc-regions {grid-template-columns:repeat(2,minmax(0,1fr))}
#coverage-map #yc-regions > button.yc-region:nth-child(n) {
  border-top:var(--yc-line);
  border-left:var(--yc-line);
}
#coverage-map #yc-regions > button.yc-region:nth-child(-n+2) {border-top:0}
#coverage-map #yc-regions > button.yc-region:nth-child(2n+1) {border-left:0}
}
@media (max-width:460px) {
#coverage-map #yc-regions {grid-template-columns:repeat(1,minmax(0,1fr))}
#coverage-map #yc-regions > button.yc-region:nth-child(n) {
  border-top:var(--yc-line);
  border-left:var(--yc-line);
}
#coverage-map #yc-regions > button.yc-region:nth-child(-n+1) {border-top:0}
#coverage-map #yc-regions > button.yc-region:nth-child(1n+1) {border-left:0}
}
</style>
<main id="main-content">
<?php if ($directoryUnavailable): ?>
<section style="padding:8vw;background:#071e31;color:white"><h1>Global Presence</h1>
<p role="status">The port directory is temporarily unavailable. Please try again later or <a style="color:#70e6ff" href="contact.php">contact operations</a>.</p></section>
<?php else: ?>
<section id="coverage-map" aria-labelledby="yc-heading">
  <div class="yc-hero">
    <div class="yc-stage">
      <div class="yc-story">
        <p class="yc-kicker"><span></span> GLOBAL PRESENCE</p>
        <h1 id="yc-heading">YOUR NEXT<br> PORT OF <em>CALL.</em></h1>
        <p class="yc-copy">Explore YMR’s international survey network. Choose a region or select a port to explore the directory below.</p>
        <div class="yc-readout" aria-live="polite">
          <span class="yc-beacon"></span>
          <div><span id="yc-region-label">Explore the world</span><small id="yc-region-desc">Choose a region below to turn the globe.</small></div>
        </div>
        <div class="yc-coverage-stats">
    <div class="yc-stat">
        <strong><?= count($portRows) ?></strong>
        <span>Listed ports</span>
    </div>

    <div class="yc-stat">
        <strong>
            <?= count(array_unique(array_column($portRows, 'country'))) ?>
        </strong>
        <span>Countries</span>
    </div>

    <div class="yc-stat">
        <strong>
            <?= count(array_unique(array_column($portRows, 'region'))) ?>
        </strong>
        <span>Global regions</span>
    </div>
</div>
        <a class="yc-explore" href="#pd-directory"><b id="yc-explore-text">Explore all ports</b> <span aria-hidden="true">↓</span></a>
      </div>
      <div class="yc-visual">
        <div class="yc-globe-tools">
          <button id="yc-spin" type="button" aria-pressed="false" aria-label="Start automatic globe rotation">▷ <span>Rotate</span></button>
          <button id="yc-reset" type="button" aria-label="Reset globe orientation">◎ <span>Reset</span></button>
        </div>
        <div class="yc-globe-frame">
          <canvas id="yc-globe" aria-label="Rotating globe with selectable reference ports. Region buttons and port search provide keyboard access."></canvas>
          <div id="yc-map-label" class="yc-map-label" hidden></div>
        </div>
        <p class="yc-hint"><span aria-hidden="true">↔</span> Drag to explore · Select a port</p>
      </div>
    </div>
    <div class="yc-regions" id="yc-regions" aria-label="Choose a coverage region"></div>
    <a class="yc-mobile-continue" href="#pd-directory"><span id="yc-mobile-explore">Explore all ports</span> ↓</a>
    <div class="yc-map-credits">Geography · <a href="https://www.naturalearthdata.com/">Natural Earth</a> / <a href="https://msi.nga.mil/Publications/WPI">NGA World Port Index</a></div>
  </div>
</section>
<section id="ymr-directory">
  <section id="pd-directory" aria-labelledby="pd-head">
    <div class="pd-mast">
      <div><p class="pd-kicker"><i></i> PORT &amp; SERVICE DIRECTORY</p><h2 id="pd-head">PORT CALL<em> PLANNER.</em></h2></div>
      <div class="pd-mast-copy"><p>Explore ports by location, then check survey attendance for your next call.</p><a href="#coverage-map">Back to the globe <span aria-hidden="true">↑</span></a></div>
    </div>
    <div class="pd-workspace">
      <aside class="pd-browser" aria-label="Find a port">
        <div class="pd-browser-head">
          <h2>Choose a destination</h2>
          <label class="pd-search"><span aria-hidden="true">⌕</span><input id="pd-search" type="search" placeholder="Port, country or alias" aria-label="Search ports, countries or aliases"></label>
          <div class="pd-tabs" aria-label="Location filter"><button type="button" data-scope="all" aria-pressed="true">All</button><button type="button" data-scope="india" aria-pressed="false">India</button><button type="button" data-scope="international" aria-pressed="false">International</button></div>
          <div id="pd-region-filter" class="pd-region-filter" hidden><span id="pd-region-name"></span><button type="button" id="pd-region-clear" aria-label="Clear globe region filter">×</button></div>
          <label class="pd-cargo-label"><span>Country</span><select id="pd-country-filter"><option value="">All countries</option></select></label>
        </div>
        <div class="pd-table-head"><span id="pd-count" aria-live="polite"></span><button id="pd-clear" type="button">Reset ↻</button></div>
        <div id="pd-list" aria-label="Port search results"></div>
        <div class="pd-paging"><button id="pd-prev" type="button" aria-label="Previous results page">←</button><span id="pd-page"></span><button id="pd-next" type="button" aria-label="Next results page">→</button></div>
      </aside>
      <article class="pd-dossier" id="pd-detail" aria-labelledby="pd-name">
        <header class="pd-port-header">
          <div class="pd-port-title">
            <p id="pd-country"></p>
            <h3 id="pd-name">Select a port</h3>
            <p id="pd-kind"></p>
            <div class="pd-coords"><span aria-hidden="true">⌖</span><p id="pd-location"></p></div>
          </div>
        </header>
        <div class="pd-facts">
          <div class="pd-fact-copy"><span class="pd-label">PORT AUTHORITY / OPERATOR</span><strong id="pd-authority"></strong><p id="pd-description"></p><a id="pd-source" href="#" target="_blank" rel="noopener noreferrer" hidden>Official port information ↗</a></div>
          <div class="pd-cargo-manifest"><span class="pd-label">CARGO HANDLED</span><div id="pd-tags"></div></div>
        </div>
        <div class="pd-survey-strip">
          <div><h4>Arrange attendance</h4><p id="pd-availability"></p></div>
          <div class="pd-survey-action"><label for="pd-survey">Survey required</label><select id="pd-survey"><option value="">Select a survey</option><option>Bunker Survey</option><option>Pre-Purchase Inspection</option><option>Cargo Survey</option><option>Other marine survey</option></select>
          <a class="pd-enquire" id="pd-enquire" href="mailto:ops@ymrmarine.com">Check attendance <span aria-hidden="true">↗</span></a></div>
        </div>
      </article>
    </div>
    <div class="pd-notes"><p>Reference locations · NGA World Port Index. Cargo categories come from selected public port sources, and may be incomplete. Confirm vessel and terminal requirements with Operations.</p><p>Survey enquiries open an email draft.</p></div>
  </section>
</section>
<script id="yc-ports" type="application/json"><?= json_encode($portRows, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script id="pd-profile-data" type="application/json"><?= json_encode($profiles, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script>
<script defer src="assets/coverage/globe-land.js"></script>
<script defer src="assets/coverage/coverage.js?v=6r4"></script>
<script defer src="assets/port-directory/directory.js?v=6r5"></script>
<?php endif ?>
</main>
<?php require __DIR__.'/includes/footer.php'; ?>
