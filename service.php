<?php
/**
 * Dynamic service detail page – loads content from DB by slug.
 * URL: service.php?slug=bunker-survey
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/service_helpers.php';
require_once __DIR__ . '/includes/analytics.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$pdo = getDB();
trackVisit($pdo);
ensureServicePageColumns($pdo);
seedServicePagesIfNeeded($pdo);

$slug = trim($_GET['slug'] ?? '');
if ($slug === '') {
    header('Location: index.php#services');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM services WHERE slug = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$slug]);
$svc = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$svc) {
    // Try match by slugified title for older rows
    $all = $pdo->query('SELECT * FROM services WHERE is_active = 1')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($all as $row) {
        if (serviceSlugify($row['title'] ?? '') === $slug) {
            $svc = $row;
            break;
        }
    }
}

if (!$svc) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><title>Service not found</title></head><body style="font-family:sans-serif;text-align:center;padding:4rem;"><h1>Service not found</h1><p><a href="index.php">Back to home</a></p></body></html>';
    exit;
}

$content = serviceDefaultContent($svc);
$allServices = $pdo->query('SELECT id, title, slug, icon, description FROM services WHERE is_active = 1 ORDER BY sort_order')->fetchAll(PDO::FETCH_ASSOC);

$siteName   = getSetting('site_name', 'YMR Marine Solutions LLP');
$phone      = getSetting('phone', '+91 982 048 2713');
$email      = getSetting('email', 'ops@ymrmarine.com');
$logo       = getSetting('logo', 'ymr_logo.png');
$empLogin   = getSetting('employee_login_url', 'YSMS/login.php');
$primary    = getSetting('primary_color', '#02bbff');
$address    = getSetting('address');
$footerText = getSetting('footer_text');
$copyright  = getSetting('copyright');

$formError = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_require();
    $name = trim((string)($_POST['full_name'] ?? ''));
    $company = trim((string)($_POST['company'] ?? ''));
    $replyEmail = trim((string)($_POST['email'] ?? ''));
    $replyPhone = trim((string)($_POST['phone'] ?? ''));
    $serviceName = trim((string)($_POST['service'] ?? ''));
    $vessel = trim((string)($_POST['vessel'] ?? ''));
    $port = trim((string)($_POST['port'] ?? ''));
    $attendanceDate = trim((string)($_POST['attendance_date'] ?? ''));
    $details = trim((string)($_POST['message'] ?? ''));

    if ($name === '' || $company === '' || $serviceName === '' || !filter_var($replyEmail, FILTER_VALIDATE_EMAIL)) {
        $formError = 'Please complete your name, company, valid email and required service.';
    } elseif (strlen($name) > 100 || strlen($company) > 150 || strlen($replyEmail) > 150 || strlen($replyPhone) > 40 || strlen($serviceName) > 100 || strlen($port) > 100) {
        $formError = 'One or more fields are too long.';
    } elseif ($attendanceDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $attendanceDate)) {
        $formError = 'Please enter a valid attendance date.';
    } else {
        $messageParts = [];
        if ($vessel !== '') $messageParts[] = 'Vessel: ' . $vessel;
        if ($attendanceDate !== '') $messageParts[] = 'Expected attendance: ' . $attendanceDate;
        if ($details !== '') $messageParts[] = $details;
        try {
            $stmt = $pdo->prepare('INSERT INTO contact_submissions (name, company, email, phone, service, port, message) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$name, $company, $replyEmail, $replyPhone, $serviceName, $port, implode("\n\n", $messageParts)]);
            header('Location: service.php?slug=' . rawurlencode($content['slug']) . '&sent=1#request', true, 303);
            exit;
        } catch (PDOException $exception) {
            error_log('service.php enquiry insert failed: ' . $exception->getMessage());
            $formError = 'We could not save your request. Please email or call our operations team.';
        }
    }
}

$pageTitle       = $content['meta_title'];
$pageDescription = $content['meta_description'];
$pageKeywords    = $content['meta_keywords'];
$canonicalUrl    = 'https://www.ymrmarine.com/service.php?slug=' . rawurlencode($content['slug']);
$logoUrl         = 'https://www.ymrmarine.com/' . ltrim($logo, '/');
$heroImg         = $content['hero_image'];
$pageImg         = $content['page_image'];
$features        = $content['features'];
$process         = $content['process'];
$phoneHref = preg_replace('/[^+0-9]/', '', $phone);
$faq             = $content['faq'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDescription) ?>">
<meta name="keywords" content="<?= e($pageKeywords) ?>">
<meta name="author" content="YMR Marine Solutions LLP">
<meta name="robots" content="index, follow, max-image-preview:large">
<link rel="canonical" href="<?= e($canonicalUrl) ?>">

<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDescription) ?>">
<meta property="og:url" content="<?= e($canonicalUrl) ?>">
<meta property="og:image" content="<?= e(strpos($heroImg, 'http') === 0 ? $heroImg : 'https://www.ymrmarine.com/' . ltrim($heroImg, '/')) ?>">
<meta property="og:site_name" content="YMR Marine Solutions LLP">
<meta property="og:locale" content="en_IN">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($pageTitle) ?>">
<meta name="twitter:description" content="<?= e($pageDescription) ?>">

<meta name="theme-color" content="<?= e($primary) ?>">
<!-- Favicon & App Icons -->
<link rel="icon" href="favicon.ico" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="favicon-32x32.png">
<link rel="icon" type="image/png" sizes="16x16" href="favicon-16x16.png">
<link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png">
<link rel="manifest" href="site.webmanifest">
<meta name="msapplication-TileColor" content="#02bbff">
<meta name="msapplication-TileImage" content="android-chrome-192x192.png" type="image/png">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=Lexend:wght@100..900&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/assets/css/style.css') ?: time() ?>">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/modern.css?v=<?= @filemtime(__DIR__ . '/assets/css/modern.css') ?: time() ?>">
<style>

:root{--navy:#082B4A;--deep:#06233D;--blue:#009BD3;--muted:#526b7d;--line:#dbe7ee;--accent:#009BD3}*{box-sizing:border-box}html{scroll-behavior:smooth;scroll-padding-top:85px}body.ymr-public{margin:0;background:#fff;color:var(--navy);font-family:Inter,Arial,sans-serif;line-height:1.65}button,input,select,textarea{font:inherit}a{color:inherit} .svc-main{overflow:hidden} .svc-main .section{width:min(1400px,88%);max-width:none;margin:auto;padding:0}.svc-main section{padding:88px 0}.svc-main h1,.svc-main h2,.svc-main h3{font-family:Inter,Arial,sans-serif;letter-spacing:-.035em;color:inherit}.svc-main .sec-h2{font-size:clamp(30px,3.4vw,49px);font-weight:650;line-height:1.15;margin:14px 0 24px}.svc-main .sec-body{max-width:none;color:var(--muted);font-size:16px;line-height:1.85;text-align:left}.svc-main .tag,.svc-eyebrow{display:flex;align-items:center;gap:12px;font-size:11px;font-weight:750;letter-spacing:.17em;text-transform:uppercase;color:#007da9}.svc-main .tag:before{content:'';width:28px;height:1px;background:currentColor}.svc-main .svc-page-hero{position:relative;isolation:isolate;min-height:480px;display:flex;align-items:center;background:#082B4A;color:white;padding:90px 0}.svc-hero-image{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:-2}.svc-page-hero:after{content:'';position:absolute;inset:0;z-index:-1;background:linear-gradient(90deg,#06233df5 0%,#082b4ac9 48%,#082b4a55 100%)}.svc-breadcrumb{display:flex;flex-wrap:wrap;gap:10px;font-size:12px;color:#d3e8f4;margin-bottom:32px}.svc-breadcrumb a{text-decoration:none}.svc-page-hero .svc-eyebrow{color:#75d9ff}.svc-page-h1{font-size:clamp(44px,6vw,82px);font-weight:650;line-height:1.05;margin:20px 0;max-width:900px}.svc-page-lead{font-size:17px;max-width:660px;color:#e0edf5;margin:0 0 30px}.svc-cta-row{display:flex;gap:14px;flex-wrap:wrap}.svc-main .btn-primary-hero,.svc-main .btn-ghost-hero{display:inline-flex;align-items:center;justify-content:center;gap:14px;min-height:48px;padding:14px 24px;border-radius:4px;text-decoration:none;font-size:14px;font-weight:650;background:#007eae;color:white;border:1px solid transparent}.svc-main .btn-ghost-hero{background:transparent;border-color:#ffffff80}.overview-split{display:grid;grid-template-columns:1fr 1fr;gap:64px;align-items:center}.overview-split>*{min-width:0}.svc-side-img{display:block;width:100%;height:clamp(260px,32vw,440px);object-fit:cover;border-radius:8px;background:#eaf3f8}.svc-check-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px;margin-top:40px}.svc-check-item{padding:26px 22px;border:1px solid var(--line);border-radius:8px;background:#f8fbfd}.svc-check-item i{font-size:22px;color:#007da9;margin-bottom:18px}.svc-check-item strong{display:block;font-size:17px;margin-bottom:10px}.svc-check-item p,.svc-step p{font-size:14px;line-height:1.75;color:var(--muted);margin:0}.svc-main .section-alt{background:#f1f7fb}.svc-main #process{background:#082B4A;color:white}.svc-main #process .tag{color:#75d9ff}.svc-steps{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:24px;counter-reset:step;margin-top:40px}.svc-step{border-top:1px solid #72c8eb;padding:24px 12px 0 0}.svc-step:before{counter-increment:step;content:counter(step,decimal-leading-zero);display:block;color:#75d9ff;font-size:34px;font-weight:400}.svc-step h3{font-size:20px;margin:12px 0}.svc-step p{color:#d4e5f0}.svc-main #who .section{display:grid;grid-template-columns:1fr 1fr;gap:60px;align-items:center}.svc-main #who .sec-body{margin:0}.svc-faq{margin-top:28px}.svc-faq details{border-bottom:1px solid #cddde7;background:white;padding:0 22px}.svc-faq summary{display:flex;justify-content:space-between;align-items:center;gap:16px;cursor:pointer;list-style:none;padding:22px 0;font-weight:600}.svc-faq summary::-webkit-details-marker{display:none}.svc-faq summary:after{content:'+';color:#007da9;font-size:22px}.svc-faq details[open] summary:after{content:'−'}.svc-faq details p{margin:0;padding:0 0 22px;color:var(--muted)}.svc-related{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-top:30px}.svc-related a{display:flex;flex-direction:column;gap:12px;border:1px solid var(--line);padding:24px;border-radius:8px;text-decoration:none;background:#fff}.svc-related a:hover{border-color:#009bd3;background:#f1f9fd}.svc-related i{color:#007da9;font-size:22px}.svc-related small{color:var(--muted);line-height:1.6}.svc-related span{font-weight:650}.svc-related b{font-size:13px;color:#007da9}.svc-main #request{background:#082B4A;color:white}.svc-main #request .tag{color:#75d9ff}.svc-main #request .sec-body{color:#d4e5f0}.svc-main .contact-grid{display:grid;grid-template-columns:1fr 1.25fr;gap:64px;align-items:start}.svc-main .contact-grid>*{min-width:0}.svc-main .contact-card{display:flex;gap:16px;border-bottom:1px solid #ffffff30;padding:20px 0;background:none;color:white;box-shadow:none}.svc-main .contact-icon{color:#75d9ff}.svc-main .ct{font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:#a9c8db}.svc-main .cv{color:white;overflow-wrap:anywhere}.svc-main form{background:#f7f9fa;color:#082B4A;padding:36px}.svc-main .form-row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.svc-main .form-group{min-width:0;margin-bottom:18px}.svc-main .form-label{display:block;font-size:13px;font-weight:600;margin-bottom:8px}.svc-main .form-input,.svc-main .form-textarea{width:100%;min-width:0;max-width:100%;border:1px solid #ccd9e1;border-radius:0;padding:14px;background:white;color:#082B4A}.svc-main .form-textarea{min-height:130px;resize:vertical}.svc-main .btn-submit{width:100%;background:#007eae;color:white;border:0;border-radius:0;padding:18px;font-weight:650;cursor:pointer}.svc-main :focus-visible{outline:2px solid #009bd3;outline-offset:3px}.svc-main .reveal{opacity:1;transform:none;visibility:visible}.footer-layout>*{min-width:0}.footer-contact-block{overflow-wrap:anywhere}.footer-availability{color:#c9e4f2;font-size:13px;margin-top:15px}.footer-watermark{overflow:hidden}.svc-main .svc-page-hero .section{position:relative}
@media(max-width:1000px){.svc-main section{padding:65px 0}.overview-split,.svc-main .contact-grid{gap:30px}.svc-check-grid,.svc-steps,.svc-related{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:768px){.svc-main .section{width:88%}.svc-main section{padding:55px 0}.svc-main .svc-page-hero{min-height:420px;padding:60px 0}.svc-page-hero:after{background:#06233dbb}.overview-split,.svc-main .contact-grid,.svc-main #who .section{grid-template-columns:1fr;gap:24px}.svc-main .form-input,.svc-main .form-textarea{font-size:16px}.svc-main form{padding:24px}.svc-side-img{height:260px}}@media(max-width:520px){.svc-check-grid,.svc-related,.svc-main .form-row{grid-template-columns:1fr}.svc-steps{grid-template-columns:1fr;gap:20px}.svc-main .svc-cta-row a{width:100%}.svc-main .sec-body{font-size:15px}.svc-main form{padding:18px}}@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}}
#navbar {
    position: sticky;
    top: 0;
    z-index: 1000;
    width: 100%;
    height: 66px;
    display: flex;
    align-items: stretch;
    justify-content: space-between;
    padding: 0;
    background: #ffffff;
    border-bottom: 1px solid #DADFD9;
    font-family: 'Inter', sans-serif;
    box-shadow: none;
}

#navbar.scrolled {
    background: #ffffff;
    box-shadow: none;
}

/* BRAND */

