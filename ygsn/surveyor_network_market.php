<?php
require_once __DIR__.'/config/config.php';
require_once __DIR__.'/includes/ygsn_market_demo.php';
checkAuth();
csrf_require();
$actor = ygsnCurrentUser();
if ($actor['role'] !== 'Surveyor') {
    http_response_code(403);
    exit('Surveyor access required.');
}
$profileReady=true;
try { ygmContact($actor); } catch (InvalidArgumentException $e) { $profileReady=false; }
$error='';
if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    try {
        $action=ygsnInput($_POST,'action');

        if (!in_array($action,['bid','revise','withdraw','resubmit'],true)) throw new InvalidArgumentException('Unknown action.');
        ygmBid($actor,$_POST);$_SESSION['ygm_notice']=['bid'=>'Bid submitted.','revise'=>'Bid revised.','withdraw'=>'Bid withdrawn. You may resubmit before the deadline.','resubmit'=>'Bid resubmitted.'][$action];header('Location: surveyor_network_market.php?job='.(int)$_POST['job_id'].(isset($_GET['type']) && is_string($_GET['type']) && strlen($_GET['type']) <= 600 ? '&type='.rawurlencode($_GET['type']) : ''),true,303);exit;
    } catch(InvalidArgumentException $e){$error=$e->getMessage();}catch(Throwable $e){error_log('YGSN bid: '.$e->getMessage());$error='Unable to save bid.';}
}
$notice=$_SESSION['ygm_notice']??'';unset($_SESSION['ygm_notice']);
try{$list=ygmListings(ygsnDemoRead(),$actor);}catch(Throwable $e){error_log('YGSN listings: '.$e->getMessage());$error='Unable to load opportunities.';$list=[];}
$marketTypes = array_unique(array_merge([], ...array_column($list, 'types')));
natcasesort($marketTypes);
$initialType = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
if (ctype_digit($initialType)) {
    $initialType = array_column(ygsnDemoTypes(), 'type_name', 'id')[$initialType] ?? $initialType;
}
$page_title='Surveyor Network';
include __DIR__.'/includes/header.php';
?>
<div class="scroll-content yg-market-shell">
<?php $back_url=''; $page_testid='surveyor-network-market'; include __DIR__.'/includes/top_app_bar.php';
?>
<link rel="stylesheet" href="assets/css/ygsn_local.css">
<link rel="stylesheet" href="assets/css/ygsn_market_detail.css?v=<?=filemtime(__DIR__.'/assets/css/ygsn_market_detail.css')?>">
<link rel="stylesheet" href="assets/css/ygsn_map_filter.css?v=<?=filemtime(__DIR__.'/assets/css/ygsn_map_filter.css')?>">
<div class="container-fluid yg-market" id="yg-market" data-job="<?= (int)($_POST['job_id']??0) ?>">
<header class="yg-market-header"><div><h1>Surveyor Network</h1><p>Find marine survey opportunities around the world.</p></div></header>
<?php if($error):?><p class="yg-warning" role="alert"><?=ygsnH($error)?></p><?php endif;?>
<?php if($notice):?><p class="alert alert-success" role="status"><?=ygsnH($notice)?></p><?php endif;?>
<section id="yg-map"><div class="yg-map-toolbar">
<div class="yg-map-heading"><h2 class="h5">Explore opportunities</h2><p>Find assignments that match your expertise.</p></div>
<div class="yg-map-controls"><div class="yg-type-control"><label for="yg-type-filter">Survey type</label><select id="yg-type-filter" class="form-select"><option value="">All survey types</option><?php foreach($marketTypes as $type): ?><option value="<?=ygsnH($type)?>" <?=$type===$initialType?'selected':''?>><?=ygsnH($type)?></option><?php endforeach; ?></select></div><button type="button" id="yg-filter-reset" class="btn yg-filter-reset" disabled>Clear filter</button></div>
</div><div class="yg-map-summary"><span id="yg-filter-summary" role="status" aria-live="polite">Loading opportunities…</span><span class="yg-map-legend"><span></span>Matching opportunities</span></div><div class="yg-mapbox"><p>Hover or focus a country to highlight it. Select to see open jobs.</p><?php readfile(__DIR__.'/assets/maps/ygsn_world.svg');?><p id="yg-map-status" role="status">Select a country.</p></div><div id="yg-quick" class="yg-quick"></div></section>
<section id="yg-list" hidden><button class="btn yg-back" type="button" id="yg-back-map">← World map</button><h2 id="yg-region"></h2><div id="yg-jobs"></div></section>
<section id="yg-detail" hidden>
  <div class="yg-detail-nav"><button class="btn yg-back" type="button" id="yg-back-list"><span aria-hidden="true">←</span> All assignments</button><span class="yg-detail-crumb">Surveyor Network / Opportunity</span></div>
  <header class="yg-op-hero">
    <div class="yg-hero-top"><span id="yg-ref" class="yg-ref"></span><span id="yg-status" class="yg-status"></span></div>
    <div class="yg-hero-copy"><p class="yg-eyebrow">Survey opportunity</p><h2 id="yg-survey-title"></h2><p id="yg-location"></p></div>
  </header>
  <div class="yg-detail-grid">
    <div class="yg-detail-main">
      <div class="yg-card yg-detail-card"><div class="yg-section-heading"><span class="yg-section-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/></svg></span><div><h2>Assignment details</h2><p>Location and scheduling information</p></div></div><dl id="yg-fields" class="yg-info-grid"></dl></div>
      <div class="yg-card yg-detail-card"><div class="yg-section-heading"><span class="yg-section-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 20V10m5 10V5m5 15v-7m5 7V8" stroke-linecap="round"/></svg></span><div><h2>Bidding activity</h2><p>Competition for this opportunity</p></div></div><div id="yg-bids"></div></div>
    </div>
    <aside class="yg-card yg-detail-card yg-bid-panel"><div class="yg-section-heading"><span class="yg-section-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 12h1m10 0h1"/></svg></span><div><h2 id="yg-bid-title">Place a bid</h2><p>Manage your quotation</p></div></div>
      <div id="yg-own" class="yg-own" hidden><div class="yg-own-top"><span id="yg-own-label" class="yg-eyebrow"></span><span id="yg-own-status" class="yg-own-status"></span></div><div class="yg-own-price"><span id="yg-own-currency"></span><strong id="yg-own-amount"></strong></div><dl class="yg-bid-times"><div><dt>Submitted</dt><dd id="yg-own-submitted"></dd></div><div><dt>Last modified</dt><dd id="yg-own-updated"></dd></div></dl></div>
      <div id="yg-bid-actions" class="yg-bid-actions" hidden><button type="button" id="yg-edit" class="btn yg-primary">Edit bid</button><form method="post" id="yg-withdraw-form" onsubmit="return confirm('Withdraw your bid? You can resubmit before the deadline if bidding is still open.')"><?=csrf_field()?><input type="hidden" name="action" value="withdraw"><input type="hidden" name="job_id" id="yg-withdraw-job"><input type="hidden" name="version" id="yg-withdraw-version"><button class="btn yg-danger" type="submit">Withdraw bid</button></form></div>
      <form method="post" id="yg-bid-form"><?=csrf_field()?><input type="hidden" name="action" id="yg-action" value="bid"><input type="hidden" name="version" id="yg-version" value="0"><input type="hidden" name="job_id" id="yg-job-id">
