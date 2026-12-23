<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/cms-content.php';

const NR_COMPANY_CATEGORIES = ['whats-new', 'in-action', 'events-partnerships', 'milestones', 'case-studies'];
const NR_PUBLIC_ARTICLE = "(a.status IN ('published', 'scheduled') AND a.published_at <= CURRENT_TIMESTAMP)";

function nr_categories(): array
{
    $placeholders = implode(', ', array_fill(0, count(NR_COMPANY_CATEGORIES), '?'));
    $statement = cms_db()->prepare(
        "SELECT slug, name
         FROM cms_categories
         WHERE is_active = 1 AND slug IN ($placeholders)
         ORDER BY display_order, id"
    );
    $statement->execute(NR_COMPANY_CATEGORIES);
    return $statement->fetchAll(PDO::FETCH_KEY_PAIR);
}

function nr_demo_enabled(): bool
{
    // Preview is off unless the local environment opts in to both flags.
    if (getenv('YMR_LOCAL_DEV') !== '1' || getenv('YMR_NEWS_DEMO') !== '1') {
        return false;
    }

    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && preg_match('/\A(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?\z/', $host) === 1;
}

function nr_query_articles(?string $slug = null): PDOStatement
{
    $parameters = NR_COMPANY_CATEGORIES;
    $categories = implode(', ', array_fill(0, count($parameters), '?'));
    $visibility = NR_PUBLIC_ARTICLE;

    if (nr_demo_enabled()) {
        // The old fixture supplies only the allowlisted slugs. All displayed fields come from MySQL.
        $samples = require __DIR__ . '/../config/newsroom-content.php';
        $demoSlugs = array_column(array_filter($samples, static fn(array $sample): bool => $sample['status'] === 'demo'), 'slug');
        if ($demoSlugs) {
            $drafts = implode(', ', array_fill(0, count($demoSlugs), '?'));
            $visibility .= " OR (a.status = 'draft' AND a.slug IN ($drafts))";
            $parameters = array_merge($parameters, $demoSlugs);
        }
    }

    $content = $slug === null ? '' : ', a.content';
    $lookup = '';
    if ($slug !== null) {
        $lookup = 'AND a.slug = ?';
        $parameters[] = $slug;
    }

    $statement = cms_db()->prepare(
        "SELECT a.slug, a.title, a.summary, a.status, a.published_at,
                a.is_featured AS featured, a.display_order,
                c.slug AS category, c.name AS category_name, m.file_path, m.alt_text AS alt, m.variants
                $content
         FROM cms_articles AS a
         INNER JOIN cms_categories AS c ON c.id = a.category_id
         LEFT JOIN cms_media AS m ON m.id = a.featured_image_id
         WHERE c.is_active = 1 AND c.slug IN ($categories)
           AND ($visibility)
           $lookup
         ORDER BY a.display_order, a.published_at DESC, a.id"
    );
    $statement->execute($parameters);
    return $statement;
}

function nr_articles(): array
{
    $articles = nr_query_articles()->fetchAll();
    foreach ($articles as $index => $article) {
        if ($article['featured']) {
            if ($index > 0) {
                array_unshift($articles, array_splice($articles, $index, 1)[0]);
            }
            break;
        }
    }
    return $articles;
}

function nr_find(string $slug): ?array
{
    if (strlen($slug) > 191 || preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug) !== 1) {
        return null;
    }

    $article = nr_query_articles($slug)->fetch();
    if (!$article) {
        return null;
    }

    $parts = json_decode($article['content'], true);
    $article['body'] = is_array($parts) && array_is_list($parts)
        ? array_values(array_filter($parts, 'is_array'))
        : [['text' => $article['content']]];
    return $article;
}

function nr_h($value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function nr_image(array $article, string $variant = ''): string
{
    $variants = json_decode($article['variants'] ?? '', true);
    return cms_image_path($variants[$variant] ?? '')
        ?? cms_image_path($article['file_path'] ?? '') ?? CMS_IMAGE_FALLBACK;
}

function nr_date(array $article): string
{
    if ($article['status'] === 'draft') {
        return 'Illustrative draft';
    }
    return date('j M Y', strtotime($article['published_at']));
}

function nr_link(array $article): string
{
    return 'article.php?slug=' . rawurlencode($article['slug']);
}

function nr_json($value): string
{
    return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?: 'null';
}
