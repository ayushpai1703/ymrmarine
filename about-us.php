<?php
declare(strict_types=1);

// This preview uses the existing website database and admin-managed content.
// Without local database credentials it remains viewable with the original content.
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';

$siteDb = null;
$siteSettings = [];
$siteAbout = [];
$siteWhy = [];
$siteTeam = [];
$formError = '';

if (defined('LOCAL_DEV') && LOCAL_DEV) {
    // XAMPP uses TCP, including when the local MySQL password is blank.
    try {
        $siteDb = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    } catch (PDOException $exception) {
        error_log('about-us.php local database connection failed: ' . $exception->getMessage());
    }
} elseif (getenv('YMR_DB_PASS') !== false && getenv('YMR_DB_PASS') !== '') {
    $siteDb = getDB();
}
if ($siteDb) {
    $siteSettings = $siteDb->query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    $siteAbout = $siteDb->query('SELECT * FROM about WHERE id = 1')->fetch(PDO::FETCH_ASSOC) ?: [];
    $siteWhy = $siteDb->query('SELECT * FROM why_us WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll(PDO::FETCH_ASSOC);
    $siteTeam = $siteDb->query('SELECT name, role, bio, avatar_initials, photo FROM team WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll(PDO::FETCH_ASSOC);
    require_once __DIR__ . '/includes/analytics.php';
    trackVisit($siteDb);
}

$sitePhone = (string)($siteSettings['phone'] ?? '+91 98204 82713');
$sitePhoneHref = preg_replace('/[^+0-9]/', '', $sitePhone);
$siteEmail = (string)($siteSettings['email'] ?? 'ops@ymrmarine.com');
$siteLogo = (string)($siteSettings['logo'] ?? 'ymr_logo.png');
$siteEmployeeLogin = (string)($siteSettings['employee_login_url'] ?? 'YSMS/login.php');
$siteAddress = (string)($siteSettings['address'] ?? 'Mumbai, Maharashtra, India');
$siteCopyright = (string)($siteSettings['copyright'] ?? '© 2026 YMR Marine Solutions LLP. All rights reserved.');
$siteFooterText = (string)($siteSettings['footer_text'] ?? 'Independent marine surveys, inspections and maritime consultancy services. Delivering expertise, integrity and confidence across the maritime industry.');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_require();
    $name = trim((string)($_POST['full_name'] ?? ''));
    $company = trim((string)($_POST['company'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $service = trim((string)($_POST['service'] ?? ''));
    $vessel = trim((string)($_POST['vessel'] ?? ''));
    $port = trim((string)($_POST['port'] ?? ''));
    $date = trim((string)($_POST['attendance_date'] ?? ''));
    $details = trim((string)($_POST['message'] ?? ''));

    if (!$siteDb) {
        $formError = 'The enquiry database is unavailable. Please contact our operations team by email or telephone.';
    } elseif ($name === '' || $company === '' || $service === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $formError = 'Please complete your name, company, valid email and required service.';
    } elseif (strlen($name) > 100 || strlen($company) > 150 || strlen($email) > 150 || strlen($phone) > 40 || strlen($service) > 100 || strlen($port) > 100) {
        $formError = 'One or more fields are too long.';
    } elseif ($date !== '' && !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $date)) {
        $formError = 'Please enter a valid attendance date.';
    } else {
        $messageParts = [];
        if ($vessel !== '') $messageParts[] = 'Vessel: ' . $vessel;
        if ($date !== '') $messageParts[] = 'Expected attendance: ' . $date;
        if ($details !== '') $messageParts[] = $details;
        try {
            $stmt = $siteDb->prepare('INSERT INTO contact_submissions (name, company, email, phone, service, port, message) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$name, $company, $email, $phone, $service, $port, implode("\\n\\n", $messageParts)]);
            header('Location: about-us.php?sent=1#contact', true, 303);
            exit;
        } catch (PDOException $exception) {
            error_log('about-us.php enquiry insert failed: ' . $exception->getMessage());
            $formError = 'We could not save your request. Please email or call our operations team.';
        }
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1, viewport-fit=cover"><meta name="description" content="Learn about YMR Marine Solutions LLP, our independent marine surveying approach and services."><title>About Us | <?= e((string)($siteSettings['site_name'] ?? 'YMR Marine Solutions LLP')) ?></title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"><style>
:root{--navy:#082b4a;--deep:#06233d;--blue:#009bd3;--sky:#eaf6fc;--muted:#587185;--line:#dbe7ee;--nav-h:66px}*{box-sizing:border-box}html{scroll-behavior:smooth;scroll-padding-top:80px}body{margin:0;font-family:Inter,Arial,sans-serif;color:var(--navy);line-height:1.65}a{color:inherit}button,input,textarea,select{font:inherit}button{cursor:pointer}.wrap{width:min(1180px,90%);margin-inline:auto}.eyebrow{color:var(--blue);font-size:12px;font-weight:800;letter-spacing:.15em;text-transform:uppercase}.section{padding:100px 0}.section-title{font-size:clamp(34px,4vw,54px);letter-spacing:-.05em;line-height:1.14;font-weight:650;margin:14px 0 23px}.lead{font-size:16px;color:var(--muted);line-height:1.85}.btn{display:inline-flex;align-items:center;justify-content:center;gap:14px;min-height:48px;padding:12px 24px;border-radius:5px;text-decoration:none;font-weight:650;font-size:13px;border:0;transition:transform .2s,background .2s}.btn:hover{transform:translateY(-2px)}.btn-primary{background:var(--blue);color:#fff}.btn-primary:hover{background:#007eaf}
/* HERO */.about-hero{background:linear-gradient(125deg,#06233d,#0c4269);color:white;overflow:hidden}.hero-grid{min-height:480px;display:grid;grid-template-columns:1.12fr .88fr;align-items:center;gap:70px}.hero-copy{padding:75px 0}.hero-copy .eyebrow{color:#70d8ff}.hero-copy h1{font-size:clamp(48px,5.5vw,76px);letter-spacing:-.065em;line-height:1.07;margin:20px 0}.hero-copy h1 span{color:#38c3f1}.hero-copy p{font-size:17px;color:#d2e7f4;max-width:550px;margin:0 0 30px}.hero-visual{height:360px;border:1px solid #ffffff25;border-radius:18px;position:relative;overflow:hidden;background:radial-gradient(circle at 70% 20%,#2b82aa99,transparent 48%),linear-gradient(145deg,#16547c,#082b4a)}.hero-visual:before{content:"";position:absolute;left:-10%;right:-10%;bottom:0;height:36%;background:repeating-linear-gradient(175deg,#37b9e322 0 2px,transparent 2px 25px),linear-gradient(#0b6086,#07334f);clip-path:polygon(0 22%,100% 0,100% 100%,0 100%)}.ship{position:absolute;width:83%;left:8%;top:32%;height:42%;background:#d9f3ff;clip-path:polygon(5% 47%,95% 47%,85% 86%,20% 86%);filter:drop-shadow(0 12px 8px #0006)}.ship:before{content:"";position:absolute;left:32%;top:0;width:38%;height:55%;background:#9ed8f0}.ship-deck{position:absolute;left:32%;top:30%;width:40%;height:19%;background:#c0e8fa;border-radius:4px}.ship-deck:before{content:"";position:absolute;left:45%;bottom:100%;height:70px;width:4px;background:#c0e8fa}.hero-caption{position:absolute;bottom:22px;left:24px;color:#c4eaff;font-size:12px;letter-spacing:.13em;font-weight:700}
/* =========================================
   WHO WE ARE
   ========================================= */

#company {
    background: linear-gradient(
        135deg,
        #2f86bd 0%,
        #216d9f 48%,
        #123f69 100%
    );

    color: #ffffff;
    padding: 90px 7%;
}

#company .wrap {
    width: 100%;
    max-width: 1400px;
    margin: 0 auto;
}

.who-grid {
    display: grid;
    grid-template-columns:
        minmax(0, 0.95fr)
        minmax(0, 1.05fr);

    gap: 70px;
    align-items: start;
}

.who-grid > * {
    min-width: 0;
}


/* Section label */

.who-label {
    display: flex;
    align-items: center;
    gap: 15px;

    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.18em;

    color: #C3E9FC;
}

.who-label i {
    width: 30px;
    height: 1px;
    background: #9AC7E2;
}


/* Main title */

.who-title {
    max-width: 560px;

    font-size: clamp(42px, 4vw, 58px);
    font-weight: 500;
    letter-spacing: -0.045em;
    line-height: 1.08;

    margin: 26px 0 32px;
}

.who-title strong {
    font-weight: 750;
}


/* Statistics */

.who-stats {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));

    width: 100%;
    max-width: 560px;

    overflow: hidden;

    border: 1px solid rgba(255,255,255,0.25);
    border-radius: 12px;

    background: rgba(255,255,255,0.08);
}

.who-stat {
    padding: 22px 24px;

    border-right: 1px solid rgba(255,255,255,0.16);
    border-bottom: 1px solid rgba(255,255,255,0.16);
}

.who-stat:nth-child(2n) {
    border-right: 0;
}

.who-stat:nth-child(n+3) {
    border-bottom: 0;
}

.who-stat-number {
    font-size: clamp(28px, 2.4vw, 36px);
    font-weight: 600;
    line-height: 1.15;
}

.who-stat p {
    margin: 8px 0 0;

    color: #D7EAF7;
    font-size: 12px;
}


/* Right column */

.who-right {
    padding-top: 0;
}

.who-description {
    max-width: 610px;
}

.who-description p {
    margin: 0 0 18px;

    font-size: 15px;
    line-height: 1.85;

    color: #E2F0F9;
}


/* Feature cards */

.who-features {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));

    gap: 14px;
    margin-top: 26px;
}

.who-feature {
    padding: 20px 18px;

    border: 1px solid rgba(255,255,255,0.17);
    border-radius: 10px;

    background: rgba(255,255,255,0.08);

    transition:
        transform 0.2s ease,
        background 0.2s ease;
}

.who-feature:hover {
    transform: translateY(-4px);
    background: rgba(255,255,255,0.14);
}

.who-feature h3 {
    margin: 0 0 7px;

    font-size: 15px;
    color: #ffffff;
}

.who-feature p {
    margin: 0;

    font-size: 12px;
    line-height: 1.65;

    color: #D8EBF7;
}
/* WHY */.why{background:#f3f9fd}.why-intro{max-width:730px;margin-bottom:42px}.why-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}.why-card{background:#fff;border:1px solid #d2e7f3;border-radius:10px;padding:30px;transition:transform .2s,box-shadow .2s}.why-card:hover{transform:translateY(-4px);box-shadow:0 12px 26px #082b4a12}.why-card .num{font-size:12px;color:#009bd3;font-weight:800;letter-spacing:.08em}.why-card h3{font-size:19px;line-height:1.3;margin:22px 0 10px}.why-card p{font-size:14px;line-height:1.8;color:var(--muted);margin:0}
/* APPROACH */.approach-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:20px;margin-top:35px}.approach-step{border-top:3px solid var(--blue);padding:24px 0}.approach-step span{font-size:32px;color:var(--blue);font-weight:400}.approach-step h3{font-size:18px;margin:20px 0 8px}.approach-step p{color:var(--muted);font-size:14px;margin:0}
/* =========================================
   CONTACT
   ========================================= */

#contact {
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
    font-size: clamp(32px, 4.5vw, 60px);
    font-weight: 500;
    letter-spacing: -0.04em;
    line-height: 1.15;
    color: #FFFFFF;
    margin-bottom: 60px;
}

.contact-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.6fr);
    gap: 80px;
    align-items: start;
}