#navbar .nav-logo {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 0 22px;
    background: #082B4A;
    text-decoration: none;
    flex-shrink: 0;
    border: none;
}

#navbar .nav-logo-icon {
    width: 32px;
    height: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: transparent;
}

#navbar .nav-logo-icon svg {
    width: 100%;
    height: 100%;
    color: #ffffff;
}

#navbar .nav-logo-text {
    font-size: 17px;
    font-weight: 600;
    color: #ffffff;
    letter-spacing: 0.04em;
    line-height: 1.2;
}

#navbar .nav-logo-sub {
    font-size: 9px;
    font-weight: 400;
    letter-spacing: 0.16em;
    color: #D2E2DB;
    text-transform: uppercase;
    margin-top: 4px;
}

/* PRIMARY NAVIGATION */

#navbar .nav-links {
    display: flex;
    flex: 1;
    align-items: stretch;
    justify-content: flex-start;
    gap: 4px;
    padding: 0 16px;
    margin: 0;
}

#navbar .nav-links > a,
#navbar .nav-dropdown-toggle {
    position: relative;
    display: flex;
    align-items: center;
    gap: 10px;
    height: 100%;
    padding: 0 18px;
    color: #192523;
    font-family: inherit;
    font-size: 14px;
    font-weight: 500;
    white-space: nowrap;
    text-decoration: none;
    background: transparent;
    border: none;
    cursor: pointer;
}

/* UNDERLINE INDICATOR */

#navbar .nav-dropdown-toggle::after,
#navbar .nav-links > a::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 18px;
    right: 18px;
    height: 3px;
    background: #009BD3;
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.2s ease;
}

#navbar .nav-dropdown:hover .nav-dropdown-toggle::after,
#navbar .nav-dropdown:focus-within .nav-dropdown-toggle::after,
#navbar .nav-links > a:hover::after {
    transform: scaleX(1);
}

/* DROPDOWN */

.nav-dropdown {
    position: relative;
    display: flex;
    align-items: stretch;
}

.nav-chevron {
    width: 6px;
    height: 6px;
    border-right: 1.5px solid currentColor;
    border-bottom: 1.5px solid currentColor;
    transform: rotate(45deg);
    margin-top: -4px;
    transition: transform 0.2s ease;
}

.nav-dropdown:hover .nav-chevron {
    transform: rotate(225deg);
}

.nav-dropdown-menu {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    min-width: 280px;
    background: #ffffff;
    padding: 12px 0;
    border: 1px solid #DADFD9;
    border-top: 3px solid #009BD3;
}

.nav-dropdown:hover .nav-dropdown-menu,
.nav-dropdown:focus-within .nav-dropdown-menu {
    display: block;
}

#navbar .nav-dropdown-menu a {
    display: block;
    padding: 15px 24px;
    font-size: 14px;
    font-weight: 400;
    color: #192523;
    text-decoration: none;
    transition: background 0.2s ease;
}

#navbar .nav-dropdown-menu a:hover {
    background: #E8F6FC;
    color: #009BD3;
}

/* UTILITY NAVIGATION */

#navbar .nav-actions {
    display: flex;
    align-items: stretch;
    gap: 0;
    margin-left: auto;
    padding: 0 12px;
    border-left: 1px solid #DADFD9;
}

.nav-utility-link {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 18px;
    color: #192523;
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    white-space: nowrap;
    transition: color 0.2s ease;
}

.nav-utility-link:hover {
    color: #00536B;
}

.nav-utility-link svg {
    width: 15px;
    height: 15px;
}

/* MOBILE BUTTON */

#navbar .hamburger {
    display: none;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 5px;
    width: 66px;
    flex-shrink: 0;
    background: transparent;
    border: none;
    border-left: 1px solid #DADFD9;
    cursor: pointer;
}

#navbar .hamburger span {
    width: 21px;
    height: 1.5px;
    background: #009BD3;
}

/* MOBILE NAV */

#mobile-menu {
    display: none;
    position: fixed;
    top: 72px;
    left: 0;
    right: 0;
    bottom: 0;
    background: #ffffff;
    z-index: 999;
    flex-direction: column;
    padding: 24px 28px;
    overflow-y: auto;
}

#mobile-menu.open {
    display: flex;
}

#mobile-menu a {
    display: block;
    color: #082B4A;
    text-decoration: none;
    font-size: 19px;
    font-weight: 500;
    padding: 20px 0;
    border-bottom: 1px solid #DBE7EE;
}

#mobile-menu a:hover {
    color: #009BD3;
}

.mobile-actions {
    margin-top: 30px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

#mobile-menu .mobile-cta {
    background: #009BD3;
    color: white;
    padding: 18px 24px;
    font-size: 16px;
}


/* NAVIGATION RESPONSIVE OVERRIDES */

html {
    scroll-padding-top: 66px;
}

#navbar,
#navbar * {
    box-sizing: border-box;
}

#mobile-menu {
    top: 66px;
    padding: 24px 28px;
    box-sizing: border-box;
}

#navbar a:focus-visible,
#navbar button:focus-visible {
    outline: 2px solid #00536B;
    outline-offset: -4px;
}

@media (max-width: 1050px) {

    #navbar {
        height: 66px;
        padding: 0;
    }

    #navbar .nav-logo {
        padding: 0 18px;
    }

    #navbar .nav-links,
    #navbar .nav-actions {
        display: none;
    }

    #navbar .hamburger {
        display: flex;
    }

}

@media (min-width: 1051px) {

    #mobile-menu.open {
        display: none;
    }

}


#navbar .nav-links{margin-left:0}
#navbar .nav-logo-sub{color:#d2e8f4}
#mobile-menu .mobile-actions a{font-size:16px}

  
#footer {
    background: #082B4A;
    padding: 75px 7% 28px;
    color: #FFFFFF;
}

.footer-container {
    max-width: 1400px;
    margin: 0 auto;
}

.footer-layout {
    display: grid;
    grid-template-columns: 1.6fr 1fr 1.2fr 1fr;
    gap: 60px;
    padding-bottom: 60px;
}

.footer-brand-logo img {
    width: 190px;
    max-width: 100%;
    height: auto;
}

