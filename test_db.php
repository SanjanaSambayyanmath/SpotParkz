<?php
ob_start();

header('Content-Type: text/plain');
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "config.php";

echo "=== SPOTPARKZ REMOTE SCHEMA INSPECTOR ===\n\n";

if (!$conn) {
    die("❌ Connection failed!");
}
echo "✅ Connected successfully to remote database.\n\n";

// 1. Check locations table
echo "Checking 'locations' table...\n";
try {
    $res = mysqli_query($conn, "SELECT COUNT(*) as count FROM locations");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        echo "✅ locations table exists. Row count: " . $row['count'] . "\n";
        
        // Print location rows
        $rows_res = mysqli_query($conn, "SELECT * FROM locations");
        while ($row_data = mysqli_fetch_assoc($rows_res)) {
            echo "   - ID: {$row_data['id']} | Name: {$row_data['name']} | Lat: {$row_data['lat']} | Lng: {$row_data['lng']}\n";
        }
    } else {
        echo "❌ locations table query returned false.\n";
    }
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}

echo "\n----------------------------------------\n\n";

// 2. Check slots table columns
echo "Checking 'slots' table columns...\n";
try {
    $res = mysqli_query($conn, "SHOW COLUMNS FROM slots");
    if ($res) {
        echo "✅ slots table columns:\n";
        while ($row = mysqli_fetch_assoc($res)) {
            echo "   - Field: {$row['Field']} | Type: {$row['Type']} | Null: {$row['Null']} | Default: {$row['Default']}\n";
        }
    } else {
        echo "❌ slots table columns query returned false.\n";
    }
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}

echo "\n----------------------------------------\n\n";

// 3. Check slots count
echo "Checking slots count by location...\n";
try {
    $res = mysqli_query($conn, "SELECT location_id, COUNT(*) as count FROM slots GROUP BY location_id");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            echo "   - Location ID: {$row['location_id']} | Slots Count: {$row['count']}\n";
        }
    }
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}

mysqli_close($conn);

$output = ob_get_clean();
echo $output;

// Write to static file which bypasses epizy/InfinityFree anti-bot JS challenges
file_put_contents("test_db_output.txt", $output);
?>