.contact-information {
    position: sticky;
    top: 110px;
    align-self: start;
}

.contact-info-title {
    font-size: 26px;
    font-weight: 500;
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
    line-height: 1.5;
    color: #FFFFFF;
}

.contact-detail-value a {
    color: #FFFFFF;
    text-decoration: none;
}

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
    background: #FFFFFF;
    border: 1px solid #D2DAD5;
    border-radius: 0;
    padding: 15px 14px;
    font-family: 'Inter', sans-serif;
    font-size: 14px;
    color: #192523;
    outline: none;
}

.survey-field input:focus,
.survey-field select:focus,
.survey-field textarea:focus {
    border-color: #009BD3;
    outline: 1px solid #009BD3;
}

.survey-field textarea {
    min-height: 130px;
    resize: vertical;
}

.survey-form-note {
    font-size: 12px;
    line-height: 1.7;
    color: #52615B;
    margin: 22px 0;
}

.survey-submit {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    padding: 20px 24px;
    border: none;
    background: #009BD3;
    color: #FFFFFF;
    font-size: 15px;
    font-weight: 500;
}

.survey-submit:hover {
    background: #007FB0;
}

.survey-form-status {
    font-size: 13px;
    color: #52615B;
    margin-top: 16px;
}

/* =========================================
   FOOTER
   ========================================= */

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
@media(max-width:1000px){.hero-grid{gap:30px}.who-grid{gap:35px}}@media (max-width: 800px) {

    .hero-grid,
    .who-grid {
        grid-template-columns: 1fr;
    }

    .hero-grid {
        gap: 0;
    }

    .who-grid {
        gap: 45px;
    }

    #company {
        padding: 75px 6%;
    }

    .who-right {
        padding-top: 0;
    }

    .why-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .approach-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .section {
        padding: 75px 0;
    }
}
@media (max-width: 560px) {

    #company {
        padding: 65px 24px;
    }

    .who-title {
        font-size: 39px;
    }

    .who-stats {
        max-width: none;
    }

    .who-stat {
        padding: 18px 14px;
    }

    .who-features {
        grid-template-columns: 1fr;
    }
}
@media(max-width:560px){.why-grid,.who-features,.approach-grid,.who-title{font-size:39px}.who-stat{padding:18px 14px}.footer-inner{flex-direction:column;align-items:flex-start}.hero-visual{height:230px}}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}*,*:before,*:after{transition:none!important}}
/* =========================================
   NAVIGATION
========================================= */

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

  
/* MEET OUR TEAM */
.team-section{background:#f3f8fb}.team-section .section-title{margin-bottom:12px}.team-intro{max-width:580px;color:var(--muted);font-size:16px;line-height:1.8;margin:0 0 45px}.team-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:22px}.team-card{background:#fff;border:1px solid #dfe9ee;border-radius:19px;padding:30px 22px 32px;text-align:center;display:flex;flex-direction:column;align-items:center;min-width:0;box-shadow:0 5px 20px rgba(8,43,74,.035);transition:transform .25s,border-color .25s,box-shadow .25s}.team-card:hover{transform:translateY(-5px);border-color:#9bdcf6;box-shadow:0 14px 28px rgba(8,43,74,.09)}.team-avatar{height:86px;width:86px;border-radius:50%;display:grid;place-items:center;background:linear-gradient(135deg,#009bd3,#0871a4);color:#fff;font-weight:800;font-size:25px;letter-spacing:.04em;margin:0 0 19px}.team-card h3{font-size:16px;line-height:1.35;margin:0 0 9px;color:#082b4a}.team-role{display:inline-block;max-width:100%;background:#eaf6fc;color:#009bd3;border-radius:30px;padding:7px 12px;font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;line-height:1.4}.team-card p{font-size:13px;line-height:1.8;color:#52718a;margin:20px 0 0;text-align:left}.team-card:focus-within{border-color:#009bd3}@media(max-width:1050px){.team-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:600px){.team-grid{grid-template-columns:1fr;gap:16px}.team-card{padding:28px 24px}.team-card p{text-align:center}.team-intro{margin-bottom:30px}}

/* =========================================
   WHO WE ARE — FULL SCREEN
========================================= */

#company {
    min-height: calc(100vh - var(--nav-h));
    min-height: calc(100svh - var(--nav-h));
    width: 100%;

    display: flex;
    align-items: center;
    justify-content: center;

    padding: 50px 5%;
    box-sizing: border-box;
}

#company .who-grid {
    width: 100%;
    max-width: 1600px;
    margin: 0 auto;

    display: grid;
    grid-template-columns: minmax(0, 0.95fr)
                           minmax(0, 1.05fr);

    gap: clamp(40px, 5vw, 80px);
    align-items: center;
}

#company .who-title {
    font-size: clamp(42px, 4.5vw, 68px);
    line-height: 1.12;
    margin: 26px 0 40px;
}

#company .who-description p {
    font-size: 16px;
    line-height: 1.85;
}

#company .who-stat {
    padding: 28px 24px;
}

#company .who-feature {
    padding: 24px 20px;
}

#company .who-right {
    padding: 0;
    margin: 0;
    min-width: 0;
}

/* TABLET */

@media (max-width: 992px) {

    #company {
        min-height: auto;
        padding: 75px 6%;
    }

    #company .who-grid {
        grid-template-columns: 1fr;
        gap: 45px;
    }

    #company .who-title {
        font-size: clamp(38px, 6vw, 54px);
    }
}

/* MOBILE */

@media (max-width: 560px) {

    #company {
        padding: 60px 24px;
    }

    #company .who-title {
        font-size: 38px;
    }

    #company .who-stat {
        padding: 20px 14px;
    }

    #company .who-features {
        grid-template-columns: 1fr;
    }
}

/* =========================================
   WHO WE ARE — CINEMATIC BACKGROUND
========================================= */

