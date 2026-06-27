<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/libs/PHPMailer/src/Exception.php';
require __DIR__ . '/libs/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/libs/PHPMailer/src/SMTP.php';

function sendRealEmail($to, $subject, $body) {
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; 
        $mail->SMTPAuth   = true;
        // ==========================================
        // IMPORTANT: INSERT YOUR GMAIL CREDENTIALS
        // ==========================================
        $mail->Username   = 'patilsanjana1405@gmail.com'; 
        $mail->Password   = 'morexxseidbdgvzv'; 
        // ==========================================
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // Disable SSL cert verification for local XAMPP environment
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        // Recipients
        $mail->setFrom('patilsanjana1405@gmail.com', 'ParkSmart');
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Log error to a file
        file_put_contents(__DIR__ . '/mail_error.log', "[" . date('Y-m-d H:i:s') . "] Mailer Error: {$mail->ErrorInfo}\n", FILE_APPEND);
        return false;
    }
}
?>