.footer-brand-desc {
    font-size: 14px;
    line-height: 1.85;
    color: #B7CEC4;
    max-width: 320px;
    margin: 25px 0;
}

.footer-location {
    font-size: 13px;
    color: #B7CEC4;
    line-height: 1.8;
}

.footer-column-title {
    font-size: 15px;
    font-weight: 600;
    margin-bottom: 26px;
}

.footer-nav-links {
    display: flex;
    flex-direction: column;
    gap: 15px;
    list-style: none;
    padding: 0;
}

.footer-nav-links a {
    font-size: 14px;
    color: #B7CEC4;
    text-decoration: none;
}

.footer-contact-block {
    margin-top: 35px;
}

.footer-contact-label {
    font-size: 11px;
    letter-spacing: 0.15em;
    text-transform: uppercase;
    color: #B7CEC4;
    margin-bottom: 15px;
}

.footer-contact-block a {
    display: block;
    color: #FFFFFF;
    text-decoration: none;
    line-height: 1.8;
}

.footer-watermark {
    width: 100%;
    margin: 35px 0 20px;

    font-size: clamp(90px, 13vw, 190px);
    font-weight: 800;
    line-height: 0.9;
    letter-spacing: -0.07em;
    text-align: center;
    white-space: nowrap;

    background: linear-gradient(
        to bottom,
        rgba(255,255,255,0.13) 0%,
        rgba(255,255,255,0.06) 30%,
        rgba(255,255,255,0.015) 65%,
        rgba(255,255,255,0) 100%
    );

    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    color: transparent;

    user-select: none;
    pointer-events: none;
}

.footer-bottom-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 30px;
    padding-top: 28px;
    border-top: 1px solid rgba(255,255,255,0.15);
}

.footer-copyright,
.footer-legal-links a {
    font-size: 12px;
    color: #B7CEC4;
    text-decoration: none;
}

@media (max-width: 900px) {
    #contact {
        padding: 70px 6%;
    }

    .contact-layout {
        grid-template-columns: 1fr;
        gap: 50px;
    }

    .contact-information {
        position: static;
    }

    .footer-layout {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 600px) {
    #contact {
        padding: 60px 24px;
    }

    .survey-form-panel {
        padding: 24px;
    }

    .survey-form-grid {
        grid-template-columns: 1fr;
    }

    .footer-layout {
        grid-template-columns: 1fr;
    }

    .footer-bottom-bar {
        flex-direction: column;
        align-items: flex-start;
    }

    .footer-watermark {
        font-size: 17vw;
    }
}

@media(max-width:1000px){.footer-layout{grid-template-columns:repeat(2,minmax(0,1fr));gap:30px}}@media(max-width:600px){.footer-layout{grid-template-columns:1fr}.footer-watermark{font-size:14vw}}
/* =========================================
    CONTACT & SURVEY REQUEST
    ========================================= */

    #request {
        background: #082B4A;
        padding: 100px 7%;
        color: #FFFFFF;
    }

    .contact-container {
        max-width: 1400px;
        margin: 0 auto;
    }

    .contact-eyebrow {
        font-size: 12px;
        font-weight: 600;
        letter-spacing: 0.18em;
        text-transform: uppercase;
        color: #B7CEC4;
        margin-bottom: 20px;
    }

    .contact-heading {
        font-family: 'Inter', sans-serif;
        font-size: clamp(32px, 4.5vw, 60px);
        font-weight: 500;
        letter-spacing: -0.04em;
        line-height: 1.15;
        color: #FFFFFF;
        margin-bottom: 60px;
    }

    /* CONTACT LAYOUT */

    .contact-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1.6fr);
        gap: 80px;
        align-items: start;
    }

    /* CONTACT INFORMATION */

    .contact-information {
        position: sticky;
        top: 110px;
        align-self: start;
    }

    .contact-info-title {
        font-size: 26px;
        font-weight: 500;
        letter-spacing: -0.025em;
        color: #FFFFFF;
        margin-bottom: 20px;
    }

    .contact-info-intro {
        font-size: 15px;
        line-height: 1.85;
        color: #D2E2DB;
        margin-bottom: 35px;
    }

    .contact-detail {
        padding: 26px 0;
        border-bottom: 1px solid rgba(255,255,255,0.18);
    }

    .contact-detail:last-child {
        border-bottom: none;
    }

    .contact-detail-label {
        font-size: 11px;
        font-weight: 500;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: #B7CEC4;
        margin-bottom: 12px;
    }

    .contact-detail-value {
        font-size: 20px;
        font-weight: 400;
        line-height: 1.5;
        color: #FFFFFF;
        overflow-wrap: anywhere;
    }

    .contact-detail-value a {
        color: #FFFFFF;
        text-decoration: none;
        transition: color 0.2s ease;
    }

    .contact-detail-value a:hover {
        color: #A8E6CF;
    }

    /* SURVEY REQUEST FORM */

    .survey-form-panel {
        background: #F7F7F2;
        padding: 45px;
        color: #082B4A;
        min-width: 0;
    }

    .survey-form-title {
        font-size: 30px;
        font-weight: 500;
        letter-spacing: -0.035em;
        color: #082B4A;
        margin-bottom: 12px;
    }

    .survey-form-intro {
        font-size: 14px;
        line-height: 1.8;
        color: #52615B;
        margin-bottom: 30px;
    }

    .survey-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px 20px;
    }

    .survey-field {
        display: flex;
        flex-direction: column;
        gap: 9px;
        min-width: 0;
    }

    .survey-field.full-width {
        grid-column: 1 / -1;
    }

    .attendance-date-field {
        width: 100%;
        max-width: 100%;
        min-width: 0;
        overflow: hidden;
    }

    .attendance-date-field input[type="date"] {
        display: block;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        box-sizing: border-box;
    }

    .survey-field label {
        font-size: 13px;
        font-weight: 500;
        color: #082B4A;
    }

    .survey-field input,
    .survey-field select,
    .survey-field textarea {
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
        background: #FFFFFF;
        border: 1px solid #D2DAD5;
        border-radius: 0;
        padding: 15px 14px;
        font-family: 'Inter', sans-serif;
        font-size: 14px;
        color: #192523;
        outline: none;
        transition: border-color 0.2s ease;
    }

    .survey-field input:focus,
    .survey-field select:focus,
    .survey-field textarea:focus {
        border-color: #004535;
        outline: 1px solid #004535;
    }

    .survey-field input::placeholder,
    .survey-field textarea::placeholder {
        color: #89958F;
    }

    .survey-field textarea {
        min-height: 130px;
        resize: vertical;
    }

    .survey-form-note {
        font-size: 12px;
        line-height: 1.7;
        color: #52615B;
        margin-top: 22px;
        margin-bottom: 22px;
    }

    .survey-submit {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        width: 100%;
        padding: 20px 24px;
        border: none;
        border-radius: 0;
        background: #009BD3;
        color: #FFFFFF;
        font-family: 'Inter', sans-serif;
        font-size: 15px;
        font-weight: 500;
        cursor: pointer;
        transition: background 0.2s ease;
    }

    .survey-submit:hover {
        background:  #007FB0;
    }

    .survey-submit span {
        font-size: 20px;
    }

    .survey-form-status {
        font-size: 13px;
        line-height: 1.7;
        color: #52615B;
        margin-top: 16px;
    }

    .survey-form-status:empty {
        display: none;
    }
    
@media (max-width: 768px) {

    .svc-main .svc-page-hero {
        min-height: 65vh;
        padding: 70px 0;
    }

    .svc-main .svc-page-hero .section {
        width: 88%;
    }

    .svc-main .svc-page-h1 {
        font-size: clamp(36px, 9vw, 52px);
    }

    .svc-main .svc-page-lead {
        font-size: 15px;
    }

    .svc-main .svc-page-hero::after {
        background: linear-gradient(
            90deg,
            rgba(8,43,74,0.92),
            rgba(8,43,74,0.55)
        );
    }

    .svc-service-tab {
        padding: 18px 20px;
        font-size: 12px;
    }
}

/* ========================================
   STICKY SERVICE NAVIGATION
======================================== */

.svc-service-navigation {
    position: sticky;
    top: 66px;
    z-index: 100;
    width: 100%;
    background: #FFFFFF;
    border-bottom: 1px solid #DCE6ED;
    box-shadow: 0 5px 20px rgba(8,43,74,0.05);
}

.svc-service-track {
    display: flex;
    align-items: stretch;
    max-width: 1440px;
    margin: 0 auto;
    overflow-x: auto;
    scrollbar-width: thin;
}

.svc-service-tab {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;

    flex: 1 0 auto;
    padding: 24px 20px;

    border-bottom: 3px solid transparent;
    background: transparent;

    color: #082B4A;
    text-decoration: none !important;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;

    transition: background 0.25s ease,
                color 0.25s ease,
                border-color 0.25s ease;
}

.svc-service-tab i {
    font-size: 16px;
    color: #009BD3;
}

.svc-service-tab:hover {
    background: #F0F6FA;
    color: #007CA9;
}

.svc-service-tab.active {
    background: #EAF4FA;
    border-bottom-color: #009BD3;
    color: #007CA9;
}

.svc-service-tab:focus-visible {
    outline: 2px solid #009BD3;
    outline-offset: -4px;
}

/* Mobile responsiveness */

@media (max-width: 768px) {

    .svc-service-track {
        justify-content: flex-start;
        -webkit-overflow-scrolling: touch;
    }

    .svc-service-tab {
        flex: 0 0 auto;
        padding: 18px 20px;
        font-size: 12px;
        min-height: 48px;
    }

    .svc-service-tab i {
        font-size: 14px;
    }
}


/* ========================================
   IMMERSIVE SERVICE HERO
======================================== */

.svc-main .svc-page-hero {
    position: relative;
    isolation: isolate;
    min-height: 72vh;
    display: flex;
    align-items: center;
    overflow: hidden;
    padding: 100px 0;
    background: #082B4A;
}

/* Background photograph */

.svc-main .svc-hero-image {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    z-index: 0;
}

/* Remove duplicate overlay */