#company {
    position: relative;
    overflow: hidden;
    isolation: isolate;
    background: #082B4A;
}

/* BACKGROUND CONTAINER */

#company .who-slideshow {
    position: absolute;
    inset: 0;
    z-index: -2;
    overflow: hidden;
    pointer-events: none;
}

/* INDIVIDUAL IMAGES */

#company .who-slide {
    position: absolute;
    inset: 0;

    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;

    opacity: 0;

    animation: whoBackgroundRotate 24s linear infinite;
}

/* IMAGE 1 */

#company .who-slide:nth-child(1) {
    background-image: url('marine-1.jpg');
    animation-delay: 0s;
}

/* IMAGE 2 */

#company .who-slide:nth-child(2) {
    background-image: url('marine-2.jpg');
    animation-delay: 6s;
}

/* IMAGE 3 */

#company .who-slide:nth-child(3) {
    background-image: url('marine-3.jpg');
    animation-delay: 12s;
}

/* IMAGE 4 */

#company .who-slide:nth-child(4) {
    background-image: url('marine-4.jpg');
    animation-delay: 18s;
}

/* SMOOTH FADE AND SLOW ZOOM */

@keyframes whoBackgroundRotate {

    0% {
        opacity: 0;
        transform: scale(1);
    }

    8.33% {
        opacity: 1;
    }

    25% {
        opacity: 1;
    }

    33.33% {
        opacity: 0;
        transform: scale(1.08);
    }

    100% {
        opacity: 0;
        transform: scale(1.08);
    }
}

/* INITIAL BACKGROUND WHILE SLIDES LOAD */

#company .who-slideshow {
    background: #082B4A
        url('marine-1.jpg') center / cover no-repeat;
}

/* NAVY BLUE OVERLAY */

#company .who-overlay {
    position: absolute;
    inset: 0;
    z-index: -1;
    pointer-events: none;

    background: linear-gradient(
        110deg,
        rgba(8, 43, 74, 0.85) 0%,
        rgba(8, 43, 74, 0.65) 50%,
        rgba(8, 43, 74, 0.85) 100%
    );
}

/* KEEP CONTENT ABOVE BACKGROUND */

#company .who-grid {
    position: relative;
    z-index: 1;
}

/* GLASS EFFECT FOR CARDS */

#company .who-stats,
#company .who-feature {
    background: rgba(255, 255, 255, 0.10);

    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);

    border-color: rgba(255, 255, 255, 0.20);
}

/* REDUCED MOTION SUPPORT */

@media (prefers-reduced-motion: reduce) {

    #company .who-slide {
        animation: none;
        opacity: 0;
    }

    #company .who-slide:first-child {
        opacity: 1;
    }
}

/* =========================================
   WHO WE ARE — PREMIUM TYPOGRAPHY
========================================= */

#company .who-description {
    max-width: 100%;
}

#company .who-description p {
    font-size: 16px;
    font-weight: 400;
    line-height: 1.8;
    color: rgba(255, 255, 255, 0.85);
    margin: 0 0 20px;
    text-align: left;
}

/* Prominent opening statement */

#company .who-description .who-intro {
    font-size: clamp(22px, 2vw, 30px);
    line-height: 1.45;
    font-weight: 400;
    letter-spacing: -0.5px;
    color: #FFFFFF;
    margin-bottom: 24px;
}

/* Highlight important phrases */

#company .who-description strong {
    color: #FFFFFF;
    font-weight: 600;
}

#company .who-intro strong {
    color: #65D8FF;
    font-weight: 600;
}

/* Founder information */

#company .who-founder {
    border-left: 2px solid #009BD3;
    padding: 4px 0 4px 22px;
    margin: 28px 0 30px;
}

#company .who-founder-label {
    display: block;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 2.5px;
    color: #65D8FF;
    margin-bottom: 10px;
}

#company .who-founder p {
    margin: 0;
    font-size: 15px;
    line-height: 1.8;
}   

/* =========================================
   WHO WE ARE — PREMIUM FEATURE CARDS
========================================= */

#company .who-feature {
    position: relative;
    padding: 24px;
    border-radius: 12px;

    background: rgba(255, 255, 255, 0.07);
    border: 1px solid rgba(255, 255, 255, 0.18);

    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);

    transition:
        transform 0.3s ease,
        background 0.3s ease,
        border-color 0.3s ease;
}

/* Cyan accent line */

#company .who-feature::before {
    content: "";
    display: block;
    width: 28px;
    height: 2px;
    background: #65D8FF;
    margin-bottom: 14px;
    transition: width 0.3s ease;
}

/* Feature headings */

#company .who-feature h3,
#company .who-feature h4,
#company .who-feature strong {
    font-size: 17px;
    font-weight: 600;
    letter-spacing: -0.3px;
    color: #FFFFFF;
}

/* Feature descriptions */

#company .who-feature p {
    font-size: 13px;
    line-height: 1.7;
    font-weight: 400;
    color: rgba(255, 255, 255, 0.80);
    margin-top: 8px;
}

/* Hover animation */

#company .who-feature:hover {
    transform: translateY(-4px);
    background: rgba(255, 255, 255, 0.14);
    border-color: rgba(101, 216, 255, 0.6);
}

#company .who-feature:hover::before {
    width: 55px;
}

/* CONTENT ENTRANCE ANIMATION */

#company .who-description {
    animation: whoTextReveal 0.9s ease-out both;
}

#company .who-feature {
    animation: whoTextReveal 0.8s ease-out both;
}

#company .who-feature:nth-child(1) {
    animation-delay: 0.15s;
}

#company .who-feature:nth-child(2) {
    animation-delay: 0.25s;
}

#company .who-feature:nth-child(3) {
    animation-delay: 0.35s;
}

#company .who-feature:nth-child(4) {
    animation-delay: 0.45s;
}

@keyframes whoTextReveal {
    from {
        opacity: 0;
        translate: 0 18px;
    }

    to {
        opacity: 1;
        translate: 0 0;
    }
}

@media (prefers-reduced-motion: reduce) {
    #company .who-description,
    #company .who-feature {
        animation: none;
        transition: none;
    }
}

/* =========================================
   MEET OUR TEAM — EXECUTIVE PORTRAIT LAYOUT
========================================= */

#team {
    background: #F2F8FC;
    padding: 100px 5% 110px;
    color: #082B4A;
}

#team .wrap {
    width: 100%;
    max-width: 1500px;
    margin: 0 auto;
    padding: 0;
    box-sizing: border-box;
}

/* SECTION HEADER */

#team .team-header {
    margin-bottom: 55px;
}

#team .team-eyebrow {
    display: flex;
    align-items: center;
    gap: 14px;

    font-size: 11px;
    font-weight: 700;
    letter-spacing: 2px;
    color: #009BD3;

    margin-bottom: 22px;
}

#team .team-eyebrow i {
    display: block;
    width: 28px;
    height: 1px;
    background: #009BD3;
}

#team #team-title {
    font-size: clamp(38px, 4.5vw, 64px);
    font-weight: 400;
    line-height: 1.15;
    letter-spacing: -2px;
    color: #082B4A;
    margin: 0 0 18px;
}

#team #team-title strong {
    color: #009BD3;
    font-weight: 700;
}

#team .team-intro {
    font-size: 17px;
    line-height: 1.8;
    color: #52718A;
    max-width: 650px;
    margin: 0;
    text-align: left;
}

/* TEAM GRID */

#team .team-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    column-gap: 28px;
    row-gap: 50px;
    align-items: start;
}

/* RESET OLD CARD DESIGN */

#team .team-card {
    display: block;
    position: relative;
    min-width: 0;
    min-height: 0;
    height: auto;

    background: transparent;
    border: none;
    border-radius: 0;
    box-shadow: none;

    margin: 0;
    padding: 0;
    text-align: left;
    overflow: visible;

    transition: none;
    transform: none;
}

#team .team-card:hover {
    background: transparent;
    box-shadow: none;
    transform: none;
}

/* LARGE EXECUTIVE PHOTOGRAPHS */

#team .team-photo {
    position: relative;
    width: 100%;
    aspect-ratio: 4 / 5;

    overflow: hidden;
    border-radius: 8px;

    background: linear-gradient(
        145deg,
        #DCECF5,
        #BDD9E9
    );
}

#team .team-photo img {
    position: absolute;
    inset: 0;

    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center 25%;

    border-radius: 0;
    margin: 0;

    transition: transform 0.6s ease;
}

#team .team-photo img[hidden] {
    display: none;
}

/* FALLBACK INITIALS */

#team .team-initials {
    position: absolute;
    inset: 0;

    display: flex;
    align-items: center;
    justify-content: center;

    font-size: 65px;
    font-weight: 600;
    color: #FFFFFF;
}

