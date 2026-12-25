<?php

require_once dirname(__DIR__) . '/workflow.php';
$feedRoot = null;
foreach ([dirname(__DIR__, 3) . '/includes', dirname(__DIR__, 3) . '/website-v2/includes'] as $candidate) {
    if (is_file($candidate . '/industry-news-feeds.php') && is_file($candidate . '/industry-news-model.php')) {
        $feedRoot = $candidate;
        break;
    }
}
if ($feedRoot === null) {
    adm_abort(503, 'Maritime Industry News needs industry-news-feeds.php and industry-news-model.php together in includes or website-v2/includes.');
}
require_once $feedRoot . '/industry-news-model.php';
require_once $feedRoot . '/industry-news-feeds.php';

const MN_TOPIC_SIGNALS = [
    'markets' => 'freight rates?|spot rates?|baltic dry index|charter rates?|dry bulk market|container rates?|freight market|financial results|quarterly earnings',
    'fuels' => 'bunker(?:ing|s)?|marine fuels?|fuel oil|vlsfo|ship refuelling|methanol bunkering|ammonia bunkering',
    'ports' => 'ports?|terminals?|canal|berths?|quays?|harbou?rs?|port congestion|stevedoring',
    'regulation' => 'regulations?|regulatory|final rule|proposed rule|rulemaking|circulars?|sanctions?|imo|solas|marpol|fueleu|eu ets|coast guard notice',
    'safety' => 'casualt(?:y|ies)|collisions?|groundings?|fires?|class(?:ification)? society|seafarer safety|ship safety|marine safety|safety framework|rescues?|investigations?|cybersecurity',
    'insurance' => 'insurance|insurers?|p&i|mutual club|war risk|claims?|premiums?',
    'climate' => 'decarboni[sz]ation|emissions?|net zero|greenhouse gas|shore power|biofuel|carbon intensity|alternative fuels?|green corridors?|clean shipping|electric (?:fast )?ferr(?:y|ies)',
    'shipping' => 'shipping|vessels?|ships?|fleet|shipowners?|shipyards?|container ?ships?|tankers?|bulk carriers?|seafarers?|maritime',
];
const MN_REGION_SIGNALS = [
    'india' => 'india|indian|mumbai|chennai|mundra|kolkata|kochi|ennore|paradip|visakhapatnam|vizhinjam|pib',
    'middle-east' => 'middle east|red sea|suez|persian gulf|united arab emirates|dubai|fujairah|oman|yemen|qatar|saudi arabia|hormuz',
    'africa' => 'africa|african|durban|cape town|nigeria|mombasa|tanzania|morocco|namibia|angola|lagos',
    'americas' => 'americas|united states|u\.s\.|canad(?:a|ian)|panama|brazil|mexico|argentina|los angeles|long beach|houston|gulf of mexico',
    'europe' => 'europe(?:an)?|rotterdam|antwerp|hamburg|norway|mediterranean|baltic sea|uk|united kingdom|britain|black sea',
    'asia-pacific' => 'asia(?:-pacific)?|china|singapore|sri lanka|bangladesh|australia|japan|korea|malaysia|indonesia|philippines|hong kong|oceania|new zealand|taiwan',
];
const MN_IMPACT_SIGNALS = [
    32 => 'fatal(?:ity|ities)?|sank|sinking|port closure|canal closure|blockade|evacuation|oil spill|distress',
    25 => 'suspends?|strike|sanctions?|mandatory|final rule|collision|grounding|new regulation|security alert',
    16 => 'shortage|port congestion|disruption|rises?|surge|falls?|capacity|deadline|compliance|investigation',
    8 => 'decarboni[sz]ation|investment|charter|bunkering|shipbuilding|freight rates?|advisory|emissions?',
];

function mn_matches(string $text, string $pattern): int
{
    return preg_match_all('~(?<![\pL\pN])(?:' . $pattern . ')(?![\pL\pN])~iu', $text);
}

function mn_classify(string $title, string $summary, array $source): array
{
    $category = $source['default_category'];
    $best = 0;
    foreach (MN_TOPIC_SIGNALS as $key => $signal) {
        $score = 3 * mn_matches($title, $signal) + min(3, mn_matches($summary, $signal)) + ($key === $category ? 1 : 0);
        // Generic shipping words should defer to a specific issue in the headline.
        if ($key === 'shipping') {
            $score = min(2, $score);
        }
        if ($score > $best) {
            $best = $score;
            $selected = $key;
        }
    }
    $region = $source['default_region'];
    foreach ([$title, $summary] as $text) {
        $matches = array_filter(MN_REGION_SIGNALS, static fn(string $pattern): bool => mn_matches($text, $pattern) > 0);
        if ($matches) {
            $region = count($matches) === 1 ? array_key_first($matches) : 'global';
            break;
        }
    }
    $relevance = 24 + ($region === 'india' ? 5 : 0);
    foreach (MN_IMPACT_SIGNALS as $weight => $signal) {
        if (mn_matches($title, $signal) > 0) {
            $relevance += $weight;
        }
    }
    if (mn_matches($title, 'awards?|webinars?|sponsorship|anniversar(?:y|ies)|newsletter|register now|fireworks|request notice|administrative control') > 0) {
        $relevance -= 15;
    }
    return [$selected ?? $category, $region, max(0, min(100, $relevance))];
}

