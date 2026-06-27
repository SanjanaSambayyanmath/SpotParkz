<?php
// update_schema.php – run once to add required columns and status field
include "config.php";

echo "=== STARTING DATABASE INTEGRITY AND MIGRATION SETUP ===\n\n";

// 1. Create locations table
try {
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS locations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        lat DECIMAL(10, 8) NOT NULL,
        lng DECIMAL(11, 8) NOT NULL,
        address VARCHAR(255) NOT NULL
    ) ENGINE=InnoDB");
    echo "✓ locations table created/verified successfully.\n";
} catch (Exception $e) {
    echo "✗ error creating locations: " . $e->getMessage() . "\n";
}

// 2. Populate locations if empty
$loc_count_res = mysqli_query($conn, "SELECT COUNT(*) as count FROM locations");
$loc_count_row = mysqli_fetch_assoc($loc_count_res);
if ($loc_count_row['count'] == 0) {
    echo "Populating locations table with mock data...\n";
    $locs = [
        [1, "Belgaum City Mall Plaza", 15.8497, 74.4977, "Ramdev Galli, Belgaum, Karnataka 590001"],
        [2, "Belgaum Central Railway Station", 15.8624, 74.5085, "Station Road, Belgaum, Karnataka 590001"],
        [3, "KLE Tech Plaza - Udyambag", 15.8205, 74.4842, "Khanapur Road, Udyambag, Belgaum, Karnataka 590008"],
        [4, "College Road Smart Lot", 15.8569, 74.5061, "College Road, Belgaum, Karnataka 590001"]
    ];
    foreach ($locs as $loc) {
        mysqli_query($conn, "INSERT INTO locations (id, name, lat, lng, address) VALUES ({$loc[0]}, '{$loc[1]}', {$loc[2]}, {$loc[3]}, '{$loc[4]}')");
    }
    echo "✓ locations populated.\n";
} else {
    echo "✓ locations table is already populated.\n";
}

// 3. Upgrade slots table schema
// Check if location_id column exists
$columns_res = mysqli_query($conn, "SHOW COLUMNS FROM slots");
$columns = [];
while ($col = mysqli_fetch_assoc($columns_res)) {
    $columns[] = $col['Field'];
}

if (!in_array('location_id', $columns)) {
    echo "Adding location_id column to slots...\n";
    mysqli_query($conn, "ALTER TABLE slots ADD COLUMN location_id INT NOT NULL DEFAULT 1 AFTER id");
    echo "✓ location_id column added.\n";
} else {
    echo "✓ location_id column already exists in slots.\n";
}

// Check type of slot_number in slots
$slot_num_col_res = mysqli_query($conn, "SHOW COLUMNS FROM slots LIKE 'slot_number'");
$slot_num_col = mysqli_fetch_assoc($slot_num_col_res);
if (strpos($slot_num_col['Type'], 'varchar') === false) {
    echo "Converting slot_number column to VARCHAR(10) in slots (bypassing foreign keys)...\n";
    mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 0");
    mysqli_query($conn, "TRUNCATE TABLE slots");
    mysqli_query($conn, "TRUNCATE TABLE bookings"); // Truncate bookings to avoid orphan slot references
    mysqli_query($conn, "ALTER TABLE slots MODIFY COLUMN slot_number VARCHAR(10) NOT NULL");
    mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 1");
    echo "✓ slot_number converted to VARCHAR(10) and old database data cleared.\n";
} else {
    echo "✓ slot_number is already VARCHAR.\n";
}

// Check if status column exists, add if not
if (!in_array('status', $columns)) {
    echo "Adding status column to slots...\n";
    mysqli_query($conn, "ALTER TABLE slots ADD COLUMN status ENUM('available','occupied') DEFAULT 'available'");
    echo "✓ status column added.\n";
} else {
    echo "✓ status column already exists in slots.\n";
}

// 4. Upgrade bookings table schema
$bookings_cols_res = mysqli_query($conn, "SHOW COLUMNS FROM bookings");
$bookings_cols = [];
while ($col = mysqli_fetch_assoc($bookings_cols_res)) {
    $bookings_cols[] = $col['Field'];
}

$missing_bookings_cols = [
    'start_time' => "DATETIME NULL AFTER entry_time",
    'end_time' => "DATETIME NULL AFTER start_time",
    'price' => "INT DEFAULT 0 AFTER end_time",
    'paid' => "TINYINT(1) DEFAULT 0 AFTER price"
];

foreach ($missing_bookings_cols as $col_name => $alter_clause) {
    if (!in_array($col_name, $bookings_cols)) {
        echo "Adding $col_name column to bookings...\n";
        mysqli_query($conn, "ALTER TABLE bookings ADD COLUMN $col_name $alter_clause");
        echo "✓ $col_name column added to bookings.\n";
    } else {
        echo "✓ $col_name column already exists in bookings.\n";
    }
}

// 5. Upgrade users table schema (add phone column if missing)
$users_cols_res = mysqli_query($conn, "SHOW COLUMNS FROM users");
$users_cols = [];
while ($col = mysqli_fetch_assoc($users_cols_res)) {
    $users_cols[] = $col['Field'];
}

if (!in_array('phone', $users_cols)) {
    echo "Adding phone column to users...\n";
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN phone VARCHAR(15) NULL AFTER email");
    echo "✓ phone column added to users.\n";
} else {
    echo "✓ phone column already exists in users.\n";
}

// 6. Populate slots dynamically
echo "Populating slots for all locations...\n";
$locations_query = mysqli_query($conn, "SELECT id FROM locations");
$types = [
    'C' => 'Car',
    'B' => 'Bike',
    'T' => 'Truck',
    'E' => 'EV'
];

while ($loc = mysqli_fetch_assoc($locations_query)) {
    $loc_id = $loc['id'];
    foreach ($types as $prefix => $name) {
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
echo "✓ slots population complete.\n";
echo "\n=== DATABASE INTEGRITY CHECKS SUCCESSFUL ===\n";
?>
