<?php
$baseUrl = './';
$pageTitle = 'Contact Us | YMR Marine Solutions LLP';
$services = [
 ['Bunker Survey','bunkersurvey.jpg','Marine fuel quantities','bunker-survey'],
 ['Pre-Purchase Inspection','prepurchase.jpg','Vessel condition','pre-purchase-inspection'],
 ['Cargo Survey','cargosurvey.jpg','Cargo quantity and condition','cargo-survey']
];
require __DIR__.'/includes/header.php';
require __DIR__.'/includes/navigation.php';
?>
<link rel="stylesheet" href="assets/contact/contact.css">
<main id="main-content">
<section id="ymr-contact" aria-labelledby="yc-title">
 <header class="yc-intro">
    <div class="yc-hero-content">
        <p class="yc-kicker">Contact YMR Marine</p>

        <h1>
            YOUR NEXT PORT.<br>
            OUR NEXT <strong>CONNECTION.</strong>
        </h1>

        <p>
            Wherever your vessel is headed, let's connect
            and coordinate your next marine survey.
        </p>

        <a href="#yc-form" class="yc-hero-btn">
            Start a conversation ↗
        </a>
    </div>

    <div class="yc-radar" aria-hidden="true">
        <div class="yc-radar-ring ring-1"></div>
        <div class="yc-radar-ring ring-2"></div>
        <div class="yc-radar-ring ring-3"></div>
        <div class="yc-radar-ring ring-4"></div>

        <div class="yc-radar-sweep"></div>

        <div class="yc-radar-point point-1"></div>
        <div class="yc-radar-point point-2"></div>
        <div class="yc-radar-point point-3"></div>

        <div class="yc-radar-centre"></div>
    </div>
</header>
 <div class="yc-grid">
  <aside class="yc-contacts" aria-label="Direct contact details">
   <div class="yc-contact-top">
    <span class="yc-kicker">Marine operations</span>
    <h2>Your next port call.<br>One point of contact.</h2>
    <p>For survey availability, quotations and urgent operational enquiries, reach our coordination team directly.</p>
   </div>
   <div class="yc-contact-list">
    <a href="mailto:ops@ymrmarine.com" class="yc-contact-row">
     <span class="yc-contact-icon" aria-hidden="true">✉</span><span><small>Email operations</small><strong>ops@ymrmarine.com</strong></span><span aria-hidden="true">↗</span>
    </a>
    <a href="tel:+919820482713" class="yc-contact-row">
     <span class="yc-contact-icon" aria-hidden="true">☎</span><span><small>Call operations</small><strong>+91 982 048 2713</strong></span><span aria-hidden="true">↗</span>
    </a>
    <div class="yc-contact-row yc-address">
     <span class="yc-contact-icon" aria-hidden="true">◎</span><span><small>Mumbai office</small><strong>YMR Marine Solutions LLP</strong><address>711 A, Chandak Unicorn, Veera Desai Road,<br>Andheri West, Mumbai, India – 400053</address></span>
    </div>
   </div>
   <div class="yc-contact-bottom"><a href="https://www.google.com/maps/search/?api=1&amp;query=Chandak+Unicorn+1105" target="_blank" rel="noopener noreferrer">Find our office ↗</a><a href="https://www.linkedin.com/company/ymr-marine-solutions-llp/" target="_blank" rel="noopener noreferrer">LinkedIn ↗</a></div>
  </aside>
  <section class="yc-form-panel" aria-labelledby="yc-form-title">
   <div class="yc-form-head"><div><h2 id="yc-form-title">How can we help?</h2><p>Share a few details to help us understand your enquiry.</p></div><span> * Required</span></div>
   <form id="yc-form" method="post" action="send-enquiry.php" data-recipient="ops@ymrmarine.com">
    <input hidden type="text" name="website" autocomplete="off" tabindex="-1">
    <fieldset id="yc-fields" disabled>
     <div class="yc-fields">
      <label>Full name *<input required maxlength="100" name="name" autocomplete="name" placeholder="Your name"></label>
      <label>Company<input maxlength="120" name="company" autocomplete="organization" placeholder="Company name"></label>
      <label>Work email *<input required type="email" maxlength="150" name="email" autocomplete="email" placeholder="name@company.com"></label>
      <label>Phone / WhatsApp<input type="tel" maxlength="40" name="phone" autocomplete="tel" placeholder="+ country code"></label>
      <label class="yc-wide">Type of enquiry *
       <select name="type" required id="yc-type">
        <option value="">Select an enquiry type</option>
        <option value="survey">Survey request / quotation</option>
        <option value="commercial">Commercial rates</option>
        <option value="network">Surveyor network / partnership</option>
        <option value="general">General enquiry</option>
       </select>
      </label>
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
     <label class="yc-message">Your message *<textarea name="message" required maxlength="1200" rows="4" placeholder="Tell us about your requirements..."></textarea></label>
     <div class="yc-form-note">Please do not include confidential vessel documents here.</div>
     <div class="yc-actions"><button class="yc-primary" type="submit">Send enquiry <span aria-hidden="true">↗</span></button><button class="yc-secondary" type="button" id="yc-copy">Copy enquiry</button></div>
     <p role="status" aria-live="polite" id="yc-status"></p>
    </fieldset>
    <noscript><p>Please email <a href="mailto:ops@ymrmarine.com">ops@ymrmarine.com</a> directly to make an enquiry.</p></noscript>
   </form>
  </section>
 </div>
 <div class="yc-bottom"><div><p class="yc-kicker">Planning your next port call?</p><h2>Explore where we operate.</h2></div><a href="global-presence.php">View global coverage <span aria-hidden="true">↗</span></a></div>
</section>
</main>
<script defer src="assets/contact/contact.js?v=8"></script>
<?php require __DIR__.'/includes/footer.php'; ?>