function mn_title_terms(string $title): array
{
    static $stop = ['the', 'a', 'an', 'of', 'on', 'and', 'to', 'for', 'from', 'with', 'will', 'says', 'said', 'new', 'at', 'in', 'its', 'by', 'as', 'is', 'after', 'over', 'more', 'ship', 'ships', 'shipping', 'vessel', 'maritime'];
    return array_values(array_unique(array_diff(preg_split('/[^\pL\pN]+/u', mb_strtolower($title), -1, PREG_SPLIT_NO_EMPTY) ?: [], $stop)));
}

function mn_overlap(string $title, string $other): float
{
    $one = mn_title_terms($title);
    $two = mn_title_terms($other);
    $common = array_intersect($one, $two);
    if (count($common) < 4) {
        return 0;
    }
    $numbers = static fn(array $terms): array => array_values(array_filter($terms, 'ctype_digit'));
    if ($numbers($one) && $numbers($two) && !array_intersect($numbers($one), $numbers($two))) {
        return 0;
    }
    return count($common) / count(array_unique(array_merge($one, $two)));
}

function mn_published_date(mixed $value): ?DateTimeImmutable
{
    if (!is_string($value) || strlen($value) > 100 || !preg_match('/\b(?:19|20)\d{2}\b|^(?:19|20)\d{2}-\d{2}-\d{2}T/', $value)) {
        return null;
    }
    try {
        $date = new DateTimeImmutable($value, new DateTimeZone('UTC'));
    } catch (Exception) {
        return null;
    }
    if (DateTimeImmutable::getLastErrors() !== false) {
        return null;
    }
    return $date->setTimezone(new DateTimeZone('UTC'));
}

function mn_publisher_link(mixed $value, string $feedUrl, string $publisherUrl): ?string
{
    if (!is_string($value)) {
        return null;
    }
    $link = mn_url(preg_replace('~^http://~i', 'https://', trim($value)) ?? '', $feedUrl);
    if (!$link) {
        return null;
    }
    $root = preg_replace('/^www\./', '', strtolower(parse_url($publisherUrl, PHP_URL_HOST) ?? ''));
    $host = strtolower(parse_url($link, PHP_URL_HOST));
    return $root && ($root === $host || str_ends_with($host, '.' . $root)) ? $link : null;
}

function mn_prepare_article(array $item, array $source, string $feedUrl, DateTimeImmutable $now): ?array
{
    $date = mn_published_date($item['date'] ?? null);
    $link = mn_publisher_link($item['url'] ?? null, $feedUrl, $source['website_url']);
    $title = mn_text($item['title'] ?? '', 350);
    if (!$date || $date < $now->modify('-100 days') || $date > $now->modify('+1 day') || !$link || $title === '') {
        return null;
    }
    $summary = $source['reuse_policy'] === 'headlines' ? '' : mn_text($item['summary'] ?? '', 300);
    $pattern = static fn(string $terms): string => implode('|', array_map(static fn(string $term): string => preg_quote($term, '~'),
        array_filter(array_map('trim', explode(',', $terms)))));
    $include = $pattern($source['include_terms']);
    $exclude = $pattern($source['exclude_terms'] ?? '');
    if (($include !== '' && !mn_matches($title . ' ' . $summary, $include)) || ($exclude !== '' && mn_matches($title, $exclude))) {
        return null;
    }
    [$category, $region, $relevance] = mn_classify($title, $summary, $source);
    $canonical = mn_canonical($link);
    $image = $source['reuse_policy'] === 'media' ? mn_publisher_link($item['image'] ?? null, $feedUrl, $source['website_url']) : null;
    $publisher = mn_text($item['publisher'] ?? '', 120);
    if ($publisher === '') {
        $publisher = $source['name'];
    }
    return [
        'external_key' => hash('sha256', is_scalar($item['id'] ?? null) && trim((string) $item['id']) !== '' ? trim((string) $item['id']) : $canonical),
        'canonical_key' => hash('sha256', $canonical),
        'title' => $title,
        'publisher' => $publisher,
        'original_url' => $link,
        'summary' => $summary,
        'image_url' => $image,
        'image_alt' => $image ? mn_text($item['image_alt'] ?? '', 220) : '',
        'category' => $category,
        'region' => $region,
        'published_at' => $date->format('Y-m-d H:i:s'),
        'date_basis' => $item['date_basis'] ?? $source['date_basis'] ?? 'published',
        'relevance' => $relevance,
        'status' => $source['review_first'] ? 'pending' : 'public',
    ];
}