.svc-main .svc-page-hero::before {
    content: none;
}

/* Gradient overlay */

.svc-main .svc-page-hero::after {
    content: "";
    position: absolute;
    inset: 0;
    z-index: 1;

    background: linear-gradient(
        90deg,
        rgba(8,43,74,0.96) 0%,
        rgba(8,43,74,0.80) 30%,
        rgba(8,43,74,0.40) 65%,
        rgba(8,43,74,0.12) 100%
    );

    pointer-events: none;
}

/* Hero content alignment */

.svc-main .svc-page-hero .section {
    position: relative;
    z-index: 2;
    width: 88%;
    max-width: 1400px;
    margin: 0 auto;
    padding: 0;
}

.svc-main .svc-page-h1 {
    font-size: clamp(44px, 5.5vw, 78px);
    line-height: 1.08;
    letter-spacing: -0.045em;
    max-width: 900px;
    margin: 24px 0;
}

.svc-main .svc-page-lead {
    max-width: 600px;
    font-size: 17px;
    line-height: 1.8;
    color: #E0EDF5;
}

.svc-main .svc-breadcrumb {
    margin-bottom: 28px;
}


.svc-main {
    overflow: clip;
}

/* Full-width service layout with the same page gutters as the homepage. */
.svc-main .section,
.svc-main .svc-page-hero .section {
    width: 100%;
    max-width: none;
    margin-inline: 0;
    padding-inline: 5%;
}
.svc-service-track {
    max-width: none;
    padding-inline: 5%;
}
.svc-main #request {
    padding-inline: 5%;
}
.svc-main #request .contact-container,
#footer .footer-container {
    width: 100%;
    max-width: none;
}
#footer {
    padding-inline: 5%;
}
/* Match the homepage hero actions. */
.svc-main .btn-primary-hero,
.svc-main .btn-ghost-hero {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 25px;
    min-height: 52px;
    max-width: 100%;
    padding: 15px 25px;
    border-radius: 6px;
    font-family: 'Inter', sans-serif;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    transition: background 0.2s ease, transform 0.2s ease;
}
.svc-main .btn-primary-hero {
    background: #009BD3;
    color: #FFFFFF;
    border: 1px solid #009BD3;
}
.svc-main .btn-primary-hero:hover {
    background: #007FB0;
    border-color: #007FB0;
    transform: translateY(-2px);
}
.svc-main .btn-ghost-hero {
    background: #FFFFFF;
    color: #082B4A;
    border: 1px solid #D8E2E9;
}
.svc-main .btn-ghost-hero:hover {
    background: #F5FAFD;
}
@media (max-width: 700px) {
    .svc-main .section,
    .svc-main .svc-page-hero .section,
    .svc-service-track,
    .svc-main #request,
    #footer {
        padding-inline: 6%;
    }
}
/* ========================================
   STICKY SERVICE NAVIGATION
======================================== */

.svc-service-navigation {
    position: sticky;
    top: 66px;
    z-index: 100;
    width: 100%;
    background: #FFFFFF;
    border-bottom: 1px solid #DCE6ED;
    box-shadow: 0 5px 20px rgba(8,43,74,0.05);
}

.svc-service-track {
    display: flex;
    align-items: stretch;
    max-width: 1440px;
    margin: 0 auto;
    overflow-x: auto;
    scrollbar-width: thin;
}

.svc-service-tab {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;

    flex: 1 0 auto;
    padding: 24px 20px;

    border-bottom: 3px solid transparent;
    background: transparent;

    color: #082B4A;
    text-decoration: none !important;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;

    transition: background 0.25s ease,
                color 0.25s ease,
                border-color 0.25s ease;
}

.svc-service-tab i {
    font-size: 16px;
    color: #009BD3;
}

.svc-service-tab:hover {
    background: #F0F6FA;
    color: #007CA9;
}

.svc-service-tab.active {
    background: #EAF4FA;
    border-bottom-color: #009BD3;
    color: #007CA9;
}

.svc-service-tab:focus-visible {
    outline: 2px solid #009BD3;
    outline-offset: -4px;
}

/* Mobile responsiveness */

@media (max-width: 768px) {

    .svc-service-track {
        justify-content: flex-start;
        -webkit-overflow-scrolling: touch;
    }

    .svc-service-tab {
        flex: 0 0 auto;
        padding: 18px 20px;
        font-size: 12px;
        min-height: 48px;
    }

    .svc-service-tab i {
        font-size: 14px;
    }
}
/* =========================================
   SERVICE OVERVIEW REDESIGN
========================================= */

.svc-main #overview {
    background: #FFFFFF;
    padding: 100px 0;
}

#overview .overview-split {
    display: grid;
    grid-template-columns: 1fr 1.15fr;
    gap: 0;
    align-items: center;
    position: relative;
}

/* Content panel */

#overview .overview-split > div:first-child {
    position: relative;
    z-index: 2;
    background: #F4F8FB;
    padding: 50px;
    margin-right: -65px;
    border-radius: 12px;
    border-left: 4px solid #009BD3;
    box-shadow: 0 15px 50px rgba(8,43,74,0.08);
}

#overview .sec-h2 {
    font-size: clamp(30px, 3vw, 46px);
    line-height: 1.15;
    letter-spacing: -1.5px;
    margin-bottom: 26px;
}

#overview .sec-body {
    font-size: 15px;
    line-height: 1.85;
    color: #526B7D;
}

/* Immersive image */

#overview .overview-split > div:last-child {
    position: relative;
    overflow: hidden;
    border-radius: 14px;
}

#overview .svc-side-img {
    width: 100%;
    height: clamp(480px, 38vw, 620px);
    object-fit: cover;
    border-radius: 14px;
    transition: transform 0.7s ease;
}

#overview .overview-split > div:last-child:hover
.svc-side-img {
    transform: scale(1.04);
}

/* =========================================
   SURVEY CAPABILITIES — BENTO GRID
========================================= */

#overview .svc-check-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 18px;
    margin-top: 32px;
    counter-reset: capability;
}

#overview .svc-check-item {
    position: relative;
    isolation: isolate;
    overflow: hidden;

    display: flex;
    flex-direction: column;
    align-items: flex-start;
    justify-content: flex-end;

    min-height: 260px;
    padding: 36px;

    background: #F1F6FA;
    border: 1px solid #DCE7EF;
    border-radius: 14px;

    transition: transform 0.35s ease,
                box-shadow 0.35s ease;
}

/* Asymmetric tile widths */

#overview .svc-check-item:nth-child(4n+1),
#overview .svc-check-item:nth-child(4n+4) {
    grid-column: span 3;
}

#overview .svc-check-item:nth-child(4n+2),
#overview .svc-check-item:nth-child(4n+3) {
    grid-column: span 2;
}

#overview .svc-check-item:last-child:nth-child(odd) {
    grid-column: 1 / -1;
}

/* Dark tiles */

#overview .svc-check-item:nth-child(4n+1),
#overview .svc-check-item:nth-child(4n+4) {
    background: #082B4A;
    border-color: #082B4A;
    color: #FFFFFF;
}

/* Tile numbering */

#overview .svc-check-item::before {
    counter-increment: capability;
    content: counter(capability, decimal-leading-zero);

    position: absolute;
    top: 25px;
    right: 30px;

    font-size: 58px;
    font-weight: 600;
    line-height: 1;
    color: currentColor;
    opacity: 0.08;

    transition: transform 0.35s ease;
}

/* Icons */

#overview .svc-check-item i {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 54px;
    height: 54px;
    margin-bottom: 24px;

    background: rgba(0,155,211,0.12);
    color: #009BD3;
    border-radius: 12px;

    font-size: 24px;
}

/* Typography */

#overview .svc-check-item strong {
    font-size: 23px;
    font-weight: 600;
    letter-spacing: -0.5px;
    margin-bottom: 12px;
}

#overview .svc-check-item p {
    font-size: 15px;
    line-height: 1.8;
    max-width: 520px;
    color: #526B7D;
}

#overview .svc-check-item:nth-child(4n+1) p,
#overview .svc-check-item:nth-child(4n+4) p {
    color: #C4D9E8;
}

/* Hover interaction */

@media (hover: hover) {
    #overview .svc-check-item:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 35px rgba(8,43,74,0.12);
    }

    #overview .svc-check-item:hover::before {
        transform: scale(1.15);
    }
}

/* =========================================
   SERVICE OVERVIEW — RESPONSIVE
========================================= */

@media (max-width: 1000px) {

    #overview .overview-split > div:first-child {
        padding: 32px;
        margin-right: -30px;
    }

    #overview .svc-check-item {
        padding: 28px;
    }
}

@media (max-width: 768px) {

    .svc-main #overview {
        padding: 55px 0;
    }

    #overview .overview-split {
        grid-template-columns: 1fr;
    }

    #overview .overview-split > div:first-child {
        padding: 26px;
        margin: -35px 14px 0;
        grid-row: 2;
    }

    #overview .overview-split > div:last-child {
        grid-row: 1;
    }

    #overview .svc-side-img {
        height: 300px;
    }

    #overview .sec-h2 {
        font-size: 30px;
    }

    #overview .svc-check-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    #overview .svc-check-grid .svc-check-item {
        grid-column: span 1;
        min-height: 240px;
        padding: 20px;
    }

    #overview .svc-check-item strong {
        font-size: 18px;
    }

    #overview .svc-check-item p {
        font-size: 13px;
    }
}

@media (max-width: 480px) {

    #overview .svc-check-grid {
        grid-template-columns: 1fr;
    }

    #overview .svc-check-grid .svc-check-item {
        min-height: 200px;
    }
}

@media (prefers-reduced-motion: reduce) {

    #overview .svc-check-item,
    #overview .svc-check-item::before,
    #overview .svc-side-img {
        transition: none;
        transform: none !important;
    }
}

/* =========================================
   WHO USES THIS SERVICE
========================================= */

.svc-main #who {
    padding: 65px 0;
    background: #FFFFFF;
}

.svc-main #who .section {
    display: block;
}

