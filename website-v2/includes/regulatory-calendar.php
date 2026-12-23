<?php
$eventsByDay = [];
foreach ($monthEvents as $event) {
    $eventsByDay[$event['date']][] = $event;
}
$renderEvent = static function (array $event) use ($detailLink): void {
    $eventDate = ri_date($event['date']);
    ?>
    <li class="ri-event">
      <time datetime="<?= ri_escape($event['date']) ?>">
        <strong><?= $eventDate->format('j') ?></strong> <?= $eventDate->format('M') ?>
      </time>
      <div>
        <span class="ri-event-type ri-event--<?= ri_escape($event['event_type']) ?>"><?= RI_EVENT_TYPES[$event['event_type']] ?></span>
        <a href="<?= ri_escape($detailLink($event['slug'])) ?>" data-ri-regulation="<?= ri_escape($event['slug']) ?>"><?= ri_escape($event['title']) ?> <span aria-hidden="true">↗</span></a>
        <small><?= ri_escape($event['regulation']) ?></small>
      </div>
    </li>
    <?php
};
?>
<aside class="ri-calendar-column" id="regulatory-calendar" aria-label="Regulatory calendar and upcoming deadlines">
  <section class="ri-panel ri-calendar" aria-labelledby="ri-calendar-title" data-ri-calendar>
    <header class="ri-panel-heading"><h2 id="ri-calendar-title">Regulatory Calendar</h2></header>
    <div class="ri-month">
      <h3 data-ri-month-label tabindex="-1"><?= $month->format('F Y') ?></h3>
      <nav aria-label="Calendar month">
        <?php foreach (['previous' => ['-1 month', '‹', 'Previous month'], 'next' => ['+1 month', '›', 'Next month']] as $direction => [$shift, $arrow, $label]): ?>
          <?php $destination = $month->modify($shift); ?>
          <?php if (ri_date($destination->format('Y-m-d'))): ?>
          <a data-ri-month="<?= $direction ?>" href="<?= ri_escape($pageLink(['month' => $destination->format('Y-m')], '#regulatory-calendar')) ?>" aria-label="<?= $label ?>"><?= $arrow ?></a>
          <?php else: ?><span aria-hidden="true"><?= $arrow ?></span><?php endif; ?>
        <?php endforeach; ?>
      </nav>
    </div>
    <?php if ($month != $todayMonth): ?>
      <a class="ri-text-link ri-this-month" data-ri-month="today" href="<?= ri_escape($pageLink(['month' => ''], '#regulatory-calendar')) ?>">Back to this month</a>
    <?php endif; ?>
    <table class="ri-month-grid" aria-label="<?= $month->format('F Y') ?> regulatory events">
      <thead><tr><?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $day): ?><th scope="col"><?= $day ?></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php
      $start = 2 - (int) $month->format('N');
      $dayCount = (int) $month->format('t');
      for ($day = $start; $day <= $dayCount;):
        ?><tr><?php
        for ($column = 0; $column < 7; $column++, $day++):
          if ($day < 1 || $day > $dayCount): ?><td></td><?php continue; endif;
          $date = $month->format('Y-m-') . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
          $events = $eventsByDay[$date] ?? [];
          $isToday = $date === $today->format('Y-m-d');
          ?><td>
          <?php if ($events): ?>
            <?php
            $singleEvent = count($events) === 1 ? $events[0] : null;
            $label = ri_date($date)->format('j F') . ': ' . ($singleEvent ? $singleEvent['title'] : count($events) . ' events');
            ?>
            <a class="ri-day ri-day--event<?= $isToday ? ' ri-day--today' : '' ?>" href="<?= ri_escape($singleEvent ? $detailLink($singleEvent['slug']) : '#ri-day-' . $date) ?>"
              <?= $singleEvent ? 'data-ri-regulation="' . ri_escape($singleEvent['slug']) . '"' : '' ?> aria-label="<?= ri_escape($label) ?>"<?= $isToday ? ' aria-current="date"' : '' ?>>
              <?= $day ?><span class="ri-day-dots" aria-hidden="true">
              <?php foreach (array_unique(array_column($events, 'event_type')) as $type): ?><i class="ri-event--<?= ri_escape($type) ?>"></i><?php endforeach; ?>
              </span>
            </a>
          <?php else: ?>
            <span class="ri-day<?= $isToday ? ' ri-day--today' : '' ?>"<?= $isToday ? ' aria-current="date"' : '' ?>><?= $day ?></span>
          <?php endif; ?>
          </td><?php
        endfor;
        ?></tr><?php
      endfor;
      ?>
      </tbody>
    </table>
    <ul class="ri-key" aria-label="Event types">
      <?php foreach (RI_EVENT_TYPES as $type => $label): ?><li class="ri-event--<?= $type ?>"><?= $label ?></li><?php endforeach; ?>
    </ul>
    <div class="ri-month-events">
      <h3>Events this month</h3>
      <?php if (!$eventsByDay): ?><p class="ri-empty">No tracked events this month.</p><?php endif; ?>
      <?php foreach ($eventsByDay as $date => $events): ?>
        <ul class="ri-event-list" id="ri-day-<?= ri_escape($date) ?>">
          <?php foreach ($events as $event) { $renderEvent($event); } ?>
        </ul>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="ri-panel ri-upcoming" aria-labelledby="ri-upcoming-title">
    <header class="ri-panel-heading"><h2 id="ri-upcoming-title">Upcoming deadlines</h2><p>Next reporting and compliance dates</p></header>
    <?php if ($deadlines): ?><ul class="ri-event-list"><?php foreach (array_slice($deadlines, 0, 4) as $event) { $renderEvent($event); } ?></ul>
    <?php else: ?><p class="ri-empty">No deadlines in the next 12 months.</p><?php endif; ?>
  </section>
</aside>
