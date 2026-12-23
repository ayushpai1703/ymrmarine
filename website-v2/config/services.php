<?php
// Draft editorial content based on the current YMR website. Confirm operational details before publication.
// Add survey records here; the template does not need to be duplicated.
$catalogue = [
    'bunker-survey' => [
        'name' => 'Bunker Survey', 'short' => 'Bunker Survey', 'image' => 'bunkersurvey.jpg',
        'tagline' => 'Independent verification of marine fuel quantities.',
        'headline' => 'Every tonne matters.',
        'overview' => 'Fuel is a significant cost in vessel operations. An independent bunker survey helps establish the amount received during refuelling or retained on board, providing a factual basis for commercial decisions and quantity reconciliations.',
        'deliverables' => ['Documented fuel quantity findings', 'Relevant tank measurements and calculations', 'Observations and supporting records'],
        'scope' => [
            ['Delivery quantity', 'Determine fuel received during bunkering using the applicable measurement method.'],
            ['Remaining on board (ROB)', 'Establish fuel retained on the vessel for handovers and consumption reconciliation.'],
            ['Sampling support', 'Witness and record sampling when required by the agreed scope.'],
            ['Quantity reporting', 'Present measurements, calculations and relevant discrepancies.'],
        ],
        'process' => [
            ['Confirm the instruction', 'Agree the vessel, port, schedule and required survey scope.'],
            ['Attend the vessel', 'Review available records and observe the relevant measurement activities.'],
            ['Verify quantities', 'Review measurement results and applicable corrections; document differences.'],
            ['Issue findings', 'Provide a written record of the assessment and supporting observations.'],
        ],
        'clients' => ['Shipowners and operators','Charterers','Fuel traders and suppliers','Claims handlers'],
        'checklist' => ['Vessel name and IMO number (if available)','Port or anchorage and expected arrival','Fuel grade and estimated quantity','Delivery, ROB or combined survey requirement','Relevant operational documents, if available'],
        'faq' => [
            ['When is a bunker survey useful?', 'During fuel delivery, vessel handover or whenever fuel quantities need independent verification.'],
            ['What is the difference between a delivery survey and ROB?', 'A delivery survey establishes the amount transferred; ROB determines the fuel retained on board at a given time.'],
            ['Can fuel quality be assessed?', 'Sampling support can be arranged within the agreed scope. Any laboratory analysis should be agreed separately.'],
        ],
        'source' => 'https://ymrmarine.com/service.php?slug=bunker-survey',
    ],
    'pre-purchase-inspection' => [
        'name' => 'Pre-Purchase Inspection Survey', 'short' => 'Pre-Purchase Inspection', 'image' => 'prepurchase.jpg',
        'tagline' => 'A clearer picture of vessel condition before acquisition.',
        'headline' => 'Know the vessel before you commit.',
        'overview' => 'A pre-purchase inspection helps prospective buyers understand the present condition of a vessel. Independent observations of accessible structure, machinery and documentation can inform acquisition discussions and maintenance planning.',
        'deliverables' => ['Documented technical observations','Photographic evidence where permitted','Prioritised findings for commercial review'],
        'scope' => [
            ['Hull and structure','Review accessible structural areas for visible deterioration, damage and repairs.'],
            ['Machinery and systems','Observe accessible propulsion, auxiliary and electrical equipment.'],
            ['Class and statutory records','Review available certificates and outstanding items; this does not replace a class survey.'],
            ['Safety equipment','Observe relevant safety arrangements within the agreed scope.'],
            ['Maintenance history','Review available servicing, docking and defect records.'],
            ['Condition reporting','Consolidate findings and photographs for independent review.'],
        ],
        'process' => [
            ['Agree scope','Review vessel details, location, timing and specific buyer concerns.'],
            ['Inspect the vessel','Attend accessible areas and review available documentation.'],
            ['Assess findings','Organise observations and highlight items requiring further investigation.'],
            ['Issue the report','Present technical findings and supporting photographs, subject to access and scope.'],
        ],
        'clients' => ['Prospective vessel buyers','Shipowners and asset managers','Financing institutions','Insurers'],
        'checklist' => ['Vessel name, IMO number and type','Port, location and expected access dates','Inspection scope and specific concerns','Available class and statutory records','Available maintenance and docking records'],
        'faq' => [
            ['Is this a statutory or class survey?', 'No. It is an independent condition assessment and does not replace required statutory or classification inspections.'],
            ['Can machinery be tested?', 'The extent of testing depends on agreed scope, onboard access, permission and operating conditions.'],
            ['How long will the inspection take?', 'Duration depends on the vessel, access and agreed scope; confirm when booking.'],
        ],
        'source' => 'https://ymrmarine.com/service.php?slug=pre-purchase-inspection-survey',
    ],
    'cargo-survey' => [
        'name' => 'Cargo Survey', 'short' => 'Cargo Survey', 'image' => 'cargosurvey.jpg',
        'tagline' => 'Independent assessment of cargo quantity and condition.',
        'headline' => 'Evidence at every stage of handling.',
        'overview' => 'A cargo survey documents the quantity and visible condition of goods at relevant stages of transport. The findings provide a factual record for cargo interests, vessel operators and claims teams when handling, damage or shortage concerns arise.',
        'deliverables' => ['Cargo condition and quantity observations','Photographic evidence where permitted','Written findings and relevant limitations'],
        'scope' => [
            ['Condition assessment','Observe cargo and packaging at the agreed stage of handling.'],
            ['Tally and quantity','Record counts or relevant quantity checks within the instructed scope.'],
            ['Damage observation','Document visible damage and relevant circumstances for review.'],
            ['Operational records','Capture relevant observations and photographs during attendance.'],
        ],
        'process' => [
            ['Agree the instruction','Establish cargo type, port, timing and intended assessment.'],
            ['Attend operations','Inspect cargo and accessible areas at the agreed stage.'],
            ['Document findings','Collect relevant observations, records and photographs.'],
            ['Issue the report','Present findings for the instructing party and relevant stakeholders.'],
        ],
        'clients' => ['Cargo owners','Freight forwarders','Shipowners and charterers','Insurers and claims teams'],
        'checklist' => ['Cargo type and approximate quantity','Vessel name and port or terminal','Expected loading or discharge schedule','Available cargo documents and packing list','Specific condition, shortage or damage concerns'],
        'faq' => [
            ['When can a cargo survey be arranged?', 'At relevant loading, discharge or other agreed stages where access and scope allow.'],
            ['What cargo types can be covered?', 'Bulk, breakbulk, general and project cargo are among the categories described on YMR’s existing website; confirm specific requirements with the team.'],
            ['Can the report assist with a claim?', 'A factual record and photographs may support a claims assessment; the report does not determine coverage or liability.'],
        ],
        'source' => 'https://ymrmarine.com/service.php?slug=cargo-survey',
    ],
];
foreach ((require __DIR__ . '/fuel-specialists.php') as $slug => $record) {
    $catalogue[$slug] = $record;
}
foreach ((require __DIR__ . '/cargo-specialists.php') as $slug => $record) {
    $catalogue[$slug] = $record;
}
foreach ((require __DIR__ . '/remaining-specialists.php') as $slug => $record) {
    $catalogue[$slug] = $record;
}
// Add directory entries as lightweight detail pages; do not invent specific methods,
// turnaround times or credentials. Expand their content once operations approves it.
foreach ((require __DIR__ . '/service-directory.php') as $groupKey => $group) {
    foreach ($group['items'] as $slug => [$name, $description]) {
        if (isset($catalogue[$slug])) continue;
        $catalogue[$slug] = [
            'name' => $name, 'short' => $name, 'image' => '',
            'tagline' => $description,
            'headline' => 'Survey overview',
            'overview' => $description,
            'group' => $groupKey,
            'provisional' => $groupKey === 'other',
            'checklist' => $groupKey === 'other' ? [] : [
                'Vessel name and IMO number, if available',
                'Port or location and preferred attendance dates',
                'Reason for the survey and specific concerns',
                'Available relevant documents and access arrangements',
            ],
        ];
    }
}
return $catalogue;
