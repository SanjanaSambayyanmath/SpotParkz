<?php
session_start();
include "config.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

if(isset($_POST['submit'])){

    $contact = trim($_POST['contact']);
    $password = trim($_POST['password']);

    // ✅ EMPTY CHECK
    if(empty($contact) || empty($password)){
        echo "<script>alert('Please fill all fields'); window.location.href='login.html';</script>";
        exit();
    }

    // ✅ CONTACT FORMAT VALIDATION
    if (str_contains($contact, '@')) {
        if (!filter_var($contact, FILTER_VALIDATE_EMAIL)) {
            echo "<script>alert('Invalid email format. Please enter a valid email address.'); window.location.href='login.html';</script>";
            exit();
        }
        $contactLower = strtolower($contact);
        $allowedDomains = ['gmail.com', 'gamil.com', 'rlsi.in'];
        $isAllowedDomain = false;
        foreach ($allowedDomains as $domain) {
            if (str_ends_with($contactLower, '@' . $domain)) {
                $isAllowedDomain = true;
                break;
            }
        }
        if (!$isAllowedDomain) {
            echo "<script>alert('Email domain must be @gmail.com or @rlsi.in'); window.location.href='login.html';</script>";
            exit();
        }
    } else {
        if (!preg_match('/^[0-9]{10}$/', $contact)) {
            echo "<script>alert('Please enter a valid 10-digit mobile number'); window.location.href='login.html';</script>";
            exit();
        }
    }

    // ✅ PREVENT SQL INJECTION
    $contact = mysqli_real_escape_string($conn, $contact);

    // GET USER
    $sql = "SELECT * FROM users WHERE email='$contact' OR phone='$contact'";
    $result = mysqli_query($conn, $sql);

    if(mysqli_num_rows($result) > 0){

        $user = mysqli_fetch_assoc($result);

        // 🔐 PASSWORD VERIFY
        if(password_verify($password, $user['password'])){

            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_phone'] = $user['phone'];

            // Save initial filter if passed from homepage
            if (!empty($_POST['redirect_type'])) {
                $_SESSION['initial_filter'] = $_POST['redirect_type'];
            }
            if (!empty($_POST['location_id'])) {
                $_SESSION['location_id'] = $_POST['location_id'];
            }

            // --- SEND LOGIN NOTIFICATION (Suppressed if first login after registration) ---
            if (!isset($_SESSION['first_login_after_reg']) || $_SESSION['first_login_after_reg'] !== true) {
                $name = $user['name'];
                $time = date('h:i A');
                $subject = "ParkSmart - New Login Detected";
                $msg = "
                <html>
                <body style='font-family: Arial, sans-serif; color: #333; line-height: 1.6;'>
                    <div style='max-width: 500px; margin: 0 auto; border: 1px solid #ddd; border-radius: 8px; overflow: hidden;'>
                        <div style='background: #ef4444; color: white; padding: 15px; text-align: center;'>
                            <h2 style='margin: 0;'>Login Alert</h2>
                        </div>
                        <div style='padding: 20px;'>
                            <p>Hello <strong>$name</strong>,</p>
                            <p>A new login was detected on your ParkSmart account.</p>
                            <p style='background: #f8fafc; padding: 10px; border-radius: 4px;'>
                                <strong>Time:</strong> $time
                            </p>
                            <p style='color: #64748b; font-size: 0.9em;'>If this was not you, please secure your account immediately or contact support.</p>
                        </div>
                    </div>
                </body>
                </html>";
                
                if(!empty($user['email'])) {
                    require_once "mailer.php";
                    sendRealEmail($user['email'], $subject, $msg);
                }
                if(!empty($user['phone'])) {
                    require_once "sms.php";
                    sendRealSMS($user['phone'], "ParkSmart: New login detected at $time. If not you, contact support.");
                }
            } else {
                // Clear the flag so subsequent logins DO send alerts
                unset($_SESSION['first_login_after_reg']);
            }
            // -----------------------------------------------------------------------------

            header("Location: smart_dashboard.php");
            exit();

        } else {
            echo "<script>alert('Wrong Password'); window.location.href='login.html';</script>";
        }

    } else {
        echo "<script>alert('User not found'); window.location.href='login.html';</script>";
    }
}
?>