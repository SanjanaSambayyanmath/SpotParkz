<?php
date_default_timezone_set('Asia/Kolkata');

// Detect if running locally (XAMPP) or in production (InfinityFree)
$is_local = (php_sapi_name() === 'cli') || 
            (isset($_SERVER['REMOTE_ADDR']) && in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'])) || 
            (isset($_SERVER['HTTP_HOST']) && ($_SERVER['HTTP_HOST'] === 'localhost' || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false));

// Force mysqli to throw exceptions for easier try-catch handling
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($is_local) {
    $servername = "127.0.0.1";   // use IP instead of localhost
    $username = "root";
    $password = "";              // XAMPP2 default: empty password
    $dbname = "parking_system";

    try {
        // XAMPP2's MySQL runs on port 3307 — try it first
        $conn = @mysqli_connect($servername, $username, $password, $dbname, 3307);
    } catch (Exception $e) {
        try {
            // Fallback 1: try 3306 on 127.0.0.1
            $conn = @mysqli_connect($servername, $username, $password, $dbname, 3306);
        } catch (Exception $e2) {
            try {
                // Fallback 2: try 'localhost' which sometimes uses a different socket/pipe
                $conn = @mysqli_connect("localhost", $username, $password, $dbname, 3307);
            } catch (Exception $e3) {
                try {
                    // Fallback 3: try 'localhost' on 3306
                    $conn = @mysqli_connect("localhost", $username, $password, $dbname, 3306);
                } catch (Exception $e4) {
                    $error_msg = "Database Not Reachable. Please ensure your XAMPP MySQL service is running.";
                    
                    // Detect if this is an AJAX/API request
                    $is_api = defined('IS_API') ||
                              (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest') || 
                              (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) ||
                              (isset($_SERVER['SCRIPT_NAME']) && strpos($_SERVER['SCRIPT_NAME'], 'api_') !== false);

                    if ($is_api) {
                        header('Content-Type: application/json');
                        http_response_code(500);
                        echo json_encode(['success' => false, 'message' => $error_msg, 'debug' => $e4->getMessage()]);
                        exit;
                    }

                    die("<div style='font-family:Arial;padding:30px;background:#1e293b;color:#f87171;min-height:100vh;'>"
                      . "<h2>&#x26A0; Database Not Running</h2>"
                      . "<p style='color:#94a3b8;'>MySQL could not be reached on ports 3307 or 3306.</p>"
                      . "<p style='color:#fbbf24;'><b>Action required:</b> Open <b>XAMPP2 Control Panel</b> and click <b>Start</b> next to MySQL.</p>"
                      . "<p style='color:#64748b;font-size:13px;'>Error: " . $e4->getMessage() . "</p>"
                      . "</div>");
                }
            }
        }
    }
} else {
    // =========================================================================
    // PRODUCTION CONFIGURATION (InfinityFree)
    // =========================================================================
    // IMPORTANT: Replace the dummy values below with credentials from your 
    // InfinityFree Client Area -> Hosting Account Details.
    
    $servername = "sql309.infinityfree.com";      // Replace with your MySQL Hostname
    $username = "if0_41965967";                  // Replace with your MySQL Username (if0_...)
    $password = "IfwHT7w1XERo69";    // Replace with your Hosting Account Password
    $dbname = "if0_41965967_parking_system";     // Replace with your Database Name

    $max_attempts = 4;
    $attempt = 0;
    $conn = null;
    $last_exception = null;

    while ($attempt < $max_attempts) {
        try {
            $attempt++;
            $conn = @mysqli_connect($servername, $username, $password, $dbname, 3306);
            if ($conn) {
                break;
            }
        } catch (Exception $e) {
            $last_exception = $e;
            if ($attempt < $max_attempts) {
                sleep(2);
            }
        }
    }

    if (!$conn) {
        $e = $last_exception ?: new Exception("Connection failed after $max_attempts attempts");
        if (isset($_SERVER['SCRIPT_NAME']) && strpos($_SERVER['SCRIPT_NAME'], 'test_db.php') !== false) {
            file_put_contents("test_db_output.txt", "Production Database Error: " . $e->getMessage());
        }

        // Detect if this is an AJAX/API request
        $is_api = defined('IS_API') ||
                  (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest') || 
                  (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) ||
                  (isset($_SERVER['SCRIPT_NAME']) && strpos($_SERVER['SCRIPT_NAME'], 'api_') !== false);

        if ($is_api) {
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode([
                'success' => false, 
                'message' => 'Production Database Error: ' . $e->getMessage(), 
                'debug' => $e->getMessage()
            ]);
            exit;
        }

        die("<div style='font-family:Arial;padding:30px;background:#0f172a;color:#f87171;min-height:100vh;display:flex;flex-direction:column;justify-content:center;align-items:center;'>"
          . "<div style='background:#1e293b;padding:40px;border-radius:12px;box-shadow:0 10px 15px -3px rgba(0,0,0,0.3);max-width:600px;width:100%;border:1px solid #334155;'>"
          . "<h2 style='margin-top:0;font-size:24px;color:#ef4444;'>&#x26A0; Production Database Error</h2>"
          . "<p style='color:#94a3b8;font-size:15px;line-height:1.6;'>Could not connect to the remote database server on InfinityFree.</p>"
          . "<p style='color:#e2e8f0;font-size:14px;background:#0f172a;padding:15px;border-radius:6px;font-family:monospace;border:1px solid #1e293b;'><b>Action required:</b> Please check your <b>config.php</b> credentials and make sure they match your InfinityFree Client Area hosting details.</p>"
          . "<p style='color:#64748b;font-size:12px;margin-bottom:0;'>System Error: " . htmlspecialchars($e->getMessage()) . "</p>"
          . "</div>"
          . "</div>");
    }
}
?>
