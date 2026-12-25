<?php
require_once __DIR__ . '/ymr-site.php';
$ymrSite = ymr_public_site();
$footerBase = isset($baseUrl) ? (string)$baseUrl : './';
$footerLink = static fn(string $path): string => htmlspecialchars($footerBase . $path, ENT_QUOTES, 'UTF-8');
?>
<footer class="ymr-port-footer" id="site-footer" aria-label="Site footer">
  <div class="ymr-port-footer__inner">
    <nav class="ymr-port-compass" aria-label="Explore YMR">
      <div class="ymr-port-compass__dial">
        <span class="ymr-port-compass__ring" aria-hidden="true"></span>
        <span class="ymr-port-compass__axis ymr-port-compass__axis--v" aria-hidden="true"></span>
        <span class="ymr-port-compass__axis ymr-port-compass__axis--h" aria-hidden="true"></span>
        <span class="ymr-port-compass__needle" aria-hidden="true"></span>
        <span class="ymr-port-compass__center" aria-hidden="true">YMR</span>
        <a class="ymr-port-compass__point ymr-port-compass__point--n" href="<?= $footerLink('about.php') ?>" data-angle="0"><span class="ymr-port-compass__dir">N</span><span>ABOUT</span></a>
        <a class="ymr-port-compass__point ymr-port-compass__point--e" href="<?= $footerLink('services.php') ?>" data-angle="90"><span class="ymr-port-compass__dir">E</span><span>SERVICES</span></a>
        <a class="ymr-port-compass__point ymr-port-compass__point--s" href="<?= $footerLink('contact.php') ?>" data-angle="180"><span class="ymr-port-compass__dir">S</span><span>CONTACT</span></a>
        <a class="ymr-port-compass__point ymr-port-compass__point--w" href="<?= $footerLink('global-presence.php') ?>" data-angle="270"><span class="ymr-port-compass__dir">W</span><span>GLOBAL</span></a>
      </div>
      <p class="ymr-port-compass__caption">CHOOSE YOUR NEXT DESTINATION <span aria-hidden="true">↗</span></p>
    </nav>
    <div class="ymr-port-footer__message">
      <p class="ymr-port-footer__kicker"><span class="ymr-port-footer__pulse" aria-hidden="true"></span> THE FINAL PORT OF CALL</p>
      <h2>EVERY VOYAGE.<br><em>EVERY DETAIL.</em></h2>
      <p class="ymr-port-footer__description"><?= nl2br(e($ymrSite['footer_text'])) ?></p>
      
      <div class="ymr-footer-socials">

    <?php if ($ymrSite['linkedin_url'] !== ''): ?>
    <a href="<?= e($ymrSite['linkedin_url']) ?>"
       target="_blank"
       rel="noopener noreferrer"
       aria-label="LinkedIn"
       title="LinkedIn">

        <svg viewBox="0 0 24 24" aria-hidden="true"
             fill="none" stroke="currentColor"
             stroke-width="1.8" stroke-linecap="round"
             stroke-linejoin="round">
            <rect x="2" y="2" width="20" height="20" rx="3"/>
            <path d="M7 10v7"/>
            <circle cx="7" cy="7" r="1"
                    fill="currentColor" stroke="none"/>
            <path d="M11 17v-7m0 3a3 3 0 0 1 6 0v4"/>
        </svg>

    </a>

    <?php endif; ?>
    <a href="<?= $footerLink('contact.php') ?>"
       aria-label="Contact Us"
       title="Contact Us">

        <svg viewBox="0 0 24 24" aria-hidden="true"
             fill="none" stroke="currentColor"
             stroke-width="1.8" stroke-linecap="round"
             stroke-linejoin="round">
            <rect x="2" y="4" width="20" height="16" rx="3"/>
            <path d="m3 6 9 7 9-7"/>
        </svg>

    </a>

</div>
      <?php if ($ymrSite['phone'] || $ymrSite['email'] || $ymrSite['address']): ?>
      <address class="ymr-site-contact">
        <?php if ($ymrSite['tel']): ?><a href="tel:<?= e($ymrSite['tel']) ?>"><?= e($ymrSite['phone']) ?></a><?php endif; ?>
        <?php if ($ymrSite['email']): ?><a href="mailto:<?= e($ymrSite['email']) ?>"><?= e($ymrSite['email']) ?></a><?php endif; ?>
        <?php if ($ymrSite['address']): ?><span><?= e($ymrSite['address']) ?></span><?php endif; ?>
      </address>
      <?php endif; ?>
    </div>
  </div>
  <div class="ymr-port-footer__bottom">
    <span><?= e($ymrSite['site_name']) ?></span>
    <span><?= e($ymrSite['copyright']) ?></span>
    <a href="#top" class="ymr-port-footer__top" data-back-to-top>BACK TO TOP <span aria-hidden="true">↑</span></a>
  </div>
</footer>
