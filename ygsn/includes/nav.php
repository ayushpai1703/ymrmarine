<?php
// Only the signed-in role's bidding workspace appears in the primary navigation.
return match ($_SESSION['role'] ?? '') {
    'Admin' => [
        'surveyor_network.php' => 'Opportunities',
        'surveyor_network_bids.php' => 'Received bids',
    ],
    'Surveyor' => ['surveyor_network_market.php' => 'Opportunities'],
    default => [],
};
