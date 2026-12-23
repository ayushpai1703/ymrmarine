<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../admin/includes/regulatory.php';

try {
    $db = cms_db();
    [$database, $dataDirectory] = $db->query('SELECT DATABASE(), @@datadir')->fetch(PDO::FETCH_NUM);
    $dataDirectory = strtolower(rtrim(str_replace('\\', '/', $dataDirectory), '/'));
    if ($database !== CMS_DATABASE_NAME || $dataDirectory !== 'c:/xampp/mysql/data') {
        throw new DomainException('Select the local XAMPP website database.');
    }
    if ((int) $db->query("SELECT GET_LOCK('ymr_marine.regulatory_starter', 5)")->fetchColumn() !== 1) {
        throw new DomainException('Another regulatory import is in progress.');
    }
    try {
        [$regulations, $milestones] = cms_transaction('ri_import_starter');
    } finally {
        $db->query("SELECT RELEASE_LOCK('ymr_marine.regulatory_starter')");
    }
    echo "Imported $regulations regulations and $milestones milestones." . PHP_EOL;
} catch (DomainException $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
} catch (Throwable) {
    fwrite(STDERR, 'The import did not complete. Check local CMS connectivity and apply migration 005 first.' . PHP_EOL);
    exit(1);
}
