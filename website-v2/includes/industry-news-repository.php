<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/industry-news-model.php';

const MN_PER_PAGE = 15;

function mn_public_filters(array $input): array
{
    $value = static fn(string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';
    $category = $value('category');
    $region = $value('region');
    $page = $value('page');
    return [
        'q' => mb_substr($value('q'), 0, 100),
        'category' => isset(MN_CATEGORIES[$category]) ? $category : '',
        'region' => isset(MN_REGIONS[$region]) ? $region : '',
        'sort' => $value('sort') === 'latest' ? 'latest' : 'importance',
        'page' => ctype_digit($page) ? max(1, min(1000, (int) $page)) : 1,
    ];
}

function mn_search_terms(string $query): array
{
    return array_slice(preg_split('/\s+/u', mb_strtolower($query), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 8);
}

function mn_public_news(PDO $db, array $filters): array
{
    $publishers = "FROM cms_industry_articles a JOIN cms_industry_sources s ON s.id = a.source_id AND s.state = 'active'";
    $visibility = "a.status = 'public' AND a.published_at BETWEEN DATE_SUB(UTC_TIMESTAMP(), INTERVAL 90 DAY) AND UTC_TIMESTAMP()";
    $category = 'COALESCE(a.editorial_category, a.category)';
    $region = 'COALESCE(a.editorial_region, a.region)';
    $summary = "COALESCE(NULLIF(a.editor_summary, ''), CASE WHEN s.reuse_policy IN ('excerpt','media') THEN a.summary END, '')";
    $constraints = [$visibility];
    $params = [];
    foreach (['category' => $category, 'region' => $region] as $key => $sql) {
        if ($filters[$key] !== '') {
            $constraints[] = "$sql = ?";
            $params[] = $filters[$key];
        }
    }
    foreach (mn_search_terms($filters['q']) as $term) {
        $constraints[] = "LOWER(CONCAT_WS(' ', a.title, a.publisher, $summary)) LIKE ? ESCAPE '!'";
        $params[] = '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }
    $where = implode(' AND ', $constraints);
    $count = $db->prepare("SELECT COUNT(DISTINCT a.story_key) $publishers WHERE $where");
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $lastPage = max(1, (int) ceil($total / MN_PER_PAGE));
    $page = min($filters['page'], $lastPage);
    $offset = ($page - 1) * MN_PER_PAGE;
    $limit = MN_PER_PAGE;
    // A verified impact signal outweighs several days of ordinary freshness.
    $score = '(a.relevance + (s.priority * 5) + COALESCE(a.editor_score, 0) - LEAST(25, TIMESTAMPDIFF(DAY, a.published_at, UTC_TIMESTAMP()) * 4))';
    $order = $filters['sort'] === 'latest'
        ? 'published_at DESC, importance DESC, id DESC'
        : 'featured DESC, importance DESC, published_at DESC, id DESC';
    $representative = $filters['sort'] === 'latest'
        ? "a.published_at DESC, $score DESC, a.id DESC"
        : "a.featured DESC, $score DESC, a.published_at DESC, a.id DESC";
    $query = $db->prepare("SELECT * FROM (
        SELECT a.id, a.story_key, a.title, a.publisher, a.original_url, $summary AS summary, a.published_at, a.date_basis,
            a.featured, $category AS category, $region AS region, $score AS importance, s.terms_url,
            CASE WHEN s.reuse_policy = 'media' THEN a.image_url END AS image_url,
            CASE WHEN s.reuse_policy = 'media' THEN a.image_alt ELSE '' END AS image_alt,
            ROW_NUMBER() OVER (PARTITION BY a.story_key ORDER BY $representative) AS representative,
            COUNT(*) OVER (PARTITION BY a.story_key) AS coverage
        $publishers WHERE $where
    ) grouped WHERE representative = 1 ORDER BY $order LIMIT $limit OFFSET $offset");
    $query->execute($params);
    return ['stories' => $query->fetchAll(PDO::FETCH_ASSOC), 'total' => $total, 'page' => $page, 'last' => $lastPage, 'mode' => 'database'];
}

function mn_preview_news(array $filters): array
{
    $records = json_decode(file_get_contents(__DIR__ . '/../config/industry-news-preview.json'), true, 32, JSON_THROW_ON_ERROR);
    $results = [];
    foreach ($records as $record) {
        if (($filters['category'] !== '' && $record['category'] !== $filters['category'])
            || ($filters['region'] !== '' && $record['region'] !== $filters['region'])) {
            continue;
        }
        $matched = true;
        $haystack = mb_strtolower($record['title'] . ' ' . $record['publisher'] . ' ' . $record['summary']);
        foreach (mn_search_terms($filters['q']) as $term) {
            if (!str_contains($haystack, $term)) {
                $matched = false;
                break;
            }
        }
        if ($matched) {
            $results[] = $record + ['featured' => 0, 'coverage' => 1, 'image_url' => null, 'image_alt' => ''];
        }
    }
    usort($results, static fn(array $a, array $b): int => $filters['sort'] === 'latest'
        ? [$b['published_at'], $b['importance']] <=> [$a['published_at'], $a['importance']]
        : [$b['importance'], $b['published_at']] <=> [$a['importance'], $a['published_at']]);
    return ['stories' => array_slice($results, 0, MN_PER_PAGE), 'total' => count($results), 'page' => 1, 'last' => 1, 'mode' => 'local'];
}

function mn_dashboard(array $filters): array
{
    try {
        return mn_public_news(cms_db(), $filters);
    } catch (RuntimeException) {
        if (mn_local_http()) {
            try {
                return mn_preview_news($filters);
            } catch (JsonException|TypeError) {
                error_log('YMR Industry News: local preview not available.');
            }
        }
        error_log('YMR Industry News: public database unavailable.');
        return ['stories' => [], 'total' => 0, 'page' => 1, 'last' => 1, 'mode' => 'unavailable'];
    }
}
