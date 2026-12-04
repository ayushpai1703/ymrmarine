<?php
require_once __DIR__.'/../ygsn/includes/ygsn_catalog.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');

try {
    $catalog = ygsnCatalog();
    echo json_encode([
        'types' => array_values(array_unique(array_column($catalog['types'], 'type_name'))),
        'ports' => array_map(
            static fn(array $port): array => ['name' => $port['port_name'], 'country' => $port['country']],
            $catalog['ports']
        ),
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    error_log('YGSN catalog: '.$error->getMessage());
    http_response_code(503);
    echo '{"error":"Survey catalog temporarily unavailable"}';
}
