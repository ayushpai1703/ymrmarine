<?php
function ymr_section_visible(string $section): bool
{
    static $sections = null;
    $sections ??= require __DIR__ . '/../config/site-visibility.php';
    return !empty($sections[$section]);
}

/** Pages of a hidden section send visitors to the home page (302: the section can come back). */
function ymr_require_section(string $section): void
{
    if (ymr_section_visible($section)) return;
    header('Cache-Control: no-store');
    header('Location: ./index.php', true, 302);
    exit;
}
