<?php
require __DIR__.'/bootstrap.php';
$user=ygsnCurrentUser();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
try {
    $listings = [];
    foreach (ygsnDemoRead()['jobs'] as $job) {
        $record = $job['public'];
        if (!ygmOpen($record) || !ygmEligible($record, $user ?? ['verified' => false])) continue;
        $listing = ygsnSurveyorListing($record, $job['types']);
        $surveyTypes = ygsnSurveyTypeNames($record, $job['types']);
        $listings[] = [
            'id' => (int)$record['id'],
            'reference' => $listing['Assignment reference'],
            'types' => $surveyTypes,
            'country' => $listing['Country'],
            'code' => $record['country_code'],
            'port' => $listing['Port'],
            'attendance' => $listing['Expected attendance'],
            'deadline' => $listing['Bidding deadline'],
        ];
    }
    echo json_encode($listings, JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    error_log('YGSN public opportunities: '.$e->getMessage());
    http_response_code(503);
    echo '{"error":"Listings temporarily unavailable"}';
}
