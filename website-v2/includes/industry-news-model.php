<?php

const MN_CATEGORIES = [
    'shipping' => 'Shipping & fleet',
    'markets' => 'Freight & markets',
    'fuels' => 'Bunkering & fuels',
    'ports' => 'Ports & logistics',
    'regulation' => 'Regulation & compliance',
    'safety' => 'Safety & classification',
    'insurance' => 'Insurance & P&I',
    'climate' => 'Decarbonisation',
];
const MN_REGIONS = [
    'global' => 'Global', 'india' => 'India', 'asia-pacific' => 'Asia-Pacific',
    'europe' => 'Europe', 'middle-east' => 'Middle East', 'africa' => 'Africa', 'americas' => 'Americas',
];
const MN_SOURCE_GROUPS = [
    'trade-press' => 'Maritime trade press', 'markets' => 'Freight & business', 'fuels' => 'Bunkering & fuels',
    'ports' => 'Ports & logistics', 'authorities' => 'Authorities & regulators', 'classification' => 'Classification societies',
    'insurance' => 'Insurers & P&I', 'climate' => 'Decarbonisation', 'carriers' => 'Shipping companies',
    'associations' => 'Industry associations',
];
const MN_POLICIES = ['headlines' => 'Headlines and links', 'excerpt' => 'Licensed text excerpts', 'media' => 'Licensed excerpts and images'];
const MN_STATES = ['candidate' => 'Candidate', 'active' => 'Active', 'paused' => 'Paused'];
const MN_ARTICLE_STATES = ['pending' => 'Pending review', 'public' => 'Public', 'hidden' => 'Hidden'];
const MN_FORMATS = ['xml' => 'RSS or Atom', 'json-feed' => 'JSON Feed', 'json-api' => 'Mapped JSON API'];
const MN_DATE_BASES = ['published' => 'Publication date', 'updated' => 'Publisher update date'];
const MN_VISUALS = [
    'shipping' => 'assets/images/hero.jpg',
    'markets' => 'assets/images/about/containers.jpg',
    'fuels' => 'assets/images/bunkersurvey.jpg',
    'ports' => 'assets/images/cargo/hero.jpg',
    'regulation' => 'assets/images/inspection/port.jpg',
    'safety' => 'assets/images/prepurchase.jpg',
    'insurance' => 'assets/images/operations/vessel-inspection.jpg',
    'climate' => 'assets/images/about/harbour.jpg',
];

function mn_h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function mn_https(string $url): bool
{
    if (strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }
    $parts = parse_url($url);
    $host = strtolower($parts['host'] ?? '');
    return strtolower($parts['scheme'] ?? '') === 'https' && strlen($host) <= 253
        && !isset($parts['user']) && !isset($parts['pass']) && (!isset($parts['port']) || $parts['port'] === 443)
        && preg_match('/\A(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z][a-z0-9-]*\z/i', $host) === 1;
}

function mn_url(string $value, string $base = ''): ?string
{
    $value = trim($value);
    if ($value === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $value)) {
        return null;
    }
    if (!preg_match('/^[a-z][a-z0-9+.\-]*:/i', $value) && mn_https($base)) {
        $origin = 'https://' . parse_url($base, PHP_URL_HOST);
        $basePath = parse_url($base, PHP_URL_PATH) ?: '/';
        if (str_starts_with($value, '//')) {
            $value = 'https:' . $value;
        } elseif ($value[0] === '?' || $value[0] === '#') {
            $value = $origin . $basePath . $value;
        } else {
            $value = $origin . ($value[0] === '/' ? '' : substr($basePath, 0, strrpos($basePath, '/') + 1)) . $value;
        }
    }
    return mn_https($value) ? $value : null;
}

function mn_canonical(string $url): string
{
    $parts = parse_url($url);
    $path = [];
    foreach (explode('/', $parts['path'] ?? '/') as $piece) {
        if ($piece === '..') {
            array_pop($path);
        } elseif ($piece !== '.') {
            $path[] = $piece;
        }
    }
    $query = [];
    foreach (explode('&', $parts['query'] ?? '') as $part) {
        $key = strtolower(urldecode(explode('=', $part, 2)[0]));
        if ($key !== '' && !str_starts_with($key, 'utm_') && !in_array($key, ['fbclid', 'gclid', 'mc_cid', 'mc_eid'], true)) {
            $query[] = $part;
        }
    }
    sort($query);
    return 'https://' . strtolower($parts['host']) . (rtrim(implode('/', $path), '/') ?: '/') . ($query ? '?' . implode('&', $query) : '');
}

function mn_pick_features(array $stories): array
{
    $selected = [];
    $publishers = [];
    foreach ($stories as $index => $story) {
        if ($story['featured']) {
            $selected[$index] = $story;
            $publishers[$story['publisher']] = true;
            if (count($selected) === 3) {
                return $selected;
            }
        }
    }
    if (!$selected && count($stories) < 4) {
        return [];
    }
    foreach ($stories as $index => $story) {
        if (!isset($publishers[$story['publisher']])) {
            $selected[$index] = $story;
            $publishers[$story['publisher']] = true;
            if (count($selected) === 3) {
                break;
            }
        }
    }
    return $selected;
}

function mn_text(mixed $value, int $limit): string
{
    if (!is_string($value)) {
        return '';
    }
    $text = preg_replace('~<(script|style)\b[^>]*>.*?</\1\s*>~is', ' ', $value) ?? '';
    $text = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '</p>', '</li>'], ' ', $text)), ENT_QUOTES | ENT_HTML5 | ENT_SUBSTITUTE, 'UTF-8');
    $text = trim(preg_replace('/[\s\p{C}]+/u', ' ', $text) ?? '');
    if (mb_strlen($text, 'UTF-8') <= $limit) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $limit - 1, 'UTF-8')) . '…';
}

function mn_local_http(): bool
{
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && preg_match('/\A(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?\z/i', $_SERVER['HTTP_HOST'] ?? '') === 1;
}
