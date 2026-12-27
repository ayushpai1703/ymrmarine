<?php
$baseUrl = './';
$pageTitle = 'Contact Us | YMR Marine Solutions LLP';
$services = [
 ['Bunker Survey','bunkersurvey.jpg','Marine fuel quantities','bunker-survey'],
 ['Pre-Purchase Inspection','prepurchase.jpg','Vessel condition','pre-purchase-inspection'],
 ['Cargo Survey','cargosurvey.jpg','Cargo quantity and condition','cargo-survey']
];
require_once __DIR__.'/includes/ymr-site.php';
$ycSite = ymr_public_site();
// Keep the existing public details until each setting has been filled in.
$ycPhone = $ycSite['phone'] !== '' ? $ycSite['phone'] : '+91 982 048 2713';
$ycTel = preg_replace('/[^0-9+]/', '', $ycPhone);
$ycEmail = $ycSite['email'] !== '' ? $ycSite['email'] : 'ops@ymrmarine.com';
$ycAddress = $ycSite['address'] !== '' ? $ycSite['address'] :
    "711 A, Chandak Unicorn, Veera Desai Road,\nAndheri West, Mumbai, India – 400053";
$ycMailLink = 'mailto:' . str_replace('%40', '@', rawurlencode($ycEmail));
$ycMapLink = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($ycAddress);
require __DIR__.'/includes/header.php';
require __DIR__.'/includes/navigation.php';
?>
<link rel="stylesheet" href="assets/contact/contact.css?v=10">
<main id="main-content">
<section id="ymr-contact" aria-labelledby="yc-title">
<div class="yc-wrap">
<div class="yc-ops">
<p class="yc-eyebrow">Contact YMR Marine</p>
<h1 id="yc-title">Let’s talk <br><em>ship.</em></h1>
<p class="yc-lead">Planning a survey or checking a rate? Tell us the port and your timing. For urgent port calls, call operations directly.</p>
<div class="yc-direct">
<a href="tel:<?= e($ycTel) ?>"><small>Call operations</small><?= e($ycPhone) ?> <span aria-hidden="true">↗</span></a>
<a href="<?= e($ycMailLink) ?>"><small>Email operations</small><?= e($ycEmail) ?> <span aria-hidden="true">↗</span></a>
</div>
<svg class="yc-ship" viewBox="0 0 680 234" fill="none" aria-hidden="true" focusable="false">
<defs><pattern id="yc-grid" width="34" height="34" patternUnits="userSpaceOnUse"><path d="M34 0H0V34" stroke="#72dffe" opacity=".18"/></pattern></defs>
<path fill="url(#yc-grid)" d="M0 0H680V234H0z"/>
<g stroke="#44b9de" opacity=".42"><circle cx="495" cy="102" r="89"/><circle cx="495" cy="102" r="70" stroke-dasharray="2 5"/><path d="M495 0v200M385 102h220M18 34h32M34 18v32M630 34h32M646 18v32"/></g>
<g stroke="#66dcf8" stroke-width="1.35" stroke-linejoin="round">
<path d="M160 150V79h-7V68h48v11h-6v71z" fill="#0e3f59"/><path d="M163 68V53h9v15m9 0V31m-12 10h24m-21 9h18M165 84h25m-25 8h25m-25 8h25m-25 8h25m-25 8h25m-25 8h25m-25 8h25" />
<path d="M157 73h40" stroke-width="4" stroke-dasharray="6 2"/>
<rect x="88" y="132" width="34" height="14" fill="#133b51"/><path d="M92 135h26" opacity=".45"/><rect x="88" y="116" width="34" height="14" fill="#13405b"/><path d="M92 119h26" opacity=".45"/><rect x="124" y="132" width="34" height="14" fill="#13405b"/><path d="M128 135h26" opacity=".45"/><rect x="124" y="116" width="34" height="14" fill="#176d86"/><path d="M128 119h26" opacity=".45"/><rect x="124" y="100" width="34" height="14" fill="#125473"/><path d="M128 103h26" opacity=".45"/><rect x="196" y="132" width="34" height="14" fill="#125473"/><path d="M200 135h26" opacity=".45"/><rect x="196" y="116" width="34" height="14" fill="#133b51"/><path d="M200 119h26" opacity=".45"/><rect x="196" y="100" width="34" height="14" fill="#13405b"/><path d="M200 103h26" opacity=".45"/><rect x="196" y="84" width="34" height="14" fill="#176d86"/><path d="M200 87h26" opacity=".45"/><rect x="232" y="132" width="34" height="14" fill="#133b51"/><path d="M236 135h26" opacity=".45"/><rect x="232" y="116" width="34" height="14" fill="#13405b"/><path d="M236 119h26" opacity=".45"/><rect x="232" y="100" width="34" height="14" fill="#176d86"/><path d="M236 103h26" opacity=".45"/><rect x="232" y="84" width="34" height="14" fill="#125473"/><path d="M236 87h26" opacity=".45"/><rect x="268" y="132" width="34" height="14" fill="#13405b"/><path d="M272 135h26" opacity=".45"/><rect x="268" y="116" width="34" height="14" fill="#176d86"/><path d="M272 119h26" opacity=".45"/><rect x="268" y="100" width="34" height="14" fill="#125473"/><path d="M272 103h26" opacity=".45"/><rect x="304" y="132" width="34" height="14" fill="#176d86"/><path d="M308 135h26" opacity=".45"/><rect x="304" y="116" width="34" height="14" fill="#125473"/><path d="M308 119h26" opacity=".45"/><rect x="304" y="100" width="34" height="14" fill="#133b51"/><path d="M308 103h26" opacity=".45"/><rect x="304" y="84" width="34" height="14" fill="#13405b"/><path d="M308 87h26" opacity=".45"/><rect x="340" y="132" width="34" height="14" fill="#125473"/><path d="M344 135h26" opacity=".45"/><rect x="340" y="116" width="34" height="14" fill="#133b51"/><path d="M344 119h26" opacity=".45"/><rect x="340" y="100" width="34" height="14" fill="#13405b"/><path d="M344 103h26" opacity=".45"/><rect x="340" y="84" width="34" height="14" fill="#176d86"/><path d="M344 87h26" opacity=".45"/><rect x="376" y="132" width="34" height="14" fill="#133b51"/><path d="M380 135h26" opacity=".45"/><rect x="376" y="116" width="34" height="14" fill="#13405b"/><path d="M380 119h26" opacity=".45"/><rect x="376" y="100" width="34" height="14" fill="#176d86"/><path d="M380 103h26" opacity=".45"/><rect x="376" y="84" width="34" height="14" fill="#125473"/><path d="M380 87h26" opacity=".45"/><rect x="412" y="132" width="34" height="14" fill="#13405b"/><path d="M416 135h26" opacity=".45"/><rect x="412" y="116" width="34" height="14" fill="#176d86"/><path d="M416 119h26" opacity=".45"/><rect x="412" y="100" width="34" height="14" fill="#125473"/><path d="M416 103h26" opacity=".45"/><rect x="448" y="132" width="34" height="14" fill="#176d86"/><path d="M452 135h26" opacity=".45"/><rect x="448" y="116" width="34" height="14" fill="#125473"/><path d="M452 119h26" opacity=".45"/><rect x="448" y="100" width="34" height="14" fill="#133b51"/><path d="M452 103h26" opacity=".45"/><rect x="484" y="132" width="34" height="14" fill="#125473"/><path d="M488 135h26" opacity=".45"/><rect x="484" y="116" width="34" height="14" fill="#133b51"/><path d="M488 119h26" opacity=".45"/>
<path d="M553 137V92m-9 12h18m-9 8 14 22M60 145h21v-13m-8 0h16"/>
<path d="M47 144h38v5h436l18-15h92l-27 32-14 23H95l-12-16-29-5z" fill="#0c3550"/>
<path d="M88 180h506l-5 9H95z" fill="#48dfff"/>
<path d="M56 152h467l20-14h76M108 160h24m415-12h34" />
<circle cx="595" cy="146" r="4"/><path d="M23 189h627M60 197h103m15 0h263m42 0h133M130 207h125m65 0h56m31 0h143M198 216h188" opacity=".6"/>
</g></svg>
<div class="yc-clock">Mumbai, India <span id="yc-time">IST · UTC+05:30</span></div>
</div>
<section class="yc-panel" aria-labelledby="yc-form-title">
<div class="yc-head"><h2 id="yc-form-title">Send an enquiry</h2><small>* Required</small></div>
   <form id="yc-form" method="post" action="send-enquiry.php" data-recipient="<?= e($ycEmail) ?>">
    <input hidden type="text" name="website" autocomplete="off" tabindex="-1">
    <fieldset id="yc-fields" disabled>
     <div class="yc-fields">
      <label class="yc-wide">Type of enquiry *
       <select name="type" required id="yc-type">
        <option value="">Select an enquiry type</option>
        <option value="survey">Survey request / quotation</option>
        <option value="commercial">Commercial rates</option>
        <option value="network">Surveyor network / partnership</option>
        <option value="general">General enquiry</option>
       </select>
      </label>
      <label>Full name *<input required maxlength="100" name="name" autocomplete="name" placeholder="Your name"></label>
      <label>Company<input maxlength="120" name="company" autocomplete="organization" placeholder="Company name"></label>
      <label>Work email *<input required type="email" maxlength="150" name="email" autocomplete="email" placeholder="name@company.com"></label>
      <label>Phone / WhatsApp<input type="tel" maxlength="40" name="phone" autocomplete="tel" placeholder="Include country code"></label>

     </div>
     <div class="yc-survey" id="yc-survey" hidden>
      <div class="yc-fields">
       <label class="yc-wide">Survey type<select name="service" id="yc-service">
        <option value="">Select a service (if known)</option>
        <option>Bunker Survey / BQS</option><option>ROB Survey</option><option>Pre-Purchase Inspection</option><option>Cargo Survey</option><option>Draft Survey</option><option>On-Hire / Off-Hire</option><option>Vessel Condition / Technical Inspection</option><option>Damage / P&amp;I Survey</option><option>Port Captaincy</option><option>Other / not sure</option>
       </select></label>
       <label>Vessel name / IMO number<input name="vessel" maxlength="100" placeholder="If available"></label>
       <label>Port / country<input name="port" maxlength="100" placeholder="e.g. Singapore"></label>
       <label>Expected attendance date<input name="date" type="date"></label>
      </div>
     </div>
     <label class="yc-message">Your message *<textarea name="message" required maxlength="1200" rows="3" placeholder="What can our team help you with?"></textarea></label>
     <div class="yc-form-note">Please leave out confidential vessel details.</div>
     <div class="yc-actions"><button class="yc-primary" type="submit">Send enquiry <span aria-hidden="true">↗</span></button><button class="yc-secondary" type="button" id="yc-copy">Copy enquiry</button></div>
     <p role="status" aria-live="polite" id="yc-status"></p>
    </fieldset>
    <noscript><p>Please email <a href="<?= e($ycMailLink) ?>"><?= e($ycEmail) ?></a> directly to make an enquiry.</p></noscript>
   </form>
</section>
</div>
<div class="yc-base"><div>
<div><p class="yc-eyebrow">Mumbai office</p><h2>YMR Marine Solutions LLP</h2>
<address><?= nl2br(e($ycAddress)) ?></address></div>
<nav aria-label="Office and network"><a href="<?= e($ycMapLink) ?>" target="_blank" rel="noopener noreferrer">Get directions ↗</a><a href="https://www.linkedin.com/company/ymr-marine-solutions-llp/" target="_blank" rel="noopener noreferrer">LinkedIn ↗</a><a href="global-presence.php">Explore our ports ↗</a></nav>
</div></div>
</section></main>
<script defer src="assets/contact/contact.js?v=10"></script>
<?php require __DIR__.'/includes/footer.php'; ?>