.svc-audience-panel {
    position: relative;
    isolation: isolate;
    overflow: hidden;

    display: grid;
    grid-template-columns: 1fr 1.1fr;
    align-items: center;
    gap: 70px;

    padding: 65px;
    border-radius: 16px;

    background: linear-gradient(
        120deg,
        #082B4A,
        #103F60
    );

    color: #FFFFFF;
}

.svc-main #who .tag {
    color: #65D8FF;
}

.svc-main #who .sec-h2 {
    color: #FFFFFF;
    font-size: clamp(32px, 4vw, 54px);
    line-height: 1.15;
    margin: 22px 0;
}

.svc-audience-watermark {
    position: absolute;
    right: -40px;
    bottom: -100px;
    font-size: 440px;
    line-height: 1;
    color: rgba(255,255,255,0.035);
    transform: rotate(-20deg);
    z-index: -1;
    pointer-events: none;
}

.svc-audience-line {
    width: 65px;
    height: 3px;
    background: #009BD3;
    margin-top: 30px;
}

.svc-audience-content {
    position: relative;
    padding-left: 45px;
    border-left: 1px solid rgba(255,255,255,0.18);
}

.svc-audience-icon {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 56px;
    height: 56px;
    margin-bottom: 22px;

    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: 12px;

    font-size: 23px;
    color: #65D8FF;
}

.svc-main #who .sec-body {
    color: #D4E5F0;
    font-size: 16px;
    line-height: 1.9;
}

.svc-audience-link {
    display: inline-flex;
    align-items: center;
    gap: 18px;

    margin-top: 28px;
    padding-bottom: 8px;

    color: #65D8FF;
    border-bottom: 1px solid #65D8FF;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
}

.svc-audience-link i {
    transition: transform 0.25s ease;
}

.svc-audience-link:hover i {
    transform: translateX(5px);
}
/* =========================================
   MODERN FAQ SECTION
========================================= */

.svc-main #faq {
    padding: 100px 0;
    background: #F1F6FA;
}

.svc-main #faq .svc-faq-layout {
    display: grid;
    grid-template-columns: 0.85fr 1.4fr;
    align-items: start;
    gap: 90px;
}

.svc-faq-intro {
    min-width: 0;
}

.svc-main #faq .sec-h2 {
    font-size: clamp(32px, 3.5vw, 52px);
    line-height: 1.15;
    letter-spacing: -1.8px;
}

.svc-faq-subtitle {
    font-size: 16px;
    line-height: 1.8;
    color: #526B7D;
}

/* Assistance panel */

.svc-faq-support {
    margin-top: 35px;
    padding: 28px;
    background: #FFFFFF;
    border: 1px solid #DCE7EF;
    border-radius: 12px;
    max-width: 380px;
}

.svc-faq-support-icon {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 48px;
    height: 48px;

    background: #E5F5FC;
    color: #009BD3;
    border-radius: 10px;
    font-size: 21px;
}

.svc-faq-support h3 {
    font-size: 20px;
    margin: 18px 0 10px;
    color: #082B4A;
}

.svc-faq-support p {
    font-size: 14px;
    line-height: 1.75;
    color: #526B7D;
}

.svc-faq-support a {
    display: inline-flex;
    align-items: center;
    gap: 12px;

    margin-top: 14px;
    color: #007DA9;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
}

/* Accordion cards */

#faq .svc-faq {
    display: flex;
    flex-direction: column;
    gap: 16px;

    width: 100%;
    max-width: none;
    min-width: 0;
    margin: 0;
}

#faq .svc-faq details {
    background: #FFFFFF;
    border: 1px solid #DCE7EF;
    border-radius: 12px;
    padding: 0;
    overflow: hidden;

    transition: border-color 0.25s ease,
                box-shadow 0.25s ease;
}

#faq .svc-faq summary {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 20px;

    padding: 26px;
    min-height: 90px;
    cursor: pointer;
}

.svc-faq-number {
    color: #009BD3;
    font-size: 13px;
    font-weight: 600;
    flex-shrink: 0;
}

.svc-faq-question {
    flex: 1;
    min-width: 0;
    font-size: 16px;
    font-weight: 600;
    color: #082B4A;
    line-height: 1.5;
}

/* Expand button */

#faq .svc-faq summary::after {
    content: '+';

    display: flex;
    align-items: center;
    justify-content: center;

    width: 36px;
    height: 36px;
    flex-shrink: 0;

    border-radius: 50%;
    background: #EAF5FB;
    color: #007DA9;

    font-size: 22px;
    font-weight: 400;

    transition: background 0.25s ease,
                color 0.25s ease;
}

#faq .svc-faq details[open] {
    border-color: #009BD3;
    box-shadow: 0 8px 25px rgba(8,43,74,0.06);
}

#faq .svc-faq details[open] summary::after {
    content: '−';
    background: #082B4A;
    color: #FFFFFF;
}

#faq .svc-faq details:hover {
    border-color: #009BD3;
}

/* Expanded answer */

.svc-faq-answer {
    padding: 0 26px 24px 64px;
}

#faq .svc-faq-answer p {
    padding: 0;
    margin: 0;
    color: #526B7D;
    font-size: 15px;
    line-height: 1.85;
}

#faq .svc-faq details[open] .svc-faq-answer {
    animation: faqReveal 0.3s ease;
}

@keyframes faqReveal {
    from {
        opacity: 0;
        transform: translateY(-6px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}
/* =========================================
   AUDIENCE AND FAQ — RESPONSIVE
========================================= */

@media (max-width: 1000px) {

    .svc-audience-panel {
        padding: 40px;
        gap: 35px;
    }

    .svc-audience-content {
        padding-left: 30px;
    }

    .svc-main #faq .svc-faq-layout {
        gap: 40px;
    }
}

@media (max-width: 768px) {

    .svc-main #who,
    .svc-main #faq {
        padding: 55px 0;
    }

    .svc-audience-panel {
        grid-template-columns: 1fr;
        padding: 30px;
        gap: 30px;
    }

    .svc-audience-content {
        padding-left: 0;
        padding-top: 25px;
        border-left: none;
        border-top: 1px solid rgba(255,255,255,0.18);
    }

    .svc-main #who .sec-body {
        font-size: 14px;
    }

    .svc-audience-watermark {
        font-size: 280px;
        bottom: -60px;
    }

    .svc-main #faq .svc-faq-layout {
        grid-template-columns: 1fr;
        gap: 30px;
    }

    .svc-faq-support {
        max-width: none;
        padding: 22px;
        margin-top: 22px;
    }

    #faq .svc-faq summary {
        padding: 18px;
        gap: 12px;
        min-height: 78px;
    }

    .svc-faq-question {
        font-size: 14px;
    }

    .svc-faq-answer {
        padding: 0 18px 22px;
    }

    #faq .svc-faq-answer p {
        font-size: 14px;
    }
}

@media (prefers-reduced-motion: reduce) {

    #faq .svc-faq-answer {
        animation: none !important;
    }

    #faq .svc-faq details,
    #faq .svc-faq summary::after,
    .svc-audience-link i {
        transition: none;
    }
}


/* Use the homepage service-card palette for survey capabilities. */
#overview .svc-check-item,
#overview .svc-check-item:nth-child(4n+1),
#overview .svc-check-item:nth-child(4n+4) {
    background: #D7F0FC;
    border-color: #C5E5F5;
    color: #082B4A;
}
#overview .svc-check-item p,
#overview .svc-check-item:nth-child(4n+1) p,
#overview .svc-check-item:nth-child(4n+4) p {
    color: #009BD3;
}
#overview .svc-check-item::before {
    color: #009BD3;
    opacity: 0.25;
}
#overview .svc-check-item i {
    background: #EAF6FC;
    color: #009BD3;
}
/* =========================================
   INTERACTIVE SURVEY PROCESS
========================================= */

.svc-main #process {
    background: #FFFFFF;
    color: #082B4A;
    padding: 90px 0 60px;
}

.svc-process-heading {
    text-align: center;
    margin-bottom: 55px;
}

.svc-main #process .tag {
    color: #007DA9;
    justify-content: center;
}

.svc-main #process .sec-h2 {
    color: #082B4A;
    font-size: clamp(32px, 4vw, 52px);
    letter-spacing: -1.5px;
}

.svc-process-heading p {
    color: #526B7D;
    font-size: 16px;
    line-height: 1.7;
    margin-top: 15px;
}

/* Horizontal timeline */

.svc-process-timeline {
    display: flex;
    position: relative;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 45px;
}

.svc-process-timeline::before {
    content: "";
    position: absolute;
    top: 36px;
    left: 10%;
    right: 10%;
    height: 2px;
    background: #DCE7EF;
}

/* Individual milestones */

.svc-process-node {
    appearance: none;
    position: relative;
    flex: 1;
    min-width: 0;

    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 18px;

    background: transparent;
    border: none;
    padding: 0 10px;
    cursor: pointer;
    font-family: inherit;
}

.svc-process-circle {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 74px;
    height: 74px;

    background: #FFFFFF;
    border: 2px solid #DCE7EF;
    border-radius: 50%;

    color: #082B4A;
    font-size: 25px;
    font-weight: 500;

    transition: all 0.3s ease;
}

.svc-process-label {
    color: #526B7D;
    font-size: 15px;
    font-weight: 600;
    text-align: center;
}

.svc-process-node.active .svc-process-circle {
    background: #082B4A;
    border-color: #082B4A;
    color: #FFFFFF;
    box-shadow: 0 0 0 8px #E5F4FA;
}

.svc-process-node.active .svc-process-label {
    color: #007DA9;
}

.svc-process-node:hover .svc-process-circle {
    border-color: #009BD3;
}

/* Dynamic description panel */

.svc-process-display {
    position: relative;
    overflow: hidden;

    background: #F1F6FA;
    border: 1px solid #DCE7EF;
    border-radius: 16px;

    padding: 50px 50px 90px;
}

.svc-process-detail {
    display: none;
    grid-template-columns: 0.35fr 1fr;
    align-items: center;
    gap: 45px;
}

.svc-process-detail.active {
    display: grid;
    animation: serviceStepReveal 0.4s ease;
}

