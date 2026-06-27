<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Authentication check
if (!isset($_SESSION['user_name']) && !isset($_GET['action']) && !isset($_POST['action'])) {
    header("Location: index.html");
    exit();
}

include "config.php";

// Set location from session or URL
if (isset($_GET['location_id'])) {
    $_SESSION['location_id'] = intval($_GET['location_id']);
}
$location_id = $_SESSION['location_id'] ?? 1;

// Fetch location details
$loc_res = mysqli_query($conn, "SELECT name FROM locations WHERE id=$location_id");
$location_name = "Belgaum Parking";
if ($loc_row = mysqli_fetch_assoc($loc_res)) {
    $location_name = $loc_row['name'];
}

// ================= BACKEND HANDLERS =================

// 1. AJAX: Get Slot Status
if (isset($_GET['action']) && $_GET['action'] == 'get_slots') {
    header('Content-Type: application/json');
    $user_name = $_SESSION['user_name'] ?? null;
    $location_id = $_SESSION['location_id'] ?? 1;
    $type = $_SESSION['initial_filter'] ?? null;

    // Map type to prefix
    $prefix = '';
    if ($type == 'Car') $prefix = 'C';
    elseif ($type == 'Bike') $prefix = 'B';
    elseif ($type == 'Truck') $prefix = 'T';
    elseif ($type == 'EV') $prefix = 'E';

    $query = "SELECT s.id, s.slot_number, s.status, b.id as booking_id, b.user_name as booked_by, 
              DATE_FORMAT(b.entry_time, '%Y-%m-%dT%H:%i:%s') as entry_time,
              (UNIX_TIMESTAMP(NOW()) - UNIX_TIMESTAMP(b.entry_time)) as elapsed_seconds
              FROM slots s 
              LEFT JOIN bookings b ON s.id = b.slot_id AND b.exit_time IS NULL
              WHERE s.location_id = $location_id";
    
    // Apply vehicle type filter
    if ($prefix) {
        $query .= " AND s.slot_number LIKE '$prefix%'";
    }

    $res = mysqli_query($conn, $query);
    if (!$res) {
        echo json_encode(['error' => mysqli_error($conn)]);
        exit();
    }
    $slots = [];
    while($row = mysqli_fetch_assoc($res)){
        $slots[] = [
            'id' => $row['id'],
            'slot_number' => $row['slot_number'],
            'status' => $row['status'],
            'booking_id' => $row['booking_id'],
            'entry_time' => $row['entry_time'],
            'elapsed_seconds' => isset($row['elapsed_seconds']) ? intval($row['elapsed_seconds']) : 0,
            'is_mine' => ($user_name && $row['booked_by'] === $user_name)
        ];
    }
    echo json_encode($slots);
    exit();
}

// 2. Action: Register
if (isset($_POST['action']) && $_POST['action'] == 'register') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    $check = mysqli_query($conn, "SELECT * FROM users WHERE email='$email'");
    if(mysqli_num_rows($check) > 0){
        echo json_encode(['success' => false, 'message' => 'Email already exists']);
    } else {
        $sql = "INSERT INTO users (name, email, password) VALUES ('$name', '$email', '$password')";
        if(mysqli_query($conn, $sql)){
            $_SESSION['user_name'] = $name;
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
        }
    }
    exit();
}

// 3. Action: Login
if (isset($_POST['action']) && $_POST['action'] == 'login') {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    
    $res = mysqli_query($conn, "SELECT * FROM users WHERE email='$email'");
    if($user = mysqli_fetch_assoc($res)){
        if(password_verify($password, $user['password'])){
            $_SESSION['user_name'] = $user['name'];
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid Password']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found']);
    }
    exit();
}

// 4. Action: Book Slot
if (isset($_POST['action']) && $_POST['action'] == 'book') {
    if(!isset($_SESSION['user_name'])) {
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
        exit();
    }
    $slot_id = $_POST['slot_id'];
    $user_name = $_SESSION['user_name'];
    $vehicle = mysqli_real_escape_string($conn, $_POST['vehicle']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);

    // Validate phone number: exactly 10 digits
    if (!preg_match('/^[0-9]{10}$/', $_POST['phone'])) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid 10-digit phone number']);
        exit();
    }

    // Ensure vehicle and phone are not already actively parked
    $check_active = mysqli_query($conn, "SELECT id FROM bookings WHERE (vehicle_number='$vehicle' OR phone='$phone') AND paid=0");
    if(mysqli_num_rows($check_active) > 0) {
        echo json_encode(['success' => false, 'message' => 'This vehicle or phone number is already actively parked in another slot!']);
        exit();
    }

    mysqli_query($conn, "START TRANSACTION");
    $check = mysqli_query($conn, "SELECT status FROM slots WHERE id='$slot_id' FOR UPDATE");
    $row = mysqli_fetch_assoc($check);
    if($row['status'] == 'available'){
        mysqli_query($conn, "UPDATE slots SET status='occupied' WHERE id='$slot_id'");
        $sql = "INSERT INTO bookings (user_name, slot_id, vehicle_number, phone, entry_time, paid) 
                VALUES ('$user_name', '$slot_id', '$vehicle', '$phone', NOW(), 0)";
        if(mysqli_query($conn, $sql)){
            $booking_id = mysqli_insert_id($conn);
            mysqli_query($conn, "COMMIT");

            $slot_label = "Unknown";
            $slot_q = mysqli_query($conn, "SELECT slot_number FROM slots WHERE id='$slot_id'");
            if($slot_row = mysqli_fetch_assoc($slot_q)) {
                $slot_label = $slot_row['slot_number'];
            }

            $entry_date = date('d-M-Y');
            $entry_time = date('h:i A');

            $subject = "ParkSmart - Booking Confirmed (Slot $slot_label)";

            $email_message = "
            <html>
            <body style='font-family: Arial, sans-serif; color: #333; line-height: 1.6;'>
                <div style='max-width: 600px; margin: 0 auto; border: 1px solid #ddd; border-radius: 10px; overflow: hidden;'>
                    <div style='background: #1e293b; color: white; padding: 20px; text-align: center;'>
                        <h1 style='margin: 0;'>ParkSmart</h1>
                        <p style='margin: 5px 0 0;'>Booking Confirmation</p>
                    </div>
                    <div style='padding: 20px;'>
                        <p>Hello <strong>$user_name</strong>,</p>
                        <p>Your parking slot has been successfully reserved. Below are your booking details:</p>
                        
                        <table style='width: 100%; border-collapse: collapse; margin: 20px 0;'>
                            <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Booking ID:</strong></td><td style='padding: 8px; border-bottom: 1px solid #eee;'>#$booking_id</td></tr>
                            <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Slot Number:</strong></td><td style='padding: 8px; border-bottom: 1px solid #eee;'>$slot_label</td></tr>
                            <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Vehicle Number:</strong></td><td style='padding: 8px; border-bottom: 1px solid #eee;'>$vehicle</td></tr>
                            <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Entry Date:</strong></td><td style='padding: 8px; border-bottom: 1px solid #eee;'>$entry_date</td></tr>
                            <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Entry Time:</strong></td><td style='padding: 8px; border-bottom: 1px solid #eee;'>$entry_time</td></tr>
                        </table>
                        
                        <p style='background: #f8fafc; padding: 15px; border-radius: 5px; font-size: 0.9em; color: #64748b;'>
                            <strong>Note:</strong> The parking rate is Rs.20 per hour. Please ensure you have your digital receipt ready when exiting.
                        </p>
                    </div>
                    <div style='background: #f1f5f9; padding: 15px; text-align: center; font-size: 0.8em; color: #94a3b8;'>
                        &copy; 2026 ParkSmart System. All rights reserved.
                    </div>
                </div>
            </body>
            </html>";

            $sms_message = "ParkSmart: Slot $slot_label booked! ID:#$booking_id. Name: $user_name, Vehicle: $vehicle, Time: $entry_time. Show this at exit.";

            // --- SEND CONFIRMATION EMAIL AND SMS TO ALL REGISTERED CONTACTS ---
            $all_emails = [];
            $all_phones = [];
            
            // Get all contacts for this username
            $user_q = mysqli_query($conn, "SELECT email, phone FROM users WHERE name='$user_name'");
            while($user_row = mysqli_fetch_assoc($user_q)) {
                if(!empty($user_row['email'])) $all_emails[] = $user_row['email'];
                if(!empty($user_row['phone'])) $all_phones[] = $user_row['phone'];
            }
            
            // Also include the phone provided in the booking form
            if(!empty($phone)) $all_phones[] = $phone;
            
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

            echo json_encode(['success' => true, 'booking_id' => $booking_id]);
        } else {
            mysqli_query($conn, "ROLLBACK");
            echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
        }
    } else {
        mysqli_query($conn, "ROLLBACK");
        echo json_encode(['success' => false, 'message' => 'Slot already occupied']);
    }
    exit();
}

