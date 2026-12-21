<?php

const CMS_DATABASE_NAME = 'ymr_marine';

/**
 * Open a reusable connection to the local XAMPP website database.
 */
function cms_db(): PDO
{
    static $connection = null;
    if ($connection !== null) {
        return $connection;
    }

    // Reuse the site's credential configuration without calling its Cloud SQL connector.
    require_once __DIR__ . '/../../config/database.php';
    if (!in_array(strtolower(trim(DB_HOST)), ['127.0.0.1', 'localhost', '::1'], true)) {
        throw new RuntimeException('The CMS database requires a local XAMPP connection.');
    }

    try {
        $connection = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=' . CMS_DATABASE_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
            ]
        );
        $connection->exec("SET time_zone = '+05:30'");
    } catch (PDOException) {
        throw new RuntimeException('The local CMS database connection could not be established.');
    }

    return $connection;
}
