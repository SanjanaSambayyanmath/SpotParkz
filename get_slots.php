<?php
define('IS_API', true);
session_start();
header('Content-Type: application/json');
include "config.php";

$user_name = $_SESSION['user_name'] ?? null;

$query = "SELECT s.id, s.slot_number, s.status, b.id as booking_id, b.user_name as booked_by 
          FROM slots s 
          LEFT JOIN bookings b ON s.id = b.slot_id AND b.paid = 0";
$res = mysqli_query($conn, $query);

$slots = [];
while($row = mysqli_fetch_assoc($res)){
    $slots[] = [
        'id' => $row['id'],
        'slot_number' => $row['slot_number'],
        'status' => $row['status'],
        'booking_id' => $row['booking_id'],
        'is_mine' => ($user_name && $row['booked_by'] === $user_name)
    ];
}
echo json_encode($slots);
?>
