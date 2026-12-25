<?php
// Homepage service previews; keep the existing service.php routes.
$coreServices = [
    ['Bunker Survey', 'bunkersurvey.jpg', 'Independent marine fuel quantity verification.', 'bunker-survey'],
    ['Pre-Purchase Inspection', 'prepurchase.jpg', 'Understand vessel condition before acquisition.', 'pre-purchase-inspection'],
    ['Cargo Survey', 'cargosurvey.jpg', 'Independent cargo quantity and condition assessment.', 'cargo-survey'],
];
$coreBase = $baseUrl ?? './';
$coreEscape = static fn($value) => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<section id="core-services" class="ymr-service-mosaic" aria-labelledby="core-title">
    <div class="ymr-mosaic-inner">
        <header class="ymr-mosaic-heading">
            <h2 id="core-title"><span>Our core</span> <strong>services</strong><span class="ymr-mosaic-accent" aria-hidden="true"></span></h2>
            <a class="ymr-mosaic-all" href="<?= $coreEscape($coreBase . 'service.php') ?>">
                Explore all services
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 12h17m-7-7 7 7-7 7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
        </header>
        <div class="ymr-mosaic-grid">
            <?php foreach ($coreServices as $i => [$name, $photo, $summary, $slug]): ?>
                <a class="ymr-mosaic-tile ymr-mosaic-tile--<?= $i + 1 ?>" href="<?= $coreEscape($coreBase . 'service.php?service=' . rawurlencode($slug)) ?>" aria-labelledby="ymr-mosaic-title-<?= $i ?>" aria-describedby="ymr-mosaic-desc-<?= $i ?>">
                    <img class="ymr-mosaic-photo" src="<?= $coreEscape($coreBase . 'assets/images/' . $photo) ?>" alt="" loading="lazy" decoding="async">
                    <div class="ymr-mosaic-copy">
                        <div class="ymr-mosaic-title">
                            <h3 id="ymr-mosaic-title-<?= $i ?>"><?= $coreEscape($name) ?></h3>
                            <span aria-hidden="true" class="ymr-mosaic-rule"></span>
                        </div>
                        <div class="ymr-mosaic-bottom">
                            <p id="ymr-mosaic-desc-<?= $i ?>"><?= $coreEscape($summary) ?></p>
                            <span class="ymr-mosaic-link" aria-hidden="true">Explore service <svg viewBox="0 0 24 24" fill="none"><path d="M3 12h17m-7-7 7 7-7 7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
