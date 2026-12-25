<?php

require_once __DIR__ . '/includes/workflow.php';
adm_start_session();
$user = adm_require('publish');
require_once __DIR__ . '/includes/regulatory.php';
$dashboardPath = is_file(__DIR__ . '/../regulatory-intelligence.php') ? '../regulatory-intelligence.php'
    : (is_file(__DIR__ . '/../website-v2/regulatory-intelligence.php') ? '../website-v2/regulatory-intelligence.php' : null);
$db = cms_db();

try {
    $db->query('SELECT id FROM cms_regulations WHERE 1 = 0');
    $db->query('SELECT id FROM cms_regulation_milestones WHERE 1 = 0');
} catch (PDOException $error) {
    http_response_code(503);
    cms_begin_page('Regulatory Management', $user);
    ?>
    <header class="work-title"><div><h1>Regulatory Management</h1></div></header>
    <p class="work-toast is-error" role="status"><?= $error->getCode() === '42S02'
        ? 'Apply website CMS migration 005 to enable regulation and calendar event editing.'
        : 'Regulatory Management is temporarily unavailable.' ?></p>
    <?php
    cms_end_page();
    exit;
}

$getRegulation = static function (PDO $database, int $id, bool $lock = false): array {
    if (!$id) {
        return [];
    }
    $query = $database->prepare('SELECT * FROM cms_regulations WHERE id = ?' . ($lock ? ' FOR UPDATE' : ''));
    $query->execute([$id]);
    return $query->fetch() ?: [];
};
$getMilestone = static function (PDO $database, int $id, int $regulationId): array {
    $query = $database->prepare('SELECT * FROM cms_regulation_milestones WHERE id = ? AND regulation_id = ?');
    $query->execute([$id, $regulationId]);
    return $query->fetch() ?: [];
};
$regulationId = cms_id($_GET['id'] ?? null);
$eventId = cms_id($_GET['event'] ?? null);
$action = '';
$errorMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    adm_check_csrf();
    $action = cms_input('action', $_POST);
    $regulationId = cms_id($_POST['regulation_id'] ?? null);
    $eventId = cms_id($_POST['event_id'] ?? null);
    try {
        $savedId = cms_transaction(static function (PDO $database) use ($action, $regulationId, $eventId, $getRegulation, $getMilestone, $user): int {
            $regulation = $getRegulation($database, $regulationId, true);
            if ($regulationId && !$regulation) {
                throw new DomainException('That regulation is unavailable.');
            }
            if ($action === 'save-regulation') {
                $input = $regulation ? ['slug' => $regulation['slug']] + $_POST : $_POST;
                $values = ri_regulation_values($input);
                $id = ri_write_regulation($database, $values, $regulationId);
                $verb = $values['publication_status'] === 'published' && ($regulation['publication_status'] ?? '') !== 'published'
                    ? 'published' : ($regulationId ? 'updated' : 'created');
                adm_log($database, (int) $user['id'], 'regulation_' . $verb, 'regulation', $id);
                return $id;
            }
            if ($action !== 'save-event' || !$regulation) {
                throw new DomainException('Choose an existing regulation for the calendar event.');
            }
            $event = $eventId ? $getMilestone($database, $eventId, $regulationId) : [];
            if ($eventId && !$event) {
                throw new DomainException('That event is unavailable for this regulation.');
            }
            $values = ri_milestone_values($_POST);
            $id = ri_write_milestone($database, $regulationId, $values, $eventId);
            $verb = $values['publication_status'] === 'published' && ($event['publication_status'] ?? '') !== 'published'
                ? 'published' : ($eventId ? 'updated' : 'created');
            adm_log($database, (int) $user['id'], 'regulatory_event_' . $verb, 'regulatory_event', $id);
            return $regulationId;
        });
        cms_flash($action === 'save-event' ? 'Calendar event saved.' : 'Regulation saved.');
        adm_redirect('regulatory.php?id=' . $savedId . ($action === 'save-event' ? '#regulatory-events' : ''));
    } catch (DomainException $error) {
        $errorMessage = $error->getMessage();
    } catch (PDOException $error) {
        $errorMessage = $error->getCode() === '23000'
            ? 'The URL slug is already in use.' : 'The changes could not be saved.';
    }
}

$record = $getRegulation($db, $regulationId);
if ($regulationId && !$record) {
    adm_abort(404, 'Regulation unavailable.');
}
$event = $eventId ? $getMilestone($db, $eventId, $regulationId) : [];
if ($eventId && !$event) {
    adm_abort(404, 'Calendar event unavailable.');
}
$showEditor = isset($_GET['add']) || $record || $action === 'save-regulation';
$showEventEditor = $record && ($event || isset($_GET['add-event']) || $action === 'save-event');
$recordForm = ($action === 'save-regulation' ? $_POST : $record) + [
    'legal_status' => 'upcoming', 'publication_status' => 'draft', 'reviewed_on' => ri_today()->format('Y-m-d'),
];
$eventForm = ($action === 'save-event' ? $_POST : $event) + [
    'event_type' => 'implementation', 'publication_status' => 'draft',
];

