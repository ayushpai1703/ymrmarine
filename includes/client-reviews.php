<?php
require_once __DIR__ . '/../config/database.php';
$yrRows = [];
try {
    $yrRows = getDB()->query("SELECT quote, author_name, author_role FROM testimonials WHERE is_active = 1 AND TRIM(quote) <> '' ORDER BY sort_order, id")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $error) {
    error_log('Service testimonials unavailable: ' . $error->getCode());
}
$yrEscape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<?php if ($yrRows): ?>
<section id="client-reviews" aria-labelledby="yr-title" data-ymr-reviews>
  <div class="ys-wrap yr-layout">
    <h2 id="yr-title">What our clients say</h2>
    <div class="yr-track" id="ymr-review-list" aria-live="polite">
      <?php foreach ($yrRows as $yrRow):
          $yrQuote = trim($yrRow['quote']);
          foreach ([['“','”'],['"','"'],['”','”']] as [$yrStart,$yrEnd]) {
              if (str_starts_with($yrQuote,$yrStart) && str_ends_with($yrQuote,$yrEnd)) {
                  $yrQuote = trim(substr($yrQuote,strlen($yrStart),-strlen($yrEnd)));
                  break;
              }
          }
      ?>
        <figure>
          <blockquote>“<?= nl2br($yrEscape($yrQuote)) ?>”</blockquote>
          <figcaption>
            <svg width="44" height="38" viewBox="0 0 48 38" fill="none" stroke="var(--ys-cyan,#008bac)" stroke-width="2.3" stroke-linecap="round" aria-hidden="true">
              <path d="M3 29C12 28 9 5 26 5Q37 5 40 16Q30 8 25 16C19 26 35 30 45 24M5 33C21 31 28 38 44 31M11 27Q16 12 23 10M16 28Q19 26 19 21"/>
            </svg>
            <div><strong><?= $yrEscape(trim((string)$yrRow['author_name']) ?: 'Client') ?></strong><?= $yrEscape($yrRow['author_role']) ?></div>
          </figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
    <div class="yr-controls" hidden>
      <button type="button" aria-controls="ymr-review-list" aria-label="Previous testimonial">←</button>
      <button type="button" aria-controls="ymr-review-list" aria-label="Next testimonial">→</button>
    </div>
  </div>
</section>
<?php endif; ?>
<script defer src="<?= $yrEscape($baseUrl ?? './') ?>assets/js/ymr-service-reviews.js"></script>