<div class="yg-contact-heading"><strong>Account details</strong><span>Read-only</span></div><p class="yg-contact-hint">Contact information is retrieved from your profile.</p>
<div class="mb-2"><label class="form-label" for="yg-name">Name</label><input id="yg-name" class="form-control" value="<?=ygsnH($actor['name'])?>" readonly></div>
<div class="mb-2"><label class="form-label" for="yg-email">Email</label><input id="yg-email" class="form-control" type="email" value="<?=ygsnH($actor['email']??'')?>" readonly></div>
<div class="mb-3"><label class="form-label" for="yg-phone">International phone</label><input id="yg-phone" class="form-control" type="tel" value="<?=ygsnH($actor['phone']??'')?>" readonly></div>
<?php if(!$profileReady):?><p class="yg-warning" role="alert">Your profile is incomplete or has an invalid email or phone number. Contact the network administrator to correct your email or international phone number before bidding.</p><?php endif;?>
<div class="yg-quote-input"><label class="form-label" for="yg-amount" id="yg-amount-label">Total bid</label><div class="yg-money-field"><span id="yg-input-currency"></span><input class="form-control" type="number" id="yg-amount" name="amount" min="0.01" max="99999999.99" step="0.01" placeholder="0.00" required></div></div><div class="yg-form-actions"><button type="button" id="yg-cancel-edit" class="btn btn-outline-secondary" hidden>Cancel edit</button><button id="yg-submit" type="submit" class="btn yg-primary" <?= $profileReady ? '' : 'disabled' ?>>Submit bid</button></div></form>
      <div class="yg-policy"><strong>Flexible until the deadline</strong><p>Revise or withdraw your quotation while bidding remains open. YMR retains the history. No automatic award or grade penalty.</p></div>
    </aside>
  </div>
</section>
<noscript><p>Enable JavaScript to explore the interactive map.</p></noscript></div>
<script type="application/json" id="yg-data"><?=json_encode($list,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR)?></script>
<script src="assets/js/ygsn_market.js?v=<?=filemtime(__DIR__.'/assets/js/ygsn_market.js')?>" defer></script>
</div><?php include __DIR__.'/includes/footer.php'; ?>
