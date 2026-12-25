<?php
$baseUrl = './';
$catalogue = require __DIR__ . '/config/services.php';
$directory = require __DIR__ . '/config/service-directory.php';
$core = ['bunker-survey','pre-purchase-inspection','cargo-survey'];
$aliases = [
    'pre-purchase-inspection-survey'=>'pre-purchase-inspection',
    'bqs'=>'bunker-quantity-survey','rob'=>'rob-survey','221b'=>'rob-survey',
    'rob-221b'=>'rob-survey','intermediate-bunker'=>'rob-survey',
    'onhire'=>'on-hire-survey','offhire'=>'off-hire-survey',
    'on-hire'=>'on-hire-survey','off-hire'=>'off-hire-survey',
    'vessel-condition-survey'=>'condition-survey','p-and-i-survey'=>'pi-survey',
];
$raw = $_GET['service'] ?? $_GET['slug'] ?? '';
$key = is_string($raw) ? strtolower(trim($raw)) : '__invalid__';
if (in_array($key, ['on-off-hire','on-hire-off-hire','onhire-offhire'], true)) {
    header('Location: service.php#ys-group-charter', true, 302);
    exit;
}
$key = $aliases[$key] ?? $key;
$isOverview = $key === '';
$selected = $catalogue[$key] ?? null;
$isRemainingSpecialist = $selected !== null &&
    !empty($selected['remaining_specialist']);
$isCargoSpecialist = $selected !== null &&
    isset(
        $selected['family'],
        $selected['visual'],
        $selected['stages']
    );
$isFuelSpecialist = $selected !== null && in_array(
    $key,
    ['bunker-quantity-survey', 'rob-survey'],
    true
);

if ($isFuelSpecialist && (
    empty($selected['image']) ||
    !is_file(__DIR__ . '/assets/images/' . $selected['image'])
)) {
    $selected['image'] = 'fuel/vessel-reference.jpg';
}
if (!$isOverview && !$selected) http_response_code(404);
$pageTitle = ($selected['name'] ?? 'Marine Survey Services') . ' | YMR Marine Solutions LLP';
$svcEscape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$svcUrl = static fn($slug) => 'service.php?service=' . rawurlencode($slug);
$services = []; // Existing shared navigation expects the three primary rows.
foreach ($core as $slug) {
    $entry = $catalogue[$slug];
    $services[] = [$entry['short'], $entry['image'], $entry['tagline'], $slug];
}
$groupKey = null;
foreach ($directory as $id => $group) {
    if (isset($group['items'][$key]) || $group['parent'] === $key) { $groupKey = $id; break; }
}
$group = $groupKey === null ? null : $directory[$groupKey];
$hasFullContent = $selected && isset($selected['scope']);
$insightConfig = require __DIR__ . '/config/service-insights.php';
$insight = $insightConfig[$key] ?? null;
$isPurchase = $key === 'pre-purchase-inspection' && is_file(__DIR__ . '/includes/pre-purchase.php');
$isCargo = $key === 'cargo-survey' && $selected !== null;
if ($isCargo) {
    if (empty($selected['image']) || !is_file(__DIR__ . '/assets/images/' . $selected['image'])) {
        $selected['image'] = 'cargo/hero.jpg';
    }
    $selected['tagline'] = 'Independent checks on cargo quantity, condition and handling at loading and discharge.';
    $selected['faq'] = [
        ['Can I arrange a survey at discharge only?', 'Yes. Share the vessel, port, cargo details and expected discharge time. Loading records and photographs, if available, help the surveyor compare the condition on arrival with the earlier record.'],
        ['Which cargoes can YMR inspect?', 'YMR covers bulk, breakbulk, general, project and heavy-lift cargo. For containerised goods, tell us whether the concern involves the container, its contents or a possible shortage so we can confirm access and scope.'],
        ['How do you check the quantity?', 'For packaged cargo, the surveyor can count units against a tally or packing list. For bulk cargo, the appropriate measurement method depends on the cargo and the agreed instruction.'],
        ['Can a survey report support an insurance claim?', 'A dated record of the goods, their condition and any visible damage can support a claim review. The insurer assesses coverage. A survey report alone does not establish liability.'],
    ];
}
if ($isPurchase && (empty($selected['image']) || !is_file(__DIR__ . '/assets/images/' . $selected['image']))) {
    $selected['image'] = 'inspection/port.jpg';
}
$hasPhoto = $selected && !empty($selected['image']) && is_file(__DIR__ . '/assets/images/' . $selected['image']);
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navigation.php';
?>
<?php if ($isRemainingSpecialist): ?>
<link rel="stylesheet" href="assets/css/remaining-specialists.css">
<script defer src="assets/js/remaining-specialists.js"></script>

