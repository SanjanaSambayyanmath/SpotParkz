<?php
session_start();
include "config.php";

if(!isset($_SESSION['user_name'])){
    header("Location: login.html");
    exit();
}

$user = $_SESSION['user_name'];

if(isset($_GET['id'])){

    $slot_id = $_GET['id'];

    // Get booking details and calculate elapsed seconds
    $sql = "SELECT *, (UNIX_TIMESTAMP(NOW()) - UNIX_TIMESTAMP(entry_time)) AS elapsed_seconds FROM bookings 
            WHERE slot_id='$slot_id' AND user_name='$user' AND exit_time IS NULL";

    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);

    if($row){

        $entry_time = $row['entry_time'];
        $exit_time = date("Y-m-d H:i:s");

        // Calculate hours from timezone-safe elapsed seconds
        $elapsed = intval($row['elapsed_seconds'] ?? 0);
        $hours = ceil($elapsed / 3600);
        if($hours < 1){ $hours = 1; }

        // Price per hour (example ₹20)
        $price_per_hour = 20;
        $total_price = $hours * $price_per_hour;

        // Update booking
        $update = "UPDATE bookings 
                   SET exit_time='$exit_time', price='$total_price'
                   WHERE id=".$row['id'];

        mysqli_query($conn, $update);

        // Make slot available
        mysqli_query($conn, "UPDATE slots SET status='available' WHERE id='$slot_id'");

        echo "<script>
                alert('Total Price: ₹$total_price');
                window.location.href='smart_dashboard.php';
              </script>";

    } else {
        echo "No active booking found!";
    }
}
?>
<script src="theme.js"></script>