<?php
session_start();
include "config.php";

if(isset($_POST['submit'])){

    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $contact = trim($_POST['contact']);
    $email = NULL;
    $phone = NULL;

    $allowedDomains = ['gmail.com', 'gamil.com', 'rlsi.in'];

    if (str_contains($contact, '@')) {
        // Validate Email
        if (!filter_var($contact, FILTER_VALIDATE_EMAIL)) {
            echo "<script>alert('Invalid email format. Please enter a valid email address.'); window.location.href='register.html';</script>";
            exit();
        }
        
        $contactLower = strtolower($contact);
        $isAllowedDomain = false;

        foreach ($allowedDomains as $domain) {
            if (str_ends_with($contactLower, '@' . $domain)) {
                $isAllowedDomain = true;
                break;
            }
        }

        if ($isAllowedDomain) {
            $email = mysqli_real_escape_string($conn, $contact);
        } else {
            echo "<script>alert('Enter a valid email ending with @gmail.com or @rlsi.in'); window.location.href='register.html';</script>";
            exit();
        }
    } else {
        // Validate Mobile Number (must be exactly 10 digits)
        if (!preg_match('/^[0-9]{10}$/', $contact)) {
            echo "<script>alert('Please enter a valid 10-digit mobile number'); window.location.href='register.html';</script>";
            exit();
        }
        $phone = mysqli_real_escape_string($conn, $contact);
    }
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];

    // PASSWORD MATCH
    if($password !== $confirmPassword){
        echo "<script>alert('Passwords do not match'); window.location.href='register.html';</script>";
        exit();
    }

    // 🔐 STRONG PASSWORD CHECK
    $pattern = "/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&]).{8,}$/";

    if(!preg_match($pattern, $password)){
        echo "<script>alert('Weak password! Use uppercase, lowercase, number & special character'); window.location.href='register.html';</script>";
        exit();
    }

    // CHECK EMAIL OR PHONE
    if ($email) {
        $check = mysqli_query($conn, "SELECT * FROM users WHERE email='$email'");
        $errMsg = 'Email already exists';
    } else {
        $check = mysqli_query($conn, "SELECT * FROM users WHERE phone='$phone'");
        $errMsg = 'Mobile number already exists';
    }

    if(mysqli_num_rows($check) > 0){
        echo "<script>alert('$errMsg'); window.location.href='register.html';</script>";
        exit();
    }

    // HASH PASSWORD
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $email_val = $email ? "'$email'" : "NULL";
    $phone_val = $phone ? "'$phone'" : "NULL";

    // INSERT
    $sql = "INSERT INTO users (name, email, phone, password) 
            VALUES ('$name', $email_val, $phone_val, '$hashedPassword')";

    if(mysqli_query($conn, $sql)){
        // --- PREPARE UNIFIED ONBOARDING NOTIFICATION (Welcome + Registration + Login Info) ---
        $subject = "Welcome to ParkSmart - Registration Successful!";
        $msg = "
        <html>
        <body style='font-family: \"Outfit\", Arial, sans-serif; background-color: #f4f7f6; padding: 20px; color: #333;'>
            <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border: 1px solid #e1e1e1;'>
                <div style='background: #10b981; padding: 30px; text-align: center; color: white;'>
                    <h1 style='margin: 0; font-size: 28px; letter-spacing: 1px;'>Welcome to ParkSmart!</h1>
                    <p style='margin: 10px 0 0; opacity: 0.9;'>Your Account is Ready to Go</p>
                </div>
                <div style='padding: 30px;'>
                    <p style='font-size: 16px; line-height: 1.6;'>Hello <strong style='color: #10b981;'>$name</strong>,</p>
                    <p style='font-size: 16px; line-height: 1.6;'>Congratulations! Your registration with <strong>ParkSmart</strong> was successful. We are thrilled to have you on board.</p>
                    
                    <div style='background: #f8fafc; border-left: 4px solid #10b981; padding: 20px; margin: 25px 0;'>
                        <h3 style='margin-top: 0; color: #1e293b;'>Account Details:</h3>
                        <ul style='list-style: none; padding: 0; margin: 0;'>
                            <li style='margin-bottom: 8px;'><strong>Registration Status:</strong> <span style='color: #10b981;'>Verified & Active</span></li>
                            <li style='margin-bottom: 8px;'><strong>Login Email/Contact:</strong> $contact</li>
                        </ul>
                    </div>

                    <p style='font-size: 16px; line-height: 1.6;'>You can now access your dashboard to book parking slots, manage your profile, and view your history in real-time.</p>
                    
                    <div style='text-align: center; margin-top: 30px;'>
                        <a href='http://".$_SERVER['HTTP_HOST']."/parking_system/login.html' style='background: #10b981; color: white; padding: 14px 28px; text-decoration: none; border-radius: 8px; font-weight: bold; display: inline-block;'>Login to Your Account</a>
                    </div>
                </div>
                <div style='background: #f1f5f9; padding: 20px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e1e1e1;'>
                    <p style='margin: 0;'>&copy; 2026 ParkSmart System. All rights reserved.</p>
                    <p style='margin: 5px 0 0;'>This is an automated onboarding email. Please do not reply.</p>
                </div>
            </div>
        </body>
        </html>";
        
        if ($email) {
            require_once "mailer.php";
            sendRealEmail($email, $subject, $msg);
        }
        if ($phone) {
            require_once "sms.php";
            sendRealSMS($phone, "Welcome to ParkSmart! Your registration is successful. You can now login and book your parking slots.");
        }

        // Set session flag to suppress the redundant 'Login Alert' email for the first login
        $_SESSION['first_login_after_reg'] = true;
        
        $redirect_type = isset($_POST['redirect_type']) ? $_POST['redirect_type'] : '';
        $location_id = isset($_POST['location_id']) ? $_POST['location_id'] : '';
        
        $params = [];
        if ($redirect_type) $params[] = "type=$redirect_type";
        if ($location_id) $params[] = "location_id=$location_id";
        
        $redirect_url = "login.html" . (count($params) > 0 ? "?" . implode('&', $params) : "");
        // -------------------------------------------------------------------------------------
        echo "<script>alert('Registration Successful'); window.location.href='$redirect_url';</script>";
    } else {
        echo mysqli_error($conn);
    }
}
?>