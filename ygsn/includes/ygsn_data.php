<?php
function ygsnDataDirectory(): string {
    $override = getenv('YGSN_DATA_DIR');
    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    if (PHP_SAPI === 'cli' && empty($_SERVER['DOCUMENT_ROOT'])) {
        $documentRoot = '';
    }
    $apacheRoot = '';
    for ($folder = __DIR__; dirname($folder) !== $folder; $folder = dirname($folder)) {
        if (strcasecmp(basename($folder), 'htdocs') === 0) {
            $apacheRoot = $folder;
            break;
        }
    }
    if ($override !== false && $override !== '') {
        $directory = $override;
    } else {
        $webRoot = $apacheRoot ?: $documentRoot;
        if ($webRoot === '' || dirname($webRoot) === $webRoot) {
            throw new RuntimeException('Set YGSN_DATA_DIR to a private directory outside the web root.');
        }
        $directory = dirname($webRoot) . DIRECTORY_SEPARATOR . 'ygsn_data';
    }
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create the YGSN data directory.');
    }
    $directory = realpath($directory);
    if ($directory === false || !is_writable($directory)) {
        throw new RuntimeException('The YGSN data directory must be writable.');
    }
    foreach (array_filter([$documentRoot, $apacheRoot, dirname(__DIR__, 2)]) as $publicDirectory) {
        $prefix = rtrim($publicDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $candidate = $directory . DIRECTORY_SEPARATOR;
        $inside = PHP_OS_FAMILY === 'Windows'
            ? strncasecmp($candidate, $prefix, strlen($prefix)) === 0
            : str_starts_with($candidate, $prefix);
        if ($inside) {
            throw new RuntimeException('YGSN_DATA_DIR must be outside all public web roots.');
        }
    }
    return $directory;
}