<?php elseif ($isCargoSpecialist): ?>
<link rel="stylesheet" href="assets/css/cargo-specialists.css">
<script defer src="assets/js/cargo-specialists.js"></script>

<?php elseif ($isFuelSpecialist): ?>
<link rel="stylesheet" href="assets/css/fuel-surveys.css">
<script defer src="assets/js/fuel-surveys.js"></script>

<?php elseif ($isCargo): ?>
<link rel="stylesheet" href="assets/css/cargo-survey.css">
<script defer src="assets/js/cargo-survey.js"></script>
<?php elseif ($isPurchase): ?>
<link rel="stylesheet" href="assets/css/pre-purchase.css">
<script defer src="assets/js/pre-purchase.js"></script>
<?php endif; ?>
<main id="main-content" class="ymr-svc <?= $selected ? 'ys-detail-page' : 'ys-directory-page' ?><?= $insight ? ' ys-insight-page' : '' ?>">
<?php if (!$selected): ?>
    <section class="ys-directory-hero">
      <div class="ys-wrap ys-directory-heading">
        <div><h1><?= $isOverview ? 'Marine surveying<br>& inspection.' : 'Service not found.' ?></h1><p><?= $isOverview ? 'Explore YMR’s core expertise and specialist services.' : 'Choose a service from our directory below.' ?></p></div>
        <a class="ys-directory-jump" href="#survey-directory">Browse all services <span aria-hidden="true">↓</span></a>
      </div>
    </section>
    <section class="ys-wrap ys-featured" aria-labelledby="ys-core-title">
      <h2 id="ys-core-title">Our core services</h2>
      <div class="ys-featured-grid">
      <?php foreach ($core as $slug): $entry = $catalogue[$slug]; ?>
        <a class="ys-featured-card" href="<?= $svcEscape($svcUrl($slug)) ?>">
          <div class="ys-featured-image">
            <?php if (is_file(__DIR__ . '/assets/images/' . $entry['image'])): ?><img src="assets/images/<?= $svcEscape($entry['image']) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?>
          </div>
          <div class="ys-featured-info"><h3><?= $svcEscape($entry['name']) ?></h3><p><?= $svcEscape($entry['tagline']) ?></p><span class="ys-featured-arrow" aria-hidden="true">↗</span></div>
        </a>
      <?php endforeach; ?>
      </div>
    </section>
    <section id="survey-directory" class="ys-directory" aria-labelledby="ys-directory-title">
      <div class="ys-wrap">
        <div class="ys-directory-top"><div><h2 id="ys-directory-title">Service directory</h2><p>Find the survey or inspection relevant to your requirements.</p></div>
          <div class="ys-search" data-ys-search hidden><label for="ys-search-input">Find a service</label><input type="search" id="ys-search-input" placeholder="e.g. ROB, draft, crane" autocomplete="off"></div>
        </div>
        <div class="ys-directory-layout">
          <nav class="ys-directory-nav" aria-label="Service categories">
            <?php foreach ($directory as $id => $category): ?><a href="#ys-group-<?= $svcEscape($id) ?>"><?= $svcEscape($category['name']) ?> <span aria-hidden="true">→</span></a><?php endforeach; ?>
          </nav>
          <div class="ys-directory-groups">
            <p class="ys-directory-status" data-ys-status aria-live="polite" hidden></p>
            <?php foreach ($directory as $id => $category): ?>
              <section class="ys-directory-group" id="ys-group-<?= $svcEscape($id) ?>" data-ys-group>
                <div class="ys-group-heading"><h3><?= $svcEscape($category['name']) ?></h3><?php if ($category['parent'] && $category['parent'] !== 'pre-purchase-inspection'): ?><a href="<?= $svcEscape($svcUrl($category['parent'])) ?>">Overview →</a><?php endif; ?></div>
                <div class="ys-list">
                  <?php foreach ($category['items'] as $slug => [$name,$description]): ?>
                  <a class="ys-list-item" data-ys-service data-search="<?= $svcEscape($name . ' ' . $description . ' ' . $category['name'] . ($slug === 'rob-survey' ? ' 221B intermediate bunker ROB/221B' : '')) ?>" href="<?= $svcEscape($svcUrl($slug)) ?>">
                    <div><h4><?= $svcEscape($name) ?></h4><p><?= $svcEscape($description) ?></p></div><span aria-hidden="true">↗</span>
                  </a>
                  <?php endforeach; ?>
                </div>
              </section>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </section>