// 5. Action: Exit/Pay
if (isset($_POST['action']) && $_POST['action'] == 'exit') {
    $booking_id = $_POST['booking_id'];
    $amount = $_POST['amount'] ?? 1;
    
    mysqli_query($conn, "START TRANSACTION");
    $res = mysqli_query($conn, "SELECT b.*, s.slot_number FROM bookings b JOIN slots s ON b.slot_id = s.id WHERE b.id='$booking_id' FOR UPDATE");
    $booking = mysqli_fetch_assoc($res);
    
    if($booking){
        $slot_id = $booking['slot_id'];
        $user_name = $booking['user_name'];
        $slot_label = $booking['slot_number'];
        $vehicle = $booking['vehicle_number'];
        $exit_time = date('Y-m-d H:i:s');
        
        mysqli_query($conn, "UPDATE slots SET status='available' WHERE id='$slot_id'");
        mysqli_query($conn, "UPDATE bookings SET exit_time='$exit_time', price='$amount', paid=1 WHERE id='$booking_id'");
        mysqli_query($conn, "COMMIT");

        // --- SEND FINAL RECEIPT EMAIL AND SMS ---
        $exit_display = date('d-M-Y h:i A');
        $subject = "ParkSmart - Exit Receipt (#$booking_id)";
        $email_message = "
        <html>
        <body style='font-family: Arial, sans-serif; color: #333;'>
            <div style='max-width: 600px; margin: 0 auto; border: 1px solid #ddd; border-radius: 10px; overflow: hidden;'>
                <div style='background: #10b981; color: white; padding: 20px; text-align: center;'>
                    <h1 style='margin: 0;'>ParkSmart Receipt</h1>
                </div>
                <div style='padding: 20px;'>
                    <p>Hello <strong>$user_name</strong>,</p>
                    <p>Your parking session is complete. Here is your final receipt:</p>
                    <table style='width: 100%; border-collapse: collapse;'>
                        <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Booking ID:</strong></td><td>#$booking_id</td></tr>
                        <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Slot:</strong></td><td>$slot_label</td></tr>
                        <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Vehicle:</strong></td><td>$vehicle</td></tr>
                        <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Amount Paid:</strong></td><td>Rs. $amount.00</td></tr>
                        <tr><td style='padding: 8px; border-bottom: 1px solid #eee;'><strong>Exit Time:</strong></td><td>$exit_display</td></tr>
                    </table>
                    <p style='text-align: center; margin-top: 20px;'>
                        <a href='http://".$_SERVER['HTTP_HOST']."/parking_system/receipt.php?id=$booking_id' style='background: #3b82f6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Download PDF Invoice</a>
                    </p>
                </div>
            </div>
        </body>
        </html>";

        $sms_message = "ParkSmart Receipt: ID:#$booking_id. Amount: Rs.$amount. Slot: $slot_label. Paid via Digital Gateway. Download: http://".$_SERVER['HTTP_HOST']."/parking_system/receipt.php?id=$booking_id";

        $user_q = mysqli_query($conn, "SELECT email, phone FROM users WHERE name='$user_name'");
        while($user_row = mysqli_fetch_assoc($user_q)) {
            if(!empty($user_row['email'])) {
                require_once "mailer.php";
                sendRealEmail($user_row['email'], $subject, $email_message);
            }
            if(!empty($user_row['phone'])) {
                require_once "sms.php";
                sendRealSMS($user_row['phone'], $sms_message);
            }
        }
        // Also send to booking phone
        if(!empty($booking['phone'])) {
            require_once "sms.php";
            sendRealSMS($booking['phone'], $sms_message);
        }

        echo json_encode(['success' => true]);
    } else {
        mysqli_query($conn, "ROLLBACK");
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
    }
    exit();
}



