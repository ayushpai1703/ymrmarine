<?php

require_once dirname(__DIR__) . '/workflow.php';

const RI_LEGAL_STATUSES = ['in-force' => 'In Force', 'upcoming' => 'Upcoming', 'proposed' => 'Proposed', 'amended' => 'Amended'];
const RI_EVENT_TYPES = ['implementation' => 'Implementation', 'reporting' => 'Reporting deadline', 'amendment' => 'Amendment', 'compliance' => 'Compliance'];
const RI_PUBLICATION_STATUSES = ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'];

function ri_escape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ri_https_url(?string $url): bool
{
    return $url !== null && filter_var($url, FILTER_VALIDATE_URL) !== false
        && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https'
        && parse_url($url, PHP_URL_USER) === null && parse_url($url, PHP_URL_PASS) === null;
}

function ri_date(string $value): ?DateTimeImmutable
{
    if (!preg_match('/\A(?:19|20)\d{2}-\d{2}-\d{2}\z/', $value)) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('Asia/Kolkata'));
    return $date && $date->format('Y-m-d') === $value ? $date : null;
}

function ri_today(): DateTimeImmutable
{
    return new DateTimeImmutable('today', new DateTimeZone('Asia/Kolkata'));
}

function ri_seed_records(): array
{
    return json_decode(file_get_contents(dirname(__DIR__, 3) . '/config/regulatory-intelligence.json'), true, 512, JSON_THROW_ON_ERROR);
}

function ri_local_request(): bool
{
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && preg_match('/\A(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?\z/i', $_SERVER['HTTP_HOST'] ?? '') === 1;
}

function ri_public_records(PDO $db): array
{
    $rows = $db->query("SELECT r.*, m.title AS milestone_title, m.event_type, m.event_date,
            m.repeats_annually, m.description AS milestone_description, m.source_url AS milestone_source
        FROM cms_regulations r
        LEFT JOIN cms_regulation_milestones m ON m.regulation_id = r.id AND m.publication_status = 'published'
        WHERE r.publication_status = 'published'
        ORDER BY r.reviewed_on DESC, r.id, m.event_date, m.id")->fetchAll(PDO::FETCH_ASSOC);
    $records = [];
    foreach ($rows as $row) {
        $id = (int) $row['id'];
        if (!isset($records[$id])) {
            $records[$id] = array_intersect_key($row, array_flip([
                'slug', 'title', 'category', 'jurisdiction', 'authority', 'instrument', 'legal_status',
                'summary', 'applicability', 'requirements', 'source_url', 'reviewed_on',
            ])) + ['events' => []];
        }
        if ($row['event_date'] !== null) {
            $records[$id]['events'][] = [
                'title' => $row['milestone_title'],
                'event_type' => $row['event_type'],
                'event_date' => $row['event_date'],
                'repeats_annually' => (bool) $row['repeats_annually'],
                'description' => $row['milestone_description'],
                'source_url' => $row['milestone_source'],
            ];
        }
    }
    return array_values($records);
}

function ri_public_dataset(): array
{
    try {
        return ['records' => ri_public_records(cms_db()), 'mode' => 'database'];
    } catch (RuntimeException) {
        if (ri_local_request()) {
            try {
                return ['records' => ri_seed_records(), 'mode' => 'local'];
            } catch (JsonException|TypeError) {
                error_log('YMR regulatory intelligence seed could not be read.');
            }
        }
        error_log('YMR regulatory intelligence database is unavailable.');
        return ['records' => [], 'mode' => 'unavailable'];
    }
}

function ri_events(array $records, DateTimeImmutable $start, DateTimeImmutable $end): array
{
    $events = [];
    $minDate = $start->format('Y-m-d');
    $maxDate = $end->format('Y-m-d');
    foreach ($records as $record) {
        foreach ($record['events'] as $event) {
            $dates = [$event['event_date']];
            if ($event['repeats_annually']) {
                $dates = [];
                for ($year = (int) $start->format('Y'); $year <= (int) $end->format('Y'); $year++) {
                    $date = $year . substr($event['event_date'], 4);
                    if ($date >= $event['event_date'] && ri_date($date)) {
                        $dates[] = $date;
                    }
                }
            }
            foreach ($dates as $date) {
                if ($date >= $minDate && $date <= $maxDate) {
                    $events[] = ['date' => $date, 'slug' => $record['slug'], 'regulation' => $record['title']] + $event;
                }
            }
        }
    }
    usort($events, static fn(array $a, array $b): int => [$a['date'], $a['title']] <=> [$b['date'], $b['title']]);
    return $events;
}
