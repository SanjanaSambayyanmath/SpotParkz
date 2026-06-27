<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include "config.php";

if(!isset($_SESSION['user_name'])){
    header("Location: login.html");
    exit();
}

$user = $_SESSION['user_name'];

/* =========================
   🚗 BOOK SLOT (ENTRY)
========================= */
if(isset($_GET['id']) && !isset($_GET['exit'])){

    $id = $_GET['id'];

    // Check slot availability
    $check = mysqli_query($conn, "SELECT * FROM slots WHERE id='$id' AND status='available'");

    if(!$check){
        die("Error: " . mysqli_error($conn));
    }

    if(mysqli_num_rows($check) > 0){

        $phone = $_GET['phone'] ?? '';
        $vehicle = $_GET['vehicle'] ?? '';

        // Mark slot occupied
        mysqli_query($conn, "UPDATE slots SET status='occupied' WHERE id='$id'");

        // Insert booking
        mysqli_query($conn, "
            INSERT INTO bookings (user_name, slot_id, phone, vehicle_number, entry_time)
            VALUES ('$user', '$id', '$phone', '$vehicle', NOW())
        ");

        echo "<script>
            alert('Slot booked successfully!');
            window.location.href='smart_dashboard.php';
        </script>";

    } else {
        echo "<script>
            alert('Slot already occupied!');
            window.location.href='smart_dashboard.php';
        </script>";
    }
}


/* =========================
   🚪 EXIT SLOT + PRICE
========================= */
if(isset($_GET['exit'])){

    $booking_id = $_GET['exit'];

    // Fetch booking and calculate elapsed seconds
    $res = mysqli_query($conn, "SELECT *, (UNIX_TIMESTAMP(NOW()) - UNIX_TIMESTAMP(entry_time)) AS elapsed_seconds FROM bookings WHERE id='$booking_id'");

    if(!$res){
        die("Query Error: " . mysqli_error($conn));
    }

    $row = mysqli_fetch_assoc($res);

    if(!$row){
        die("Booking not found!");
    }

    $slot_id = $row['slot_id'];

    // Time calculation
    $elapsed = intval($row['elapsed_seconds'] ?? 0);

    if($elapsed < 0){
        $elapsed = 0;
    }

    // Convert to hours
    $hours = ceil($elapsed / 3600);

    // ✅ FIX HERE
    if($hours < 1){
        $hours = 1;
    }

    // Price calculation
    $rate = 20;
    $price = $hours * $rate;

    // Update booking
    mysqli_query($conn, "
        UPDATE bookings 
        SET exit_time = NOW(), price='$price' 
        WHERE id='$booking_id'
    ");

    // Free slot
    mysqli_query($conn, "UPDATE slots SET status='available' WHERE id='$slot_id'");

    echo "<script>
        alert('Payment pending!');
        window.location.href='payment.php?booking_id=$booking_id';
    </script>";
}
?>
<script src="theme.js"></script>