/* PHOTOGRAPH HOVER */

#team .team-card:hover .team-photo img {
    transform: scale(1.055);
}

/* CYAN ACCENT BELOW PHOTOGRAPH */

#team .team-photo::after {
    content: "";
    position: absolute;
    bottom: 0;
    left: 0;

    width: 45px;
    height: 4px;
    background: #009BD3;

    transition: width 0.4s ease;
}

#team .team-card:hover .team-photo::after {
    width: 100%;
}

/* TEAM MEMBER INFORMATION */

#team .team-info {
    padding: 22px 0 0;
}

#team .team-info h3 {
    font-size: clamp(19px, 1.6vw, 24px);
    line-height: 1.3;
    font-weight: 700;
    letter-spacing: -0.5px;
    color: #082B4A;

    margin: 0 0 9px;
    text-align: left;
}

/* DESIGNATION */

#team .team-role {
    display: block;
    background: none;
    border: none;
    border-radius: 0;

    padding: 0;
    margin: 0 0 18px;

    font-size: 11px;
    font-weight: 600;
    letter-spacing: 1.2px;
    line-height: 1.6;
    text-transform: uppercase;
    text-align: left;

    color: #007EAD;
    min-height: 36px;
}

/* READ PROFILE BUTTON */

#team .team-bio {
    border-top: 1px solid #D1E2EC;
    padding-top: 15px;
}

#team .team-bio summary {
    display: flex;
    align-items: center;
    justify-content: space-between;

    list-style: none;
    cursor: pointer;

    font-size: 13px;
    font-weight: 600;
    color: #082B4A;

    transition: color 0.3s ease;
}

#team .team-bio summary::-webkit-details-marker {
    display: none;
}

#team .team-bio summary::after {
    content: "↗︎";
    font-size: 20px;
    color: #009BD3;
    transition: transform 0.3s ease;
}

#team .team-bio summary:hover {
    color: #009BD3;
}

#team .team-bio[open] summary::after {
    transform: rotate(90deg);
}

#team .team-bio p {
    font-size: 14px;
    line-height: 1.8;
    font-weight: 400;
    color: #52718A;
    text-align: left;
    hyphens: none;
    margin: 16px 0 0;
}

/* TABLET */

@media (max-width: 1000px) {

    #team .team-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 40px 24px;
    }

    #team {
        padding: 75px 6%;
    }
}

/* MOBILE */

@media (max-width: 550px) {

    #team {
        padding: 60px 6%;
    }

    #team .team-grid {
        grid-template-columns: 1fr;
        gap: 40px;
    }

    #team .team-header {
        margin-bottom: 35px;
    }

    #team .team-photo {
        aspect-ratio: 4 / 5;
    }

    #team .team-info h3 {
        font-size: 23px;
    }

    #team .team-role {
        min-height: 0;
    }
}

@media (prefers-reduced-motion: reduce) {
    #team .team-photo img,
    #team .team-photo::after,
    #team .team-bio summary::after {
        transition: none;
    }

    #team .team-card:hover .team-photo img {
        transform: none;
    }
}

/* =========================================
   WHY YMR — INTERACTIVE EXPERIENCE SECTION
========================================= */

#why-ymr {
    background: #082B4A;
    color: #FFFFFF;
    padding: 100px 5%;
    overflow: hidden;
}

#why-ymr .why-container {
    width: 100%;
    max-width: 1500px;
    margin: 0 auto;

    display: grid;
    grid-template-columns: minmax(0, 0.85fr)
                           minmax(0, 1.15fr);

    gap: clamp(40px, 6vw, 90px);
    align-items: stretch;
}

/* SECTION LABEL */

#why-ymr .why-label {
    display: flex;
    align-items: center;
    gap: 14px;

    font-size: 11px;
    font-weight: 700;
    letter-spacing: 2px;
    color: #65D8FF;

    margin-bottom: 24px;
}

#why-ymr .why-label i {
    display: block;
    width: 28px;
    height: 1px;
    background: #65D8FF;
}

/* MAIN HEADING */

#why-ymr #why-title {
    font-size: clamp(38px, 4vw, 60px);
    font-weight: 400;
    line-height: 1.15;
    letter-spacing: -2px;
    color: #FFFFFF;

    margin: 0 0 24px;
    text-align: left;
}

#why-ymr #why-title strong {
    font-weight: 700;
    color: #65D8FF;
}

#why-ymr .why-description {
    font-size: 16px;
    line-height: 1.8;
    color: #B9D0E1;

    max-width: 480px;
    margin: 0 0 35px;
    text-align: left;
}

/* INTERACTIVE OPTIONS */

#why-ymr .why-options {
    display: flex;
    flex-direction: column;
}

#why-ymr .why-option {
    display: grid;
    grid-template-columns: 45px 1fr 35px;
    align-items: center;
    gap: 12px;

    width: 100%;
    padding: 20px 12px;

    background: transparent;
    border: none;
    border-bottom: 1px solid rgba(255,255,255,0.15);

    font-family: inherit;
    font-size: 19px;
    font-weight: 500;
    color: #C2D5E3;
    text-align: left;
    cursor: pointer;

    transition:
        background 0.3s ease,
        color 0.3s ease,
        padding 0.3s ease;
}

#why-ymr .why-number {
    font-size: 12px;
    letter-spacing: 1px;
    color: #83A7BE;
}

#why-ymr .why-arrow {
    font-size: 23px;
    text-align: right;
    color: #83A7BE;

    transition: transform 0.3s ease;
}

/* ACTIVE OPTION */

#why-ymr .why-option.active {
    background: rgba(0,155,211,0.12);
    border-bottom-color: #009BD3;
    color: #FFFFFF;
    padding-left: 22px;
}

#why-ymr .why-option.active .why-number,
#why-ymr .why-option.active .why-arrow {
    color: #65D8FF;
}

#why-ymr .why-option:hover {
    background: rgba(255,255,255,0.06);
    color: #FFFFFF;
}

#why-ymr .why-option:hover .why-arrow {
    transform: translate(3px, -3px);
}

#why-ymr .why-option:focus-visible {
    outline: 2px solid #65D8FF;
    outline-offset: 3px;
}

/* =========================================
   RIGHT COLUMN — IMAGE PANEL
========================================= */

#why-ymr .why-visual {
    position: relative;
    min-height: 650px;

    border-radius: 16px;
    overflow: hidden;
    isolation: isolate;

    background: #123F69;
}

/* BACKGROUND PHOTOGRAPH */

#why-ymr .why-image {
    position: absolute;
    inset: 0;
    z-index: -2;

    background-image: url('marine-1.jpg');
    background-size: cover;
    background-position: center;

    transition:
        opacity 0.35s ease,
        transform 0.8s ease;
}

#why-ymr .why-visual:hover .why-image {
    transform: scale(1.04);
}

/* DARK GRADIENT OVER IMAGE */

#why-ymr .why-image-overlay {
    position: absolute;
    inset: 0;
    z-index: -1;

    background: linear-gradient(
        180deg,
        rgba(8,43,74,0.05) 0%,
        rgba(8,43,74,0.30) 35%,
        rgba(8,43,74,0.95) 100%
    );
}

/* IMAGE CONTENT */

#why-ymr .why-visual-content {
    position: absolute;
    bottom: 55px;
    left: 40px;
    right: 40px;

    transition:
        opacity 0.3s ease,
        transform 0.3s ease;
}

#why-ymr .why-visual-number {
    font-size: 65px;
    line-height: 1;
    font-weight: 300;
    color: rgba(255,255,255,0.65);

    margin-bottom: 24px;
}

#why-ymr .why-visual-category {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 2.5px;
    color: #65D8FF;

    margin-bottom: 14px;
}

#why-ymr #whyHeading {
    font-size: clamp(30px, 3vw, 46px);
    font-weight: 600;
    line-height: 1.2;
    letter-spacing: -1px;
    color: #FFFFFF;

    margin: 0 0 18px;
    text-align: left;
}

#why-ymr #whyText {
    font-size: 16px;
    line-height: 1.8;
    color: #D6E5EF;

    max-width: 550px;
    margin: 0;
    text-align: left;
}

/* PROGRESS INDICATOR */

#why-ymr .why-progress {
    position: absolute;
    bottom: 25px;
    left: 40px;
    right: 40px;

    height: 3px;
    background: rgba(255,255,255,0.2);
    border-radius: 5px;
}

#why-ymr #whyProgress {
    height: 100%;
    width: 16.6667%;
    background: #65D8FF;
    border-radius: 5px;

    transition: width 0.4s ease;
}

/* TRANSITION STATE */

#why-ymr .why-visual.is-changing .why-image {
    opacity: 0;
}

