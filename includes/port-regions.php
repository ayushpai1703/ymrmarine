<?php
const YMR_PORT_REGIONS = ['Asia','Middle East','Africa','Oceania','Americas','Europe'];
function ymrPortRegion(string $name): string {
    return match(trim($name)) {
        'South Asia', 'East & Southeast Asia' => 'Asia',
        'North America', 'South & Central America' => 'Americas',
        default => trim($name),
    };
}
function ymrPortPhoto(string $name): ?string {
    if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,110}\.(?:jpe?g|webp|png)$/iD', $name)) return null;
    $path=__DIR__.'/../assets/port-directory/open-photos/'.$name;
    return is_file($path) ? $name.'?v='.filemtime($path) : null;
}
