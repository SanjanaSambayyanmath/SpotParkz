<?php
session_start();
include "config.php";

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = $_POST['booking_id'];

    // Fetch booking details
    $res = mysqli_query($conn, "SELECT * FROM bookings WHERE id = '$booking_id'");
    $booking = mysqli_fetch_assoc($res);

    if (!$booking) {
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
        exit();
    }

    $start_time = strtotime($booking['start_time']);
    $end_time = time();
    $diff = $end_time - $start_time;
    
    // Minimum 1 hour
    $hours = ceil($diff / 3600);
    if ($hours <= 0) $hours = 1;
    
    $rate = 50; // ₹50 per hour
    $amount = $hours * $rate;

    // Update booking
    $update_query = "UPDATE bookings SET 
                     exit_time = NOW(), 
                     end_time = NOW(), 
                     price = '$amount', 
                     paid = 1 
                     WHERE id = '$booking_id'";
    
    if (mysqli_query($conn, $update_query)) {
        // Release slot
        $slot_id = $booking['slot_id'];
        mysqli_query($conn, "UPDATE slots SET status = 'available' WHERE id = '$slot_id'");

        // Fetch user contact info
        $user_name = mysqli_real_escape_string($conn, $booking['user_name']);

        $subject = "ParkSmart - Payment Confirmation (Slot " . $booking['slot_id'] . ")";

        // Fetch slot label
        $slot_label = $booking['slot_id'];
        $slot_res = mysqli_query($conn, "SELECT slot_number FROM slots WHERE id='" . $booking['slot_id'] . "'");
        if ($slot_row = mysqli_fetch_assoc($slot_res)) {
            $slot_label = $slot_row['slot_number'];
        }

        $vehicle_no  = !empty($booking['vehicle_number']) ? $booking['vehicle_number'] : 'N/A';
        $entry_fmt   = date('d-M-Y h:i A', strtotime($booking['start_time']));
        $exit_fmt    = date('d-M-Y h:i A');

        // Rich HTML email message
        $email_message = "
        <html>
        <body style='font-family: Arial, sans-serif; color: #333; line-height: 1.6;'>
            <div style='max-width: 600px; margin: 0 auto; border: 1px solid #ddd; border-radius: 10px; overflow: hidden;'>
                <div style='background: #1e293b; color: white; padding: 20px; text-align: center;'>
                    <h1 style='margin: 0;'>ParkSmart</h1>
                    <p style='margin: 5px 0 0;'>Payment Confirmation</p>
                </div>
                <div style='padding: 20px;'>
                    <p>Hello <strong>$user_name</strong>,</p>
                    <p>Your parking payment was successful. Below are the transaction details:</p>
                    
                    <table style='width: 100%; border-collapse: collapse; margin: 20px 0;'>
                        <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Booking ID:</strong></td><td style='padding: 8px; border-bottom: 1px solid #eee;'>#$booking_id</td></tr>
                        <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Slot Number:</strong></td><td style='padding: 8px; border-bottom: 1px solid #eee;'>$slot_label</td></tr>
                        <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Vehicle Number:</strong></td><td style='padding: 8px; border-bottom: 1px solid #eee;'>$vehicle_no</td></tr>
                        <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Entry Time:</strong></td><td style='padding: 8px; border-bottom: 1px solid #eee;'>$entry_fmt</td></tr>
                        <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Exit Time:</strong></td><td style='padding: 8px; border-bottom: 1px solid #eee;'>$exit_fmt</td></tr>
                        <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Duration:</strong></td><td style='padding: 8px; border-bottom: 1px solid #eee;'>$hours hr(s)</td></tr>
                        <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Amount Paid:</strong></td><td style='padding: 8px; border-bottom: 1px solid #eee;'>Rs.$amount</td></tr>
                    </table>
                </div>
                <div style='background: #f1f5f9; padding: 15px; text-align: center; font-size: 0.8em; color: #94a3b8;'>
                    &copy; 2026 ParkSmart System. All rights reserved.
                </div>
            </div>
        </body>
        </html>";

        // Compact SMS message with all key details
        $sms_message = "ParkSmart Payment Done! Name: $user_name, Slot: $slot_label, Vehicle: $vehicle_no, In: $entry_fmt, Out: $exit_fmt, Paid: Rs.$amount";

        // --- SEND CONFIRMATION EMAIL AND SMS TO ALL REGISTERED CONTACTS ---
        $all_emails = [];
        $all_phones = [];
        
        // Get all contacts for this username
        $user_q = mysqli_query($conn, "SELECT email, phone FROM users WHERE name='$user_name'");
        while($user_row = mysqli_fetch_assoc($user_q)) {
            if(!empty($user_row['email'])) $all_emails[] = $user_row['email'];
            if(!empty($user_row['phone'])) $all_phones[] = $user_row['phone'];
        }
        
        // Also include phone from booking if it exists and isn't already added
        if(!empty($booking['phone'])) $all_phones[] = $booking['phone'];
        
        // Remove duplicates
        $all_emails = array_unique($all_emails);
        $all_phones = array_unique($all_phones);

        // Send Emails
        if(!empty($all_emails)) {
            require_once "mailer.php";
            foreach($all_emails as $dest_email) {
                sendRealEmail($dest_email, $subject, $email_message);
            }
        }

        // Send SMS
        if(!empty($all_phones)) {
            require_once "sms.php";
            foreach($all_phones as $dest_phone) {
                sendRealSMS($dest_phone, $sms_message);
            }
        }
        // ------------------------------------------------------------------

        echo json_encode([
            'success' => true, 
            'amount' => $amount, 
            'hours' => $hours,
            'receipt_url' => "receipt.php?id=$booking_id"
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