.svc-process-big-number {
    font-size: clamp(100px, 12vw, 180px);
    font-weight: 600;
    line-height: 1;
    letter-spacing: -8px;
    color: #C9E1EE;
    text-align: center;
}

.svc-process-description {
    border-left: 1px solid #CCDDE8;
    padding-left: 45px;
}

.svc-process-caption {
    display: block;
    color: #007DA9;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 2px;
    margin-bottom: 16px;
}

.svc-process-description h3 {
    color: #082B4A;
    font-size: clamp(28px, 3vw, 42px);
    font-weight: 600;
    letter-spacing: -1px;
    margin-bottom: 18px;
}

.svc-main #process .svc-process-description p {
    color: #526B7D;
    font-size: 16px;
    line-height: 1.85;
    max-width: 650px;
}

/* Previous and next buttons */

.svc-process-controls {
    position: absolute;
    bottom: 25px;
    right: 30px;

    display: flex;
    gap: 12px;
}

.svc-process-controls button {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 48px;
    height: 48px;

    border: 1px solid #C9DCE8;
    border-radius: 50%;
    background: #FFFFFF;
    color: #082B4A;

    cursor: pointer;
    font-size: 16px;
    transition: all 0.25s ease;
}

.svc-process-controls button:hover:not(:disabled) {
    background: #082B4A;
    border-color: #082B4A;
    color: #FFFFFF;
}

.svc-process-controls button:disabled {
    opacity: 0.35;
    cursor: default;
}

.svc-process-node:focus-visible,
.svc-process-controls button:focus-visible {
    outline: 2px solid #009BD3;
    outline-offset: 5px;
}

@keyframes serviceStepReveal {
    from {
        opacity: 0;
        transform: translateY(10px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Keep the survey request form usable at tablet and phone widths. */
.svc-main #request .contact-layout {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.6fr);
    gap: clamp(28px, 4vw, 80px);
}
.svc-main #request .contact-layout > *,
.svc-main #request .survey-form-grid > * {
    min-width: 0;
}
.svc-main #request .survey-form-panel form {
    background: transparent;
    color: inherit;
    padding: 0;
}
.svc-main #request .survey-field input,
.svc-main #request .survey-field select,
.svc-main #request .survey-field textarea {
    max-width: 100%;
}
.svc-main #request .attendance-date-field input[type="date"] {
    min-width: 0;
    max-width: 100%;
}
@media (max-width: 1100px) {
    .svc-main #request .contact-layout {
        grid-template-columns: minmax(0, 1fr);
        gap: 40px;
    }
    .svc-main #request .contact-information {
        position: static;
    }
    .svc-main #request .survey-form-panel {
        width: 100%;
    }
}
@media (max-width: 700px) {
    .svc-main #request {
        padding-block: 56px;
    }
    .svc-main #request .contact-heading {
        margin-bottom: 32px;
    }
    .svc-main #request .contact-layout {
        gap: 32px;
    }
    .svc-main #request .survey-form-panel {
        padding: clamp(18px, 5vw, 28px);
    }
    .svc-main #request .survey-form-grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 18px;
    }
    .svc-main #request .survey-field.full-width {
        grid-column: auto;
    }
    .svc-main #request .survey-field input,
    .svc-main #request .survey-field select,
    .svc-main #request .survey-field textarea {
        font-size: 16px;
    }
    .svc-main #request .contact-detail-value {
        font-size: 17px;
    }
}

/* Keep the process and footer inside the mobile viewport. */
@media (max-width: 900px) {
    .svc-main #process .svc-process-detail.active {
        grid-template-columns: minmax(0, 1fr);
        gap: 18px;
    }
    .svc-main #process .svc-process-big-number {
        text-align: left;
        font-size: clamp(72px, 12vw, 110px);
    }
    .svc-main #process .svc-process-description {
        min-width: 0;
        border-left: 0;
        padding-left: 0;
    }
    #footer {
        padding-inline: 6%;
    }
    #footer .footer-layout {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 32px 24px;
    }
}
@media (max-width: 600px) {
    .svc-main #process {
        padding-block: 56px;
    }
    .svc-main #process .svc-process-heading {
        margin-bottom: 30px;
    }
    .svc-main #process .svc-process-timeline {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px 12px;
        margin-bottom: 28px;
    }
    .svc-main #process .svc-process-timeline::before {
        display: none;
    }
    .svc-main #process .svc-process-node {
        width: 100%;
        min-width: 0;
        padding-inline: 4px;
        gap: 10px;
    }
    .svc-main #process .svc-process-circle {
        width: 58px;
        height: 58px;
        flex: 0 0 58px;
        font-size: 20px;
    }
    .svc-main #process .svc-process-label {
        max-width: 100%;
        font-size: 13px;
        line-height: 1.35;
        overflow-wrap: anywhere;
    }
    .svc-main #process .svc-process-display {
        min-width: 0;
        padding: 24px 22px 80px;
    }
    .svc-main #process .svc-process-big-number {
        font-size: 64px;
        letter-spacing: -3px;
    }
    .svc-main #process .svc-process-description h3 {
        font-size: clamp(24px, 7vw, 32px);
        overflow-wrap: anywhere;
    }
    .svc-main #process .svc-process-description p {
        font-size: 15px;
        overflow-wrap: anywhere;
    }
    .svc-main #process .svc-process-controls {
        right: 20px;
        bottom: 20px;
    }
    #footer {
        padding: 56px 24px 24px;
    }
    #footer .footer-layout {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 28px 18px;
        padding-bottom: 24px;
    }
    #footer .footer-brand,
    #footer .footer-contact-column {
        grid-column: 1 / -1;
    }
    #footer .footer-layout > *,
    #footer .footer-container {
        min-width: 0;
        max-width: 100%;
    }
    #footer .footer-contact-block a,
    #footer .footer-location {
        overflow-wrap: anywhere;
    }
    #footer .footer-watermark {
        font-size: 14vw;
        white-space: nowrap;
        overflow: hidden;
        margin: 25px 0 18px;
        letter-spacing: -0.06em;
    }
    #footer .footer-bottom-bar {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
}
/* Employee access is a secondary action in the mobile menu. */
#mobile-menu .mobile-login-link {
    display: block;
    padding: 17px 23px;
    border: 1px solid #082B4A;
    background: #FFFFFF;
    color: #082B4A;
    font-size: 16px;
    font-weight: 600;
}
#mobile-menu .mobile-login-link:hover,
#mobile-menu .mobile-login-link:focus-visible {
    border-color: #009BD3;
    background: #EAF6FC;
    color: #082B4A;
}
</style>
<link rel="stylesheet" href="responsive.css?v=11">

