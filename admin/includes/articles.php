<?php

require_once __DIR__ . '/workflow.php';

const CMS_EFFECTIVE_STATUS = "CASE WHEN a.status = 'scheduled' AND a.published_at <= CURRENT_TIMESTAMP THEN 'published' ELSE a.status END";
const CMS_ARTICLE_FIELDS = ['title', 'slug', 'summary', 'content', 'category_id', 'featured_image_id', 'author_name',
    'status', 'published_at', 'is_featured', 'show_on_homepage', 'show_in_action', 'display_order', 'source_name', 'source_url'];

function cms_article(PDO $db, int $id, array $user, bool $lock = false): array
{
    $query = $db->prepare('SELECT a.*, c.name AS category_name, m.file_path, m.alt_text FROM cms_articles a
        JOIN cms_categories c ON c.id = a.category_id LEFT JOIN cms_media m ON m.id = a.featured_image_id
        WHERE a.id = ?' . ($lock ? ' FOR UPDATE' : ''));
    $query->execute([$id]);
    $row = $query->fetch();
    if (!$row || (!adm_can($user, 'publish') && ($row['status'] !== 'draft' || (int) $row['owner_id'] !== (int) $user['id']))) {
        throw new DomainException('This article is unavailable for your account.');
    }
    return $row;
}

function cms_slug(PDO $db, string $value, int $id): string
{
    $root = substr(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($value)), '-'), 0, 170);
    $root = rtrim($root, '-') ?: 'article';
    $query = $db->prepare('SELECT 1 FROM cms_articles WHERE slug = ? AND id <> ?');
    for ($index = 1; ; $index++) {
        $slug = $root . ($index === 1 ? '' : '-' . $index);
        $query->execute([$slug, $id]);
        if (!$query->fetchColumn()) return $slug;
    }
}

function cms_article_media(PDO $db, ?int $id, array $paths): void
{
    $paths = array_values(array_unique($paths));
    sort($paths);
    $media = $db->prepare('SELECT id FROM cms_media WHERE deleted_at IS NULL AND file_path = ? FOR UPDATE');
    foreach ($paths as $path) {
        $media->execute([$path]);
        if (!$media->fetchColumn()) throw new DomainException('Select article images from the Media Library.');
    }
    if ($id) {
        $media = $db->prepare('SELECT id FROM cms_media WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
        $media->execute([$id]);
        if (!$media->fetchColumn()) throw new DomainException('The featured image is unavailable.');
    }
}

function cms_article_fields(PDO $db, array $input, array $user, array $previous, string $intent): array
{
    $title = cms_input('title', $input);
    $summary = cms_input('summary', $input);
    $author = cms_input('author_name', $input);
    $source = cms_input('source_name', $input);
    $url = cms_input('source_url', $input);
    $category = cms_id($input['category_id'] ?? null);
    $featuredImage = cms_id($input['featured_image_id'] ?? null) ?: null;
    $content = cms_input('content', $input);
    if ($title === '' || mb_strlen($title) > 255 || mb_strlen($summary) > 500 || mb_strlen($author) > 191
        || mb_strlen($source) > 255 || strlen($url) > 2048 || strlen($content) > 250000) {
        throw new DomainException('Enter a title and stay within the field lengths shown.');
    }
    if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true))) {
        throw new DomainException('Use a valid HTTP or HTTPS source URL.');
    }
    $check = $db->prepare('SELECT id FROM cms_categories WHERE id = ? AND is_active = 1');
    $check->execute([$category]);
    if (!$check->fetchColumn()) throw new DomainException('Select an active category.');
    $paths = [];
    $html = cms_rich_html($content, $paths);
    cms_article_media($db, $featuredImage, $paths);

    $status = $previous['status'] ?? 'draft';
    $published = $previous['published_at'] ?? null;
    $publisher = adm_can($user, 'publish');
    if (!$publisher && !in_array($intent, ['save', 'draft', 'autosave', 'preview'], true)) {
        throw new DomainException('Your role can only save drafts.');
    }
    if ($status === 'archived' && in_array($intent, ['draft', 'publish', 'schedule'], true)) {
        throw new DomainException('Restore the archived article as a draft from All Articles first.');
    }
    if ($intent === 'draft') {
        $status = 'draft';
        $published = null;
    } elseif ($intent === 'publish') {
        $status = 'published';
        $published = $db->query('SELECT CURRENT_TIMESTAMP')->fetchColumn();
    } elseif ($intent === 'schedule') {
        $date = cms_date_input(cms_input('published_at', $input));
        if (!$date || $date->getTimestamp() <= time()) throw new DomainException('Choose a future publication time.');
        $status = 'scheduled';
        $published = $date->format('Y-m-d H:i:s');
    }
    if (!in_array($intent, ['autosave', 'preview'], true) && in_array($status, ['published', 'scheduled'], true)
        && ($summary === '' || (trim(html_entity_decode(strip_tags($html))) === '' && !$paths))) {
        throw new DomainException('Add a summary and article content before publishing or scheduling.');
    }
    return [
        'title' => $title, 'slug' => cms_slug($db, cms_input('slug', $input) ?: $title, (int) ($previous['id'] ?? 0)),
        'summary' => $summary, 'content' => json_encode(['format' => 'html', 'html' => $html], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        'category_id' => $category, 'featured_image_id' => $featuredImage, 'author_name' => $author,
        'status' => $status, 'published_at' => $published,
        'is_featured' => $publisher ? (int) isset($input['is_featured']) : (int) ($previous['is_featured'] ?? 0),
        'show_on_homepage' => $publisher ? (int) isset($input['show_on_homepage']) : (int) ($previous['show_on_homepage'] ?? 0),
        'show_in_action' => $publisher ? (int) isset($input['show_in_action']) : (int) ($previous['show_in_action'] ?? 0),
        'display_order' => $publisher ? min(100000, cms_id($input['display_order'] ?? null)) : (int) ($previous['display_order'] ?? 0),
        'source_name' => $source ?: null, 'source_url' => $url ?: null,
    ];
}

