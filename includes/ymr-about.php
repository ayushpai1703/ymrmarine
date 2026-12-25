<?php
require_once __DIR__ . '/ymr-site.php';

// Use the existing read helper only. Public visits never initialise or seed a table.
function ymr_about_data(PDO $db): array
{
    $data = ['page'=>[], 'overview'=>[], 'team'=>[], 'why'=>[]];
    $queries = [
        'overview'=>'SELECT * FROM about WHERE id = 1',
        'team'=>'SELECT name, role, bio, photo, avatar_initials FROM team WHERE is_active = 1 ORDER BY sort_order, id',
        'why'=>'SELECT title, body FROM why_us WHERE is_active = 1 ORDER BY sort_order, id',
    ];
    foreach ($queries as $key=>$sql) {
        try {
            $rows = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
            $data[$key] = $key === 'overview' ? ($rows[0] ?? []) : $rows;
        } catch (PDOException $error) {
            error_log('About page read failed for ' . $key . ' (' . $error->getCode() . ')');
        }
    }
    $helper = __DIR__ . '/page_helpers.php';
    if (is_file($helper)) {
        require_once $helper;
        try {
            $page = getPageContent($db, 'about');
            if (is_array($page)) $data['page'] = $page;
        } catch (PDOException $error) {
            error_log('About static page read failed (' . $error->getCode() . ')');
        }
    }
    return $data;
}

function ymr_about_text(array $row, string $key, string $default = ''): string
{
    $text = trim((string)($row[$key] ?? ''));
    return $text === '' ? $default : $text;
}

function ymr_about_image(?string $path, string $default = ''): string
{
    $path = trim((string)$path);
    if (str_starts_with($path, 'https://') && filter_var($path, FILTER_VALIDATE_URL)) return $path;
    $path = ltrim($path, '/');
    if (preg_match('~\Aassets/(?:images|uploads)/(?:[a-zA-Z0-9_ -]+/)*[a-zA-Z0-9_. -]+\.(?:png|jpe?g|webp|gif|avif)\z~i', $path)
        && is_file(dirname(__DIR__) . '/' . $path)) return $path;
    return $default;
}
