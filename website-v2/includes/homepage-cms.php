<?php

require_once __DIR__ . '/newsroom-repository.php';

const HP_SECTIONS = [
    'slideshow' => ['label' => 'Homepage Slideshow', 'flag' => 'show_on_homepage', 'position' => 'homepage_position', 'anchor' => 'news-hero'],
    'in-action' => ['label' => 'YMR in Action', 'flag' => 'show_in_action', 'position' => 'in_action_position', 'anchor' => 'ymr-in-action'],
];

function hp_order(array $section): string
{
    $position = $section['position'];
    // Existing editor selections retain their article order until explicitly arranged.
    return "a.$position IS NULL, a.$position, a.display_order, a.published_at DESC, a.id";
}

function hp_stories(string $sectionKey): array
{
    $section = HP_SECTIONS[$sectionKey];
    $flag = $section['flag'];
    $categories = implode(', ', array_fill(0, count(NR_COMPANY_CATEGORIES), '?'));
    $visibility = NR_PUBLIC_ARTICLE;
    $order = hp_order($section);
    $limit = $sectionKey === 'in-action' ? ' LIMIT 3' : '';
    try {
        $query = cms_db()->prepare(
            "SELECT a.slug, a.title, a.summary, a.published_at, a.status, c.name AS category_name,
                    m.file_path, m.alt_text AS alt, m.variants
             FROM cms_articles a
             JOIN cms_categories c ON c.id = a.category_id
             LEFT JOIN cms_media m ON m.id = a.featured_image_id AND m.deleted_at IS NULL
             WHERE a.$flag = 1 AND $visibility AND c.is_active = 1 AND c.slug IN ($categories)
             ORDER BY $order$limit"
        );
        $query->execute(NR_COMPANY_CATEGORIES);
        return $query->fetchAll();
    } catch (RuntimeException) {
        error_log('YMR CMS homepage stories are temporarily unavailable.');
        return [];
    }
}