function cms_article_revision(PDO $db, array $article, array $user): void
{
    $snapshot = array_intersect_key($article, array_flip(CMS_ARTICLE_FIELDS));
    $db->prepare('INSERT INTO cms_article_revisions (article_id, modified_by, snapshot) VALUES (?, ?, ?)')
        ->execute([$article['id'], $user['id'], json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
}

function cms_article_write(PDO $db, array $fields, array $previous, array $user, string $action): int
{
    if ($previous) {
        cms_article_revision($db, $previous, $user);
        $id = (int) $previous['id'];
        if (isset($fields['show_on_homepage']) && !$fields['show_on_homepage']) $fields['homepage_position'] = null;
        if (isset($fields['show_in_action']) && !$fields['show_in_action']) $fields['in_action_position'] = null;
        $assignments = implode(', ', array_map(static fn(string $field): string => "$field = ?", array_keys($fields)));
        $db->prepare("UPDATE cms_articles SET $assignments, edit_version = edit_version + 1 WHERE id = ?")
            ->execute([...array_values($fields), $id]);
        $db->prepare('DELETE FROM cms_article_autosaves WHERE article_id = ? AND user_id = ?')->execute([$id, $user['id']]);
    } else {
        $keys = implode(', ', array_keys($fields));
        $parameters = implode(', ', array_fill(0, count($fields) + 1, '?'));
        $db->prepare("INSERT INTO cms_articles ($keys, owner_id) VALUES ($parameters)")->execute([...array_values($fields), $user['id']]);
        $id = (int) $db->lastInsertId();
    }
    adm_log($db, (int) $user['id'], $action, 'article', $id);
    return $id;
}

function cms_article_save(int $id, array $input, array $user, string $intent): array
{
    return cms_transaction(function (PDO $db) use ($id, $input, $user, $intent): array {
        $previous = $id ? cms_article($db, $id, $user, true) : [];
        $version = (int) ($previous['edit_version'] ?? 0);
        if ($version !== cms_id($input['version'] ?? null)) {
            throw new DomainException('This article changed in another tab. Reload before saving.');
        }
        $fields = cms_article_fields($db, $input, $user, $previous, $intent);
        if ($id && in_array($intent, ['autosave', 'preview'], true)) {
            $db->prepare('INSERT INTO cms_article_autosaves (article_id, user_id, base_version, snapshot) VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE base_version = VALUES(base_version), snapshot = VALUES(snapshot)')
                ->execute([$id, $user['id'], $version, json_encode($fields, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
            return [$id, $version];
        }
        $action = match ($intent) {
            'publish' => 'article_published', 'schedule' => 'article_scheduled',
            'draft' => $previous && in_array($previous['status'], ['published', 'scheduled'], true) ? 'article_unpublished' : 'article_updated',
            default => $id ? 'article_updated' : 'article_created',
        };
        $id = cms_article_write($db, $fields, $previous, $user, $action);
        return [$id, $version + 1];
    });
}

function cms_article_action(array $ids, array $user, string $action): ?int
{
    if ($action !== 'duplicate' && !adm_can($user, 'publish')) throw new DomainException('This action requires publishing permission.');
    sort($ids);
    return cms_transaction(function (PDO $db) use ($ids, $user, $action): ?int {
        foreach ($ids as $id) {
            $previous = cms_article($db, $id, $user, true);
            if ($action === 'duplicate') {
                $fields = array_intersect_key($previous, array_flip(CMS_ARTICLE_FIELDS));
                $fields['slug'] = cms_slug($db, $previous['slug'] . '-copy', 0);
                $fields['title'] = mb_substr($previous['title'], 0, 248) . ' (copy)';
                $fields['status'] = 'draft';
                $fields['published_at'] = null;
                $fields['is_featured'] = $fields['show_on_homepage'] = $fields['show_in_action'] = 0;
                return cms_article_write($db, $fields, [], $user, 'article_duplicated');
            }
            $html = $action === 'publish' ? cms_article_html($previous['content']) : '';
            if ($action === 'publish' && ($previous['status'] === 'archived' || $previous['summary'] === ''
                || (trim(html_entity_decode(strip_tags($html))) === '' && !str_contains($html, '<img ')))) {
                throw new DomainException('Restore archived articles as drafts and complete their summary and content before publishing.');
            }
            $status = match ($action) {
                'publish' => 'published', 'archive' => 'archived', 'unpublish', 'restore' => 'draft',
                default => throw new DomainException('Unknown article action.'),
            };
            if (($action === 'restore') !== ($previous['status'] === 'archived' && $status === 'draft')) {
                throw new DomainException('Only archived articles can be restored.');
            }
            $date = $action === 'publish' ? $db->query('SELECT CURRENT_TIMESTAMP')->fetchColumn()
                : ($status === 'archived' ? $previous['published_at'] : null);
            $event = match ($action) {
                'publish' => 'article_published', 'archive' => 'article_archived',
                'restore' => 'article_restored', default => 'article_unpublished',
            };
            cms_article_write($db, ['status' => $status, 'published_at' => $date], $previous, $user, $event);
        }
        return null;
    });
}
