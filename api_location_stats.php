<?php
define('IS_API', true);
header('Content-Type: application/json');
include "config.php";

$location_id = isset($_GET['location_id']) ? intval($_GET['location_id']) : null;

if (!$location_id) {
    echo json_encode(['success' => false, 'message' => 'Location ID required']);
    exit;
}

// Fetch location details
$loc_query = "SELECT * FROM locations WHERE id = $location_id";
$loc_result = mysqli_query($conn, $loc_query);
$location = mysqli_fetch_assoc($loc_result);

if (!$location) {
    echo json_encode(['success' => false, 'message' => 'Location not found']);
    exit;
}

// Fetch stats for each type
$types = [
    'Car' => 'C',
    'Bike' => 'B',
    'Truck' => 'T',
    'EV' => 'E'
];

$stats = [];
foreach ($types as $label => $prefix) {
    $q = "SELECT COUNT(*) as count FROM slots WHERE location_id = $location_id AND status = 'available' AND slot_number LIKE '$prefix%'";
    $res = mysqli_query($conn, $q);
    $row = mysqli_fetch_assoc($res);
    $stats[$label] = intval($row['count']);
}

echo json_encode([
    'success' => true,
    'location' => $location,
    'stats' => $stats
]);
?>
