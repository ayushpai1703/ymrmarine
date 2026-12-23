<?php

require_once __DIR__ . '/industry-news-model.php';

const MN_FEED_MAX_BYTES = 1250000;
const MN_FEED_MAX_ITEMS = 80;

function mn_public_ipv4(string $ip): bool
{
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE) !== false;
}

function mn_fetch_feed(string $url, ?string $etag = null, ?string $lastModified = null): array
{
    for ($redirects = 0; $redirects <= 3; $redirects++) {
        if (!mn_https($url)) {
            throw new RuntimeException('Feed destinations must use HTTPS on port 443.');
        }
        $host = strtolower(parse_url($url, PHP_URL_HOST));
        $lookup = @dns_get_record($host . '.', DNS_A) ?: [];
        $addresses = array_filter(array_column($lookup, 'ip'), 'mn_public_ipv4');
        $ip = reset($addresses);
        if (!$ip) {
            throw new RuntimeException('Feed host has no public IPv4 address.');
        }
        $headers = [];
        $body = '';
        $limitExceeded = false;
        $request = ['Accept: application/rss+xml, application/atom+xml, application/feed+json, application/json, application/xml, text/xml;q=0.8'];
        if ($redirects === 0) {
            foreach (['If-None-Match' => $etag, 'If-Modified-Since' => $lastModified] as $name => $value) {
                if ($value && !preg_match('/[\x00-\x1f\x7f]/', $value)) {
                    $request[] = $name . ': ' . $value;
                }
            }
        }
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
            CURLOPT_RESOLVE => [$host . ':443:' . $ip],
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'YMRMarineIndustryNews/1.0 (+https://ymrmarine.com/)',
            CURLOPT_HTTPHEADER => $request,
            CURLOPT_ENCODING => '',
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$headers): int {
                if (str_starts_with($line, 'HTTP/')) {
                    $headers = [];
                }
                $split = strpos($line, ':');
                if ($split !== false) {
                    $headers[strtolower(substr($line, 0, $split))] = trim(substr($line, $split + 1));
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body, &$limitExceeded): int {
                if (strlen($body) + strlen($chunk) > MN_FEED_MAX_BYTES) {
                    $limitExceeded = true;
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        $ok = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $curlError = curl_errno($curl);
        if ($limitExceeded) {
            throw new RuntimeException('Feed exceeds the response size limit.');
        }
        if ($ok === false) {
            throw new RuntimeException('Feed connection failed (cURL ' . $curlError . ').');
        }
        if (in_array($status, [301, 302, 303, 307, 308], true)) {
            $next = mn_url($headers['location'] ?? '', $url);
            if (!$next || $redirects === 3) {
                throw new RuntimeException('The feed redirects outside the HTTPS policy or exceeds the redirect limit.');
            }
            $url = $next;
            continue;
        }
        return ['status' => $status, 'headers' => $headers, 'body' => $body, 'url' => $url];
    }
    throw new RuntimeException('Feed redirect limit reached.');
}

function mn_field_path(mixed $data, string $path): mixed
{
    if ($path === '$') {
        return $data;
    }
    foreach (explode('.', $path) as $key) {
        if (!is_array($data) || !array_key_exists($key, $data)) {
            return null;
        }
        $data = $data[$key];
    }
    return $data;
}

function mn_json_mapping(string $raw): array
{
    $mapping = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
    if (!is_array($mapping)) {
        throw new DomainException('Enter a JSON object for the API field map.');
    }
    foreach (['items', 'title', 'url', 'date'] as $key) {
        if (!isset($mapping[$key])) {
            throw new DomainException('API maps need items, title, url and date paths.');
        }
    }
    foreach ($mapping as $key => $path) {
        if (!in_array($key, ['items', 'title', 'url', 'date', 'id', 'summary', 'image', 'image_alt', 'publisher'], true)
            || !is_string($path) || strlen($path) > 150 || !preg_match('/\A(?:\$|[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*)\z/', $path)) {
            throw new DomainException('API field paths must be dot-separated JSON property names or indexes.');
        }
    }
    return $mapping;
}

function mn_parse_feed(string $body, string $format, ?string $fieldMap = null): array
{
    if (strlen($body) > MN_FEED_MAX_BYTES) {
        throw new DomainException('Feed exceeds the response size limit.');
    }
    if ($format !== 'xml') {
        $json = json_decode($body, true, 64, JSON_THROW_ON_ERROR);
        $mapping = $format === 'json-api' ? mn_json_mapping($fieldMap ?? '') : [
            'items' => 'items', 'title' => 'title', 'url' => 'url', 'date' => 'date_published', 'id' => 'id',
            'summary' => 'summary', 'image' => 'image',
        ];
        $items = mn_field_path($json, $mapping['items']);
        if (!is_array($items) || !array_is_list($items)) {
            throw new DomainException('JSON response did not contain a mapped item list.');
        }
        $fields = array_diff_key($mapping, ['items' => true]);
        return array_map(static function (mixed $item) use ($fields): array {
            $row = [];
            foreach ($fields as $key => $path) {
                $row[$key] = mn_field_path($item, $path);
            }
            return $row;
        }, array_slice($items, 0, MN_FEED_MAX_ITEMS));
    }

    if (stripos($body, '<!DOCTYPE') !== false || stripos($body, '<!ENTITY') !== false || str_contains($body, "\0")) {
        throw new DomainException('Feed XML contains unsupported declarations or encoding.');
    }
    $xml = @simplexml_load_string($body, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA | LIBXML_COMPACT);
    if (!$xml || !in_array(strtolower($xml->getName()), ['rss', 'rdf', 'feed'], true)) {
        throw new DomainException('The response is not an RSS or Atom feed.');
    }
    $nodes = $xml->xpath('./*[local-name()="channel"]/*[local-name()="item"] | ./*[local-name()="item" or local-name()="entry"]') ?: [];
    $rows = [];
    foreach (array_slice($nodes, 0, MN_FEED_MAX_ITEMS) as $node) {
        $value = static fn(string $field): string => (string) (($node->xpath('./*[local-name()="' . $field . '"]')[0] ?? ''));
        $url = $value('origLink');
        if ($url === '') {
            foreach ($node->xpath('./*[local-name()="link"]') ?: [] as $link) {
                $attrs = $link->attributes();
                if ((string) ($attrs['rel'] ?? 'alternate') === 'alternate') {
                    $url = (string) ($attrs['href'] ?? $link);
                    break;
                }
            }
        }
        $image = '';
        foreach ($node->xpath('./*[local-name()="enclosure" or local-name()="content" or local-name()="thumbnail"] | ./*[local-name()="group"]/*') ?: [] as $candidate) {
            $attributes = $candidate->attributes();
            if (($candidate->getName() === 'thumbnail' || (string) ($attributes['medium'] ?? '') === 'image'
                    || str_starts_with((string) ($attributes['type'] ?? ''), 'image/')) && isset($attributes['url'])) {
                $image = (string) $attributes['url'];
                break;
            }
        }
        $rows[] = [
            'id' => $value('guid') ?: $value('id'),
            'title' => $value('title'),
            'url' => $url,
            'date' => $value('pubDate') ?: ($value('published') ?: ($value('date') ?: $value('updated'))),
            'date_basis' => !$value('pubDate') && !$value('published') && !$value('date') ? 'updated' : null,
            'summary' => $value('summary') ?: $value('description'),
            'image' => $image,
        ];
    }
    return $rows;
}
