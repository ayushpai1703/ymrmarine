<?php
// This module is rendered only when a matching editorial insight configuration exists.
$example = $insight['example'];
$ordered = (float)$example['ordered'];
$measured = (float)$example['measured'];
$price = (float)$example['price'];
$gap = $ordered - $measured;
$money = abs($gap) * $price;
$max = max(1, $ordered, $measured);
?>
<nav class="ys-section-nav" aria-label="On this page"><div class="ys-wrap"><a href="#service-overview">Why it matters</a><a href="#survey-scope">Survey types</a><a href="#survey-process">Methodology</a><a href="#client-reviews">Client reviews</a><a href="#survey-checklist">Checklist</a><a href="#survey-faq">FAQs</a></div></nav>
<section id="service-overview" class="ys-value-section">
  <div class="ys-wrap ys-value-layout">
    <div class="ys-value-copy">
      <h2><?= $svcEscape($insight['headline']) ?></h2>
      <p><?= $svcEscape($insight['intro']) ?></p>
      <h3><?= $svcEscape($insight['question']) ?></h3>
      <p><?= $svcEscape($insight['scenario']) ?></p>
      <p class="ys-value-note">An independent assessment gives clients evidence to investigate and reconcile a difference rather than relying solely on a delivery declaration.</p>
    </div>
    <div class="ys-calculator ys-fuel-console" data-ys-calculator>
      <div class="ys-console-head">
        <div><h3>Fuel quantity comparison</h3><p>Hypothetical example · USD</p></div>
        <button class="ys-calc-reset" type="button" data-ys-calc-reset hidden>Reset <span aria-hidden="true">↺</span></button>
      </div>
      <div class="ys-console-main">
        <div class="ys-gauge-chart" aria-label="Ordered and measured quantities on a common relative scale">
          <div class="ys-gauge-scale" aria-hidden="true"><span>100%</span><span>50%</span><span>0%</span></div>
          <div class="ys-gauge-pair">
            <div class="ys-gauge-reading">
              <div class="ys-gauge-window" aria-hidden="true">
                <div class="ys-bar-track"><div class="ys-bar ys-bar-ordered" data-ys-order-bar style="width:<?= $ordered/$max*100 ?>%"></div></div>
              </div>
              <strong data-ys-ordered-display><?= number_format($ordered,0) ?> MT</strong>
              <span>Ordered</span>
            </div>
            <div class="ys-gauge-reading">
              <div class="ys-gauge-window" aria-hidden="true">
                <div class="ys-bar-track"><div class="ys-bar ys-bar-measured" data-ys-measured-bar style="width:<?= $measured/$max*100 ?>%"></div></div>
              </div>
              <strong data-ys-measured-display><?= number_format($measured,0) ?> MT</strong>
              <span>Measured</span>
            </div>
          </div>
          <p class="ys-gauge-caption">Relative scale: the larger quantity sets 100% (minimum scale 1 MT).</p>
        </div>
        <div class="ys-calc-result" aria-live="polite">
          <div class="ys-gap-reading">
            <span data-ys-gap-label>Quantity below order</span>
            <strong data-ys-gap><?= number_format(abs($gap),0) ?> <small>MT</small></strong>
          </div>
          <div class="ys-exposure-reading">
            <span>Illustrative value of difference</span>
            <strong data-ys-money>USD <?= number_format($money,0) ?></strong>
          </div>
        </div>
      </div>
      <div class="ys-calc-fields" data-ys-calc-fields hidden>
        <label for="ys-ordered">Ordered quantity <span>MT</span><input type="number" id="ys-ordered" min="0" max="1000000000" step="any" value="<?= $svcEscape($ordered) ?>"></label>
        <label for="ys-measured">Measured delivery <span>MT</span><input type="number" id="ys-measured" min="0" max="1000000000" step="any" value="<?= $svcEscape($measured) ?>"></label>
        <label for="ys-price">Fuel price <span>USD/MT</span><input type="number" id="ys-price" min="0" max="1000000000" step="any" value="<?= $svcEscape($price) ?>"></label>
      </div>
      <p class="ys-calc-warning"><?= $svcEscape($insight['caution']) ?></p>
    </div>
  </div>
