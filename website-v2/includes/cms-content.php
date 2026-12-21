<?php

const CMS_IMAGE_FALLBACK = 'assets/newsroom/images/vessel.jpg';

function cms_image_path(string $path): ?string
{
    if (preg_match('~\Aassets/(?:[a-z0-9_-]+/)*[a-z0-9_.-]+\.(?:jpe?g|png|webp|avif|gif)\z~i', $path)
        && is_file(__DIR__ . '/../' . $path)) {
        return $path;
    }
    return null;
}

function cms_rich_html(string $html, array &$paths = [], string $prefix = ''): string
{
    require_once __DIR__ . '/../admin/vendor/autoload.php';
    static $purifier;
    if (!$purifier) {
        $config = HTMLPurifier_Config::createDefault();
        $config->set('Cache.DefinitionImpl', null);
        $config->set('HTML.Allowed', 'p,br,h2,h3,strong,b,em,i,u,ul,ol,li,blockquote,a[href],img[src|alt]');
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $config->set('URI.DisableExternalResources', true);
        $purifier = new HTMLPurifier($config);
    }
    $html = $purifier->purify($html);
    $dom = new DOMDocument();
    $dom->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    foreach (iterator_to_array($dom->getElementsByTagName('img')) as $image) {
        $source = $image->getAttribute('src');
        $source = str_starts_with($source, '../assets/') ? substr($source, 3) : $source;
        $path = cms_image_path($source);
        if ($path === null) {
            $image->parentNode->removeChild($image);
            continue;
        }
        $paths[] = $path;
        $image->setAttribute('src', $prefix . $path);
    }
    $result = '';
    foreach ($dom->getElementsByTagName('body')->item(0)->childNodes as $node) {
        $result .= $dom->saveHTML($node);
    }
    return $result;
}

function cms_article_html(string $content, string $prefix = ''): string
{
    $body = json_decode($content, true);
    if (is_array($body) && ($body['format'] ?? null) === 'html' && is_string($body['html'] ?? null)) {
        $paths = [];
        return cms_rich_html($body['html'], $paths, $prefix);
    }
    $pieces = is_array($body) && array_is_list($body) ? $body : [['text' => $content]];
    $html = '';
    foreach ($pieces as $part) {
        if (!is_array($part)) continue;
        if (is_string($part['heading'] ?? null) && $part['heading'] !== '') {
            $html .= '<h2>' . htmlspecialchars($part['heading'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h2>';
        }
        if (is_string($part['text'] ?? null)) {
            $html .= '<p>' . nl2br(htmlspecialchars($part['text'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '</p>';
        }
    }
    return $html;
}
