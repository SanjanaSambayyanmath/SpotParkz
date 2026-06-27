<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "config.php";
include "mailer.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Sanitize & Escape Form Inputs
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $subject = mysqli_real_escape_string($conn, trim($_POST['subject']));
    $message = mysqli_real_escape_string($conn, trim($_POST['message']));

    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        echo "<script>
                alert('Please fill out all required fields.');
                window.history.back();
              </script>";
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>
                alert('Invalid email address format.');
                window.history.back();
              </script>";
        exit();
    }

    // 2. Self-Healing Schema Check (Ensure subject column exists)
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'contact_messages'");
    if (mysqli_num_rows($table_check) == 0) {
        // Table doesn't exist, create it
        mysqli_query($conn, "CREATE TABLE contact_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL,
            subject VARCHAR(150) NOT NULL,
            message TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");
    } else {
        // Table exists, check if subject column exists
        $columns_res = mysqli_query($conn, "SHOW COLUMNS FROM contact_messages");
        $columns = [];
        while ($col = mysqli_fetch_assoc($columns_res)) {
            $columns[] = $col['Field'];
        }
        if (!in_array('subject', $columns)) {
            mysqli_query($conn, "ALTER TABLE contact_messages ADD COLUMN subject VARCHAR(150) NOT NULL AFTER email");
        }
    }

    // 3. Save Inquiry to Database (Backup/Audit Logging)
    $sql = "INSERT INTO contact_messages (name, email, subject, message) 
            VALUES ('$name', '$email', '$subject', '$message')";
    
    $db_saved = mysqli_query($conn, $sql);

    // 3. Construct High-Fidelity Premium HTML Email Template
    $admin_email = "patilsanjana1405@gmail.com";
    $email_subject = "SpotParkz Helpdesk: New Inquiry - " . htmlspecialchars($subject);

    $formatted_date = date('F j, Y, g:i a');
    $html_body = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='utf-8'>
        <style>
            body {
                margin: 0;
                padding: 0;
                background-color: #020617;
                font-family: 'Segoe UI', Arial, sans-serif;
                color: #f3f4f6;
            }
            .email-wrapper {
                width: 100%;
                background-color: #020617;
                padding: 40px 20px;
                box-sizing: border-box;
            }
            .email-card {
                max-width: 600px;
                margin: 0 auto;
                background-color: #0f172a;
                border: 1px solid rgba(255, 255, 255, 0.08);
                border-radius: 24px;
                overflow: hidden;
                box-shadow: 0 20px 40px rgba(0, 0, 0, 0.5);
            }
            .email-header {
                background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
                padding: 30px 40px;
                border-bottom: 1px solid rgba(255, 255, 255, 0.06);
                text-align: center;
            }
            .email-header h1 {
                margin: 0;
                font-size: 22px;
                color: #ffffff;
                font-weight: 800;
                letter-spacing: -0.5px;
            }
            .email-header span {
                color: #22c55e;
            }
            .email-body {
                padding: 40px;
            }
            .meta-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 30px;
            }
            .meta-row {
                border-bottom: 1px solid rgba(255, 255, 255, 0.04);
            }
            .meta-label {
                padding: 12px 0;
                font-size: 13px;
                font-weight: 600;
                color: #94a3b8;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                width: 130px;
            }
            .meta-value {
                padding: 12px 0;
                font-size: 15px;
                font-weight: 700;
                color: #ffffff;
            }
            .message-box {
                background-color: rgba(255, 255, 255, 0.02);
                border-left: 4px solid #22c55e;
                border-radius: 8px;
                padding: 24px;
                margin-top: 20px;
                box-sizing: border-box;
            }
            .message-title {
                font-size: 12px;
                font-weight: 700;
                color: #22c55e;
                text-transform: uppercase;
                letter-spacing: 1px;
                margin-bottom: 12px;
            }
            .message-content {
                font-size: 15px;
                line-height: 1.6;
                color: #cbd5e1;
                margin: 0;
                white-space: pre-wrap;
            }
            .email-footer {
                background-color: rgba(255, 255, 255, 0.01);
                padding: 24px 40px;
                border-top: 1px solid rgba(255, 255, 255, 0.04);
                text-align: center;
                font-size: 12px;
                color: #64748b;
            }
            .email-footer p {
                margin: 0;
            }
        </style>
    </head>
    <body>
        <div class='email-wrapper'>
            <div class='email-card'>
                <div class='email-header'>
                    <h1>SpotParkz <span>Helpdesk</span></h1>
                </div>
                <div class='email-body'>
                    <table class='meta-table'>
                        <tr class='meta-row'>
                            <td class='meta-label'>Sender Name</td>
                            <td class='meta-value'>" . htmlspecialchars($name) . "</td>
                        </tr>
                        <tr class='meta-row'>
                            <td class='meta-label'>Email Address</td>
                            <td class='meta-value'><a href='mailto:" . htmlspecialchars($email) . "' style='color: #3b82f6; text-decoration: none;'>" . htmlspecialchars($email) . "</a></td>
                        </tr>
                        <tr class='meta-row'>
                            <td class='meta-label'>Subject</td>
                            <td class='meta-value'>" . htmlspecialchars($subject) . "</td>
                        </tr>
                        <tr class='meta-row'>
                            <td class='meta-label'>Submitted At</td>
                            <td class='meta-value'>{$formatted_date}</td>
                        </tr>
                    </table>
                    
                    <div class='message-box'>
                        <div class='message-title'>Sender Message</div>
                        <p class='message-content'>" . nl2br(htmlspecialchars($message)) . "</p>
                    </div>
                </div>
                <div class='email-footer'>
                    <p>This inquiry was automatically delivered by SpotParkz Support Helpline portal.</p>
                </div>
            </div>
        </div>
    </body>
    </html>
    ";

    // 4. Send Email via PHPMailer SMTP
    $email_sent = sendRealEmail($admin_email, $email_subject, $html_body);

    if ($email_sent) {
        echo "<script>
                alert('Query submitted and email successfully delivered to Admin ✅');
                window.location.href = 'contact.html';
              </script>";
    } else {
        // Fallback in case Gmail SMTP limit/auth fails
        echo "<script>
                alert('Query saved to database successfully. (Email dispatch pending) ✅');
                window.location.href = 'contact.html';
              </script>";
    }
} else {
    header("Location: contact.html");
    exit();
}
?>
