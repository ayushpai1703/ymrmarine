<?php
require_once __DIR__ . '/includes/site-visibility.php';
ymr_require_section('news');

require_once __DIR__ . '/includes/regulatory-repository.php';

$baseUrl = './';
$pageTitle = 'Regulatory Intelligence | YMR Marine Solutions LLP';
$dataset = ri_public_dataset();
$records = $dataset['records'];
if ($dataset['mode'] === 'unavailable') {
    http_response_code(503);
}
$today = ri_today();
$todayMonth = $today->modify('first day of this month');
$monthParam = $_GET['month'] ?? null;
$month = (is_string($monthParam) && preg_match('/\A\d{4}-\d{2}\z/', $monthParam)
    ? ri_date($monthParam . '-01') : null) ?? $todayMonth;
$monthEnd = $month->modify('last day of this month');
$monthEvents = ri_events($records, $month, $monthEnd);
$upcoming = ri_events($records, $today, $today->modify('+1 year'));
$deadlineTypes = ['reporting', 'compliance'];
$deadlines = array_values(array_filter($upcoming, static fn(array $event): bool => in_array($event['event_type'], $deadlineTypes, true)));
$deadlineEnd = $today->modify('+90 days')->format('Y-m-d');
$deadlineCount = count(array_filter($deadlines, static fn(array $event): bool => $event['date'] <= $deadlineEnd));
$activeCount = count(array_filter($records, static fn(array $record): bool => in_array($record['legal_status'], ['in-force', 'amended'], true)));
$filterLabels = ['category' => 'Category', 'jurisdiction' => 'Jurisdiction', 'authority' => 'Authority', 'legal_status' => 'Status'];
$filters = [];
$options = [];
foreach ($filterLabels as $key => $label) {
    $values = array_unique(array_column($records, $key));
    natcasesort($values);
    $options[$key] = $key === 'legal_status' ? RI_LEGAL_STATUSES : array_combine($values, $values);
    $candidate = $_GET[$key] ?? '';
    $filters[$key] = is_string($candidate) && isset($options[$key][$candidate]) ? $candidate : '';
}
$query = is_string($_GET['q'] ?? null) ? trim(mb_substr($_GET['q'], 0, 100)) : '';
$state = ['q' => $query, 'month' => $month->format('Y-m') !== $todayMonth->format('Y-m') ? $month->format('Y-m') : ''] + $filters;
$pageLink = static function (array $changes = [], string $anchor = '') use ($state): string {
    $params = array_filter(array_replace($state, $changes), static fn(string $value): bool => $value !== '');
    return 'regulatory-intelligence.php' . ($params ? '?' . http_build_query($params) : '') . $anchor;
};
$recordBySlug = array_column($records, null, 'slug');
$requestedRegulation = $_GET['regulation'] ?? null;
$selected = is_string($requestedRegulation) ? ($recordBySlug[$requestedRegulation] ?? null) : null;
if ($requestedRegulation !== null && $selected === null && $dataset['mode'] !== 'unavailable') {
    http_response_code(404);
}
$detailLink = static fn(string $key): string => $pageLink(['regulation' => $key], '#regulation-detail');
$words = preg_split('/\s+/u', mb_strtolower($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];
$tracker = [];
$visibleCount = 0;
foreach ($records as $record) {
    $search = mb_strtolower(implode(' ', [
        $record['title'], $record['summary'], $record['category'], $record['jurisdiction'], $record['authority'],
        RI_LEGAL_STATUSES[$record['legal_status']], $record['instrument'], $record['applicability'], $record['requirements'],
    ]));
    $visible = true;
    foreach ($filters as $key => $value) {
        if ($value !== '' && $record[$key] !== $value) {
            $visible = false;
        }
    }
    foreach ($words as $word) {
        if (!str_contains($search, $word)) {
            $visible = false;
        }
    }
    $visibleCount += (int) $visible;
    $tracker[] = [$record, $search, $visible];
}
$renderDetail = static function (array $record, string $headingId = ''): void {
    // The detail lists source milestones with one row per annual rule.
    $events = $record['events'];
    usort($events, static fn(array $a, array $b): int => [$a['event_date'], $a['title']] <=> [$b['event_date'], $b['title']]);
    ?>
    <div class="ri-detail">
      <p class="ri-card-meta"><?= ri_escape($record['category']) ?> <span> / </span> <?= ri_escape($record['jurisdiction']) ?></p>
      <h2<?= $headingId !== '' ? ' id="' . ri_escape($headingId) . '"' : '' ?>><?= ri_escape($record['title']) ?></h2>
      <p class="ri-detail-ref"><?= ri_escape($record['authority']) ?> · <?= ri_escape($record['instrument']) ?></p>
      <span class="ri-status ri-status--<?= ri_escape($record['legal_status']) ?>"><?= RI_LEGAL_STATUSES[$record['legal_status']] ?></span>
      <p><?= ri_escape($record['summary']) ?></p>
      <h3>Applicability</h3><p><?= ri_escape($record['applicability']) ?></p>
      <h3>Compliance requirements</h3><p><?= ri_escape($record['requirements']) ?></p>
      <?php if ($events): ?>
      <h3>Important dates</h3>
      <ul class="ri-detail-dates">
        <?php foreach ($events as $event): ?>
          <?php $date = ri_date($event['event_date']); ?>
          <li><time datetime="<?= ri_escape($event['event_date']) ?>"><?= ri_escape($date->format($event['repeats_annually'] ? 'j M' : 'j M Y')) ?><?= $event['repeats_annually'] ? ' annually from ' . $date->format('Y') : '' ?></time>
            <div><strong><?= ri_escape($event['title']) ?></strong>
              <?php if ($event['description'] !== ''): ?><p><?= ri_escape($event['description']) ?></p><?php endif; ?>
              <?php if (ri_https_url($event['source_url'])): ?><a href="<?= ri_escape($event['source_url']) ?>">Official milestone source <span aria-hidden="true">↗</span></a><?php endif; ?>
            </div></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <div class="ri-source">
        <?php if (ri_https_url($record['source_url'])): ?><a href="<?= ri_escape($record['source_url']) ?>">Read the official source <span aria-hidden="true">↗</span></a><?php endif; ?>
        <span>Source reviewed <?= ri_escape(ri_date($record['reviewed_on'])->format('j M Y')) ?></span>
      </div>
    </div>
    <?php
};

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navigation.php';
?>
<link rel="stylesheet" href="assets/regulatory/intelligence.css">
<script defer src="assets/regulatory/intelligence.js"></script>
<main class="ri-page" id="main-content">

  <section class="ri-hero" aria-labelledby="ri-title">

    <div class="ri-grid-overlay"></div>
    <div class="ri-orbit ri-orbit-one"></div>
    <div class="ri-orbit ri-orbit-two"></div>

    <div class="ri-wrap ri-hero-inner">

        <!-- LEFT SIDE: HEADLINE -->

        <div class="ri-hero-story">

            <p class="ri-eyebrow">
                Maritime Intelligence / 01
            </p>

            <h1 id="ri-title">
                STAY AHEAD<br>
                OF THE <span>TIDE.</span>
            </h1>

            <p class="ri-hero-copy">
                Navigate an evolving regulatory landscape.
                Explore maritime regulations, compliance requirements
                and critical implementation deadlines.
            </p>

            <?php if ($dataset['mode'] !== 'unavailable'): ?>

                <div class="ri-hero-actions">

                    <a href="#regulatory-tracker">
                        Explore regulations <span>↘</span>
                    </a>

                    <a href="#regulatory-calendar">
                        Compliance calendar <span>↘</span>
                    </a>

                </div>

            <?php endif; ?>

        </div>

        <!-- RIGHT SIDE: INTERACTIVE RADAR -->

        <?php if ($dataset['mode'] !== 'unavailable'): ?>

        <div class="ri-radar-section">

            <div class="ri-radar-caption">
                <span class="ri-beacon"></span>
                REGULATORY LANDSCAPE
                <span>01 / GLOBAL</span>
            </div>

            <div class="ri-radar">

                <div class="ri-radar-ring ring-1"></div>
                <div class="ri-radar-ring ring-2"></div>
                <div class="ri-radar-ring ring-3"></div>
                <div class="ri-radar-ring ring-4"></div>

                <div class="ri-radar-cross-x"></div>
                <div class="ri-radar-cross-y"></div>

                <div class="ri-radar-sweep"></div>

                <span class="ri-bearing north">000°</span>
                <span class="ri-bearing east">090°</span>
                <span class="ri-bearing south">180°</span>
                <span class="ri-bearing west">270°</span>

                <div class="ri-radar-core">

                    <strong>
                        <?= sprintf('%02d', count($records)) ?>
                    </strong>

                    <span>REGULATIONS</span>
                    <small>GLOBAL COVERAGE</small>

                </div>

                <?php

                $radarRecords = array_slice($records, 0, 6);
                $radarTotal = count($radarRecords);

                foreach ($radarRecords as $index => $record):

                    $angle = ($index * 360 / $radarTotal) - 90;
                    $radius = $index % 2 === 0 ? 36 : 30;

                    $x = 50 + cos(deg2rad($angle)) * $radius;
                    $y = 50 + sin(deg2rad($angle)) * $radius;

                ?>

                <a class="ri-radar-marker"
                   style="--x: <?= $x ?>%; --y: <?= $y ?>%;"
                   href="<?= ri_escape($detailLink($record['slug'])) ?>"
                   data-ri-regulation="<?= ri_escape($record['slug']) ?>"
                   aria-label="<?= ri_escape($record['title']) ?>"
                   title="<?= ri_escape($record['title']) ?>">

                    <span class="ri-marker-dot"></span>

                    <span class="ri-marker-label">
                        <?= ri_escape($record['authority']) ?>
                    </span>

                </a>

                <?php endforeach; ?>

            </div>

            <div class="ri-radar-footer">

                <span>GLOBAL REGULATORY INDEX</span>
                <span>SELECT A SIGNAL ↗</span>

            </div>

        </div>

        <?php endif; ?>

    </div>

    <!-- FULL-WIDTH STATISTICS -->

    <?php if ($dataset['mode'] !== 'unavailable'): ?>

    <div class="ri-wrap ri-metrics-band">

        <div class="ri-metric">

            <span class="ri-metric-index">01 /</span>

            <strong>
                <?= sprintf('%02d', count($records)) ?>
            </strong>

            <div>
                <h3>TRACKED REGULATIONS</h3>
                <p>Global maritime framework</p>
            </div>

        </div>

        <div class="ri-metric ri-metric-amber">

            <span class="ri-metric-index">02 /</span>

            <strong>
                <?= sprintf('%02d', $deadlineCount) ?>
            </strong>

            <div>
                <h3>UPCOMING DEADLINES</h3>
                <p>Within the next 90 days</p>
            </div>

        </div>

        <div class="ri-metric ri-metric-green">

            <span class="ri-metric-index">03 /</span>

            <strong>
                <?= sprintf('%02d', $activeCount) ?>
            </strong>

            <div>
                <h3>CURRENTLY IN FORCE</h3>
                <p>Active regulatory requirements</p>
            </div>

        </div>

    </div>

    <!-- UPCOMING DEADLINE -->

    <div class="ri-wrap ri-deadline-strip">

        <div class="ri-deadline-label">
            <span class="ri-beacon"></span>
            NEXT DEADLINE
        </div>

        <?php if (!empty($deadlines)): ?>

            <strong>
                <?= ri_escape($deadlines[0]['title']) ?>
            </strong>

            <time datetime="<?= ri_escape($deadlines[0]['date']) ?>">
                <?= ri_escape(
                    ri_date($deadlines[0]['date'])->format('d M Y')
                ) ?>
            </time>

        <?php else: ?>

            <strong>
                No upcoming deadlines in the published dataset.
            </strong>

        <?php endif; ?>

        <a href="#regulatory-calendar"
           aria-label="View compliance calendar">
            ↗
        </a>

    </div>

    <?php endif; ?>

</section>
  <div class="ri-wrap ri-content">

    <?php if ($dataset['mode'] === 'unavailable'): ?>

      <p class="ri-notice" role="status">
        Regulatory Intelligence is temporarily unavailable.
        Please check again later.
      </p>

    <?php else: ?>
    <?php if ($dataset['mode'] === 'local'): ?><p class="ri-notice">Local preview uses the reviewed sample dataset. CMS changes appear once the database migration and import are complete.</p><?php endif; ?>
    <?php if ($selected): ?>
      <section id="regulation-detail" class="ri-inline-detail" aria-labelledby="ri-inline-detail-title">
        <a class="ri-text-link" href="<?= ri_escape($pageLink([], '#regulatory-tracker')) ?>">← Back to tracker</a>
        <?php $renderDetail($selected, 'ri-inline-detail-title'); ?>
      </section>
    <?php elseif ($requestedRegulation !== null): ?>
      <p class="ri-notice" id="regulation-detail" role="status">That regulation is unavailable.</p>
    <?php endif; ?>
    <div class="ri-workspace">
      <section id="regulatory-tracker" class="ri-panel ri-tracker" aria-labelledby="ri-tracker-title">
        <header class="ri-panel-heading"><h2 id="ri-tracker-title">Regulatory Tracker</h2><p>Find requirements by jurisdiction, authority and vessel applicability.</p></header>
        <form class="ri-filters" method="get" action="regulatory-intelligence.php">
          <input name="month" type="hidden" value="<?= ri_escape($state['month']) ?>">
          <label class="ri-search">Search regulations <input type="search" name="q" value="<?= ri_escape($query) ?>" maxlength="100" placeholder="e.g. CII, ballast water, EU ETS"></label>
          <div class="ri-select-grid">
            <?php foreach ($filterLabels as $key => $label): ?>
            <label><?= $label ?><select name="<?= $key ?>"><option value="">All</option>
              <?php foreach ($options[$key] as $value => $name): ?><option value="<?= ri_escape($value) ?>"<?= $filters[$key] === $value ? ' selected' : '' ?>><?= ri_escape($name) ?></option><?php endforeach; ?>
            </select></label>
            <?php endforeach; ?>
          </div>
          <div class="ri-filter-actions"><button type="submit">Apply filters</button><a data-ri-reset href="<?= ri_escape($pageLink(array_fill_keys(array_merge(['q'], array_keys($filters)), ''), '#regulatory-tracker')) ?>">Clear filters</a></div>
        </form>
        <p class="ri-results-count" aria-live="polite" data-ri-count><?= $visibleCount ?> of <?= count($records) ?> regulations</p>
        <div class="ri-records" data-ri-records>
          <?php foreach ($tracker as [$record, $search, $visible]): ?>
            <article class="ri-record" data-ri-search="<?= ri_escape($search) ?>"<?= $visible ? '' : ' hidden' ?>
              <?php foreach ($filterLabels as $key => $label): ?> data-<?= str_replace('_', '-', $key) ?>="<?= ri_escape($record[$key]) ?>"<?php endforeach; ?>>
              <div class="ri-card-top">
                <p class="ri-card-meta"><?= ri_escape($record['category']) ?> <span> / </span> <?= ri_escape($record['jurisdiction']) ?></p>
                <span class="ri-status ri-status--<?= ri_escape($record['legal_status']) ?>"><?= RI_LEGAL_STATUSES[$record['legal_status']] ?></span>
              </div>
              <h3><a href="<?= ri_escape($detailLink($record['slug'])) ?>" data-ri-regulation="<?= ri_escape($record['slug']) ?>"><?= ri_escape($record['title']) ?><span aria-hidden="true">↗</span></a></h3>
              <p class="ri-record-summary"><?= ri_escape($record['summary']) ?></p>
              <p class="ri-card-authority"><?= ri_escape($record['authority']) ?> · <?= ri_escape($record['instrument']) ?></p>
            </article>
          <?php endforeach; ?>
        </div>
        <p class="ri-empty" data-ri-empty<?= $visibleCount ? ' hidden' : '' ?>><?= $records ? 'No regulations match your filters.' : 'No regulations have been published yet.' ?></p>
      </section>
      <?php require __DIR__ . '/includes/regulatory-calendar.php'; ?>
    </div>
    <p class="ri-scope-note">Dates and requirements depend on the vessel, voyage and administering authority. Use the linked official sources to confirm applicability.</p>
    <dialog class="ri-dialog" aria-labelledby="ri-dialog-title">
      <form method="dialog" class="ri-dialog-tools"><button type="submit" aria-label="Close regulation details" autofocus>×</button></form>
      <div data-ri-detail></div>
    </dialog>
    <?php foreach ($records as $record): ?>
      <template id="ri-detail-<?= ri_escape($record['slug']) ?>"><?php $renderDetail($record, 'ri-dialog-title'); ?></template>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
