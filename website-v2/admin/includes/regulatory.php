<?php

require_once __DIR__ . '/workflow.php';
require_once __DIR__ . '/../../includes/regulatory-repository.php';

const RI_RECORD_FIELDS = [
    'slug' => ['URL slug', 100],
    'title' => ['Title', 180],
    'category' => ['Category', 80],
    'jurisdiction' => ['Jurisdiction', 80],
    'authority' => ['Authority', 120],
    'instrument' => ['Instrument or reference', 180],
    'summary' => ['Summary', 1500],
    'applicability' => ['Applicability', 12000],
    'requirements' => ['Compliance requirements', 12000],
    'source_url' => ['Official source URL', 2048],
    'reviewed_on' => ['Source reviewed on', 10],
];
const RI_MILESTONE_FIELDS = [
    'title' => ['Event title', 180],
    'event_date' => ['Date', 10],
    'description' => ['Event description', 3000],
    'source_url' => ['Official event source URL', 2048],
];

function ri_editor_values(array $input, array $fields, array $optional = []): array
{
    $values = [];
    foreach ($fields as $key => [$label, $max]) {
        $value = cms_input($key, $input);
        if ($value === '' && !in_array($key, $optional, true)) {
            throw new DomainException($label . ' is required.');
        }
        if (!mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') > $max) {
            throw new DomainException($label . ' must be valid text of at most ' . $max . ' characters.');
        }
        $values[$key] = $value;
    }
    return $values;
}

function ri_editor_choice(array $input, string $key, array $choices, string $message): string
{
    $value = cms_input($key, $input);
    if (!isset($choices[$value])) {
        throw new DomainException($message);
    }
    return $value;
}

function ri_regulation_values(array $input): array
{
    $values = ri_editor_values($input, RI_RECORD_FIELDS);
    if (!preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $values['slug'])) {
        throw new DomainException('Use lowercase letters, digits and single hyphens for the URL slug.');
    }
    if (!ri_https_url($values['source_url'])) {
        throw new DomainException('Enter a valid HTTPS official source URL.');
    }
    $reviewDate = ri_date($values['reviewed_on']);
    if (!$reviewDate || $reviewDate > ri_today()) {
        throw new DomainException('Enter a valid source review date on or before today.');
    }
    return $values + [
        'legal_status' => ri_editor_choice($input, 'legal_status', RI_LEGAL_STATUSES, 'Select a legal status.'),
        'publication_status' => ri_editor_choice($input, 'publication_status', RI_PUBLICATION_STATUSES, 'Select a publication status.'),
    ];
}

function ri_milestone_values(array $input): array
{
    $values = ri_editor_values($input, RI_MILESTONE_FIELDS, ['description', 'source_url']);
    if (!ri_date($values['event_date'])) {
        throw new DomainException('Enter a valid event date between 1900 and 2099.');
    }
    if ($values['source_url'] !== '' && !ri_https_url($values['source_url'])) {
        throw new DomainException('Enter a valid HTTPS official event source URL.');
    }
    $values['source_url'] = $values['source_url'] === '' ? null : $values['source_url'];
    return $values + [
        'event_type' => ri_editor_choice($input, 'event_type', RI_EVENT_TYPES, 'Select an event type.'),
        'repeats_annually' => !empty($input['repeats_annually']) ? 1 : 0,
        'publication_status' => ri_editor_choice($input, 'publication_status', RI_PUBLICATION_STATUSES, 'Select a publication status.'),
    ];
}

function ri_write_regulation(PDO $db, array $values, int $id = 0): int
{
    if ($id) {
        unset($values['slug']);
        $stmt = $db->prepare('UPDATE cms_regulations SET title=:title, category=:category, jurisdiction=:jurisdiction,
            authority=:authority, instrument=:instrument, legal_status=:legal_status, summary=:summary,
            applicability=:applicability, requirements=:requirements, source_url=:source_url, reviewed_on=:reviewed_on,
            publication_status=:publication_status WHERE id=:id');
        $stmt->execute($values + ['id' => $id]);
        return $id;
    }
    $stmt = $db->prepare('INSERT INTO cms_regulations (slug, title, category, jurisdiction, authority, instrument,
        legal_status, summary, applicability, requirements, source_url, reviewed_on, publication_status)
        VALUES (:slug, :title, :category, :jurisdiction, :authority, :instrument,
        :legal_status, :summary, :applicability, :requirements, :source_url, :reviewed_on, :publication_status)');
    $stmt->execute($values);
    return (int) $db->lastInsertId();
}

function ri_write_milestone(PDO $db, int $regulationId, array $values, int $id = 0, ?string $eventKey = null): int
{
    if ($id) {
        $stmt = $db->prepare('UPDATE cms_regulation_milestones SET title=:title, event_type=:event_type, event_date=:event_date,
            repeats_annually=:repeats_annually, description=:description, source_url=:source_url, publication_status=:publication_status
            WHERE id=:id AND regulation_id=:regulation_id');
        $stmt->execute($values + ['id' => $id, 'regulation_id' => $regulationId]);
        return $id;
    }
    $stmt = $db->prepare('INSERT INTO cms_regulation_milestones (regulation_id, event_key, title, event_type, event_date,
        repeats_annually, description, source_url, publication_status) VALUES (:regulation_id, :event_key, :title, :event_type,
        :event_date, :repeats_annually, :description, :source_url, :publication_status)');
    $stmt->execute($values + ['regulation_id' => $regulationId, 'event_key' => $eventKey ?? 'manual-' . bin2hex(random_bytes(12))]);
    return (int) $db->lastInsertId();
}

function ri_import_starter(PDO $db): array
{
    $regulations = 0;
    $milestones = 0;
    $find = $db->prepare('SELECT id FROM cms_regulations WHERE slug = ?');
    foreach (ri_seed_records() as $record) {
        $find->execute([$record['slug']]);
        if ($find->fetchColumn()) {
            continue;
        }
        $id = ri_write_regulation($db, ri_regulation_values($record + ['publication_status' => 'published']));
        $regulations++;
        foreach ($record['events'] as $event) {
            ri_write_milestone($db, $id, ri_milestone_values($event + ['publication_status' => 'published']), 0, $event['event_key']);
            $milestones++;
        }
    }
    return [$regulations, $milestones];
}