</section>
<section id="survey-scope" class="ys-method-section">
  <div class="ys-section ys-wrap">
    <div class="ys-method-heading"><h2>Which bunker survey do you need?</h2><p><?= $svcEscape($insight['scope_intro']) ?></p></div>
    <div class="ys-method-grid">
      <?php foreach ($insight['methods'] as $i=>$method): ?>
      <article class="ys-method-card">
        <div class="ys-method-top"><span><?= $svcEscape($method['context']) ?></span><h3><?= $svcEscape($method['question']) ?></h3></div>
        <div class="ys-method-graphic <?= $i===0?'ys-transfer-graphic':'ys-rob-graphic' ?>" aria-hidden="true">
          <?php if ($i===0): ?><div class="ys-tank"><span></span><small>Supply</small></div><div class="ys-flow">→</div><div class="ys-tank ys-tank-received"><span></span><small>Vessel</small></div>
          <?php else: ?><div class="ys-single-tank"><span></span><small>Fuel on board</small></div><div class="ys-measure"><span></span><small>At agreed time</small></div><?php endif; ?>
        </div>
        <div class="ys-method-body"><h3><?= $svcEscape($method['title']) ?></h3><p><?= $svcEscape($method['description']) ?></p><ul><?php foreach ($method['points'] as $point): ?><li><?= $svcEscape($point) ?></li><?php endforeach; ?></ul><a href="<?= $svcEscape($svcUrl($method['slug'])) ?>">Explore this survey <span aria-hidden="true">↗</span></a></div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<<section id="survey-process"
         class="ys-section ys-wrap ys-workflow">

    <div class="ys-workflow-heading">
        <h2>From instruction to documented findings.</h2>

        <p>
            Explore the typical stages of a bunker survey,
            from initial preparation to reporting.
        </p>
    </div>

    <div class="ys-workflow-steps" hidden>

        <?php foreach ($insight['stages'] as $i => $stage): ?>

            <button type="button"
                    class="ys-workflow-step"
                    data-workflow-step="<?= $i ?>"
                    aria-controls="ys-stage-<?= $i ?>"
                    aria-pressed="false">

                <span class="ys-workflow-marker">
                    <?= $i + 1 ?>
                </span>

                <strong>
                    <?= $svcEscape($stage[0]) ?>
                </strong>

            </button>

        <?php endforeach; ?>

    </div>

    <?php foreach ($insight['stages'] as $i => [$when, $title, $copy, $record]): ?>

        <article class="ys-workflow-panel"
                 id="ys-stage-<?= $i ?>"
                 data-workflow-panel="<?= $i ?>">

            <div>
                <h3><?= $svcEscape($title) ?></h3>
                <p><?= $svcEscape($copy) ?></p>
            </div>

            <div class="ys-workflow-output">
                <span>Documented output</span>
                <p><?= $svcEscape($record) ?></p>
            </div>

        </article>

    <?php endforeach; ?>

</section>
<script>
(() => {
    const workflow = document.querySelector('#survey-process');

    if (!workflow) return;

    const navigation = workflow.querySelector('.ys-workflow-steps');
    const steps = workflow.querySelectorAll('[data-workflow-step]');
    const panels = workflow.querySelectorAll('[data-workflow-panel]');

    if (!navigation || !steps.length || !panels.length) return;

    function activate(index) {

        steps.forEach(step => {
            step.setAttribute(
                'aria-pressed',
                String(step.dataset.workflowStep === index)
            );
        });

        panels.forEach(panel => {
            panel.hidden = panel.dataset.workflowPanel !== index;
        });
    }

    steps.forEach(step => {
        step.addEventListener('click', () => {
            activate(step.dataset.workflowStep);
        });
    });

    navigation.hidden = false;
    activate('0');
})();
</script>