$value = static fn(array $values, string $key): string => cms_input($key, $values);
$input = static function (string $id, string $label, string $name, array $values, string $type = 'text', int $max = 180, bool $required = true) use ($value): void {
    ?>
    <label for="<?= $id ?>"><?= cms_e($label) ?><input id="<?= $id ?>" name="<?= $name ?>" type="<?= $type ?>" value="<?= cms_e($value($values, $name)) ?>"
      <?= $type === 'date' ? 'min="1900-01-01" max="2099-12-31"' : 'maxlength="' . $max . '"' ?><?= $required ? ' required' : '' ?>></label>
    <?php
};
$select = static function (string $id, string $label, string $name, array $values, array $choices) use ($value): void {
    ?>
    <label for="<?= $id ?>"><?= cms_e($label) ?><select id="<?= $id ?>" name="<?= $name ?>">
      <?php foreach ($choices as $key => $choice): ?><option value="<?= cms_e($key) ?>"<?= $key === $value($values, $name) ? ' selected' : '' ?>><?= cms_e($choice) ?></option><?php endforeach; ?>
    </select></label>
    <?php
};

cms_begin_page('Regulatory Management', $user);
?>
<header class="work-title">
  <div><h1>Regulatory Management</h1><p>Manage regulations and the calendar dates attached to them.</p></div>
  <div class="work-actions"><?php if ($dashboardPath !== null): ?><a class="work-btn" href="<?= cms_e($dashboardPath) ?>">View dashboard</a><?php endif; ?>
    <?php if ($showEditor): ?><a class="work-btn" href="regulatory.php">All regulations</a>
    <?php else: ?><a class="work-btn work-primary" href="regulatory.php?add=1">Add regulation</a><?php endif; ?>
  </div>
