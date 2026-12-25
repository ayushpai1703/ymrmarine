<?php

require_once __DIR__ . '/workflow.php';
require_once __DIR__ . '/phase4/industry-news-worker.php';

const MN_SOURCE_TEXT_FIELDS = [
    'slug' => ['Registry slug', 100],
    'name' => ['Publisher name', 150],
    'website_url' => ['Publisher website', 2048],
    'feed_url' => ['Feed or API URL', 2048],
    'documentation_url' => ['Feed documentation URL', 2048],
    'terms_url' => ['Reuse terms URL', 2048],
    'permission_note' => ['Permission basis', 1000],
    'include_terms' => ['Required topic terms', 500],
    'exclude_terms' => ['Excluded headline terms', 500],
];
const MN_SOURCE_CHOICES = [
    'source_group' => ['Source type', MN_SOURCE_GROUPS],
    'format' => ['Feed format', MN_FORMATS],
    'default_category' => ['Default category', MN_CATEGORIES],
    'default_region' => ['Default region', MN_REGIONS],
    'date_basis' => ['Feed timestamp represents', MN_DATE_BASES],
    'reuse_policy' => ['Reuse permissions', MN_POLICIES],
    'state' => ['Source state', MN_STATES],
];

function mn_source_number(mixed $value, int $min, int $max, string $label): int
{
    if (!is_scalar($value) || filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]) === false) {
        throw new DomainException($label . ' must be between ' . $min . ' and ' . $max . '.');
    }
    return (int) $value;
}

function mn_source_values(array $input): array
{
    $input += ['date_basis' => 'published'];
    $values = [];
    foreach (MN_SOURCE_TEXT_FIELDS as $key => [$label, $max]) {
        $value = cms_input($key, $input);
        if (!mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') > $max) {
            throw new DomainException($label . ' must contain at most ' . $max . ' characters.');
        }
        $values[$key] = $value;
    }
    if ($values['name'] === '' || !preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $values['slug'])) {
        throw new DomainException('Enter a publisher name and a slug using lowercase letters, digits and single hyphens.');
    }
    foreach (['website_url', 'feed_url', 'documentation_url', 'terms_url'] as $key) {
        if (($values[$key] !== '' || $key === 'website_url') && !mn_https($values[$key])) {
            throw new DomainException(MN_SOURCE_TEXT_FIELDS[$key][0] . ' must be an HTTPS URL on a public domain.');
        }
        if ($values[$key] === '') {
            $values[$key] = null;
        }
    }
    foreach (MN_SOURCE_CHOICES as $key => [$label, $choices]) {
        $value = cms_input($key, $input);
        if (!isset($choices[$value])) {
            throw new DomainException('Choose a valid value for ' . strtolower($label) . '.');
        }
        $values[$key] = $value;
    }
    if ($values['state'] === 'active' && (!$values['feed_url'] || !$values['terms_url'] || $values['permission_note'] === '')) {
        throw new DomainException('Active sources require an approved feed URL, linked reuse terms and a documented permission basis.');
    }
    $values['field_map'] = null;
    if ($values['format'] === 'json-api') {
        try {
            $values['field_map'] = json_encode(mn_json_mapping(cms_input('field_map', $input)), JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new DomainException('Enter a valid JSON field map for this API.');
        }
    }
    return $values + [
        'priority' => mn_source_number($input['priority'] ?? null, 1, 5, 'Source priority'),
        'poll_minutes' => mn_source_number($input['poll_minutes'] ?? null, 30, 10080, 'Poll minutes'),
        'stale_days' => mn_source_number($input['stale_days'] ?? null, 1, 365, 'Outdated threshold'),
        'review_first' => !empty($input['review_first']) ? 1 : 0,
    ];
}

function mn_save_source(PDO $db, array $values, array $existing = []): int
{
    $fields = array_keys(MN_SOURCE_TEXT_FIELDS + MN_SOURCE_CHOICES);
    $fields = array_merge($fields, ['field_map', 'priority', 'poll_minutes', 'stale_days', 'review_first']);
    if (!$existing) {
        $db->prepare('INSERT INTO cms_industry_sources (' . implode(', ', $fields) . ') VALUES (:' . implode(', :', $fields) . ')')->execute($values);
        return (int) $db->lastInsertId();
    }
    unset($values['slug']);
    $fields = array_values(array_diff($fields, ['slug']));
    $assignments = array_map(static fn(string $field): string => "$field = :$field", $fields);
    $metadataChanged = $existing['feed_url'] !== $values['feed_url'] || $existing['format'] !== $values['format']
        || $existing['field_map'] !== $values['field_map'] || $existing['website_url'] !== $values['website_url'];
    $contentChanged = $metadataChanged || $existing['reuse_policy'] !== $values['reuse_policy']
        || $existing['include_terms'] !== $values['include_terms'] || $existing['exclude_terms'] !== $values['exclude_terms'];
    if ($contentChanged) {
        $assignments[] = 'etag = NULL, last_modified = NULL';
    }
    if ($metadataChanged) {
        $assignments[] = "next_fetch_at = NULL, last_checked_at = NULL, last_success_at = NULL, last_item_at = NULL, error_count = 0, health = 'untested'";
    }
    $db->prepare('UPDATE cms_industry_sources SET ' . implode(', ', $assignments) . ', config_version = config_version + 1 WHERE id = :id')
        ->execute($values + ['id' => $existing['id']]);
    return (int) $existing['id'];
}

function mn_load_registry(PDO $db): int
{
    $data = json_decode(file_get_contents(is_file(__DIR__ . '/../../config/industry-news-sources.json') ? __DIR__ . '/../../config/industry-news-sources.json' : __DIR__ . '/../../website-v2/config/industry-news-sources.json'), true, 32, JSON_THROW_ON_ERROR);
    $lookup = $db->prepare('SELECT 1 FROM cms_industry_sources WHERE slug = ?');
    $count = 0;
    foreach ($data as $source) {
        $lookup->execute([$source['slug']]);
        if ($lookup->fetchColumn()) {
            continue;
        }
        if (is_array($source['field_map'] ?? null)) {
            $source['field_map'] = json_encode($source['field_map'], JSON_THROW_ON_ERROR);
        }
        mn_save_source($db, mn_source_values($source));
        $count++;
    }
    return $count;
}

function mn_editorial_values(array $input): array
{
    $status = cms_input('status', $input);
    $category = cms_input('editorial_category', $input);
    $region = cms_input('editorial_region', $input);
    $score = cms_input('editor_score', $input);
    $summary = cms_input('editor_summary', $input);
    if (!isset(MN_ARTICLE_STATES[$status]) || ($category !== '' && !isset(MN_CATEGORIES[$category]))
        || ($region !== '' && !isset(MN_REGIONS[$region]))) {
        throw new DomainException('Choose a valid status, category and region.');
    }
    if (!mb_check_encoding($summary, 'UTF-8') || mb_strlen($summary, 'UTF-8') > 500) {
        throw new DomainException('Use up to 500 characters for the original editorial summary.');
    }
    return [
        $status,
        $status === 'public' && !empty($input['featured']) ? 1 : 0,
        $score === '' ? null : mn_source_number($score, -50, 50, 'Importance adjustment'),
        $summary,
        $category === '' ? null : $category,
        $region === '' ? null : $region,
    ];
}