#why-ymr .why-visual.is-changing .why-visual-content {
    opacity: 0;
    transform: translateY(12px);
}

/* TABLET */

@media (max-width: 1000px) {

    #why-ymr {
        padding: 75px 6%;
    }

    #why-ymr .why-container {
        grid-template-columns: 1fr;
        gap: 40px;
    }

    #why-ymr .why-visual {
        min-height: 500px;
    }
}

/* MOBILE */

@media (max-width: 550px) {

    #why-ymr {
        padding: 60px 6%;
    }

    #why-ymr #why-title {
        font-size: 38px;
    }

    #why-ymr .why-option {
        font-size: 16px;
        padding: 18px 10px;
    }

    #why-ymr .why-visual {
        min-height: 450px;
    }

    #why-ymr .why-visual-content {
        left: 24px;
        right: 24px;
        bottom: 45px;
    }

    #why-ymr .why-visual-number {
        font-size: 42px;
    }

    #why-ymr #whyHeading {
        font-size: 30px;
    }

    #why-ymr #whyText {
        font-size: 14px;
    }

    #why-ymr .why-progress {
        left: 24px;
        right: 24px;
    }
}

@media (prefers-reduced-motion: reduce) {

    #why-ymr * {
        transition: none !important;
    }

    #why-ymr .why-visual:hover .why-image {
        transform: none;
    }
}

/* =========================================
   CONTACT & FOOTER — PAGE ALIGNMENT
========================================= */

#contact,
footer {
    width: 100%;
    padding-left: 5%;
    padding-right: 5%;
    box-sizing: border-box;
}

/* Match Meet Our Team content width */

#contact .wrap,
footer .wrap {
    width: 100%;
    max-width: 1500px;
    margin-left: auto;
    margin-right: auto;
    padding-left: 0;
    padding-right: 0;
    box-sizing: border-box;
}

/* CONTACT SECTION SPACING */

#contact {
    padding-top: 100px;
    padding-bottom: 100px;
}

/* TABLET & MOBILE */

@media (max-width: 1000px) {

    #contact,
    footer {
        padding-left: 6%;
        padding-right: 6%;
    }

    #contact {
        padding-top: 75px;
        padding-bottom: 75px;
    }
}

@media (max-width: 550px) {

    #contact {
        padding-top: 60px;
        padding-bottom: 60px;
    }
}

/* =========================================
   ABOUT PAGE — CONSISTENT CONTENT WIDTH
========================================= */

:root {
    --about-content-width: 1500px;
}

#company .who-grid,
#team .wrap,
#why-ymr .why-container,
#contact .wrap,
footer .wrap {
    width: 100%;
    max-width: var(--about-content-width);
    margin-left: auto;
    margin-right: auto;
}

/* =========================================
   SHARED FOOTER ALIGNMENT
========================================= */

footer {
    width: 100%;
    padding-left: 5%;
    padding-right: 5%;
    box-sizing: border-box;
}

footer .wrap,
footer .footer-container {
    width: 100%;
    max-width: 1600px;
    margin-left: auto;
    margin-right: auto;
    padding-left: 0;
    padding-right: 0;
    box-sizing: border-box;
}

@media (max-width: 1000px) {
    footer {
        padding-left: 6%;
        padding-right: 6%;
    }
}

@media (max-width: 700px) {
    footer {
        padding-left: 24px;
        padding-right: 24px;
    }
}
/* Keep narrow grids and long contact links within the page. */
@media (max-width: 1000px) {
    .contact-layout > *,
    .survey-form-grid > *,
    .footer-layout > * {
        min-width: 0;
    }

    .contact-detail-value,
    .footer-contact-block {
        overflow-wrap: anywhere;
    }

    #why-ymr .why-visual {
        display: flex;
        align-items: flex-end;
    }

    #why-ymr .why-visual-content {
        position: relative;
        inset: auto;
        width: 100%;
        padding: 32px 40px 55px;
    }
}

@media (max-width: 600px) {
    .survey-field input,
    .survey-field select,
    .survey-field textarea {
        font-size: 16px;
        min-width: 0;
        max-width: 100%;
    }

    .footer-watermark {
        font-size: 15vw;
    }
}

@media (max-width: 550px) {
    #why-ymr .why-option {
        grid-template-columns: 28px minmax(0, 1fr) 24px;
    }

    #why-ymr .why-visual-content {
        padding: 24px 24px 45px;
    }
}

@media (max-width: 380px) {
    .who-title {
        font-size: 34px;
    }

    .survey-form-panel {
        padding: 18px;
    }
}
@media (max-width: 1000px) {
    footer .footer-layout {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 32px 24px;
    }
}
@media (max-width: 600px) {
    footer .footer-layout { gap: 28px 18px; padding-bottom: 24px; }
    footer .footer-brand, footer .footer-contact-column { grid-column: 1 / -1; }
    footer .footer-bottom-bar { flex-direction: column; align-items: flex-start; gap: 12px; }
    footer .footer-watermark { font-size: 14vw; }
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

/* Match the index page's Get in Touch spacing without resetting the rest of About. */
#contact h2,
#contact h3,
#contact p {
    margin-top: 0;
}
@media (max-width: 1100px) {
    #contact .contact-layout {
        gap: 45px;
    }
    #contact .survey-form-panel {
        padding: 35px;
    }
}
@media (max-width: 600px) {
    #contact .contact-heading {
        margin-bottom: 35px;
    }
    #contact .contact-heading br {
        display: none;
    }
    #contact .survey-form-panel {
        padding: 24px;
    }
    #contact .survey-form-grid {
        gap: 20px;
    }
    #contact .survey-form-title {
        font-size: 26px;
    }
    #contact .contact-detail-value {
        font-size: 18px;
    }
}
@media (max-width: 380px) {
    #contact .survey-form-panel {
        padding: 18px;
    }
}
</style><link rel="stylesheet" href="responsive.css?v=12">
</head><body class="ymr-public"><nav aria-label="Main navigation" id="navbar">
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
            <a href="#company">Our Company</a>
            <a href="#team">Our Team</a>
            <a href="#why-ymr">Why YMR</a>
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
<a class="nav-utility-link" href="<?= e($siteEmployeeLogin) ?>" target="_blank" rel="noopener noreferrer">

            Employee Login

            <svg aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" viewbox="0 0 24 24">
<circle cx="12" cy="12" r="9"></circle>
<circle cx="12" cy="9" r="3"></circle>
<path d="M6.5 18C6.5 12 17.5 12 17.5 18"></path>
</svg>
</a>
<a class="nav-utility-link" href="#contact">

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
            href="#contact"
            onclick="toggleMenu()"
        >
            Request a Survey →︎
        </a>

        <a href="<?= e($siteEmployeeLogin) ?>" class="mobile-login-link" target="_blank" rel="noopener noreferrer">Employee Login</a>

            <a href="tel:<?= e($sitePhoneHref) ?>">
            Call Operations
        </a>

    </div>

</div>
<main>
<section id="company" aria-labelledby="company-title">

    <!-- Animated background slideshow -->
    <div class="who-slideshow" aria-hidden="true">
        <div class="who-slide"></div>
        <div class="who-slide"></div>
        <div class="who-slide"></div>
        <div class="who-slide"></div>
    </div>

    <!-- Dark blue overlay -->
    <div class="who-overlay" aria-hidden="true"></div>

    <div class="wrap who-grid">
    <div><div class="who-label">01 <i></i> WHO WE ARE</div><h2 id="company-title" class="who-title">Trusted marine expertise <strong>since 2006.</strong></h2><div class="who-stats"><?php
        $aboutStats = [
            [$siteAbout['stat1_value'] ?? '18+', $siteAbout['stat1_label'] ?? 'Years of experience'],
            [$siteAbout['stat2_value'] ?? '5,000+', $siteAbout['stat2_label'] ?? 'Surveys completed'],
            [$siteAbout['stat3_value'] ?? '100+', $siteAbout['stat3_label'] ?? 'Clients served'],
            [$siteAbout['stat4_value'] ?? '24/7', $siteAbout['stat4_label'] ?? 'Operational support'],
        ];
        foreach ($aboutStats as [$value, $label]):
            $value = (string)$value;
            $isCounter = preg_match('/^([0-9,]+)([^0-9]*)$/u', $value, $pieces) === 1;
        ?><div class="who-stat"><div class="who-stat-number"><?php if ($isCounter): ?><span class="who-counter" data-target="<?= (int)str_replace(',', '', $pieces[1]) ?>"><?= e($pieces[1]) ?></span><?= e($pieces[2]) ?><?php else: ?><?= e($value) ?><?php endif; ?></div><p><?= e((string)$label) ?></p></div><?php endforeach; ?></div></div><div class="who-right">
        <div class="who-description">

            <p class="who-intro">
                We are not just another survey provider
                in the maritime world.
                <strong>We set a higher standard.</strong>
            </p>

            <p>
                We are dedicated to delivering survey solutions
                that exceed market standards in
                <strong>quality, accuracy and commercial value.</strong>
            </p>

            <p>
                We believe every relationship has to be win-win.
                Our clients' interests are always paramount,
                with <strong>clear communication and complete
                transparency</strong> at every stage.
            </p>

            <div class="who-founder">
                <span class="who-founder-label">EXPERIENCE THAT LEADS</span>

                <p>
                    Captain Gaurav Yadav brings extensive knowledge
                    of stowage plans, bunker surveys and vessel
                    performance. His international surveying
                    experience shapes the way we approach
                    every assignment.
                </p>
            </div>
        </div>
        <div class="who-features"><article class="who-feature"><h3>Measurement accuracy</h3><p>Calibrated instruments, verified procedures and double-checked calculations.</p></article><article class="who-feature"><h3>Seasoned surveyors</h3><p>Deep sea, port and terminal experience — they know what to look for before the paperwork begins.</p></article><article class="who-feature"><h3>Fast turnaround</h3><p>Laytime doesn't wait. Draft reports within hours of completion.</p></article><article class="who-feature"><h3>Independent</h3><p>We work for our clients — not for the cargo or the vessel.</p></article></div></div></div></section>

