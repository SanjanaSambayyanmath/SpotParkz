<?php
/**
 * SMS Test Script - ParkSmart
 * URL: http://localhost/parking_system/sms_test.php?phone=9XXXXXXXXX
 * DELETE THIS FILE after testing!
 */
if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'])) {
    die('Access denied.');
}

require_once 'sms.php';

$phone = isset($_GET['phone']) ? trim($_GET['phone']) : '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>SMS Test - ParkSmart</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 700px; margin: 40px auto; padding: 20px; background: #1e293b; color: #e2e8f0; }
        h2 { color: #22c55e; }
        input { padding: 10px; width: 220px; border-radius: 6px; border: 1px solid #334155; background: #0f172a; color: white; }
        button { padding: 10px 20px; background: #22c55e; border: none; border-radius: 6px; color: white; cursor: pointer; font-weight: bold; }
        .success { color: #22c55e; font-weight: bold; font-size: 18px; }
        .error   { color: #f87171; font-weight: bold; font-size: 18px; }
        pre { background: #0f172a; padding: 15px; border-radius: 8px; overflow-x: auto; font-size: 13px; color: #94a3b8; border: 1px solid #334155; }
        .warn { background: #451a03; border: 1px solid #92400e; padding: 10px; border-radius: 6px; color: #fbbf24; margin-top: 20px; }
    </style>
</head>
<body>

<h2>📱 ParkSmart SMS Test Tool</h2>

<form method="GET">
    <label>10-digit Phone Number:</label><br><br>
    <input type="text" name="phone" placeholder="9876543210" maxlength="10" value="<?= htmlspecialchars($phone) ?>">
    &nbsp;
    <button type="submit">Send Test SMS</button>
</form>

<?php if (!empty($phone)): ?>

<hr style="border-color:#334155; margin:25px 0">

<?php
    $message = "ParkSmart test: Your parking slot is confirmed. Time: " . date('h:i A') . ". Thank you!";
    $result  = sendRealSMS($phone, $message);

    if ($result) {
        echo "<p class='success'>✅ SMS sent successfully to $phone!</p>";
    } else {
        echo "<p class='error'>❌ SMS failed. See logs below.</p>";
    }

    $debug  = @file_get_contents(__DIR__ . '/sms_debug.log') ?: '(empty)';
    $errors = @file_get_contents(__DIR__ . '/sms_error.log') ?: '(empty)';
?>

<h3>📋 Debug Log (latest entries):</h3>
<pre><?= htmlspecialchars(implode("\n", array_slice(explode("\n", trim($debug)), -10))) ?></pre>

<h3>🚨 Error Log:</h3>
<pre><?= htmlspecialchars(implode("\n", array_slice(explode("\n", trim($errors)), -10))) ?></pre>

<?php endif; ?>

<div class="warn">⚠️ <strong>DELETE</strong> this file (sms_test.php) after testing!</div>

</body>
</html>
