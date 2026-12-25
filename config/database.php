<?php
/**
 * YMR Marine Solutions LLP
 * Unified Website + CMS Database Configuration
 * Google Cloud Run + Cloud SQL (MySQL)
 */

define('LOCAL_DEV', false);

define(
    'DB_HOST',
    getenv('YMR_DB_HOST') ?: '/cloudsql/ymr-sms:asia-south1:ymrmarine'
);

define('DB_USER', getenv('YMR_DB_USER') ?: 'ymrmarine');
define('DB_PASS', (string) getenv('YMR_DB_PASS'));
define('DB_NAME', trim((string) getenv('YMR_DB_NAME')));
define('DB_CHARSET', 'utf8mb4');

define('CMS_DATABASE_NAME', DB_NAME);

/**
 * Shared database connection.
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    if (
        empty(DB_HOST) ||
        empty(DB_USER) ||
        DB_PASS === '' ||
        DB_NAME === ''
    ) {
        error_log('YMR database environment variables are missing.');

        throw new RuntimeException(
            'Database configuration is incomplete.'
        );
    }

    $dsn = 'mysql:unix_socket=' . DB_HOST .
           ';dbname=' . DB_NAME .
           ';charset=' . DB_CHARSET;

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_PERSISTENT => false,
    ];

    try {
        $connection = new PDO(
            $dsn,
            DB_USER,
            DB_PASS,
            $options
        );

        $connection->exec("SET time_zone = '+05:30'");

        $pdo = $connection;

        return $pdo;

    } catch (PDOException $e) {

        error_log(
            'YMR Cloud SQL connection failed: ' .
            $e->getMessage()
        );

        throw new RuntimeException(
            'Database connection could not be established.'
        );
    }
}

/**
 * Integrated CMS database connection.
 */
function cms_db(): PDO
{
    return getDB();
}