<?php

require_once __DIR__ . '/../../config/database.php';

// Retained for the local-only administrator setup script.
const CMS_DATABASE_NAME = 'ymr_marine';

function cms_db(): PDO
{
    static $connection = null;

    if ($connection !== null) {
        return $connection;
    }

    $pdo = getDB();
    $pdo->exec("SET time_zone = '+05:30'");

    $connection = $pdo;

    return $connection;
}
