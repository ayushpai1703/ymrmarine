<?php
(static function (string $baseUrl): void {
    $reviewsPath = __DIR__ . '/../config/client-reviews.json';
    $reviews = is_file($reviewsPath) ? json_decode(file_get_contents($reviewsPath), true) : [];
    if (!$reviews) {
        return;
    }
    $escape = static fn($value) => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section id="client-reviews" aria-labelledby="yr-title">
    <div class="ys-wrap ys-section yr-layout">
        <h2 id="yr-title">What our clients say</h2>
        <div id="yr-track" class="yr-track" aria-live="polite" aria-atomic="true">
            <?php foreach ($reviews as $review): ?>
                <figure>
                    <blockquote cite="https://ymrmarine.com/#testimonials">“<?= $escape($review['quote']) ?>”</blockquote>
                    <figcaption>
                        <div><strong><?= $escape($review['name']) ?></strong><?= $escape($review['role']) ?></div>
                        <?php if (!empty($review['logo'])):
                            $logo = 'assets/images/clients/' . basename($review['logo']) . '.png';
                            if (is_file(__DIR__ . '/../' . $logo)): ?>
                                <img src="<?= $escape($baseUrl . $logo) ?>" alt="" width="128" height="48" decoding="async">
                            <?php endif;
                        endif; ?>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
        <div class="yr-controls" hidden>
            <button type="button" aria-label="Previous testimonial" aria-controls="yr-track">←</button>
            <button type="button" aria-label="Next testimonial" aria-controls="yr-track">→</button>
        </div>
    </div>
</section>
<?php })($baseUrl); ?>
