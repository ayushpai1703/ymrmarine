<?php
require_once __DIR__ . '/ymr-site.php';
require_once __DIR__ . '/site-visibility.php';
$ymrSite = ymr_public_site();
// Shared public navigation. Set $baseUrl on each page (e.g. './' or '../').
$navBase = $baseUrl ?? './';
$navUrl = static function (string $path) use ($navBase): string {
    return htmlspecialchars($navBase . $path, ENT_QUOTES, 'UTF-8');
};
$navCore = [
    ['Bunker Survey', 'bunkersurvey.jpg', 'bunker-survey', 'Independent fuel quantity verification.'],
    ['Pre-Purchase Inspection', 'prepurchase.jpg', 'pre-purchase-inspection', 'Understand vessel condition before acquisition.'],
    ['Cargo Survey', 'cargosurvey.jpg', 'cargo-survey', 'Independent cargo quantity and condition assessment.'],
];
$navGlobalPages = [
    'global-presence.php' => 'Global Coverage Map',
    'port-directory.php' => 'Port & Service Directory',
    'commercial-offerings.php' => 'Commercial Offerings',
];
if (!ymr_section_visible('commercial')) unset($navGlobalPages['commercial-offerings.php']);
$navGlobalLinks = [];
$navCurrentGlobalPage = null;
$navCurrentScript = isset($_SERVER['SCRIPT_FILENAME']) ? realpath($_SERVER['SCRIPT_FILENAME']) : false;
$navRegulatoryPage = 'regulatory-intelligence.php';
$navRegulatoryFile = realpath(__DIR__ . '/../' . $navRegulatoryPage);
$navCurrentRegulatory = $navRegulatoryFile !== false && $navRegulatoryFile === $navCurrentScript;
$navIndustryNewsPage = 'maritime-industry-news.php';
$navIndustryNewsFile = realpath(__DIR__ . '/../' . $navIndustryNewsPage);
$navCurrentIndustryNews = $navIndustryNewsFile !== false && $navIndustryNewsFile === $navCurrentScript;
foreach ($navGlobalPages as $file => $name) {
    $destination = dirname(__DIR__) . '/' . $file;
    $available = is_file($destination);
    $navGlobalLinks[] = [$name, $available ? $file : null];
    if ($available && $navCurrentScript && realpath($destination) === $navCurrentScript) {
        $navCurrentGlobalPage = $file;
    }
}

// Null destinations are intentionally not clickable until their pages exist.
$navMenus = [
    'About Us' => [
        'Discover YMR' => [
            ['Who We Are', 'about.php#who-we-are'],
            ['Our Journey', 'about.php#our-journey'],
            ['Leadership & Team', 'about.php#leadership-team'],
            ['Why YMR', 'about.php#why-ymr'],
            ['Quality & Integrity', 'about.php#quality-integrity'],
            ['Technology & Innovation', 'about.php#technology-innovation'],
        ],
    ],
    'Services' => [
        'Additional Services' => [
            ['ROB Survey', 'service.php?service=rob-survey'],
            ['On-Hire / Off-Hire Survey', 'service.php#ys-group-charter'],
            ['Draft Survey', 'service.php?service=draft-survey'],
            ['Vessel Condition Survey', 'service.php?service=condition-survey'],
            ['Other Marine Services', 'service.php#ys-group-other'],
        ],
    ],
    'Global Presence' => [
        'Our Network' => $navGlobalLinks,
    ],
    'News & Insights' => [
        'YMR Newsroom' => [
            ['What’s New at YMR', 'newsroom.php?category=whats-new#nr-stories'],
            ['YMR in Action', 'newsroom.php?category=in-action#nr-stories'],
            ['Events & Partnerships', 'newsroom.php?category=events-partnerships#nr-stories'],
            ['Company Milestones', 'newsroom.php?category=milestones#nr-stories'],
            ['Case Studies', 'newsroom.php?category=case-studies#nr-stories'],
        ],
        'Maritime Intelligence' => [['Regulatory Intelligence', $navRegulatoryPage], ['Maritime Industry News', $navIndustryNewsPage]],
    ],  
];
if (!ymr_section_visible('news')) unset($navMenus['News & Insights']);
?>
<?php
$ymrHomeLogin = $navCurrentScript !== false && $navCurrentScript === realpath(dirname(__DIR__) . '/index.php');
if ($ymrHomeLogin):
    $ymrLoginUrl = $ymrSite['employee_login_url'] !== '' ? $ymrSite['employee_login_url'] : $navBase . 'YSMS/';