function mn_write_articles(PDO $db, array $source, array $articles): int
{
    $existing = $db->prepare('SELECT id, source_id FROM cms_industry_articles WHERE canonical_key = ? OR (source_id = ? AND external_key = ?) ORDER BY canonical_key = ? DESC LIMIT 1');
    $nearby = $db->prepare('SELECT story_key, title FROM cms_industry_articles
        WHERE published_at BETWEEN DATE_SUB(?, INTERVAL 4 DAY) AND DATE_ADD(?, INTERVAL 4 DAY)
        ORDER BY category = ? DESC, published_at DESC, id DESC LIMIT 400');
    $insert = $db->prepare('INSERT INTO cms_industry_articles (source_id, external_key, canonical_key, story_key, title, publisher, original_url,
        summary, image_url, image_alt, category, region, published_at, date_basis, relevance, status)
        VALUES (:source_id, :external_key, :canonical_key, :story_key, :title, :publisher, :original_url,
        :summary, :image_url, :image_alt, :category, :region, :published_at, :date_basis, :relevance, :status)');
    $update = $db->prepare('UPDATE cms_industry_articles SET title=:title, summary=:summary, image_url=:image_url,
        image_alt=:image_alt, category=:category, region=:region, relevance=:relevance, published_at=:published_at,
        date_basis=:date_basis WHERE id=:id');
    $count = 0;
    foreach ($articles as $article) {
        $existing->execute([$article['canonical_key'], $source['id'], $article['external_key'], $article['canonical_key']]);
        $row = $existing->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            if ((int) $row['source_id'] === (int) $source['id']) {
                $update->execute(array_intersect_key($article, array_flip(['title', 'summary', 'image_url', 'image_alt', 'category', 'region', 'relevance', 'published_at', 'date_basis'])) + ['id' => $row['id']]);
            }
            continue;
        }
        $date = $article['published_at'];
        $nearby->execute([$date, $date, $article['category']]);
        $storyKey = $article['canonical_key'];
        $best = .61;
        foreach ($nearby->fetchAll(PDO::FETCH_ASSOC) as $candidate) {
            $score = mn_overlap($article['title'], $candidate['title']);
            if ($score > $best) {
                [$storyKey, $best] = [$candidate['story_key'], $score];
            }
        }
        $insert->execute($article + ['source_id' => $source['id'], 'story_key' => $storyKey]);
        $count++;
    }
    return $count;
}

function mn_health(array $source, DateTimeImmutable $now): string
{
    $reference = $source['last_item_at'] ?? $source['last_success_at'];
    if (in_array($source['health'], ['ok', 'unchanged', 'no-matches'], true) && $reference
        && $reference < $now->modify('-' . (int) $source['stale_days'] . ' days')->format('Y-m-d H:i:s')) {
        return 'outdated';
    }
    return $source['health'];
}

function mn_run_source(PDO $db, array $source, DateTimeImmutable $now, ?callable $fetch = null): array
{
    $fetch ??= 'mn_fetch_feed';
    $stamp = $now->format('Y-m-d H:i:s');
    $reply = ['status' => 0, 'headers' => []];
    $prepared = [];
    $received = 0;
    $lastItem = $source['last_item_at'];
    $success = false;
    $due = $now->modify('+' . (int) $source['poll_minutes'] . ' minutes');
    try {
        $reply = $fetch($source['feed_url'], $source['etag'], $source['last_modified']);
        $status = $reply['status'];
        if ($status === 304) {
            [$outcome, $note] = ['unchanged', 'Publisher reported that the feed is unchanged.'];
        } elseif ($status >= 200 && $status < 300) {
            $items = mn_parse_feed($reply['body'], $source['format'], $source['field_map']);
            $received = count($items);
            foreach ($items as $item) {
                $published = mn_published_date($item['date'] ?? null);
                if ($published && $published <= $now) {
                    $itemStamp = $published->format('Y-m-d H:i:s');
                    if ($lastItem === null || $itemStamp > $lastItem) {
                        $lastItem = $itemStamp;
                    }
                }
                $article = mn_prepare_article($item, $source, $reply['url'], $now);
                if ($article) {
                    $prepared[] = $article;
                }
            }
            [$outcome, $note] = $prepared ? ['ok', 'Feed checked.'] : ['no-matches', 'No eligible items in the current feed window.'];
        } else {
            throw new RuntimeException('Publisher returned HTTP ' . $status . '.');
        }
        $success = true;
        $errors = 0;
    } catch (RuntimeException|DomainException|JsonException $error) {
        $status = $reply['status'];
        $errors = min(1000, (int) $source['error_count'] + 1);
        $outcome = match (true) {
            $status === 429 => 'rate-limited',
            in_array($status, [401, 403, 451], true) => 'restricted',
            in_array($status, [404, 410], true), $errors >= 3 => 'broken',
            default => 'error',
        };
        $note = $error instanceof JsonException ? 'The response is not valid JSON.' : $error->getMessage();
        $delay = min(1440, max(30, (int) $source['poll_minutes']) * (2 ** min($errors, 5)));
        if (in_array($outcome, ['restricted', 'broken'], true)) {
            $delay = max($delay, 1440);
        }
        $due = $now->modify('+' . $delay . ' minutes');
        $retry = $reply['headers']['retry-after'] ?? '';
        if (ctype_digit($retry)) {
            $retryDate = $now->modify('+' . min((int) $retry, 31536000) . ' seconds');
        } else {
            $retryDate = mn_published_date($retry);
        }
        if ($retryDate && $retryDate > $due) {
            $due = $retryDate;
        }
    }
    $previousRequest = $source['requested_at'];
    $db->beginTransaction();
    try {
        $lock = $db->prepare('SELECT config_version, requested_at FROM cms_industry_sources WHERE id = ? AND state = \'active\' FOR UPDATE');
        $lock->execute([$source['id']]);
        $current = $lock->fetch(PDO::FETCH_ASSOC);
        if (!$current || (int) $current['config_version'] !== (int) $source['config_version']) {
            $db->rollBack();
            return ['outcome' => 'changed', 'received' => 0, 'inserted' => 0];
        }
        $inserted = $success ? mn_write_articles($db, $source, $prepared) : 0;
        $etag = $success && $reply['status'] !== 304 ? substr($reply['headers']['etag'] ?? '', 0, 255) : $source['etag'];
        $modified = $success && $reply['status'] !== 304 ? substr($reply['headers']['last-modified'] ?? '', 0, 100) : $source['last_modified'];
        $update = $db->prepare('UPDATE cms_industry_sources SET last_checked_at=?, last_success_at=?, last_item_at=?, error_count=?,
            health=?, next_fetch_at=?, etag=?, last_modified=?, requested_at=? WHERE id=?');
        $update->execute([
            $stamp, $success ? $stamp : $source['last_success_at'], $lastItem, $errors, $outcome,
            $due->format('Y-m-d H:i:s'), $etag ?: null, $modified ?: null,
            $current['requested_at'] === $previousRequest ? null : $current['requested_at'], $source['id'],
        ]);
        $db->prepare('INSERT INTO cms_industry_fetch_log (source_id, checked_at, outcome, http_status, received, inserted, message)
            VALUES (?, ?, ?, ?, ?, ?, ?)')->execute([
            $source['id'], $stamp, $outcome, $reply['status'] ?: null, $received, $inserted, mn_text($note, 300),
        ]);
        $db->commit();
        return ['outcome' => $outcome, 'received' => $received, 'inserted' => $inserted];
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}

function mn_run_due(PDO $db, int $limit = 8): array
{
    if ((int) $db->query("SELECT GET_LOCK('ymr_industry_news_worker', 0)")->fetchColumn() !== 1) {
        return [];
    }
    try {
        $sources = $db->query("SELECT * FROM cms_industry_sources WHERE state = 'active' AND feed_url IS NOT NULL
            AND (next_fetch_at IS NULL OR next_fetch_at <= UTC_TIMESTAMP())
            ORDER BY requested_at IS NULL, requested_at, COALESCE(next_fetch_at, '2000-01-01'), id")->fetchAll(PDO::FETCH_ASSOC);
        $result = [];
        $hosts = [];
        $limit = max(1, min($limit, 20));
        foreach ($sources as $source) {
            $host = strtolower(parse_url($source['feed_url'], PHP_URL_HOST) ?? '');
            if (isset($hosts[$host])) {
                continue;
            }
            $hosts[$host] = true;
            $result[$source['slug']] = mn_run_source($db, $source, new DateTimeImmutable('now', new DateTimeZone('UTC')));
            if (count($result) >= $limit) {
                break;
            }
        }
        return $result;
    } finally {
        $db->query("SELECT RELEASE_LOCK('ymr_industry_news_worker')");
    }
}