<!-- =====================================
     02 — MEET OUR TEAM
===================================== -->

<section class="section team-section" id="team"
         aria-labelledby="team-title">

    <div class="wrap">

        <!-- SECTION HEADER -->

        <div class="team-header">

            <div class="team-eyebrow">
                <span>02</span>
                <i></i>
                THE PEOPLE BEHIND IT
            </div>

            <h2 id="team-title">
                Meet our <strong>team.</strong>
            </h2>

            <p class="team-intro">
                The experience behind every survey.
                The people behind every commitment.
            </p>

        </div>

        <!-- TEAM MEMBERS -->

        <div class="team-grid">
            <?php if ($siteTeam): foreach ($siteTeam as $member):
                $teamName = (string)($member['name'] ?? '');
                $teamPhoto = (string)($member['photo'] ?? '');
                $teamInitials = (string)($member['avatar_initials'] ?: 'YM');
            ?>
            <article class="team-card">
                <div class="team-photo">
                    <span class="team-initials"><?= e($teamInitials) ?></span>
                    <?php if ($teamPhoto !== ''): ?>
                    <img src="<?= e($teamPhoto) ?>" alt="<?= e($teamName) ?>" loading="lazy" onerror="this.hidden=true">
                    <?php endif; ?>
                </div>
                <div class="team-info">
                    <h3><?= e($teamName) ?></h3>
                    <span class="team-role"><?= e((string)($member['role'] ?? '')) ?></span>
                    <?php if (trim((string)($member['bio'] ?? '')) !== ''): ?>
                    <details class="team-bio">
                        <summary>Read profile</summary>
                        <p><?= e((string)$member['bio']) ?></p>
                    </details>
                    <?php endif; ?>
                </div>
            </article>
            <?php endforeach; else: ?>


            <!-- 01 — JANGJIT -->

            <article class="team-card">

                <div class="team-photo">
                    <span class="team-initials">JS</span>
                    <img src="images/team/jangjit.jpg"
                         alt="Jangjit Singh Yadav"
                         loading="lazy"
                         onerror="this.hidden=true">
                </div>

                <div class="team-info">
                    <h3>Jangjit Singh Yadav</h3>
                    <span class="team-role">
                        Founder and Chairman
                    </span>

                    <details class="team-bio">
                        <summary>Read profile</summary>
                        <p>
                            Provides strategic leadership, industry
                            insight and long-term direction, building
                            trusted partnerships and maintaining
                            high standards of service.
                        </p>
                    </details>
                </div>

            </article>

            <!-- 02 — GAURAV -->

            <article class="team-card">

                <div class="team-photo">
                    <span class="team-initials">GY</span>
                    <img src="images/team/garuav.jpg"
                         alt="Capt. Gaurav Yadav"
                         loading="lazy"
                         onerror="this.hidden=true">
                </div>

                <div class="team-info">
                    <h3>Capt. Gaurav Yadav</h3>
                    <span class="team-role">Director</span>

                    <details class="team-bio">
                        <summary>Read profile</summary>
                        <p>
                            Leads marine surveying and consultancy,
                            drawing on seafaring experience across
                            bunker inspections, cargo operations
                            and port services.
                        </p>
                    </details>
                </div>

            </article>

            <!-- 03 — SHEETAL -->

            <article class="team-card">

                <div class="team-photo">
                    <span class="team-initials">SM</span>
                    <img src="images/team/sheetal.jpg"
                         alt="Sheetal Mehra"
                         loading="lazy"
                         onerror="this.hidden=true">
                </div>

                <div class="team-info">
                    <h3>Sheetal Mehra</h3>
                    <span class="team-role">
                        Chief Financial Officer
                    </span>

                    <details class="team-bio">
                        <summary>Read profile</summary>
                        <p>
                            Oversees financial strategy, budgeting,
                            reporting and risk management, supporting
                            transparency and sustainable growth.
                        </p>
                    </details>
                </div>

            </article>

            <!-- 04 — JOCELYNE -->

            <article class="team-card">

                <div class="team-photo">
                    <span class="team-initials">JH</span>
                    <img src="images/team/jocelyne.jpg"
                         alt="Jocelyne Hasemaki"
                         loading="lazy"
                         onerror="this.hidden=true">
                </div>

                <div class="team-info">
                    <h3>Jocelyne Hasemaki</h3>
                    <span class="team-role">
                        Head of Europe Operations
                    </span>

                    <details class="team-bio">
                        <summary>Read profile</summary>
                        <p>
                            Coordinates European survey assignments,
                            client relationships, port agents
                            and operational delivery.
                        </p>
                    </details>
                </div>

            </article>

            <!-- 05 — PRAKASH -->

            <article class="team-card">

                <div class="team-photo">
                    <span class="team-initials">PB</span>
                    <img src="images/team/prakash.jpg"
                         alt="Prakash Bommali"
                         loading="lazy"
                         onerror="this.hidden=true">
                </div>

                <div class="team-info">
                    <h3>Prakash Bommali</h3>
                    <span class="team-role">
                        Head of Global Operations
                    </span>

                    <details class="team-bio">
                        <summary>Read profile</summary>
                        <p>
                            Manages survey scheduling, client
                            communication and coordination
                            across global maritime locations.
                        </p>
                    </details>
                </div>

            </article>

            <!-- 06 — ASHOK -->

            <article class="team-card">

                <div class="team-photo">
                    <span class="team-initials">AJ</span>
                    <img src="images/team/ashok.jpg"
                         alt="Ashok Janapala"
                         loading="lazy"
                         onerror="this.hidden=true">
                </div>

                <div class="team-info">
                    <h3>Ashok Janapala</h3>
                    <span class="team-role">
                        Head of Indian Operations
                    </span>

                    <details class="team-bio">
                        <summary>Read profile</summary>
                        <p>
                            Oversees survey assignments across India,
                            coordinating surveyors, vessel
                            representatives and port authorities.
                        </p>
                    </details>
                </div>

            </article>

            <!-- 07 — DENNU -->

            <article class="team-card">

                <div class="team-photo">
                    <span class="team-initials">DD</span>
                    <img src="images/team/dennu.jpg"
                         alt="Dennu David"
                         loading="lazy"
                         onerror="this.hidden=true">
                </div>

                <div class="team-info">
                    <h3>Dennu David</h3>
                    <span class="team-role">
                        Head of Middle East Operations
                    </span>

                    <details class="team-bio">
                        <summary>Read profile</summary>
                        <p>
                            Leads Middle East survey operations,
                            coordinating bunker, draft and cargo
                            assignments across regional ports.
                        </p>
                    </details>
                </div>

            </article>

            <!-- 08 — APURVA -->

            <article class="team-card">

                <div class="team-photo">
                    <span class="team-initials">AD</span>
                    <img src="images/team/apurva.jpg"
                         alt="Apurva Dandekar"
                         loading="lazy"
                         onerror="this.hidden=true">
                </div>

                <div class="team-info">
                    <h3>Apurva Dandekar</h3>
                    <span class="team-role">
                        Global Survey Coordinator
                    </span>

                    <details class="team-bio">
                        <summary>Read profile</summary>
                        <p>
                            Coordinates survey enquiries, scheduling,
                            onboard attendance and final report
                            submission across global locations.
                        </p>
                    </details>
                </div>

            </article>

            <?php endif; ?>
</div>

    </div>

</section>
<!-- =====================================
     03 — WHY YMR
===================================== -->

