<?php

/** Read the reference data used by the YSMS assignment form. */
function ygsnCatalog(): array {
    static $catalog;
    if ($catalog !== null) {
        return $catalog;
    }

    $host = getenv('YSMS_DB_HOST') ?: '127.0.0.1';
    $database = getenv('YSMS_DB_NAME') ?: 'ysms_db';
    $address = str_starts_with($host, '/cloudsql/') ? 'unix_socket=' : 'host=';
    $db = new PDO(
        'mysql:'.$address.$host.';dbname='.$database.';charset=utf8mb4',
        getenv('YSMS_DB_USER') ?: 'root',
        getenv('YSMS_DB_PASS') ?: '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]
    );

    $types = $db->query(
        "SELECT id, TRIM(type_name) AS type_name FROM survey_types
         WHERE TRIM(type_name) <> '' ORDER BY type_name, id"
    )->fetchAll(PDO::FETCH_ASSOC);
    $ports = $db->query(
        "SELECT id, TRIM(port_name) AS port_name, TRIM(country) AS country FROM ports
         WHERE TRIM(port_name) <> '' AND TRIM(country) <> '' ORDER BY country, port_name, id"
    )->fetchAll(PDO::FETCH_ASSOC);

    // YSMS stores country names as text. Prefer mixed case when the same name has multiple spellings.
    $countryLabels = [];
    foreach ($ports as $port) {
        $label = $port['country'];
        $key = mb_strtolower($label, 'UTF-8');
        if (!isset($countryLabels[$key]) || $label !== mb_strtoupper($label, 'UTF-8')) {
            $countryLabels[$key] = $label;
        }
    }
    foreach ($ports as &$port) {
        $port['country'] = $countryLabels[mb_strtolower($port['country'], 'UTF-8')];
    }
    unset($port);

    return $catalog = ['types' => $types, 'ports' => $ports];
}
