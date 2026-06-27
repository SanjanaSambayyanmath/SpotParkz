<?php
define('IS_API', true);
session_start();
header('Content-Type: application/json');
include "config.php";

if (!isset($_SESSION['user_name'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $slot_id = $_POST['slot_id'];
    $vehicle_number = $_POST['vehicle'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $user_name = $_SESSION['user_name'];

    // Validate phone number: exactly 10 digits
    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid 10-digit phone number']);
        exit();
    }

    // Check if slot is already occupied
    $check = mysqli_query($conn, "SELECT status FROM slots WHERE id = '$slot_id'");
    $slot = mysqli_fetch_assoc($check);

    if ($slot['status'] === 'occupied') {
        echo json_encode(['success' => false, 'message' => 'Slot already occupied']);
        exit();
    }

    // Mark slot occupied
    mysqli_query($conn, "UPDATE slots SET status = 'occupied' WHERE id = '$slot_id'");

    // Insert booking
    $query = "INSERT INTO bookings (user_name, slot_id, phone, vehicle_number, entry_time, start_time) 
              VALUES ('$user_name', '$slot_id', '$phone', '$vehicle_number', NOW(), NOW())";
    
    if (mysqli_query($conn, $query)) {
        $booking_id = mysqli_insert_id($conn);
        echo json_encode(['success' => true, 'booking_id' => $booking_id]);
    } else {
        echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