<section id="why-ymr" aria-labelledby="why-title">

    <div class="why-container">

        <!-- LEFT COLUMN -->

        <div class="why-left">

            <div class="why-label">
                <span>03</span>
                <i></i>
                WHY YMR
            </div>

            <h2 id="why-title">
                The right support<br>
                <strong>when it matters.</strong>
            </h2>

            <p class="why-description">
                Experience, independence and precision.
                <?= $siteWhy ? count($siteWhy) : 6 ?> reasons to trust YMR with your next
                marine survey.
            </p>

            <div class="why-options">
                <?php if ($siteWhy): foreach ($siteWhy as $reasonIndex => $reason): ?>
                <button type="button" class="why-option<?= $reasonIndex === 0 ? ' active' : '' ?>" onclick="selectWhy(<?= $reasonIndex ?>)">
                    <span class="why-number"><?= str_pad((string)($reasonIndex + 1), 2, '0', STR_PAD_LEFT) ?></span>
                    <span><?= e((string)$reason['title']) ?></span>
                    <span class="why-arrow">↗︎</span>
                </button>
                <?php endforeach; else: ?>

                <button type="button" class="why-option active"
                        onclick="selectWhy(0)">
                    <span class="why-number">01</span>
                    <span>Independence</span>
                    <span class="why-arrow">↗︎</span>
                </button>

                <button type="button" class="why-option"
                        onclick="selectWhy(1)">
                    <span class="why-number">02</span>
                    <span>Experience</span>
                    <span class="why-arrow">↗︎</span>
                </button>

                <button type="button" class="why-option"
                        onclick="selectWhy(2)">
                    <span class="why-number">03</span>
                    <span>Coordination</span>
                    <span class="why-arrow">↗︎</span>
                </button>

                <button type="button" class="why-option"
                        onclick="selectWhy(3)">
                    <span class="why-number">04</span>
                    <span>Reporting</span>
                    <span class="why-arrow">↗︎</span>
                </button>

                <button type="button" class="why-option"
                        onclick="selectWhy(4)">
                    <span class="why-number">05</span>
                    <span>Responsiveness</span>
                    <span class="why-arrow">↗︎</span>
                </button>

                <button type="button" class="why-option"
                        onclick="selectWhy(5)">
                    <span class="why-number">06</span>
                    <span>Service</span>
                    <span class="why-arrow">↗︎</span>
                </button>

            <?php endif; ?>
</div>

        </div>

        <!-- RIGHT COLUMN -->

        <div class="why-visual">

            <div class="why-image" id="whyImage"></div>

            <div class="why-image-overlay"></div>

            <div class="why-visual-content" aria-live="polite">

                <div class="why-visual-number"
                     id="whyNumber">01 / 06</div>

                <div class="why-visual-category"
                     id="whyCategory">INDEPENDENCE</div>

                <h3 id="whyHeading">
                    Objective observations.
                </h3>

                <p id="whyText">
                    Survey findings focused on the condition,
                    quantities and facts relevant to the
                    assignment.
                </p>

            </div>

            <div class="why-progress" aria-hidden="true">
                <div id="whyProgress"></div>
            </div>

        </div>

        <!-- MOBILE CAROUSEL NAVIGATION -->

        <div class="why-mobile-navigation">

            <div class="why-carousel-controls">

                <button type="button"
                        class="why-carousel-arrow"
                        id="whyPrev"
                        aria-label="Previous reason">
                    &#8592;
                </button>

                <div class="why-carousel-dots"
                    id="whyDots">
                </div>

                <button type="button"
                        class="why-carousel-arrow"
                        id="whyNext"
                        aria-label="Next reason">
                    &#8594;
                </button>

            </div>

            <p class="why-swipe-hint">
                Swipe to explore
            </p>

        </div>

    </div>

</section>
<section id="contact">

    <div class="contact-container">

        <div class="contact-eyebrow">
            Get in Touch
        </div>

        <h2 class="contact-heading">
            Wherever you need us,<br>
            we're ready to assist.
        </h2>

        <div class="contact-layout">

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
                        <a href="mailto:<?= e($siteEmail) ?>">
                            <?= e($siteEmail) ?>
                        </a>
                    </div>
                </div>

                <div class="contact-detail">
                    <div class="contact-detail-label">
                        Telephone
                    </div>

                    <div class="contact-detail-value">
                        <a href="tel:<?= e($sitePhoneHref) ?>">
                            <?= e($sitePhone) ?>
                        </a>
                    </div>
                </div>

                <div class="contact-detail">
                    <div class="contact-detail-label">
                        Head Office
                    </div>

                    <div class="contact-detail-value">
                        <?= nl2br(e($siteAddress)) ?>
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


            <div class="survey-form-panel">

                <h3 class="survey-form-title">
                    Request a Survey
                </h3>

                <p class="survey-form-intro">
                    Please provide your requirements below.
                    Our operations team will review your
                    enquiry and coordinate further assistance.
                </p>

                <form id="surveyRequestForm" method="post" action="about-us.php#contact">
                    <?= csrf_field() ?>

                    <div class="survey-form-grid">

                        <div class="survey-field">
                            <label for="surveyName">Full Name *</label>
                            <input
                                type="text"
                                id="surveyName"
                                name="full_name"
                                autocomplete="name"
                                placeholder="Your full name"
                                required>
                        </div>

                        <div class="survey-field">
                            <label for="surveyCompany">Company Name *</label>
                            <input
                                type="text"
                                id="surveyCompany"
                                name="company"
                                autocomplete="organization"
                                placeholder="Company name"
                                required>
                        </div>

                        <div class="survey-field">
                            <label for="surveyEmail">Email Address *</label>
                            <input
                                type="email"
                                id="surveyEmail"
                                name="email"
                                autocomplete="email"
                                placeholder="name@company.com"
                                required>
                        </div>

                        <div class="survey-field">
                            <label for="surveyPhone">Phone Number</label>
                            <input
                                type="tel"
                                id="surveyPhone"
                                name="phone"
                                placeholder="+91">
                        </div>

                        <div class="survey-field full-width">
                            <label for="surveyService">Service Required *</label>

                            <select
                                id="surveyService"
                                name="service"
                                required>

                                <option value="">Select a service</option>
                                <option>Bunker Quantity Survey</option>
                                <option>Draft Survey</option>
                                <option>Cargo Survey &amp; Inspection</option>
                                <option>Pre-Purchase Survey</option>
                                <option>Vessel Condition Survey</option>
                                <option>On-Hire / Off-Hire Survey</option>
                                <option>P&amp;I Survey</option>
                                <option>Pre-Shipment Inspection</option>
                                <option>Damage Assessment</option>
                                <option>Port Captain Services</option>
                                <option>Maritime Consultancy</option>
                                <option>Multiple Services</option>
                                <option>Other Requirements</option>

                            </select>
                        </div>

                        <div class="survey-field">
                            <label for="surveyVessel">Vessel Name</label>
                            <input
                                type="text"
                                id="surveyVessel"
                                name="vessel"
                                placeholder="MV / MT">
                        </div>

                        <div class="survey-field">
                            <label for="surveyPort">Port / Location</label>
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
                        * Required fields. The information provided
                        will be used to respond to your enquiry.
                    </p>

                    <button type="submit" class="survey-submit">
                        Submit Survey Request
                        <span>→︎</span>
                    </button>

                    <p class="survey-form-status" id="surveyFormStatus" role="status"><?= e($formError ?: (isset($_GET['sent']) ? 'Thank you. Your request has been saved for our operations team.' : '')) ?></p>

                </form>

            </div>

        </div>

    </div>

</section>

<!-- =========================================
     YMR MARINE — SHARED FOOTER
========================================= -->

