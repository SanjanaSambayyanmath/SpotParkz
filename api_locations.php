<?php
define('IS_API', true);
header('Content-Type: application/json');
include "config.php";

$lat = isset($_GET['lat']) ? floatval($_GET['lat']) : null;
$lng = isset($_GET['lng']) ? floatval($_GET['lng']) : null;
$type = isset($_GET['type']) ? $_GET['type'] : null;

// Map type to prefix
$prefix = '';
if ($type == 'Car') $prefix = 'C';
elseif ($type == 'Bike') $prefix = 'B';
elseif ($type == 'Truck') $prefix = 'T';
elseif ($type == 'EV') $prefix = 'E';

// Query to get locations, distance, and available slot count
$sql = "SELECT l.*, 
        (SELECT COUNT(*) FROM slots s WHERE s.location_id = l.id AND s.status = 'available'" . ($prefix ? " AND s.slot_number LIKE '$prefix%'" : "") . ") as available_count";

if ($lat && $lng) {
    $sql .= ", (6371 * acos(LEAST(GREATEST(cos(radians($lat)) * cos(radians(l.lat)) * cos(radians(l.lng) - radians($lng)) + sin(radians($lat)) * sin(radians(l.lat)), -1), 1))) AS distance 
             FROM locations l 
             ORDER BY distance ASC";
} else {
    $sql .= " FROM locations l ORDER BY available_count DESC";
}

try {
    $result = mysqli_query($conn, $sql);
    $locations = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $locations[] = $row;
    }
    echo json_encode($locations);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database Query Error: ' . $e->getMessage()
    ]);
}
?>
