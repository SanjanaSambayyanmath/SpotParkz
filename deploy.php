<?php
header('Content-Type: text/plain');
error_reporting(E_ALL);
ini_set('display_errors', 1);

$ftp_server = "ftpupload.net";
$ftp_user = "if0_41965967";
$ftp_pass = "IfwHT7w1XERo69";

echo "=== SpotParkz Auto-Deployer ===\n\n";

echo "Connecting to FTP server: $ftp_server...\n";
$conn_id = ftp_connect($ftp_server);
if (!$conn_id) {
    die("❌ Connection failed!");
}

echo "Logging in as: $ftp_user...\n";
if (@ftp_login($conn_id, $ftp_user, $ftp_pass)) {
    echo "✅ FTP login successful!\n";
} else {
    ftp_close($conn_id);
    die("❌ Login failed! Please check credentials.");
}

// Enable passive mode for firewalls
ftp_pasv($conn_id, true);

// Detect remote directory
$remote_dir = "/htdocs";
echo "Checking directory: $remote_dir...\n";
if (!@ftp_chdir($conn_id, $remote_dir)) {
    $remote_dir = "/spotparkz.infinityfreeapp.com/htdocs";
    echo "Switching to directory: $remote_dir...\n";
    if (!@ftp_chdir($conn_id, $remote_dir)) {
        ftp_close($conn_id);
        die("❌ Remote directory not found!");
    }
}
echo "✅ Active remote directory: " . ftp_pwd($conn_id) . "\n\n";

// List of updated files to upload
$files_to_upload = [
    'smart_dashboard.php',
    'payment.php',
    'book.php',
    'exit.php',
    'history.php',
    'upi_payment.php',
    'processing.php',
    'confirm_payment.php',
    'config.php',
    'index.css',
    'contact_process.php',
    'contact.html',
    'index.html',
    'about.html',
    'features.html',
    'profile.php',
    'update_profile.php',
    'login.html',
    'register.html',
    'login.php',
    'register.php',
    'find_parking.php',
    'location_details.php',
    'find_parking.html',
    'location_details.html',
    '.htaccess',
    'api_locations.php',
    'api_slots.php',
    'api_location_stats.php',
    'get_slots.php',
    'book_slot.php',
    'test_db.php'
];

echo "\n";

foreach ($files_to_upload as $file) {
    if (file_exists($file)) {
        echo "Uploading $file...";
        if (ftp_put($conn_id, $file, $file, FTP_BINARY)) {
            echo " ✓ SUCCESS\n";
        } else {
            echo " ✗ FAILED\n";
        }
    } else {
        echo "Skipping $file (local file does not exist)\n";
    }
}

ftp_close($conn_id);
echo "\n🎉 DEPLOYMENT TO LIVE WEBSITE COMPLETE!\n";
echo "Please clear your browser cache (Ctrl + F5) on spotparkz.infinityfreeapp.com to view the clean new UI.";
?>