</header>
<?php if ($errorMessage !== ''): ?><p class="work-toast is-error" role="alert"><?= cms_e($errorMessage) ?></p><?php endif; ?>
<?php if ($showEditor): ?>
  <section class="cms-panel work-stack" aria-labelledby="ri-edit-title">
    <h2 id="ri-edit-title"><?= $record ? 'Edit regulation' : 'Add regulation' ?></h2>
    <form method="post" action="regulatory.php" class="work-stack">
      <?php cms_csrf_field(); ?>
      <input type="hidden" name="action" value="save-regulation">
      <input type="hidden" name="regulation_id" value="<?= $regulationId ?>">
      <div class="work-inline">
        <?php $input('ri-ed-title', 'Title', 'title', $recordForm); ?>
        <?php if ($record): ?><label>URL slug<input value="<?= cms_e($record['slug']) ?>" readonly></label>
        <?php else: $input('ri-ed-slug', 'URL slug', 'slug', $recordForm, 'text', 100); endif; ?>
      </div>
      <div class="work-inline">
        <?php foreach (['category', 'jurisdiction', 'authority', 'instrument'] as $key) {
            [$label, $max] = RI_RECORD_FIELDS[$key];
            $input('ri-ed-' . $key, $label, $key, $recordForm, 'text', $max);
        } ?>
      </div>
      <div class="work-inline">
        <?php $select('ri-ed-legal', 'Legal status', 'legal_status', $recordForm, RI_LEGAL_STATUSES);
        $select('ri-ed-publication', 'Publication status', 'publication_status', $recordForm, RI_PUBLICATION_STATUSES); ?>
      </div>
      <?php foreach (['summary', 'applicability', 'requirements'] as $key): ?>
        <label><?= cms_e(RI_RECORD_FIELDS[$key][0]) ?><textarea name="<?= $key ?>" maxlength="<?= RI_RECORD_FIELDS[$key][1] ?>" rows="3" required><?= cms_e($value($recordForm, $key)) ?></textarea></label>
      <?php endforeach; ?>
      <div class="work-inline">
        <?php $input('ri-ed-source', 'Official source URL', 'source_url', $recordForm, 'url', 2048);
        $input('ri-ed-checked', 'Source reviewed on', 'reviewed_on', $recordForm, 'date'); ?>
      </div>
      <div class="work-actions"><button class="work-btn work-primary">Save regulation</button></div>
    </form>
  </section>
  <?php if ($record): ?>
    <?php
    $eventsQuery = $db->prepare('SELECT id, title, event_type, event_date, repeats_annually, publication_status
        FROM cms_regulation_milestones WHERE regulation_id = ? ORDER BY event_date, id');
    $eventsQuery->execute([$regulationId]);
    $events = $eventsQuery->fetchAll();
    ?>
    <section class="cms-panel work-stack" id="regulatory-events" aria-labelledby="ri-events-title">
      <div class="work-actions"><h2 id="ri-events-title">Calendar events</h2><a class="work-btn" href="regulatory.php?id=<?= $regulationId ?>&amp;add-event=1#event-editor">Add event</a></div>
      <p class="cms-empty">An event appears on the public calendar when both the event and its regulation are published.</p>
      <?php if ($events): ?>
      <div class="work-table-scroll"><table class="work-table"><thead><tr><th scope="col">Event</th><th scope="col">Date</th><th scope="col">Type</th><th scope="col">Publication</th></tr></thead>
      <tbody><?php foreach ($events as $row): ?><tr>
        <td><a href="regulatory.php?id=<?= $regulationId ?>&amp;event=<?= (int) $row['id'] ?>#event-editor"><?= cms_e($row['title']) ?></a></td>
        <td><?= cms_e($row['event_date']) ?><?= $row['repeats_annually'] ? ' · Annual' : '' ?></td>
        <td><?= cms_e(RI_EVENT_TYPES[$row['event_type']]) ?></td><td><?= cms_e(RI_PUBLICATION_STATUSES[$row['publication_status']]) ?></td>
      </tr><?php endforeach; ?></tbody></table></div>
      <?php endif; ?>
    </section>
    <?php if ($showEventEditor): ?>
    <section class="cms-panel work-stack" id="event-editor" aria-labelledby="ri-event-edit-title">
      <h2 id="ri-event-edit-title"><?= $event ? 'Edit event' : 'Add event' ?></h2>
      <form method="post" action="regulatory.php#event-editor" class="work-stack">
        <?php cms_csrf_field(); ?>
        <input type="hidden" name="action" value="save-event">
        <input type="hidden" name="regulation_id" value="<?= $regulationId ?>">
        <input type="hidden" name="event_id" value="<?= $eventId ?>">
        <div class="work-inline">
          <?php $input('ri-event-title', 'Event title', 'title', $eventForm);
          $input('ri-event-date', 'Date', 'event_date', $eventForm, 'date'); ?>
        </div>
        <div class="work-inline">
          <?php $select('ri-event-type', 'Event type', 'event_type', $eventForm, RI_EVENT_TYPES);
          $select('ri-event-publication', 'Publication status', 'publication_status', $eventForm, RI_PUBLICATION_STATUSES); ?>
        </div>
        <label><span><input type="checkbox" name="repeats_annually" value="1"<?= !empty($eventForm['repeats_annually']) ? ' checked' : '' ?>> Repeat annually on the same month and day</span></label>
        <label>Event description<textarea name="description" maxlength="3000" rows="3"><?= cms_e($value($eventForm, 'description')) ?></textarea></label>
        <?php $input('ri-event-source', 'Official event source URL (optional)', 'source_url', $eventForm, 'url', 2048, false); ?>
        <div class="work-actions"><button class="work-btn work-primary">Save event</button></div>
      </form>
    </section>
    <?php endif; ?>
  <?php endif; ?>
<?php else: ?>
  <?php
  $total = (int) $db->query('SELECT COUNT(*) FROM cms_regulations')->fetchColumn();
  [$page, $last, $offset] = cms_paging($total, 25);
  $records = $db->query('SELECT id, title, jurisdiction, legal_status, publication_status, reviewed_on
      FROM cms_regulations ORDER BY reviewed_on DESC, title LIMIT 25 OFFSET ' . $offset)->fetchAll();
  ?>
  <section class="cms-panel work-stack" aria-labelledby="ri-list-title">
    <h2 id="ri-list-title">Regulations</h2>
    <?php if (!$records): ?><p class="cms-empty">No regulations have been added. Add a regulation or run the reviewed starter dataset import.</p>
    <?php else: ?>
      <div class="work-table-scroll"><table class="work-table"><thead><tr><th scope="col">Regulation</th><th scope="col">Jurisdiction</th><th scope="col">Legal status</th><th scope="col">Publication</th><th scope="col">Reviewed</th></tr></thead>
      <tbody><?php foreach ($records as $row): ?><tr>
        <td><a href="regulatory.php?id=<?= (int) $row['id'] ?>"><?= cms_e($row['title']) ?></a></td>
        <td><?= cms_e($row['jurisdiction']) ?></td><td><?= cms_e(RI_LEGAL_STATUSES[$row['legal_status']]) ?></td>
        <td><?= cms_e(RI_PUBLICATION_STATUSES[$row['publication_status']]) ?></td><td><?= cms_e($row['reviewed_on']) ?></td>
      </tr><?php endforeach; ?></tbody></table></div>
      <?php cms_pager($page, $last, $total); ?>
    <?php endif; ?>
  </section>
<?php endif; ?>
<?php cms_end_page(); ?>
