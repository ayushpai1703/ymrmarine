<?php

require_once __DIR__ . '/auth.php';
// Account pages do not require the article content renderer.

const CMS_STATUSES = ['draft' => 'Draft', 'published' => 'Published', 'scheduled' => 'Scheduled', 'archived' => 'Archived'];
const CMS_PAGE_SIZES = [10, 25, 50, 100];

function cms_settings(): array
{
    static $settings;
    return $settings ??= array_replace([
        'display_name' => 'Website CMS', 'default_author' => '', 'default_category' => '',
        'articles_per_page' => '25', 'upload_mb' => '10', 'timezone' => 'Asia/Kolkata', 'autosave_seconds' => '30',
    ], cms_db()->query('SELECT setting_key, setting_value FROM cms_settings')->fetchAll(PDO::FETCH_KEY_PAIR));
}

function cms_e(mixed $value): string
{
    return adm_escape((string) $value);
}

function cms_input(string $key, array $source = []): string
{
    return is_string($source[$key] ?? null) ? trim($source[$key]) : '';
}

function cms_id(mixed $value): int
{
    return is_scalar($value) && ctype_digit((string) $value) ? (int) $value : 0;
}

function cms_date_input(string $value, string $format = 'Y-m-d\TH:i'): ?DateTimeImmutable
{
    $local = DateTimeImmutable::createFromFormat('!' . $format, $value, new DateTimeZone(cms_settings()['timezone']));
    return $local && $local->format($format) === $value ? $local->setTimezone(new DateTimeZone('Asia/Kolkata')) : null;
}

function cms_display_time(?string $value, string $format = 'j M Y, H:i'): string
{
    return $value === null ? '—' : (new DateTimeImmutable($value, new DateTimeZone('Asia/Kolkata')))
        ->setTimezone(new DateTimeZone(cms_settings()['timezone']))->format($format);
}

function cms_paging(int $total, int $size): array
{
    $last = max(1, (int) ceil($total / $size));
    $page = min($last, max(1, cms_id($_GET['page'] ?? null)));
    return [$page, $last, ($page - 1) * $size];
}

function cms_query_link(array $changes): string
{
    return '?' . http_build_query(array_replace($_GET, $changes));
}

function cms_pager(int $page, int $last, int $total): void
{
    echo '<nav class="work-pager" aria-label="Pagination"><span>' . $total . ' results · Page ' . $page . ' of ' . $last . '</span>';
    if ($page > 1) echo '<a class="work-btn" href="' . cms_e(cms_query_link(['page' => $page - 1])) . '">Previous</a>';
    if ($page < $last) echo '<a class="work-btn" href="' . cms_e(cms_query_link(['page' => $page + 1])) . '">Next</a>';
    echo '</nav>';
}

function cms_flash(string $message, bool $error = false): void
{
    $_SESSION['cms_flash'] = [$message, $error];
}

function cms_notice(): void
{
    if (!isset($_SESSION['cms_flash'])) return;
    [$message, $error] = $_SESSION['cms_flash'];
    unset($_SESSION['cms_flash']);
    echo '<p class="work-toast' . ($error ? ' is-error' : '') . '" role="' . ($error ? 'alert' : 'status') . '">' . cms_e($message) . '</p>';
}

function cms_csrf_field(): void
{
    echo '<input type="hidden" name="csrf" value="' . cms_e(adm_token()) . '">';
}

function cms_begin_page(string $title, array $user, bool $richEditor = false): void
{
    define('YMR_PREVIEW_PAGE', true);
    require __DIR__ . '/admin_header.php';
    echo '<main class="cms-main work-page" id="cms-main">';
    cms_notice();
}

function cms_end_page(): void
{
    echo '</main>';
    // The shared footer guards direct requests using this local variable.
    $user = true;
    require __DIR__ . '/admin_footer.php';
}

function cms_transaction(callable $operation): mixed
{
    $db = cms_db();
    $db->beginTransaction();
    try {
        $result = $operation($db);
        $db->commit();
        return $result;
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}

function cms_upload_limit(): int
{
    $limit = (int) cms_settings()['upload_mb'] * 1048576;
    return min($limit, cms_server_upload_limit());
}

function cms_server_upload_limit(): int
{
    $limit = 50 * 1048576;
    foreach (['upload_max_filesize', 'post_max_size'] as $option) {
        $raw = trim((string) ini_get($option));
        if ($raw === '' || (int) $raw <= 0) continue;
        $unit = strtolower(substr($raw, -1));
        $bytes = (int) $raw * (['k' => 1024, 'm' => 1048576, 'g' => 1073741824][$unit] ?? 1);
        $limit = min($limit, $bytes);
    }
    return $limit;
}
