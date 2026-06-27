<?php
include "config.php";

$locations = [1, 2, 3, 4];
$types = [
    'C' => 'Car',
    'B' => 'Bike',
    'T' => 'Truck',
    'E' => 'EV'
];

echo "Updating database with more slots for Belgaum areas...<br>";

foreach ($locations as $loc_id) {
    foreach ($types as $prefix => $name) {
        // Create 12 slots for each type per location
        for ($i = 1; $i <= 12; $i++) {
            $slot_num = $prefix . $i;
            
            // Check if exists
            $check = mysqli_query($conn, "SELECT id FROM slots WHERE location_id=$loc_id AND slot_number='$slot_num'");
            if (mysqli_num_rows($check) == 0) {
                mysqli_query($conn, "INSERT INTO slots (location_id, slot_number, status) VALUES ($loc_id, '$slot_num', 'available')");
            }
        }
    }
}

echo "Success! Every location now has a full set of slots for all vehicle types.";
?>
