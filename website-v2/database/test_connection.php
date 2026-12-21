<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';

try {
    $database = cms_db();
    $connection = $database->query(
        'SELECT DATABASE() AS database_name, @@character_set_connection AS character_set'
    )->fetch();
    if (
        $connection['database_name'] !== CMS_DATABASE_NAME
        || $connection['character_set'] !== 'utf8mb4'
        || $database->getAttribute(PDO::ATTR_EMULATE_PREPARES)
    ) {
        throw new RuntimeException('Incorrect database or PDO connection settings.');
    }
    echo 'Connected to ' . CMS_DATABASE_NAME . ' using utf8mb4 and native prepared statements.' . PHP_EOL;

    $tables = ['cms_categories', 'cms_articles', 'cms_media', 'cms_regulatory_events'];
    $statement = $database->prepare(
        "SELECT TABLE_NAME FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND ENGINE = 'InnoDB'
           AND TABLE_COLLATION LIKE 'utf8mb4%'
           AND TABLE_NAME IN (?, ?, ?, ?)"
    );
    $statement->execute($tables);
    if (array_diff($tables, $statement->fetchAll(PDO::FETCH_COLUMN))) {
        throw new RuntimeException('A CMS table is missing or has an incorrect engine or collation.');
    }
    echo 'All four CMS tables are present.' . PHP_EOL;

    $slugs = ['whats-new', 'in-action', 'events-partnerships', 'milestones', 'case-studies', 'regulatory-tracker', 'industry-news'];
    $statement = $database->prepare(
        'SELECT COUNT(*) FROM cms_categories WHERE slug IN (?, ?, ?, ?, ?, ?, ?)'
    );
    $statement->execute($slugs);
    if ((int) $statement->fetchColumn() !== count($slugs)) {
        throw new RuntimeException('The default CMS category slugs were not all found exactly once.');
    }
    echo 'Confirmed all seven default categories with a prepared SELECT.' . PHP_EOL;

    $relationships = $database->query(
        'SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
         FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME IN (\'cms_articles\', \'cms_regulatory_events\')'
    )->fetchAll(PDO::FETCH_NUM);
    $actual = array_map(static fn(array $row): string => implode('.', $row), $relationships);
    $expected = [
        'cms_articles.category_id.cms_categories.id',
        'cms_articles.featured_image_id.cms_media.id',
        'cms_regulatory_events.article_id.cms_articles.id',
    ];
    if (array_diff($expected, $actual)) {
        throw new RuntimeException('One or more expected CMS foreign keys are missing.');
    }
    echo 'Confirmed all three foreign key relationships.' . PHP_EOL;
} catch (PDOException) {
    fwrite(STDERR, 'A CMS database check could not run. Check local access and confirm the migration is installed.' . PHP_EOL);
    exit(1);
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
} catch (Throwable) {
    fwrite(STDERR, 'The CMS database check could not complete.' . PHP_EOL);
    exit(1);
}
