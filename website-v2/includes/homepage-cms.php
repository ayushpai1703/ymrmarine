<?php

require_once __DIR__ . '/newsroom-repository.php';

const HP_SECTIONS = [
    'slideshow' => ['label' => 'Homepage Slideshow', 'flag' => 'show_on_homepage', 'position' => 'homepage_position', 'anchor' => 'news-hero'],
    'in-action' => ['label' => 'YMR in Action', 'flag' => 'show_in_action', 'position' => 'in_action_position', 'anchor' => 'ymr-in-action'],
];

function hp_order(array $section, bool $chronologicalFallback = false): string
{
    $position = $section['position'];
    $rank = $chronologicalFallback ? "CASE WHEN a.{$section['flag']} = 1 THEN a.$position END" : "a.$position";
    $display = $chronologicalFallback ? "CASE WHEN a.{$section['flag']} = 1 THEN a.display_order END" : 'a.display_order';
    // Existing editor selections retain their article order until explicitly arranged.
    return "($rank) IS NULL, $rank, $display, a.published_at DESC, a.id";
}

function hp_stories(string $sectionKey): array
{
    $section = HP_SECTIONS[$sectionKey];
    $flag = $section['flag'];
    $categories = implode(', ', array_fill(0, count(NR_COMPANY_CATEGORIES), '?'));
    $visibility = NR_PUBLIC_ARTICLE;
    $inAction = $sectionKey === 'in-action';
    $selection = $inAction
        ? "(a.$flag = 1 OR NOT EXISTS (SELECT 1 FROM cms_articles WHERE $flag = 1))"
        : "a.$flag = 1";
    $order = hp_order($section, $inAction);
    $limit = $inAction ? ' LIMIT 3' : '';
    try {
        $query = cms_db()->prepare(
            "SELECT a.slug, a.title, a.summary, a.published_at, a.status, c.name AS category_name,
                    m.file_path, m.alt_text AS alt, m.variants
             FROM cms_articles a
             JOIN cms_categories c ON c.id = a.category_id
             LEFT JOIN cms_media m ON m.id = a.featured_image_id AND m.deleted_at IS NULL
             WHERE $selection AND $visibility AND c.is_active = 1 AND c.slug IN ($categories)
             ORDER BY $order$limit"
        );
        $query->execute(NR_COMPANY_CATEGORIES);
        return $query->fetchAll();
    } catch (RuntimeException) {
        error_log('YMR CMS homepage stories are temporarily unavailable.');
        return [];
    }
}

function hp_action_cards(string $base): array
{
    $cards = [];
    $titles = [];
    foreach (hp_stories('in-action') as $story) {
        $image = nr_image($story, $cards ? 'listing' : 'hero');
        $cards[] = [
            'title' => $story['title'],
            'summary' => $story['summary'],
            'category' => $story['category_name'],
            'image' => $base . $image,
            'alt' => $image === CMS_IMAGE_FALLBACK && $story['file_path'] !== $image ? '' : $story['alt'],
            'url' => $base . nr_link($story),
            'label' => 'Read full story',
        ];
        $titles[mb_strtolower(trim($story['title']))] = true;
    }
    if (count($cards) === 3) return $cards;

    foreach (require __DIR__ . '/../config/field-operations.php' as $preview) {
        if (isset($titles[mb_strtolower(trim($preview['title']))])) continue;
        $image = cms_image_path($preview['image']) ?? CMS_IMAGE_FALLBACK;
        $cards[] = [
            'title' => $preview['title'],
            'summary' => $preview['description'],
            'category' => str_contains($preview['category'], 'ILLUSTRATIVE PREVIEW')
                ? $preview['category'] : $preview['category'] . ' · ILLUSTRATIVE PREVIEW',
            'image' => $base . $image,
            'alt' => $image === CMS_IMAGE_FALLBACK ? '' : $preview['image_alt'],
            'url' => $base . $preview['link'],
            'label' => $preview['link_label'],
        ];
        if (count($cards) === 3) break;
    }
    return $cards;
}