?>
<link rel="stylesheet" href="<?= $navUrl('assets/css/home-login.css?v=3') ?>">
<?php endif; ?>
<header class="site-header">
    <div class="wrap nav-inner">
        <a class="brand" href="<?= $navUrl('index.php') ?>" aria-label="<?= e($ymrSite['site_name']) ?> homepage">
            <?php if ($ymrSite['logo'] !== ''): ?>
                <img src="<?= $navUrl($ymrSite['logo']) ?>" alt="<?= e($ymrSite['site_name']) ?>">
            <?php else: ?>
                <span class="brand-fallback"><?= e($ymrSite['site_name']) ?></span>
            <?php endif; ?>
        </a>
        <button type="button" class="mobile-toggle" aria-expanded="false" aria-controls="main-nav"><span aria-hidden="true">☰</span></button>
        <nav class="main-nav" id="main-nav" aria-label="Main navigation">
            <?php $navId = 0; foreach ($navMenus as $label => $groups):
                $navId++;
                $isService = $label === 'Services';
                $isMega = $isService || count($groups) > 1;
                $navCurrentPath = match ($label) {
                    'Global Presence' => $navCurrentGlobalPage,
                    'News & Insights' => $navCurrentRegulatory ? $navRegulatoryPage : ($navCurrentIndustryNews ? $navIndustryNewsPage : null),
                    default => null,
                };
            ?>
                <div class="nav-item<?= $isMega ? ' nav-mega' : '' ?>">
                    <button class="nav-trigger<?= $navCurrentPath !== null ? ' is-current' : '' ?>" type="button" aria-expanded="false" aria-controls="menu-<?= $navId ?>"><?= htmlspecialchars($label) ?> <span class="nav-chevron" aria-hidden="true"></span></button>
                    <div class="nav-panel<?= $isService ? ' service-menu' : '' ?>" id="menu-<?= $navId ?>" hidden>
                        <div class="nav-panel-inner<?= $isService ? ' service-menu-inner' : '' ?>">
                            <?php if ($isService): ?>
                                <div class="nav-core">
                                    <p class="menu-heading">OUR CORE EXPERTISE</p>
                                    <div class="nav-core-grid">
                                        <?php foreach ($navCore as [$name, $image, $slug, $desc]): ?>
                                            <a class="nav-service-card" href="<?= $navUrl('service.php?service=' . rawurlencode($slug)) ?>">
                                                <div class="nav-service-photo">
                                                    <?php if (is_file(__DIR__ . '/../assets/images/' . $image)): ?>
                                                        <img src="<?= $navUrl('assets/images/' . $image) ?>" alt="" loading="lazy">
                                                    <?php endif; ?>
                                                </div>
                                                <div class="nav-service-text"><strong><?= htmlspecialchars($name) ?> <span aria-hidden="true">↗</span></strong><p><?= htmlspecialchars($desc) ?></p></div>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                    <a class="menu-overview" href="<?= $navUrl('service.php') ?>">Explore all services <span aria-hidden="true">→</span></a>
                                </div>
                            <?php endif; ?>
                            <?php foreach ($groups as $heading => $entries): ?>
                                <div class="nav-group">
                                    <p class="menu-heading"><?= htmlspecialchars($heading) ?></p>
                                    <?php foreach ($entries as [$name, $path]): ?>
                                        <?php if ($path !== null): ?>
                                            <a class="nav-sub-link" href="<?= $navUrl($path) ?>"<?= $label === 'About Us' ? ' data-about-section' : '' ?><?= $path === $navCurrentPath ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($name) ?> <span aria-hidden="true">→</span></a>
                                        <?php else: ?>
                                            <span class="planned-link" title="Page planned for a later stage"><?= htmlspecialchars($name) ?></span>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <a class="nav-contact" href="<?= $navUrl('contact.php') ?>">Contact Us</a>
            <?php if ($ymrHomeLogin): ?>
            <a class="nav-contact ymr-home-login" href="<?= e($ymrLoginUrl) ?>" aria-label="Employee Login">Login</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
