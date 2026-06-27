<?php
session_start();
include "config.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

/* ✅ ACCEPT BOTH GET & POST */
if(isset($_GET['id'])){
    $id = $_GET['id'];
    $price = $_GET['price'];
}
elseif(isset($_POST['id'])){
    $id = $_POST['id'];
    $price = $_POST['price'];
}
else{
    echo "Invalid Request";
    exit();
}

/* ✅ UPDATE BOOKING */
mysqli_query($conn, "UPDATE bookings 
    SET exit_time = NOW(), price = '$price', paid = 1 
    WHERE id = '$id'");

/* ✅ GET SLOT ID */
$res = mysqli_query($conn, "SELECT slot_id FROM bookings WHERE id='$id'");
$row = mysqli_fetch_assoc($res);

if(!$row){
    echo "Booking not found";
    exit();
}

$slot = $row['slot_id'];

/* ✅ FREE SLOT */
mysqli_query($conn, "UPDATE slots 
    SET status='available' 
    WHERE id='$slot'");

/* ✅ SUCCESS REDIRECT */
echo "<script>
        alert('Payment Successful ✅');
        window.location.href='receipt.php?id=$id';
      </script>";
?>
<script src="theme.js"></script>