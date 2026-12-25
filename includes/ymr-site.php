<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

const YMR_LINKEDIN_DEFAULT = 'https://www.linkedin.com/company/ymr-marine-solutions-llp/';

function ymr_site_url(string $value, bool $linkedin = false): bool
{
    if ($value === '') return true;
    if (!filter_var($value, FILTER_VALIDATE_URL) || str_contains($value, chr(92))) return false;
    $parts = parse_url($value);
    if (!$parts || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) return false;
    $host = strtolower($parts['host']);
    $scheme = strtolower($parts['scheme'] ?? '');
    if ($linkedin) return $scheme === 'https' && ($host === 'linkedin.com' || str_ends_with($host, '.linkedin.com'));
    return $scheme === 'https' || ($scheme === 'http' && in_array($host, ['localhost','127.0.0.1','[::1]'], true));
}

function ymr_site_logo(string $path): string
{
    if (preg_match('~\Aassets/(?:uploads|images)/(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_. -]+\.(?:png|jpe?g|webp|gif)\z~i', $path)
        && is_file(dirname(__DIR__) . '/' . $path)) return $path;
    return is_file(dirname(__DIR__) . '/assets/images/logo.png') ? 'assets/images/logo.png' : '';
}

function ymr_public_site(): array
{
    static $site = null;
    if ($site !== null) return $site;
    $site = [];
    foreach (['site_name'=>'YMR Marine Solutions LLP','site_tagline'=>'Independent Marine Surveying',
        'footer_text'=>'Independent marine surveying and inspection.', 'copyright'=>'© '.date('Y').' YMR. ALL RIGHTS RESERVED.',
        'linkedin_url'=>YMR_LINKEDIN_DEFAULT,'employee_login_url'=>'','phone'=>'','email'=>'','address'=>'','logo'=>'','primary_color'=>'#02bbff'] as $key=>$default) {
        $site[$key] = trim(getSetting($key, $default));
    }
    if ($site['site_name'] === '') $site['site_name'] = 'YMR Marine Solutions LLP';
    if (!ymr_site_url($site['employee_login_url'])) $site['employee_login_url'] = '';
    if (!ymr_site_url($site['linkedin_url'], true)) $site['linkedin_url'] = '';
    if (!filter_var($site['email'], FILTER_VALIDATE_EMAIL)) $site['email'] = '';
    if (!preg_match('/^#[0-9a-f]{6}$/iD', $site['primary_color'])) $site['primary_color'] = '#02bbff';
    $site['logo'] = ymr_site_logo($site['logo']);
    $site['tel'] = preg_replace('/[^0-9+]/', '', $site['phone']);
    return $site;
}
