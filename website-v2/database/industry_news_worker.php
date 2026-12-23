<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../admin/includes/industry-news.php';

$command = $argv[1] ?? 'help';
if (!in_array($command, ['registry', 'run'], true)) {
    echo "Usage: php industry_news_worker.php registry | run [maximum sources, 1–20]\n";
    exit($command === 'help' ? 0 : 1);
}

try {
    $db = cms_db();
    [$database, $directory] = $db->query('SELECT DATABASE(), @@datadir')->fetch(PDO::FETCH_NUM);
    $directory = strtolower(rtrim(str_replace('\\', '/', $directory), '/'));
    if ($database !== CMS_DATABASE_NAME || $directory !== 'c:/xampp/mysql/data') {
        throw new DomainException('This worker requires the local XAMPP website database.');
    }
    if ($command === 'registry') {
        if ((int) $db->query("SELECT GET_LOCK('ymr_industry_news_registry', 0)")->fetchColumn() !== 1) {
            throw new DomainException('Another registry import is in progress.');
        }
        try {
            $added = cms_transaction('mn_load_registry');
            echo "Added $added sources. Existing publisher settings were preserved.", PHP_EOL;
        } finally {
            $db->query("SELECT RELEASE_LOCK('ymr_industry_news_registry')");
        }
    } else {
        $limit = mn_source_number($argv[2] ?? 8, 1, 20, 'Maximum sources');
        $result = mn_run_due($db, $limit);
        if (!$result) {
            echo 'No sources are currently due, or another worker is running.', PHP_EOL;
        }
        foreach ($result as $source => $summary) {
            echo $source, ' · ', $summary['outcome'], ' · ', $summary['received'], ' received, ', $summary['inserted'], ' added', PHP_EOL;
        }
        if (array_intersect(array_column($result, 'outcome'), ['error', 'broken', 'restricted', 'rate-limited'])) {
            exit(2);
        }
    }
} catch (DomainException $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
} catch (Throwable) {
    fwrite(STDERR, 'The worker did not complete. Check local XAMPP connectivity, migration 006 and the source health log.' . PHP_EOL);
    exit(1);
}