<footer id="footer">

    <div class="footer-container">

        <div class="footer-layout">

            <!-- COLUMN 1 — COMPANY BRAND -->

            <div class="footer-brand">

                <a href="index.php#hero" class="footer-brand-logo">

                    <img
                        src="<?= e($siteLogo) ?>"
                        alt="YMR Marine Solutions LLP">

                </a>

                <p class="footer-brand-desc">
                    <?= e($siteFooterText) ?>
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
                        <a href="index.php#contact">Request a Survey</a>
                    </li>

                    <li>
                        <a href="index.php#global-coverage">Find a Port</a>
                    </li>

                    <li>
                        <a href="index.php#attendance-process">Our Survey Process</a>
                    </li>

                    <li>
                        <a href="index.php#contact">Contact Us</a>
                    </li>

                </ul>

            </div>


            <!-- COLUMN 4 — CONTACT -->

            <div class="footer-column footer-contact-column">

                <h3 class="footer-column-title">
                    Get in Touch
                </h3>

                <div class="footer-contact-block">

                    <a href="mailto:<?= e($siteEmail) ?>">
                        <?= e($siteEmail) ?>
                    </a>

                    <a href="tel:<?= e($sitePhoneHref) ?>">
                        <?= e($sitePhone) ?>
                    </a>

                </div>

                <div class="footer-location">

                    <?= nl2br(e($siteAddress)) ?>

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

                <?= e($siteCopyright) ?>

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
<script> 
    
    function toggleMenu(){
      const menu=document.getElementById('mobile-menu');
      const button=document.getElementById('hamburgerBtn');
      const open=menu.classList.toggle('open');
      button.setAttribute('aria-expanded',String(open));
    }
    document.querySelectorAll('#mobile-menu a').forEach(link=>link.addEventListener('click',()=>{
      document.getElementById('mobile-menu').classList.remove('open');
      document.getElementById('hamburgerBtn').setAttribute('aria-expanded','false');
    }));
    document.getElementById('surveyRequestForm')
    .addEventListener('submit', function(event) {

        if (<?= $siteDb ? 'true' : 'false' ?>) return;
        event.preventDefault();

        const data = new FormData(this);

        const subject =
            "Survey Enquiry - " +
            data.get('company');

        const body = [
            "Dear YMR Marine Operations Team,",
            "",
            "Please find our survey requirements below:",
            "",
            "Full Name: " + data.get('full_name'),
            "Company: " + data.get('company'),
            "Email: " + data.get('email'),
            "Phone: " + (data.get('phone') || "Not provided"),
            "Service: " + data.get('service'),
            "Vessel: " + (data.get('vessel') || "Not provided"),
            "Port: " + (data.get('port') || "Not provided"),
            "Expected Attendance: " +
                (data.get('attendance_date') || "To be confirmed"),
            "",
            "Additional Requirements:",
            data.get('message') || "None",
            "",
            "Kind regards,",    
            data.get('full_name')
        ].join('\r\n');

        window.location.href =
            <?= json_encode('mailto:' . $siteEmail, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> +
            "?subject=" + encodeURIComponent(subject) +
            "&body=" + encodeURIComponent(body);

        document.getElementById('surveyFormStatus')
            .textContent =
            "Please send the prepared enquiry from your email application, or contact our operations team directly.";

    });


  
(function(){const counters=document.querySelectorAll('.who-counter');if(!('IntersectionObserver' in window)||window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;const observer=new IntersectionObserver(entries=>{entries.forEach(entry=>{if(!entry.isIntersecting)return;const el=entry.target,target=Number(el.dataset.target),start=performance.now();function tick(now){let p=Math.min((now-start)/1600,1);el.textContent=Math.floor(target*(1-Math.pow(1-p,3))).toLocaleString('en-IN');if(p<1)requestAnimationFrame(tick)}requestAnimationFrame(tick);observer.unobserve(el)})},{threshold:.25});counters.forEach(c=>observer.observe(c))})();


</script>
<script>

/* =========================================
   WHY YMR — INTERACTIVE CONTENT
========================================= */

const whyItems = <?php if ($siteWhy): ?><?= json_encode(array_map(static function (array $reason, int $index): array {
    return [
        'category' => strtoupper((string)$reason['title']),
        'heading' => (string)$reason['title'],
        'description' => (string)($reason['body'] ?? ''),
        'image' => 'marine-' . (($index % 4) + 1) . '.jpg',
    ];
}, $siteWhy, array_keys($siteWhy)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?><?php else: ?>[
    {
        category: "INDEPENDENCE",
        heading: "Objective observations.",
        description:
            "Survey findings focused on the condition, quantities and facts relevant to the assignment.",
        image: "marine-1.jpg"
    },
    {
        category: "EXPERIENCE",
        heading: "Marine-focused knowledge.",
        description:
            "A practical understanding of vessel operations and the needs of marine industry clients.",
        image: "marine-2.jpg"
    },
    {
        category: "COORDINATION",
        heading: "Clear communication.",
        description:
            "Direct coordination around survey requirements, location, timing and next steps.",
        image: "marine-3.jpg"
    },
    {
        category: "REPORTING",
        heading: "Useful documentation.",
        description:
            "Organised reporting intended to help clients review findings and make informed decisions.",
        image: "marine-4.jpg"
    },
    {
        category: "RESPONSIVENESS",
        heading: "An operational mindset.",
        description:
            "Attention to the time-sensitive nature of vessel attendance and port operations.",
        image: "marine-2.jpg"
    },
    {
        category: "SERVICE",
        heading: "Focused on your assignment.",
        description:
            "Support shaped around the scope of work, rather than a one-size-fits-all approach.",
        image: "marine-3.jpg"
    }
]<?php endif; ?>;

let whyCurrentIndex = -1;
let whyTransitionTimer;

/* PRELOAD IMAGES */

whyItems.forEach(item => {
    const img = new Image();
    img.src = item.image;
});

/* SWITCH CONTENT */

function selectWhy(index, immediate = false) {

    if (!whyItems[index] || index === whyCurrentIndex) return;

    whyCurrentIndex = index;
    updateWhyDots(index);

    clearTimeout(whyTransitionTimer);

    const item = whyItems[index];

    const visual = document.querySelector(
        "#why-ymr .why-visual"
    );

    const options = document.querySelectorAll(
        "#why-ymr .why-option"
    );

    options.forEach((button, i) => {
        button.classList.toggle("active", i === index);
        button.setAttribute("aria-pressed", i === index);
    });

    function updateContent() {

        document.getElementById("whyImage")
            .style.backgroundImage = `url('${item.image}')`;

        document.getElementById("whyNumber")
            .textContent =
                String(index + 1).padStart(2, "0") + " / " + String(whyItems.length).padStart(2, "0");

        document.getElementById("whyCategory")
            .textContent = item.category;

        document.getElementById("whyHeading")
            .textContent = item.heading;

        document.getElementById("whyText")
            .textContent = item.description;

        document.getElementById("whyProgress")
            .style.width =
                ((index + 1) / whyItems.length * 100) + "%";

        visual.classList.remove("is-changing");
    }

    if (
        immediate ||
        window.matchMedia("(prefers-reduced-motion: reduce)").matches
    ) {
        updateContent();
        return;
    }

    visual.classList.add("is-changing");

    whyTransitionTimer = setTimeout(updateContent, 350);
}

/* =========================================
   WHY YMR — MOBILE CAROUSEL
========================================= */

const whyDots = document.getElementById("whyDots");

const whyVisual = document.querySelector(
    "#why-ymr .why-visual"
);

/* Generate pagination dots */

whyItems.forEach((item, index) => {

    const dot = document.createElement("button");

    dot.type = "button";
    dot.className = "why-dot";

    dot.setAttribute(
        "aria-label",
        "View " + item.category
    );

    dot.addEventListener("click", () => {
        selectWhy(index);
    });

    whyDots.appendChild(dot);

});

/* Synchronise desktop and mobile navigation */

function updateWhyDots(index) {

    whyDots.querySelectorAll(".why-dot")
        .forEach((dot, i) => {

            dot.classList.toggle("active", i === index);

            dot.setAttribute(
                "aria-pressed",
                String(i === index)
            );

        });
}

/* Previous slide */

function previousWhy() {

    const index =
        (whyCurrentIndex - 1 + whyItems.length)
        % whyItems.length;

    selectWhy(index);
}

/* Next slide */

function nextWhy() {

    const index =
        (whyCurrentIndex + 1)
        % whyItems.length;

    selectWhy(index);
}

document.getElementById("whyPrev")
    .addEventListener("click", previousWhy);

document.getElementById("whyNext")
    .addEventListener("click", nextWhy);

/* Touch swipe detection */

let whyTouchX = 0;
let whyTouchY = 0;

whyVisual.addEventListener("touchstart", event => {

    whyTouchX = event.changedTouches[0].clientX;
    whyTouchY = event.changedTouches[0].clientY;

}, { passive: true });

whyVisual.addEventListener("touchend", event => {

    if (!window.matchMedia("(max-width: 768px)").matches) {
        return;
    }

    const differenceX =
        event.changedTouches[0].clientX - whyTouchX;

    const differenceY =
        event.changedTouches[0].clientY - whyTouchY;

    if (
        Math.abs(differenceX) > 50 &&
        Math.abs(differenceX) > Math.abs(differenceY) * 1.5
    ) {

        if (differenceX < 0) {
            nextWhy();
        } else {
            previousWhy();
        }

    }

}, { passive: true });

/* Initialise */

selectWhy(0, true);

</script>
<script>
    document.addEventListener('keydown', event => {
        const button = document.getElementById('hamburgerBtn');
        if (event.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
            toggleMenu();
            button.focus();
        }
    });
</script>
<script src="mobile-header.js?v=2" defer></script>
</body></html>