?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | ParkSmart</title>
    
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    
    <style>
        :root {
            --primary: #22c55e;
            --primary-glow: rgba(34, 197, 94, 0.4);
            --secondary: #3b82f6;
            --secondary-glow: rgba(59, 130, 246, 0.4);
            --danger: #ef4444;
            --danger-glow: rgba(239, 68, 68, 0.3);
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --border-glass: rgba(255, 255, 255, 0.08);
            --bg-card: rgba(15, 23, 42, 0.6);
        }

        html {
            overflow: hidden;
            width: 100%;
            height: 100%;
        }
        body {
            background: #020617;
            display: flex;
            width: 100vw;
            height: 100vh;
            overflow: hidden;
            font-family: 'Outfit', sans-serif;
            color: white;
            margin: 0;
            position: relative;
        }

        /* --- Floating Mesh Gradients --- */
        .orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(120px);
            z-index: -1;
            opacity: 0.2;
            animation: orbMove 25s infinite alternate ease-in-out;
        }
        .orb-1 { width: 600px; height: 600px; background: radial-gradient(circle, var(--primary) 0%, transparent 70%); top: -150px; right: -150px; }
        .orb-2 { width: 500px; height: 500px; background: radial-gradient(circle, var(--secondary) 0%, transparent 70%); bottom: -100px; left: -100px; animation-delay: -7s; }
        @keyframes orbMove { from { transform: translate(0, 0) scale(1); } to { transform: translate(-100px, 100px) scale(1.1); } }

        .glass-card { 
            background: var(--bg-card); 
            backdrop-filter: blur(24px); 
            border: 1px solid var(--border-glass); 
            border-radius: 24px; 
            box-shadow: 0 20px 40px -10px rgba(0,0,0,0.5);
            transition: all 0.4s ease;
        }
        
        .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.85); backdrop-filter: blur(12px); display: none; align-items: center; justify-content: center; z-index: 2000; animation: fadeIn 0.3s ease; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        
        .modal-card { width: 95%; max-width: 450px; padding: 40px; position: relative; background: #0f172a; border-radius: 32px; border: 1px solid var(--border-glass); box-shadow: 0 30px 60px rgba(0,0,0,0.8); }
        .close-btn { position: absolute; top: 24px; right: 24px; cursor: pointer; color: var(--text-secondary); transition: 0.3s; }
        .close-btn:hover { color: white; transform: rotate(90deg); }
        
        .form-group { margin-bottom: 24px; }
        .form-group label { display: block; margin-bottom: 10px; color: var(--text-secondary); font-size: 0.85rem; font-weight: 600; letter-spacing: 0.5px; }
        .form-group input { width: 100%; padding: 14px; border-radius: 14px; border: 1px solid var(--border-glass); background: rgba(255,255,255,0.03); color: white; transition: 0.3s; }
        .form-group input:focus { border-color: var(--primary); background: rgba(255,255,255,0.06); outline: none; box-shadow: 0 0 0 4px var(--primary-glow); }
        
        .btn { box-sizing: border-box; padding: 14px 28px; border-radius: 100px; cursor: pointer; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; gap: 10px; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); border: none; text-decoration: none; }
        .btn-primary { background: white; color: black; }
        .btn-primary:hover { transform: translateY(-5px); background: var(--primary); color: white; box-shadow: 0 15px 30px var(--primary-glow); }
        .btn-secondary { background: rgba(255,255,255,0.05); color: white; border: 1px solid var(--border-glass); }
        .btn-secondary:hover { background: rgba(255,255,255,0.1); transform: translateY(-3px); }
        
        .toast { position: fixed; bottom: 30px; right: 30px; background: rgba(15, 23, 42, 0.9); backdrop-filter: blur(12px); padding: 18px 24px; border-radius: 16px; border: 1px solid var(--border-glass); border-left: 4px solid var(--primary); box-shadow: 0 20px 40px rgba(0,0,0,0.4); display: flex; align-items: center; gap: 12px; z-index: 3000; animation: slideIn 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        @keyframes slideIn { from { transform: translateX(100%) scale(0.8); opacity: 0; } to { transform: translateX(0) scale(1); opacity: 1; } }
        .toast.error { border-left-color: var(--danger); }
        
        .filter-chip { background: rgba(255,255,255,0.03); border: 1px solid var(--border-glass); padding: 10px 20px; border-radius: 100px; cursor: pointer; color: var(--text-secondary); display: flex; align-items: center; gap: 8px; transition: 0.4s; font-weight: 600; font-size: 0.9rem; }
        .filter-chip:hover { background: rgba(255,255,255,0.08); color: white; transform: translateY(-2px); }
        .filter-chip.active { background: var(--primary); color: white; border-color: var(--primary); box-shadow: 0 10px 20px var(--primary-glow); }

        /* Sidebar */
        .sidebar { 
            width: 280px; 
            background: rgba(15, 23, 42, 0.4); 
            backdrop-filter: blur(30px); 
            border-right: 1px solid var(--border-glass); 
            padding: 40px 20px; 
            z-index: 100;
            transition: all 0.5s cubic-bezier(0.23, 1, 0.32, 1);
            position: relative;
        }
        .sidebar.collapsed {
            width: 88px;
            padding: 40px 14px;
        }
        .sidebar.collapsed .brand-text, .sidebar.collapsed .nav-text {
            display: none;
        }
        .sidebar-logo { margin-bottom: 50px; padding: 0 10px; }
        .nav-list { list-style: none; padding: 0; }
        .nav-item { 
            display: flex; 
            align-items: center; 
            gap: 16px; 
            padding: 14px 18px; 
            border-radius: 16px; 
            color: var(--text-secondary); 
            text-decoration: none; 
            margin-bottom: 12px; 
            transition: all 0.3s;
            font-weight: 500;
        }
        .nav-item:hover { background: rgba(255, 255, 255, 0.05); color: white; }
        .nav-item.active { background: var(--primary-glow); color: var(--primary); border: 1px solid rgba(34, 197, 94, 0.2); }
        .nav-item.logout { color: var(--danger); margin-top: 40px; }
        .nav-item.logout:hover { background: var(--danger-glow); color: white; }

        .main { 
            flex: 1; 
            overflow-y: auto; 
            padding: 40px 24px; 
            transition: 0.5s; 
            -ms-overflow-style: none;  /* IE and Edge */
            scrollbar-width: none;  /* Firefox */
        }
        .main::-webkit-scrollbar {
            display: none; /* Hide scrollbar for Chrome, Safari and Opera */
        }
        .toggle-btn {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border-glass);
            color: white;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: 0.3s;
        }
        .toggle-btn:hover { background: var(--primary); color: white; border-color: var(--primary); box-shadow: 0 0 15px var(--primary-glow); }
        
        .brand-icon { height: 40px; width: auto; filter: drop-shadow(0 0 8px var(--primary-glow)); }
        .brand-text { font-weight: 800; font-size: 1.4rem; letter-spacing: -1px; background: linear-gradient(135deg, #fff, #94a3b8); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }

        .stats-bar { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; margin-bottom: 40px; }
        .stat-card { padding: 24px; display: flex; align-items: center; gap: 20px; animation: fadeInUp 0.8s ease backwards; }
        .stat-card:nth-child(2) { animation-delay: 0.1s; }
        .stat-card:nth-child(3) { animation-delay: 0.2s; }
        .stat-card:hover { border-color: rgba(255,255,255,0.2); transform: translateY(-5px); }
        
        .stat-icon-box { width: 60px; height: 60px; border-radius: 18px; background: rgba(255, 255, 255, 0.03); display: flex; align-items: center; justify-content: center; font-size: 28px; color: var(--primary); border: 1px solid var(--border-glass); transition: 0.4s; }
        .stat-card:hover .stat-icon-box { background: var(--primary); color: white; transform: rotate(10deg); box-shadow: 0 0 20px var(--primary-glow); }
        .stat-info h4 { margin: 0; font-size: 0.85rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 1px; }
        .stat-info .value { font-size: 1.8rem; font-weight: 800; margin-top: 4px; }
        
        /* PARKING LAYOUT */
        .parking-map {
            background: rgba(15, 23, 42, 0.25);
            border-radius: 40px; padding: 60px 40px;
            border: 1px solid var(--border-glass);
            box-shadow: inset 0 0 100px rgba(0,0,0,0.6);
            margin-bottom: 30px;
            overflow: auto;
            display: flex; flex-direction: column;
            position: relative;
            backdrop-filter: blur(12px);
            transition: background 1s ease, box-shadow 1s ease;
            -ms-overflow-style: none;  /* IE and Edge */
            scrollbar-width: none;  /* Firefox */
        }
        .parking-map::-webkit-scrollbar {
            display: none; /* Hide scrollbar for Chrome, Safari and Opera */
        }

        /* Ambient Adaptive Gradients based on current filter */
        .parking-map::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 40px;
            pointer-events: none;
            opacity: 0.08;
            transition: background 1s ease;
            z-index: 0;
        }
        .parking-map.glow-Car::after {
            background: radial-gradient(circle at center, #22c55e 0%, transparent 70%);
            opacity: 0.12;
        }
        .parking-map.glow-Bike::after {
            background: radial-gradient(circle at center, #3b82f6 0%, transparent 70%);
            opacity: 0.12;
        }
        .parking-map.glow-Truck::after {
            background: radial-gradient(circle at center, #f59e0b 0%, transparent 70%);
            opacity: 0.12;
        }
        .parking-map.glow-EV::after {
            background: radial-gradient(circle at center, #a855f7 0%, transparent 70%);
            opacity: 0.12;
        }

        .parking-row {
            display: flex; justify-content: space-between; gap: 24px; flex-wrap: nowrap;
            padding: 15px 0; width: 100%;
            position: relative;
            z-index: 2;
        }

        /* Upgraded 3D Asphalt Scrolling Road Lane */
        .road-lane {
            min-width: 100%; height: 120px; 
            background: linear-gradient(180deg, #090d16 0%, #151e2e 40%, #151e2e 60%, #090d16 100%);
            border-top: 2px dashed rgba(255,255,255,0.05);
            border-bottom: 2px dashed rgba(255,255,255,0.05);
            margin: 40px 0; display: flex; align-items: center;
            justify-content: center; position: relative; overflow: hidden;
            flex-shrink: 0;
            box-shadow: inset 0 25px 35px rgba(0,0,0,0.8), inset 0 -25px 35px rgba(0,0,0,0.8);
            z-index: 2;
        }

        /* Horizontal Scrolling Dashed Lane Lines */
        .road-lane::before {
            content: ""; position: absolute; top: 50%; left: 0; right: 0;
            height: 4px; background: repeating-linear-gradient(90deg, #22c55e 0, #22c55e 30px, transparent 30px, transparent 60px);
            transform: translateY(-50%); opacity: 0.25;
            animation: moveLane 2.5s linear infinite;
            filter: drop-shadow(0 0 4px #22c55e);
            transition: background 0.8s ease, filter 0.8s ease;
        }

        /* Match road line color with current tab dynamically */
        .parking-map.glow-Car .road-lane::before { background: repeating-linear-gradient(90deg, #22c55e 0, #22c55e 30px, transparent 30px, transparent 60px); filter: drop-shadow(0 0 4px #22c55e); }
        .parking-map.glow-Bike .road-lane::before { background: repeating-linear-gradient(90deg, #3b82f6 0, #3b82f6 30px, transparent 30px, transparent 60px); filter: drop-shadow(0 0 4px #3b82f6); }
        .parking-map.glow-Truck .road-lane::before { background: repeating-linear-gradient(90deg, #f59e0b 0, #f59e0b 30px, transparent 30px, transparent 60px); filter: drop-shadow(0 0 4px #f59e0b); }
        .parking-map.glow-EV .road-lane::before { background: repeating-linear-gradient(90deg, #a855f7 0, #a855f7 30px, transparent 30px, transparent 60px); filter: drop-shadow(0 0 4px #a855f7); }

        @keyframes moveLane { from { background-position: 0 0; } to { background-position: 60px 0; } }

        #road-lane-label {
            font-weight: 900; font-size: 28px; letter-spacing: 12px;
            color: rgba(255, 255, 255, 0.05); text-transform: uppercase;
            text-shadow: 0 0 20px rgba(255,255,255,0.05);
            transition: all 0.5s ease;
            position: relative;
            z-index: 5;
        }

        .parking-map.glow-Car #road-lane-label { color: rgba(34, 197, 94, 0.12); text-shadow: 0 0 15px rgba(34, 197, 94, 0.2); }
        .parking-map.glow-Bike #road-lane-label { color: rgba(59, 130, 246, 0.12); text-shadow: 0 0 15px rgba(59, 130, 246, 0.2); }
        .parking-map.glow-Truck #road-lane-label { color: rgba(245, 158, 11, 0.12); text-shadow: 0 0 15px rgba(245, 158, 11, 0.2); }
        .parking-map.glow-EV #road-lane-label { color: rgba(168, 85, 247, 0.12); text-shadow: 0 0 15px rgba(168, 85, 247, 0.2); }

        /* Upgraded Glassmorphic Slot Cards */
        .slot {
            flex: 1;
            min-width: 120px; height: 195px;
            display: flex; flex-direction: column; align-items: center; justify-content: space-between;
            padding: 22px 14px; position: relative; cursor: pointer; 
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border-radius: 24px; background: rgba(255, 255, 255, 0.015);
            backdrop-filter: blur(8px);
            border: 1.5px solid var(--border-glass);
            opacity: 0; transform: translateY(30px) scale(0.9);
        }
        .slot.show { opacity: 1; transform: translateY(0) scale(1); }
        .slot:hover { 
            transform: translateY(-14px) scale(1.04); border-color: var(--primary); 
            background: rgba(34, 197, 94, 0.05); box-shadow: 0 25px 40px -15px var(--primary-glow); 
        }
        .slot.occupied { border-color: rgba(239, 68, 68, 0.2); background: rgba(239, 68, 68, 0.02); cursor: default; }
        .slot.occupied:hover { transform: none; border-color: rgba(239, 68, 68, 0.25); box-shadow: none; background: rgba(239, 68, 68, 0.02); }

        /* Shifting Active Mesh Slot (My Slot) */
        .slot.my-slot { 
            border-color: var(--secondary); 
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.15) 0%, rgba(168, 85, 247, 0.15) 100%);
            box-shadow: 0 0 35px rgba(59, 130, 246, 0.3), inset 0 0 20px rgba(59, 130, 246, 0.1); 
            animation: activeShimmer 4s ease infinite alternate;
        }

        @keyframes activeShimmer {
            0% {
                background: linear-gradient(135deg, rgba(59, 130, 246, 0.15) 0%, rgba(168, 85, 247, 0.15) 100%);
                border-color: rgba(59, 130, 246, 0.5);
                box-shadow: 0 0 35px rgba(59, 130, 246, 0.3);
            }
            100% {
                background: linear-gradient(135deg, rgba(168, 85, 247, 0.2) 0%, rgba(59, 130, 246, 0.2) 100%);
                border-color: rgba(168, 85, 247, 0.5);
                box-shadow: 0 0 35px rgba(168, 85, 247, 0.3);
            }
        }
        .slot.my-slot:hover { transform: translateY(-8px) scale(1.02); box-shadow: 0 25px 45px rgba(59, 130, 246, 0.4); }
        
        .slot-id { position: absolute; top: 14px; left: 16px; font-size: 0.65rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; }
        .slot-label { font-size: 0.95rem; font-weight: 800; color: white; margin-top: auto; letter-spacing: 1.5px; }
        .occupant-name { font-size: 0.7rem; color: var(--danger); font-weight: 700; margin-top: 5px; text-align: center; max-width: 90%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; background: var(--danger-glow); padding: 4px 10px; border-radius: 8px; border: 1px solid rgba(239, 68, 68, 0.2); }
        
        .car-icon { 
            width: 50px; height: 90px; transition: 0.5s cubic-bezier(0.23, 1, 0.32, 1); 
            filter: drop-shadow(0 15px 15px rgba(0,0,0,0.8));
        }
        .slot:hover .car-icon { transform: translateY(-4px) scale(1.03); filter: drop-shadow(0 20px 20px rgba(0,0,0,0.9)); }

        /* Floating Dust Light Particles background */
        .particle {
            position: absolute;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 50%;
            pointer-events: none;
            z-index: 1;
            animation: drift 15s infinite linear;
            transition: background 0.8s ease;
        }
        .parking-map.glow-Car .particle { background: rgba(34, 197, 94, 0.15); }
        .parking-map.glow-Bike .particle { background: rgba(59, 130, 246, 0.15); }
        .parking-map.glow-Truck .particle { background: rgba(245, 158, 11, 0.15); }
        .parking-map.glow-EV .particle { background: rgba(168, 85, 247, 0.15); }

        @keyframes drift {
            0% { transform: translateY(100%) translateX(0) scale(0.8); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-20%) translateX(50px) scale(1.2); opacity: 0; }
        }

        .active-session-bar { position: fixed; bottom: 40px; right: 40px; width: 340px; padding: 28px; z-index: 1000; animation: slideIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .live-timer { font-size: 2.2rem; font-weight: 800; color: var(--secondary); text-shadow: 0 0 15px var(--secondary-glow); font-variant-numeric: tabular-nums; }

        /* --- Payment Steps Modal Styles --- */
        .payment-step {
            display: none;
        }
        .payment-step.active {
            display: block;
            animation: fadeIn 0.4s ease;
        }
        
        .app-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px;
            margin: 24px 0;
        }
        
        .app-btn {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--border-glass);
            border-radius: 16px;
            height: 56px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        
        .app-btn:hover {
            background: rgba(255, 255, 255, 0.06);
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px -10px var(--primary-glow);
        }
        
        .app-btn img {
            max-height: 28px;
            max-width: 80%;
            width: auto;
            object-fit: contain;
        }

        /* Modal Scanning Experience */
        .modal-scanner-outer {
            position: relative;
            background: white;
            padding: 16px;
            border-radius: 20px;
            display: inline-block;
            margin-bottom: 24px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0,0,0,0.4);
        }
        .modal-scanner-laser {
            position: absolute;
            left: 0;
            width: 100%;
            height: 3px;
            background: var(--primary);
            box-shadow: 0 0 8px var(--primary);
            z-index: 2;
            animation: modalScan 3s linear infinite;
        }
        @keyframes modalScan {
            0% { top: 0%; opacity: 0.8; }
            50% { top: 100%; opacity: 1; }
            100% { top: 0%; opacity: 0.8; }
        }
        
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        
        @media (max-width: 992px) { .sidebar { width: 88px; } .sidebar .brand-text, .sidebar .nav-text { display: none; } .main { padding: 30px 20px; } }
        @media (max-width: 768px) { .sidebar { display: none; } .stats-bar { grid-template-columns: 1fr; } .active-session-bar { width: calc(100% - 40px); right: 20px; bottom: 20px; } }
    </style>
</head>
<body>
    <!-- Background Elements -->
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>

    <aside class="sidebar">
        <div class="sidebar-logo">
            <a href="index.html" class="brand-logo">
                <img src="assets/logo.png" alt="Logo" class="brand-icon">
                <span class="brand-text">SpotParkz</span>
            </a>
        </div>
        <ul class="nav-list">
            <li><a href="#" class="nav-item active"><span class="material-symbols-outlined">dashboard</span> <span class="nav-text">Dashboard</span></a></li>
            <li><a href="history.php" class="nav-item"><span class="material-symbols-outlined">history</span> <span class="nav-text">Booking History</span></a></li>
            <li><a href="profile.php" class="nav-item"><span class="material-symbols-outlined">person</span> <span class="nav-text">My Profile</span></a></li>
            <li><a href="logout.php" class="nav-item logout"><span class="material-symbols-outlined">logout</span> <span class="nav-text">Sign Out</span></a></li>
        </ul>
    </aside>

    <main class="main">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 48px;">
            <div style="display: flex; align-items: center; gap: 24px;">
                <button class="toggle-btn" onclick="toggleSidebar()">
                    <span class="material-symbols-outlined">menu_open</span>
                </button>
                <div>
                    <h1 style="margin: 0; font-size: 2rem; font-weight: 800; letter-spacing: -0.5px;">Live <span style="color: var(--primary);">Monitoring</span></h1>
                    <p style="font-size: 0.9rem; color: var(--text-secondary); margin-top: 4px; display: flex; align-items: center; gap: 6px;">
                        <span class="material-symbols-outlined" style="font-size: 18px; color: var(--primary);">location_on</span>
                        <?php echo $location_name; ?>
                    </p>
                </div>
            </div>
            <div class="glass-card" style="padding: 10px 24px; display: flex; align-items: center; gap: 12px; border-radius: 100px;">
                <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--primary-glow); display: flex; align-items: center; justify-content: center;">
                    <span class="material-symbols-outlined" style="font-size: 20px; color: var(--primary);">person</span>
                </div>
                <span style="font-weight: 600; font-size: 0.95rem;"><?php echo $_SESSION['user_name']; ?></span>
            </div>
        </header>

        <div class="stats-bar">
            <div class="glass-card stat-card"><div class="stat-icon-box"><span class="material-symbols-outlined">grid_view</span></div><div class="stat-info"><h4>Total</h4><div class="value" id="stat-total">0</div></div></div>
            <div class="glass-card stat-card"><div class="stat-icon-box"><span class="material-symbols-outlined">check_circle</span></div><div class="stat-info"><h4>Available</h4><div class="value" id="stat-available">0</div></div></div>
            <div class="glass-card stat-card"><div class="stat-icon-box"><span class="material-symbols-outlined">block</span></div><div class="stat-info"><h4>Occupied</h4><div class="value" id="stat-occupied">0</div></div></div>
        </div>

        <div style="margin-bottom: 32px; display: flex; gap: 12px; flex-wrap: wrap;">
            <button class="filter-chip active" id="filter-Car" onclick="setFilter('Car', this)"><span class="material-symbols-outlined">directions_car</span> Car</button>
            <button class="filter-chip" id="filter-Bike" onclick="setFilter('Bike', this)"><span class="material-symbols-outlined">two_wheeler</span> Vehicle</button>
            <button class="filter-chip" id="filter-Truck" onclick="setFilter('Truck', this)"><span class="material-symbols-outlined">local_shipping</span> Heavy Vehicle</button>
            <button class="filter-chip" id="filter-EV" onclick="setFilter('EV', this)"><span class="material-symbols-outlined">ev_station</span> EV Charging</button>
        </div>

        <div class="parking-map fade-in-up" id="map-container" style="animation-delay: 0.3s;">
            <div style="width: 100%;">
                <div id="row-top" class="parking-row"></div>
                <div class="road-lane">
                    <span id="road-lane-label">PARKING ZONE</span>
                </div>
                <div id="row-bottom" class="parking-row"></div>
            </div>
        </div>
    </main>

    <div id="active-session" class="glass-card active-session-bar" style="display: none;">
        <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 24px;">
            <div class="stat-icon-box" style="width: 50px; height: 50px; background: var(--secondary-glow); color: var(--secondary); border: none;">
                <span class="material-symbols-outlined">timer</span>
            </div>
            <div>
                <h4 style="font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 1px;">Active Session</h4>
                <div id="live-timer" class="live-timer">00:00:00</div>
            </div>
        </div>
        <button class="btn btn-primary" style="width: 100%; background: var(--danger); color: white;" onclick="startExitProcess()">
            <span class="material-symbols-outlined">logout</span> Release Slot
        </button>
    </div>

    <div id="booking-modal" class="modal-overlay">
        <div class="modal-card">
            <span class="material-symbols-outlined close-btn" onclick="closeModal()">close</span>
            <h2>Reserve Slot</h2>
            <div class="form-group"><label>Vehicle Number</label><input type="text" id="book-vehicle"></div>
            <div class="form-group"><label>Contact Phone</label><input type="text" id="book-phone"></div>
            <button class="btn btn-primary" style="width: 100%;" onclick="confirmBooking()">Confirm</button>
        </div>
    </div>

    <!-- PAYMENT MODAL -->
    <div id="payment-modal" class="modal-overlay">
        <div class="modal-card">
            <span class="material-symbols-outlined close-btn" onclick="closeModal()">close</span>
            
            <!-- Step 1: Select Method -->
            <div id="p-step-1" class="payment-step active">
                <h2 style="margin-bottom: 12px;">Complete Payment</h2>
                <p style="color: var(--text-secondary); margin-bottom: 24px;">Please choose your preferred payment method to release the slot.</p>
                <div class="glass-card" style="padding: 20px; text-align: center; margin-bottom: 24px;">
                    <div style="font-size: 0.8rem; color: var(--text-muted);">Total Amount Due</div>
                    <div style="font-size: 2.5rem; font-weight: 800; color: white;" id="p-total">₹0.00</div>
                </div>
                <div style="display: grid; gap: 12px;">
                    <button class="btn btn-primary" style="width: 100%;" onclick="goStep(2)">
                        <span class="material-symbols-outlined">qr_code_scanner</span> Pay via UPI
                    </button>
                    <button class="btn btn-secondary" style="width: 100%;" onclick="processPayment(true)">
                        <span class="material-symbols-outlined">payments</span> Cash at Counter
                    </button>
                </div>
            </div>

            <!-- Step 2: Select UPI App -->
            <div id="p-step-2" class="payment-step">
                <h3 style="margin-bottom: 16px;">Select UPI App</h3>
                <div class="app-grid">
                    <div class="app-btn" onclick="goStep(3)">
                        <img src="https://img.icons8.com/color/100/google-pay.png" alt="GPay" style="height: 32px !important;">
                    </div>
                    <div class="app-btn" onclick="goStep(3)">
                        <img src="https://img.icons8.com/color/100/phone-pe.png" alt="PhonePe" style="height: 32px !important;">
                    </div>
                    <div class="app-btn" onclick="goStep(3)">
                        <img src="https://img.icons8.com/color/100/paytm.png" alt="Paytm" style="height: 32px !important;">
                    </div>
                    <div class="app-btn" onclick="goStep(3)">
                        <img src="https://img.icons8.com/color/100/bhim.png" alt="UPI" style="height: 32px !important;">
                    </div>
                </div>
                <button class="btn btn-secondary" style="width: 100%;" onclick="goStep(1)">Back</button>
            </div>

            <!-- Step 3: Scanner Simulation -->
            <div id="p-step-3" class="payment-step" style="text-align: center;">
                <h3 style="margin-bottom: 16px;">Scan to Pay</h3>
                <div class="modal-scanner-outer">
                    <div class="modal-scanner-laser"></div>
                    <img id="dynamic-qr" src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=ParkSmartPayment" width="180" height="180" alt="QR Scanner">
                </div>
                <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 20px;">Open your camera or UPI app and scan the code above.</p>
                
                <button class="btn btn-secondary" style="width: 100%; margin-top: 8px;" onclick="processPayment()">
                    I've Scanned & Paid
                </button>
            </div>

            <!-- Step 4: Processing -->
            <div id="p-step-4" class="payment-step" style="text-align: center; padding: 40px 0;">
                <div class="material-symbols-outlined" style="font-size: 64px; color: var(--primary); animation: rotate 2s linear infinite;">sync</div>
                <h2 style="margin-top: 24px;">Verifying Payment...</h2>
                <p style="color: var(--text-secondary);">Please do not refresh the page.</p>
            </div>

            <!-- Step 5: Success -->
            <div id="p-step-5" class="payment-step" style="text-align: center;">
                <div class="material-symbols-outlined" style="font-size: 64px; color: var(--primary);">check_circle</div>
                <h2 style="margin: 12px 0 6px; font-size: 1.6rem;">Payment Successful!</h2>
                <p style="color: var(--text-secondary); margin-bottom: 20px; font-size: 0.9rem; line-height: 1.4;">Your slot has been released. You can now exit the parking zone.</p>
                <div style="display: grid; gap: 10px;">
                    <a id="download-receipt-link" href="#" target="_blank" class="btn btn-primary" style="width: 100%; text-decoration: none; padding: 12px 24px; font-size: 0.95rem;">
                        <span class="material-symbols-outlined">download</span> Download Invoice
                    </a>
                    <button class="btn btn-secondary" style="width: 100%; padding: 12px 24px; font-size: 0.95rem;" onclick="refreshSlots(); closeModal();">Close Dashboard</button>
                </div>
            </div>
        </div>
    </div>

    <div id="toast-container"></div>

    <script>
        const currentUser = <?php echo json_encode($_SESSION['user_name']); ?>;
        let allSlots = [], myBooking = null, timerInterval = null, selectedSlot = null, calculatedAmount = 0;
        let currentFilter = 'Car';
        
        // Initial filter from session (passed from homepage)
        const initialFilter = <?php 
            echo isset($_SESSION['initial_filter']) ? json_encode($_SESSION['initial_filter']) : "null";
        ?>;

        const getVehicleSVG = (type) => {
            if (type === 'Bike') {
                return `
                <svg class="car-icon" viewBox="0 0 100 200" xmlns="http://www.w3.org/2000/svg">
                    <rect x="44" y="10" width="12" height="35" rx="6" fill="#111"/>
                    <rect x="44" y="155" width="12" height="35" rx="6" fill="#111"/>
                    <rect x="40" y="30" width="20" height="140" rx="10" fill="#3b82f6"/>
                    <rect x="20" y="55" width="60" height="8" rx="4" fill="#475569"/>
                    <circle cx="50" cy="90" r="14" fill="#1e293b"/>
                </svg>`;
            } else if (type === 'Truck') {
                return `
                <svg class="car-icon" viewBox="0 0 100 200" xmlns="http://www.w3.org/2000/svg">
                    <rect x="12" y="50" width="76" height="145" rx="4" fill="#94a3b8" />
                    <rect x="15" y="10" width="70" height="42" rx="8" fill="#f97316"/>
                    <rect x="18" y="22" width="64" height="12" rx="3" fill="#0f172a"/>
                </svg>`;
            } else if (type === 'EV') {
                return `
                <svg class="car-icon" viewBox="0 0 100 200" xmlns="http://www.w3.org/2000/svg">
                    <rect x="15" y="10" width="70" height="180" rx="20" fill="#a855f7" />
                    <path d="M 50 60 L 40 90 L 60 90 L 50 120" stroke="#4ade80" stroke-width="8" fill="none" stroke-linecap="round"/>
                    <circle cx="50" cy="90" r="30" stroke="#4ade80" stroke-width="2" fill="none" opacity="0.3"/>
                </svg>`;
            } else {
                return `
                <svg class="car-icon" viewBox="0 0 100 200" xmlns="http://www.w3.org/2000/svg">
                    <rect x="20" y="20" width="60" height="160" rx="15" fill="#10b981" opacity="0.9"/>
                    <rect x="25" y="40" width="50" height="40" rx="5" fill="#1e293b" opacity="0.8"/>
                    <rect x="25" y="110" width="50" height="50" rx="5" fill="#1e293b" opacity="0.8"/>
                    <circle cx="35" cy="30" r="4" fill="white" opacity="0.6"/>
                    <circle cx="65" cy="30" r="4" fill="white" opacity="0.6"/>
                </svg>`;
            }
        };

        const showToast = (msg, type = 'success') => {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            const icon = type === 'error' ? 'error' : 'check_circle';
            toast.innerHTML = `<span class="material-symbols-outlined">${icon}</span><span>${msg}</span>`;
            container.appendChild(toast);
            setTimeout(() => {
                toast.style.animation = 'fadeOut 0.4s forwards';
                setTimeout(() => toast.remove(), 400);
            }, 3500);
        };

        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('collapsed');
        }

        const refreshSlots = async () => {
            const res = await fetch('smart_dashboard.php?action=get_slots');
            allSlots = await res.json();
            renderSlots();
            updateStats();
            checkMyBooking();
        };

        const setFilter = (type, btn) => {
            currentFilter = type;
            document.querySelectorAll('.filter-chip').forEach(b => b.classList.remove('active'));
            if(btn) btn.classList.add('active');
            else document.getElementById(`filter-${type}`).classList.add('active');
            
            // Transition adaptive HSL city glow backdrops
            const map = document.getElementById('map-container');
            if (map) {
                map.className = `parking-map fade-in-up glow-${type}`;
            }
            
            const label = type === 'Car' ? 'CAR' : (type === 'Bike' ? 'BIKE' : (type === 'Truck' ? 'HEAVY VEHICLE' : 'EV CHARGING'));
            document.getElementById('road-lane-label').innerText = `${label} PARKING ZONE`;
            renderSlots();
        };

        const renderSlots = () => {
            const rowTop = document.getElementById('row-top');
            const rowBottom = document.getElementById('row-bottom');
            rowTop.innerHTML = '';
            rowBottom.innerHTML = '';
            
            // 1. Filter slots
            let filtered = allSlots.filter(s => {
                if(currentFilter === 'Car') return s.slot_number.startsWith('C');
                if(currentFilter === 'Bike') return s.slot_number.startsWith('B');
                if(currentFilter === 'Truck') return s.slot_number.startsWith('T');
                if(currentFilter === 'EV') return s.slot_number.startsWith('E');
                return false;
            });

            // 2. Natural Numeric Sort (C1, C2, C3, C10...)
            filtered.sort((a, b) => a.slot_number.localeCompare(b.slot_number, undefined, { numeric: true }));

            // 3. Distribute serially (First half TOP, Second half BOTTOM)
            const midpoint = Math.ceil(filtered.length / 2);
            const topSlots = filtered.slice(0, midpoint);
            const bottomSlots = filtered.slice(midpoint);

            const createSlotUI = (s, i) => {
                const isOccupied = s.status === 'occupied';
                const isMine = s.is_mine;
                const slotEl = document.createElement('div');
                slotEl.className = `slot ${isOccupied ? 'occupied' : 'available'} ${isMine ? 'my-slot' : ''}`;
                
                let vehicleIcon = '';
                if(isOccupied) {
                    vehicleIcon = getVehicleSVG(currentFilter);
                } else {
                    vehicleIcon = `<div style="opacity:0.1; transform:scale(0.8)"><img src="assets/logo.png" style="width:48px;"></div>`;
                }

                slotEl.innerHTML = `
                    <span class="slot-id">#${s.slot_number}</span>
                    ${vehicleIcon}
                    ${isOccupied ? `<div class="occupant-name">${s.booked_by || 'Reserved'}</div>` : ''}
                    <span class="slot-label">${s.slot_number}</span>
                    ${isMine ? '<div style="position:absolute;top:14px;right:16px;color:var(--secondary);"><span class="material-symbols-outlined" style="font-size:18px; animation: pulse 2s infinite;">stars</span></div>' : ''}
                `;
                slotEl.onclick = () => handleSlotClick(s);
                
                // Staggered appearance
                setTimeout(() => {
                    slotEl.classList.add('show');
                }, i * 50);
                
                return slotEl;
            };

            topSlots.forEach((s, i) => rowTop.appendChild(createSlotUI(s, i)));
            bottomSlots.forEach((s, i) => rowBottom.appendChild(createSlotUI(s, i + topSlots.length)));
        };

        const updateStats = () => {
            const filtered = allSlots.filter(s => {
                if(currentFilter === 'Car') return s.slot_number.startsWith('C');
                if(currentFilter === 'Bike') return s.slot_number.startsWith('B');
                if(currentFilter === 'Truck') return s.slot_number.startsWith('T');
                if(currentFilter === 'EV') return s.slot_number.startsWith('EV');
                return false;
            });
            document.getElementById('stat-total').innerText = filtered.length;
            document.getElementById('stat-available').innerText = filtered.filter(s => s.status === 'available').length;
            document.getElementById('stat-occupied').innerText = filtered.filter(s => s.status === 'occupied').length;
        };

        const checkMyBooking = () => {
            myBooking = allSlots.find(s => s.is_mine);
            document.getElementById('active-session').style.display = myBooking ? 'block' : 'none';
            if(myBooking) {
                // If I have a booking, auto-switch filter to that vehicle type
                const prefix = myBooking.slot_number.replace(/[0-9]/g, '');
                let type = 'Car';
                if(prefix === 'B') type = 'Bike';
                if(prefix === 'T') type = 'Truck';
                if(prefix === 'EV') type = 'EV';
                
                if(currentFilter !== type) setFilter(type);
                startTimer(parseInt(myBooking.elapsed_seconds || 0));
            }
        };

        let elapsedSecondsCount = 0;
        const startTimer = (initialElapsedSeconds) => {
            clearInterval(timerInterval);
            elapsedSecondsCount = initialElapsedSeconds;
            
            const updateTimerDisplay = () => {
                const h = Math.floor(elapsedSecondsCount / 3600);
                const m = Math.floor((elapsedSecondsCount % 3600) / 60);
                const s = elapsedSecondsCount % 60;
                document.getElementById('live-timer').innerText = `${h.toString().padStart(2,'0')}:${m.toString().padStart(2,'0')}:${s.toString().padStart(2,'0')}`;
                calculatedAmount = Math.max(1, Math.ceil(elapsedSecondsCount / 3600)) * 20;
            };
            
            updateTimerDisplay();
            
            timerInterval = setInterval(() => {
                elapsedSecondsCount++;
                updateTimerDisplay();
            }, 1000);
        };

        const handleSlotClick = (s) => {
            if(s.status === 'occupied') {
                if(s.is_mine) startExitProcess();
                else showToast('Slot is occupied', 'error');
                return;
            }
            if(myBooking) {
                showToast('You already have an active booking', 'error');
                return;
            }
            selectedSlot = s;
            document.getElementById('booking-modal').style.display = 'flex';
        };

        const confirmBooking = async () => {
            const vnum = document.getElementById('book-vehicle').value.trim();
            const phone = document.getElementById('book-phone').value.trim();
            if(!vnum || !phone) return showToast('Fill all fields', 'error');

            const phoneRegex = /^[0-9]{10}$/;
            if(!phoneRegex.test(phone)) {
                return showToast('Please enter a valid 10-digit phone number', 'error');
            }

            const fd = new FormData();
            fd.append('action', 'book'); 
            fd.append('slot_id', selectedSlot.id);
            fd.append('vehicle', vnum);
            fd.append('phone', phone);
            
            const res = await fetch('smart_dashboard.php', { method: 'POST', body: fd });
            const data = await res.json();
            if(data.success) { 
                showToast('Booking Successful!');
                refreshSlots(); 
                closeModal(); 
            } else {
                showToast(data.message, 'error');
            }
        };

        const startExitProcess = () => {
            document.getElementById('p-total').innerText = `₹${calculatedAmount}.00`;
            
            // Generate Dynamic UPI QR
            const upiId = "7975760070-2@ybl"; // REPLACE THIS WITH YOUR REAL UPI ID (e.g. name@okicici)
            const merchantName = "SpotParkz Belgaum";
            const upiUrl = `upi://pay?pa=${upiId}&pn=${encodeURIComponent(merchantName)}&am=${calculatedAmount}&cu=INR`;
            
            const qrApiUrl = `https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=${encodeURIComponent(upiUrl)}`;
            document.getElementById('dynamic-qr').src = qrApiUrl;
            const upiDeepLink = document.getElementById('upi-deep-link');
            if (upiDeepLink) {
                upiDeepLink.href = upiUrl;
            }

            document.getElementById('payment-modal').style.display = 'flex';
            goStep(1);
        };

        const goStep = (n) => {
            document.querySelectorAll('.payment-step').forEach(s => s.classList.remove('active'));
            const target = document.getElementById(`p-step-${n}`);
            if(target) target.classList.add('active');
        };

        const processPayment = async (isCash = false) => {
            if(!isCash) goStep(4);
            
            const fd = new FormData();
            fd.append('action', 'exit'); 
            fd.append('booking_id', myBooking.booking_id); 
            fd.append('amount', calculatedAmount);
            
            try {
                const res = await fetch('smart_dashboard.php', { method: 'POST', body: fd });
                const data = await res.json();
                if(data.success) {
                    document.getElementById('download-receipt-link').href = `receipt.php?id=${myBooking.booking_id}`;
                    goStep(5);
                    showToast('Slot released successfully!');
                } else {
                    showToast(data.message, 'error');
                    goStep(1);
                }
            } catch(e) {
                showToast('Payment processing failed', 'error');
                goStep(1);
            }
        };

        const closeModal = () => document.querySelectorAll('.modal-overlay').forEach(m => m.style.display = 'none');
        
        // Initial load
        if (initialFilter) {
            currentFilter = initialFilter;
            // Hide other filters if initial filter is set
            document.querySelectorAll('.filter-chip').forEach(chip => {
                if (!chip.id.includes(initialFilter)) {
                    chip.style.display = 'none';
                }
            });
        } else {
            const targetSlide = localStorage.getItem('targetSlide');
            if(targetSlide !== null) {
                const types = ['Car', 'Bike', 'Truck', 'EV'];
                currentFilter = types[parseInt(targetSlide)];
                localStorage.removeItem('targetSlide');
            }
        }

        // Programmatically generate ambient light floating particles inside the map container
        const createAmbientParticles = () => {
            const map = document.getElementById('map-container');
            if (!map) return;
            const particleCount = 15;
            
            for (let i = 0; i < particleCount; i++) {
                const p = document.createElement('div');
                p.className = 'particle';
                
                // Random position & animations
                const size = Math.random() * 6 + 4; // 4px to 10px
                p.style.width = `${size}px`;
                p.style.height = `${size}px`;
                p.style.left = `${Math.random() * 95}%`;
                p.style.bottom = `-${Math.random() * 20}px`;
                
                p.style.animationDuration = `${Math.random() * 12 + 10}s`; // 10s to 22s
                p.style.animationDelay = `-${Math.random() * 15}s`;
                
                map.appendChild(p);
            }
        };

        // Call particle creation on window load
        window.addEventListener('load', createAmbientParticles);

        refreshSlots();
        setInterval(refreshSlots, 10000);
        
        // Highlight active filter on start
        setTimeout(() => setFilter(currentFilter), 100);
    </script>
</body>
</html>