<?php else: ?>
    <div class="ys-selector"><nav class="ys-wrap ys-selector-inner" aria-label="Marine survey services">
      <a href="service.php#survey-directory">← All services</a>
      <?php foreach ($core as $slug): ?><a href="<?= $svcEscape($svcUrl($slug)) ?>" <?= $key === $slug ? 'aria-current="page"' : '' ?>><?= $svcEscape($catalogue[$slug]['short']) ?></a><?php endforeach; ?>
    </nav></div>
    <section class="ys-detail-hero <?= $hasPhoto ? 'ys-detail-with-photo' : '' ?>">
      <div class="ys-wrap ys-detail-hero-inner">
        <div><h1><?= $svcEscape($selected['name']) ?></h1><p><?= $svcEscape($selected['tagline']) ?></p><a class="ys-hero-link" href="#service-overview">Explore this service <span aria-hidden="true">↓</span></a></div>
        <?php if ($hasPhoto): ?><div class="ys-detail-photo"><img src="assets/images/<?= $svcEscape($selected['image']) ?>" alt="" fetchpriority="high"></div><?php endif; ?>
      </div>
    </section>
    <?php if ($isRemainingSpecialist): ?>
      <?php require __DIR__ . '/includes/remaining-specialist.php'; ?>

    <?php elseif ($isCargoSpecialist): ?>
        <?php require __DIR__ . '/includes/cargo-specialist.php'; ?>

    <?php elseif ($isFuelSpecialist): ?>
      <?php require __DIR__ . '/includes/fuel-specialist.php'; ?>

    <?php elseif ($isCargo): ?>
      <?php require __DIR__ . '/includes/cargo-survey.php'; ?>
    <?php elseif ($isPurchase): ?>
      <?php require __DIR__ . '/includes/pre-purchase.php'; ?>
    <?php elseif ($insight): ?>
      <?php require __DIR__ . '/includes/service-insight.php'; ?>
    <?php elseif ($hasFullContent): ?>
      <nav class="ys-section-nav" aria-label="On this page"><div class="ys-wrap"><a href="#service-overview">Overview</a><a href="#survey-scope">Scope</a><a href="#survey-process">Methodology</a><a href="#client-reviews">Client reviews</a><a href="#survey-checklist">Checklist</a><a href="#survey-faq">FAQs</a></div></nav>
      <section id="service-overview" class="ys-section ys-wrap ys-intro"><div><h2><?= $svcEscape($selected['headline']) ?></h2><p><?= $svcEscape($selected['overview']) ?></p><div class="ys-clients"><h3>Who uses this service?</h3><ul><?php foreach ($selected['clients'] as $client): ?><li><?= $svcEscape($client) ?></li><?php endforeach; ?></ul></div></div><aside class="ys-deliverables"><h3>What you can expect</h3><ul><?php foreach ($selected['deliverables'] as $item): ?><li><?= $svcEscape($item) ?></li><?php endforeach; ?></ul><p>Final deliverables depend on agreed scope and access.</p></aside></section>
      <section id="survey-scope" class="ys-scope-section"><div class="ys-section ys-wrap"><h2>Scope of survey</h2><div class="ys-scope-grid"><?php foreach ($selected['scope'] as [$title,$copy]): ?><article><h3><?= $svcEscape($title) ?></h3><p><?= $svcEscape($copy) ?></p></article><?php endforeach; ?></div></div></section>
      <section id="survey-process" class="ys-section ys-wrap"><h2>From instruction to report</h2><div class="ys-process"><?php foreach ($selected['process'] as $i=>[$title,$copy]): ?><details name="survey-process" <?= $i===0?'open':'' ?>><summary><span class="ys-step"><?= $i+1 ?></span><span><?= $svcEscape($title) ?></span><span class="ys-expand" aria-hidden="true">+</span></summary><p><?= $svcEscape($copy) ?></p></details><?php endforeach; ?></div></section>
    <?php else: ?>
      <section id="service-overview" class="ys-section ys-wrap ys-brief">
        <h2>Arranging your survey</h2>
        <p><?= !empty($selected['provisional']) ? 'Please discuss your requirements with YMR to establish the applicable scope and deliverables.' : 'The specific inspection activities, access requirements and deliverables will be agreed with our operations team before attendance.' ?></p>
      </section>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/client-reviews.php'; ?>
    <?php if (!$isCargo && !$insight && $group && count($group['items']) > 1): ?>
      <section class="ys-scope-section"><div class="ys-section ys-wrap"><h2><?= $svcEscape($group['name']) ?></h2><div class="ys-related-grid">
      <?php foreach ($group['items'] as $slug=>[$name,$description]): if ($slug===$key) continue; ?><a href="<?= $svcEscape($svcUrl($slug)) ?>"><h3><?= $svcEscape($name) ?></h3><span aria-hidden="true">↗</span></a><?php endforeach; ?>
      <?php if ($group['parent'] && $group['parent']!==$key): ?><a href="<?= $svcEscape($svcUrl($group['parent'])) ?>"><h3><?= $svcEscape($catalogue[$group['parent']]['name']) ?> overview</h3><span aria-hidden="true">↗</span></a><?php endif; ?>
      </div></div></section>
    <?php endif; ?>
    <!-- <?php if ($hasFullContent): ?><section class="ys-field-link"><div class="ys-wrap"><h2>YMR in Action</h2><a href="index.php#ymr-in-action">Explore our operational stories →</a></div></section><?php endif; ?> -->
    <?php if (!empty($selected['checklist'])): ?>
    <!-- <section id="survey-checklist" class="ys-section ys-wrap ys-check-section"><div><h2>Prepare for your survey</h2><p>Use this indicative checklist to prepare for an enquiry. Confirm final requirements with our operations team.</p><p class="ys-check-status" aria-live="polite" hidden></p><button type="reset" form="ys-checkform" class="ys-reset">Reset checklist</button></div><form id="ys-checkform" class="ys-checklist" aria-label="Pre-survey preparation checklist"><?php foreach ($selected['checklist'] as $i=>$item): ?><label><input type="checkbox" name="ready[]" value="<?= $i ?>"><span><?= $svcEscape($item) ?></span></label><?php endforeach; ?></form></section> -->
    <?php endif; ?>
    <?php if (!empty($selected['faq'])): ?><section id="survey-faq" class="ys-scope-section"><div class="ys-section ys-wrap ys-faq"><h2>Frequently asked questions</h2><div><?php foreach ($selected['faq'] as [$q,$a]): ?><details name="survey-faq-group"><summary><?= $svcEscape($q) ?><span aria-hidden="true">+</span></summary><p><?= $svcEscape($a) ?></p></details><?php endforeach; ?></div></div></section><?php endif; ?>
<?php endif; ?>
<section class="ys-enquiry ys-wrap"><div><h2>Discuss your survey requirements.</h2><p>Share your vessel, location and preferred dates with our team.</p></div><a href="contact.php<?= $selected ? '?service=' . $svcEscape(rawurlencode($key)) : '' ?>">Contact YMR →</a></section>
</main>
<script defer src="assets/js/service.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