<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Service",
  "name": <?= json_encode($svc['title'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
  "serviceType": <?= json_encode($svc['title'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
  "description": <?= json_encode($pageDescription, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
  "provider": {
    "@type": "ProfessionalService",
    "name": "YMR Marine Solutions LLP",
    "url": "https://www.ymrmarine.com",
    "telephone": <?= json_encode($phone, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
    "email": <?= json_encode($email, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
  },
  "areaServed": ["India", "Worldwide"],
  "url": <?= json_encode($canonicalUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
}
</script>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "BreadcrumbList",
  "itemListElement": [
    { "@type": "ListItem", "position": 1, "name": "Home", "item": "https://www.ymrmarine.com/" },
    { "@type": "ListItem", "position": 2, "name": "Services", "item": "https://www.ymrmarine.com/index.php#services" },
    { "@type": "ListItem", "position": 3, "name": <?= json_encode($svc['title'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, "item": <?= json_encode($canonicalUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> }
  ]
}
</script>
<?php if (!empty($faq)): ?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "FAQPage",
  "mainEntity": [
    <?php
    $faqLd = [];
    foreach ($faq as $item) {
        $faqLd[] = json_encode([
            '@type' => 'Question',
            'name' => $item['q'] ?? '',
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a'] ?? ''],
        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }
    echo implode(",\n    ", $faqLd);
    ?>
  ]
}
</script>
<?php endif; ?>
</head>
<body class="ymr-public">

<nav aria-label="Main navigation" id="navbar">
<!-- COMPANY BRAND -->
<a class="nav-logo" href="index.php">
<div class="nav-logo-icon">
<svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewbox="0 0 48 48">
<circle cx="24" cy="7" r="4"></circle>
<path d="M24 11V43"></path>
<path d="M16 17H32"></path>
<path d="M5 30C5 47 43 47 43 30"></path>
<path d="M2 35L5 29L12 32"></path>
<path d="M36 32L43 29L46 35"></path>
</svg>
</div>
<div>
<div class="nav-logo-text">YMR MARINE</div>
<div class="nav-logo-sub">Solutions LLP</div>
</div>
</a>
<!-- PRIMARY NAVIGATION -->

<div class="nav-links">

    <!-- ABOUT US -->

    <div class="nav-dropdown">

        <button class="nav-dropdown-toggle" type="button">
            About Us
            <span class="nav-chevron"></span>
        </button>

        <div class="nav-dropdown-menu">
            <a href="about-us.php#company">Our Company</a>
            <a href="about-us.php#team">Our Team</a>
            <a href="about-us.php#why-ymr">Why YMR</a>
        </div>

    </div>


    <a href="index.php#services">
        Services
    </a>

    <a href="index.php#global-coverage">
        Global Coverage
    </a>

    <a href="index.php#attendance-process">
        How We Work
    </a>

    <a href="ygsn.html">YGSN</a>

    <a href="index.php#testimonials">
        Testimonials
    </a>



</div>
<!-- UTILITY NAVIGATION -->
<div class="nav-actions">
<a class="nav-utility-link" href="<?= e($empLogin) ?>" target="_blank" rel="noopener noreferrer">

            Employee Login

            <svg aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" viewbox="0 0 24 24">
<circle cx="12" cy="12" r="9"></circle>
<circle cx="12" cy="9" r="3"></circle>
<path d="M6.5 18C6.5 12 17.5 12 17.5 18"></path>
</svg>
</a>
<a class="nav-utility-link" href="#request">

            Contact Us

            <svg aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" viewbox="0 0 24 24">
<rect height="14" width="18" x="3" y="5"></rect>
<path d="M3 5L12 13L21 5"></path>
</svg>
</a>
</div>
<!-- MOBILE TOGGLE -->
<button aria-controls="mobile-menu" aria-expanded="false" aria-label="Toggle navigation" class="hamburger" id="hamburgerBtn" onclick="toggleMenu()" type="button">
<span></span>
<span></span>
<span></span>
</button>
</nav>

<div id="mobile-menu">

    <a href="about-us.php#company" onclick="toggleMenu()">
        About Us
    </a>

    <a href="about-us.php#team" onclick="toggleMenu()">
        Our Team
    </a>

    <a href="about-us.php#why-ymr" onclick="toggleMenu()">
        Why YMR
    </a>

    <a href="index.php#services" onclick="toggleMenu()">
        Services
    </a>

    <a href="index.php#global-coverage" onclick="toggleMenu()">
        Global Coverage
    </a>

    <a href="index.php#attendance-process" onclick="toggleMenu()">
        How We Work
    </a>

    <a href="ygsn.html" onclick="toggleMenu()">YGSN</a>

    <a href="index.php#testimonials" onclick="toggleMenu()">
        Testimonials
    </a>

    


    <div class="mobile-actions">

        <a
            class="mobile-cta"
            href="#request"
            onclick="toggleMenu()"
        >
            Request a Survey →︎
        </a>

        <a href="<?= e($empLogin) ?>" class="mobile-login-link" target="_blank" rel="noopener noreferrer">Employee Login</a>

            <a href="tel:<?= e($phoneHref) ?>">
            Call Operations
        </a>

    </div>

</div>

<main class="svc-main">

<section class="svc-page-hero" id="top">
<img class="svc-hero-image" src="<?= e($heroImg) ?>" alt="" fetchpriority="high" onerror="this.hidden=true">
  <div class="section">
    <nav class="svc-breadcrumb" aria-label="Breadcrumb">
      <a href="index.php">Home</a><span>/</span>
      <a href="index.php#services">Services</a><span>/</span>
      <span aria-current="page"><?= e($svc['title']) ?></span>
    </nav>
    <div class="svc-eyebrow"><i class="fas <?= e($svc['icon'] ?: 'fa-ship') ?>"></i> Marine Survey Service</div>
    <h1 class="svc-page-h1"><?= e($svc['title']) ?></h1>
    <p class="svc-page-lead"><?= e($content['hero_subtitle']) ?></p>
    <div class="svc-cta-row">
      <a href="#request" class="btn-primary-hero"><?= e($content['cta_text']) ?> <i class="fas fa-arrow-right"></i></a>
      <a href="index.php#services" class="btn-ghost-hero">All Services</a>
    </div>
  </div>
</section>
<nav class="svc-service-navigation" aria-label="Survey services">
    <div class="svc-service-track">

        <?php foreach ($allServices as $service):
            $serviceSlug = $service['slug']
                ?: serviceSlugify($service['title']);

            $isCurrent = (int)$service['id'] === (int)$svc['id'];
        ?>

        <a
            href="service.php?slug=<?= e(rawurlencode($serviceSlug)) ?>"
            class="svc-service-tab <?= $isCurrent ? 'active' : '' ?>"
            <?= $isCurrent ? 'aria-current="page"' : '' ?>
        >
            <i class="fas <?= e($service['icon'] ?: 'fa-ship') ?>"></i>

            <span><?= e($service['title']) ?></span>
        </a>

        <?php endforeach; ?>

    </div>
</nav>
<section id="overview">
  <div class="section">
    <div class="overview-split reveal">
      <div>
        <div class="tag">Service Overview</div>
        <h2 class="sec-h2"><?= e($content['overview_title']) ?></h2>
        <p class="sec-body"><?= nl2br(e($content['overview_body'])) ?></p>
        <?php if (!empty($content['overview_body2'])): ?>
        <p class="sec-body" style="margin-top:1rem;"><?= nl2br(e($content['overview_body2'])) ?></p>
        <?php endif; ?>
      </div>
      <div>
        <img src="<?= e($pageImg) ?>" alt="<?= e($svc['title']) ?>" class="svc-side-img" loading="lazy"
             data-fallback="<?= e($heroImg) ?>" onerror="if(this.dataset.fallback){this.src=this.dataset.fallback;delete this.dataset.fallback;}else{this.style.display='none';}">
      </div>
    </div>

    <?php if (!empty($features)): ?>
    <div class="tag" style="margin-top:44px">Scope of Survey</div>
    <div class="svc-check-grid reveal reveal-delay-1">
      <?php foreach ($features as $f): ?>
      <div class="svc-check-item">
        <i class="fas <?= e($f['icon'] ?? 'fa-check') ?>"></i>
        <div>
          <strong><?= e($f['title'] ?? '') ?></strong>
          <p><?= e($f['body'] ?? '') ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php if (!empty($process)): ?>
<div class="section-alt">
<section id="process">

    <div class="section">

        <div class="svc-process-heading">

            <div class="tag">How It Works</div>

            <h2 class="sec-h2">
                From enquiry to report
            </h2>

            <p>
                Explore each stage of our survey process.
            </p>

        </div>

        <div class="svc-process-timeline">

            <?php foreach ($process as $index => $step): ?>

                <button
                    type="button"
                    class="svc-process-node <?= $index === 0 ? 'active' : '' ?>"
                    data-step="<?= (int)$index ?>"
                    aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"
                    onclick="selectServiceStep(<?= (int)$index ?>)"
                >

                    <span class="svc-process-circle">
                        <?= sprintf('%02d', $index + 1) ?>
                    </span>

                    <span class="svc-process-label">
                        <?= e($step['title'] ?? '') ?>
                    </span>

                </button>

            <?php endforeach; ?>

        </div>

        <div class="svc-process-display">

            <?php foreach ($process as $index => $step): ?>

                <div
                    class="svc-process-detail <?= $index === 0 ? 'active' : '' ?>"
                    data-panel="<?= (int)$index ?>"
                >

                    <div class="svc-process-big-number">
                        <?= sprintf('%02d', $index + 1) ?>
                    </div>

                    <div class="svc-process-description">

                        <span class="svc-process-caption">
                            STAGE <?= sprintf('%02d', $index + 1) ?>
                        </span>

                        <h3><?= e($step['title'] ?? '') ?></h3>

                        <p><?= e($step['body'] ?? '') ?></p>

                    </div>

                </div>

            <?php endforeach; ?>

            <div class="svc-process-controls">

                <button
                    type="button"
                    id="svcProcessPrev"
                    onclick="moveServiceStep(-1)"
                    aria-label="Previous stage"
                >
                    <i class="fas fa-arrow-left"></i>
                </button>

                <button
                    type="button"
                    id="svcProcessNext"
                    onclick="moveServiceStep(1)"
                    aria-label="Next stage"
                >
                    <i class="fas fa-arrow-right"></i>
                </button>

            </div>

        </div>

    </div>

</section>
</div>
<?php endif; ?>

<?php if (!empty($content['who_body'])): ?>
<section id="who">
    <div class="section">

        <div class="svc-audience-panel">

            <div class="svc-audience-watermark" aria-hidden="true">
                <i class="fas fa-anchor"></i>
            </div>

            <div class="svc-audience-heading">

                <div class="tag">Who Uses This Service</div>

                <h2 class="sec-h2">
                    Who instructs<br>this survey?
                </h2>

                <div class="svc-audience-line"></div>

            </div>

            <div class="svc-audience-content">

                <div class="svc-audience-icon">
                    <i class="fas fa-users"></i>
                </div>

                <p class="sec-body">
                    <?= nl2br(e($content['who_body'])) ?>
                </p>

                <a href="#request" class="svc-audience-link">
                    Discuss your requirements
                    <i class="fas fa-arrow-right"></i>
                </a>

            </div>

        </div>

    </div>
</section>
  <?php endif; ?>

<?php if (!empty($faq)): ?>
<div class="section-alt">
<section id="faq">

    <div class="section svc-faq-layout">

        <!-- LEFT SIDE -->

        <div class="svc-faq-intro">

            <div class="tag">Common Questions</div>

            <h2 class="sec-h2">
                Everything you<br>need to know.
            </h2>

            <p class="svc-faq-subtitle">
                Frequently asked questions about
                <?= e($svc['title']) ?>.
            </p>

            <div class="svc-faq-support">

                <div class="svc-faq-support-icon">
                    <i class="fas fa-headset"></i>
                </div>

                <h3>Still have questions?</h3>

                <p>
                    Speak to our team about your specific
                    survey requirements.
                </p>

                <a href="#request">
                    Get in touch
                    <i class="fas fa-arrow-right"></i>
                </a>

            </div>

        </div>

        <!-- RIGHT SIDE -->

        <div class="svc-faq">

            <?php foreach ($faq as $index => $item): ?>

                <details>

                    <summary>

                        <span class="svc-faq-number">
                            <?= sprintf('%02d', $index + 1) ?>
                        </span>

                        <span class="svc-faq-question">
                            <?= e($item['q'] ?? '') ?>
                        </span>

                    </summary>

                    <div class="svc-faq-answer">
                        <p><?= e($item['a'] ?? '') ?></p>
                    </div>

                </details>

            <?php endforeach; ?>

        </div>

    </div>

</section>
</div>
<?php endif; ?>

<section id="related">
  <div class="section">
    <div class="reveal">
      <div class="tag">Related Services</div>
      <h2 class="sec-h2">Other surveys from YMR</h2>
      <div class="svc-related">
        <?php foreach ($allServices as $rel):
          if ((int)$rel['id'] === (int)$svc['id']) continue;
          $rslug = $rel['slug'] ?: serviceSlugify($rel['title']);
        ?>
        <a href="service.php?slug=<?= e(rawurlencode($rslug)) ?>"><i class="fas <?= e($rel['icon'] ?: 'fa-ship') ?>"></i> <span><?= e($rel['title']) ?></span><small><?= e($rel['description']) ?></small><b>Explore service →</b></a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section id="request">

        <div class="contact-container">

            <div class="contact-eyebrow">
                
                
                Get in Touch
            </div>

            <h2 class="contact-heading"><?= e($content['cta_text']) ?></h2>

            <div class="contact-layout">

                <!-- CONTACT INFORMATION -->

                <div class="contact-information">

                    <h3 class="contact-info-title">
                        Contact Our Team
                    </h3>

                    <p class="contact-info-intro">
                        Whether you have an upcoming survey,
                        require technical assistance or would
                        like to discuss your maritime requirements,
                        our team is here to assist.
                    </p>

                    <div class="contact-detail">

                        <div class="contact-detail-label">
                            Operations &amp; Enquiries
                        </div>

                        <div class="contact-detail-value">
                            <a href="mailto:<?= e($email) ?>">
                                <?= e($email) ?>
                            </a>
                        </div>

                    </div>

                    <div class="contact-detail">

                        <div class="contact-detail-label">
                            Telephone
                        </div>

                        <div class="contact-detail-value">
                            <a href="tel:<?= e($phoneHref) ?>">
                                <?= e($phone) ?>
                            </a>
                        </div>

                    </div>

                    <div class="contact-detail">

                        <div class="contact-detail-label">
                            Head Office
                        </div>

                        <div class="contact-detail-value">
                            <?= nl2br(e($address)) ?>
                        </div>

                    </div>

                    <div class="contact-detail">

                        <div class="contact-detail-label">
                            Operational Support
                        </div>

                        <div class="contact-detail-value">
                            24 Hours / 7 Days
                        </div>

                    </div>

                </div>


                <!-- SURVEY REQUEST FORM -->

                <div class="survey-form-panel">

                    <h3 class="survey-form-title"><?= e($content['cta_text']) ?></h3>

                    <p class="survey-form-intro">
                        Please provide your requirements below.
                        Our operations team will review your
                        enquiry and coordinate further assistance.
                    </p>

                    <form id="surveyRequestForm" method="post" action="service.php?slug=<?= e(rawurlencode($content['slug'])) ?>#request">
                        <?= csrf_field() ?>

                        <div class="survey-form-grid">

                            <div class="survey-field">

                                <label for="surveyName">
                                    Full Name *
                                </label>

                                <input
                                    type="text"
                                    id="surveyName"
                                    name="full_name"
                                    autocomplete="name"
                                    placeholder="Your full name"
                                    required>

                            </div>

                            <div class="survey-field">

                                <label for="surveyCompany">
                                    Company Name *
                                </label>

                                <input
                                    type="text"
                                    id="surveyCompany"
                                    name="company"
                                    autocomplete="organization"
                                    placeholder="Company name"
                                    required>

                            </div>

                            <div class="survey-field">

                                <label for="surveyEmail">
                                    Email Address *
                                </label>

                                <input
                                    type="email"
                                    id="surveyEmail"
                                    name="email"
                                    autocomplete="email"
                                    placeholder="name@company.com"
                                    required>

                            </div>

                            <div class="survey-field">

                                <label for="surveyPhone">
                                    Phone Number
                                </label>

                                <input
                                    type="tel"
                                    id="surveyPhone"
                                    name="phone"
                                    autocomplete="tel"
                                    placeholder="+91">

                            </div>

                            <div class="survey-field full-width">

                                <label for="surveyService">
                                    Service Required *
                                </label>

                                <select id="surveyService" name="service" required>
                                    <option value="<?= e((string)$svc['title']) ?>" selected><?= e((string)$svc['title']) ?></option>
                                    <?php foreach ($allServices as $option): ?>
                                    <?php if ((int)$option['id'] !== (int)$svc['id']): ?>
                                    <option value="<?= e((string)$option['title']) ?>"><?= e((string)$option['title']) ?></option>
                                    <?php endif; ?>
                                    <?php endforeach; ?>
                                    <option value="Other Requirements">Other Requirements</option>
                                </select>

                            </div>

                            <div class="survey-field">

                                <label for="surveyVessel">
                                    Vessel Name
                                </label>

                                <input
                                    type="text"
                                    id="surveyVessel"
                                    name="vessel"
                                    placeholder="MV / MT">

                            </div>

                            <div class="survey-field">

                                <label for="surveyPort">
                                    Port / Location
                                </label>

                                <input
                                    type="text"
                                    id="surveyPort"
                                    name="port"
                                    placeholder="Port of attendance">

                            </div>

                            <div class="survey-field full-width attendance-date-field">

                                <label for="surveyDate">
                                    Expected Date of Attendance
                                </label>

                                <input
                                    type="date"
                                    id="surveyDate"
                                    name="attendance_date">

                            </div>

                            <div class="survey-field full-width">

                                <label for="surveyMessage">
                                    Additional Requirements
                                </label>

                                <textarea
                                    id="surveyMessage"
                                    name="message"
                                    placeholder="Please describe your survey requirements, vessel schedule or any specific instructions."></textarea>

                            </div>

                        </div>

                        <p class="survey-form-note">
                            * Required fields. The information
                            provided will be used to respond
                            to your enquiry.
                        </p>

                        <button
                            type="submit"
                            class="survey-submit">

                            Submit Survey Request
                            <span>→︎</span>

                        </button>

                        <p class="survey-form-status" id="surveyFormStatus" role="status"><?= e($formError ?: (isset($_GET['sent']) ? 'Thank you. Your request has been saved for our operations team.' : '')) ?></p>

                    </form>

                </div>

            </div>

        </div>

    </section>

</main>
<footer id="footer">

    <div class="footer-container">

        <div class="footer-layout">

            <!-- COLUMN 1 — COMPANY BRAND -->

            <div class="footer-brand">

                <a href="index.php#hero" class="footer-brand-logo">

                    <img
                        src="<?= e($logo) ?>"
                        alt="YMR Marine Solutions LLP">

                </a>

                <p class="footer-brand-desc">
                    <?= e($footerText) ?>
                </p>

            </div>


            <!-- COLUMN 2 — COMPANY -->

            <div class="footer-column">

                <h3 class="footer-column-title">
                    Company
                </h3>

                <ul class="footer-nav-links">

                    <li>
                        <a href="about-us.php#company">About Us</a>
                    </li>

                    <li>
                        <a href="about-us.php#team">Our Team</a>
                    </li>

                    <li>
                        <a href="about-us.php#why-ymr">Why YMR</a>
                    </li>

                    <li>
                        <a href="index.php#services">Our Services</a>
                    </li>

                    <li>
                        <a href="index.php#testimonials">Our Clients</a>
                    </li>

                </ul>

            </div>


            <!-- COLUMN 3 — QUICK ACCESS -->

            <div class="footer-column">

                <h3 class="footer-column-title">
                    Quick Access
                </h3>

                <ul class="footer-nav-links">

                    <li>
                        <a href="#request">Request a Survey</a>
                    </li>

                    <li>
                        <a href="index.php#global-coverage">Find a Port</a>
                    </li>

                    <li>
                        <a href="index.php#attendance-process">Our Survey Process</a>
                    </li>

                    <li>
                        <a href="#request">Contact Us</a>
                    </li>

                </ul>

            </div>


            <!-- COLUMN 4 — CONTACT -->

            <div class="footer-column footer-contact-column">

                <h3 class="footer-column-title">
                    Get in Touch
                </h3>

                <div class="footer-contact-block">

                    <a href="mailto:<?= e($email) ?>">
                        <?= e($email) ?>
                    </a>

                    <a href="tel:<?= e($phoneHref) ?>">
                        <?= e($phone) ?>
                    </a>

                </div>

                <div class="footer-location">

                    <?= nl2br(e($address)) ?>

                </div>

                <div class="footer-availability">

                    <span class="footer-status-dot"></span>
                    Available 24/7

                </div>

            </div>

        </div>


        <!-- FADING BRAND WATERMARK -->

        <div class="footer-watermark" aria-hidden="true">
            YMR MARINE
        </div>


        <!-- BOTTOM BAR -->

        <div class="footer-bottom-bar">

            <div class="footer-copyright">

                <?= e($copyright) ?>

            </div>

            <div class="footer-legal-links">

                <a href="index.php#hero">
                    Back to Home
                    <span>↑︎</span>
                </a>

            </div>

        </div>

    </div>

</footer>
<?php require_once __DIR__ . '/includes/callback_widget.php'; ?>
<script>function toggleMenu(){const m=document.getElementById('mobile-menu'),b=document.getElementById('hamburgerBtn');b.setAttribute('aria-expanded',String(m.classList.toggle('open')));}document.addEventListener('keydown',e=>{if(e.key==='Escape'){document.getElementById('mobile-menu').classList.remove('open');document.getElementById('hamburgerBtn').setAttribute('aria-expanded','false');}});</script>
<script>
document.querySelectorAll('#faq .svc-faq details')
    .forEach(item => {

        item.addEventListener('toggle', () => {

            if (!item.open) return;

            document.querySelectorAll('#faq .svc-faq details')
                .forEach(other => {

                    if (other !== item) {
                        other.open = false;
                    }

                });
        });
    });
    
</script>
<script>

let currentServiceStep = 0;

function selectServiceStep(index) {

    const nodes = document.querySelectorAll(
        '.svc-process-node'
    );

    const panels = document.querySelectorAll(
        '.svc-process-detail'
    );

    if (index < 0 || index >= nodes.length) return;

    currentServiceStep = index;

    nodes.forEach((node, i) => {
        node.classList.toggle('active', i === index);
        node.setAttribute('aria-pressed', String(i === index));
    });

    panels.forEach((panel, i) => {
        panel.classList.toggle('active', i === index);
    });

    document.getElementById('svcProcessPrev').disabled =
        index === 0;

    document.getElementById('svcProcessNext').disabled =
        index === nodes.length - 1;
}

function moveServiceStep(direction) {
    selectServiceStep(currentServiceStep + direction);
}

document.addEventListener('DOMContentLoaded', () => {

    if (document.querySelector('.svc-process-node')) {
        selectServiceStep(0);
    }

});

</script>
<script src="mobile-header.js?v=1" defer></script>
</body>
</html>
