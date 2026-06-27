<?php
session_start();
include "config.php";

if(!isset($_SESSION['user_name'])){
    header("Location: login.html");
    exit();
}

if(isset($_GET['id'])){

    $slot_id = $_GET['id'];
    $user = $_SESSION['user_name'];

    // 1. Make slot available again
    $update = "UPDATE slots SET status='available' WHERE id='$slot_id'";
    mysqli_query($conn, $update);

    // 2. Delete booking record (only this user)
    $delete = "DELETE FROM bookings WHERE slot_id='$slot_id' AND user_name='$user'";
    mysqli_query($conn, $delete);

    echo "<script>
            alert('Booking cancelled successfully!');
            window.location.href='history.php';
          </script>";
}
?>
<script src="theme.js"></script>