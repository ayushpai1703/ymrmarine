<?php
require_once __DIR__ . '/includes/site-visibility.php';
ymr_require_section('commercial');
// The shared navigation reads these three core service entries.
$baseUrl = './';
$pageTitle = 'Commercial Offerings | YMR Marine Solutions LLP';
$services = [
 ['Bunker Survey','bunkersurvey.jpg','Marine fuel quantities','bunker-survey'],
 ['Pre-Purchase Inspection','prepurchase.jpg','Vessel condition','pre-purchase-inspection'],
 ['Cargo Survey','cargosurvey.jpg','Cargo quantity and condition','cargo-survey']
];
require __DIR__.'/includes/header.php';
require __DIR__.'/includes/navigation.php';
$rateFile = __DIR__.'/config/commercial-rates.json';
$rateSheet = is_readable($rateFile) ? json_decode(file_get_contents($rateFile), true) : [];
if (!is_array($rateSheet)) $rateSheet = [];
?>
<link rel="stylesheet" href="assets/commercial/commercial.css">
<main id="main-content">
<section id="ymr-commercial" aria-labelledby="co-title">
 <header class="co-intro">
  <div class="co-intro-copy">
   <p class="co-kicker">Global presence <span> / </span> Commercial offerings</p>
   <h1 id="co-title">Survey rates.<br><em>Made clear.</em></h1>
   <p>Know the survey fee and travel expense before planning your next attendance.</p>
  </div>
  <div class="co-intro-image" role="img" aria-label="Illustrative photograph of a cargo vessel at sea"></div>
 </header>
 <section id="co-rates" aria-labelledby="co-rates-title">
  <div class="co-heading">
   <h2 id="co-rates-title">Choose your survey</h2>
   <p>Choose a category, then select a price for a location.</p>
  </div>
  <div class="co-workspace">
   <div class="co-tabs" id="co-tabs" aria-label="Survey rate categories"></div>
   <div class="co-board">
    <div class="co-table-heading"><h3 id="co-group-title"></h3><span id="co-group-scope"></span></div>
    <div class="co-location-grid" id="co-table-body" role="list" aria-label="Published rates by location"></div>
    <p class="co-table-note">All survey fees exclude travel. Actuals = travel charged at actual cost. Fee bars compare prices within each category and currency.</p>
    <a class="co-view" id="co-view" href="#co-receipt">View estimate ↓</a>
   </div>
   <aside id="co-receipt" class="co-receipt" aria-labelledby="co-receipt-title">
    <header class="co-receipt-head">
      <p class="co-kicker">Your attendance estimate</p>
      <h3 id="co-receipt-title">India</h3><p id="co-receipt-context"></p>
      <div class="co-scope" id="co-scope" aria-label="Survey scope"></div>
    </header>
    <div class="co-receipt-body" aria-live="polite">
      <div class="co-equation">
        <div class="co-cost-row"><span>Survey fee</span><strong id="co-fee"></strong></div>
        <span class="co-operator" aria-hidden="true">+</span>
        <div class="co-cost-row"><span>Travel expenses</span><strong id="co-travel"></strong></div>
        <span class="co-operator" id="co-equals" aria-hidden="true">=</span>
        <div class="co-total"><p id="co-total-label">Fee + travel subtotal</p><strong id="co-total"></strong><small id="co-total-note"></small></div>
      </div>
      <div class="co-bar" id="co-bar" aria-hidden="true"><div id="co-fee-bar"></div><div id="co-travel-bar"></div></div>
      <div class="co-legend" id="co-legend"><span><i></i> Survey fee</span><span><i></i> Travel</span></div>
    </div>
    <div class="co-enquiry">
      <div><label for="co-port">Port / terminal (optional)</label><input id="co-port" type="text" maxlength="150" placeholder="e.g. Mumbai, berth or anchorage"></div>
      <a id="co-enquire" href="mailto:ops@ymrmarine.com">Confirm this rate with YMR <span aria-hidden="true">↗</span></a>
      <p>Opens an email draft. Applicability, taxes and additional costs are subject to Operations confirmation.</p>
    </div>
   </aside>
  </div>
  <div class="co-other"><div><h3>Have a different survey requirement?</h3><p>For other ports, survey scopes or tailored assignments, share your vessel details and required attendance.</p></div><a href="mailto:ops@ymrmarine.com?subject=Marine%20survey%20quotation%20request">Request a tailored quotation <span aria-hidden="true">↗</span></a></div>
 </section>
 <noscript><p class="co-noscript">For current commercial terms, contact <a href="mailto:ops@ymrmarine.com">ops@ymrmarine.com</a>.</p></noscript>
</section>
</main>
<script id="co-data" type="application/json"><?= json_encode($rateSheet, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script defer src="assets/commercial/commercial.js"></script>
<?php require __DIR__.'/includes/footer.php'; ?>
