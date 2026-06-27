<?php

/**
 * ParkSmart SMS Sender
 * Uses Fast2SMS OTP route - works WITHOUT DLT registration
 * OTP/transactional route is allowed for notifications in India
 */
function sendRealSMS($to, $message) {
    // ==========================================
    // Fast2SMS API Key
    // ==========================================
    $apiKey = 'yhJjwLvEDibW6nOTXKIqrlx5ZfmeYu1aVMQFH49S3PcAdkCtz7jOf7UY5XcT6zJRwa0nH3NALrSpVG9q';
    // ==========================================

    // Clean the phone number (remove any non-digits, spaces, dashes, +)
    $to = preg_replace('/[^0-9]/', '', $to);

    // Remove country code if present (Fast2SMS needs 10-digit Indian numbers only)
    if (strlen($to) === 12 && substr($to, 0, 2) === '91') {
        $to = substr($to, 2);
    }
    if (strlen($to) === 11 && substr($to, 0, 1) === '0') {
        $to = substr($to, 1);
    }

    // Validate: must be exactly 10 digits
    if (strlen($to) !== 10) {
        file_put_contents(__DIR__ . '/sms_error.log',
            "[" . date('Y-m-d H:i:s') . "] Invalid phone (not 10 digits): '$to'\n",
            FILE_APPEND);
        return false;
    }

    // Strip non-ASCII characters (rupee ₹ → Rs., etc.) — OTP route needs plain text
    $message = str_replace(['₹', '&#8377;'], 'Rs.', $message);
    $message = preg_replace('/[^\x20-\x7E\n]/', '', $message);
    $message = trim($message);

    // -----------------------------------------------
    // STRATEGY: Try OTP route first (no DLT needed),
    // then fall back to Quick SMS route if OTP fails.
    // -----------------------------------------------

    // --- Attempt 1: OTP Route (no DLT registration needed) ---
    $result = _fast2sms_send($apiKey, $to, $message, 'otp');

    // --- Attempt 2: Quick SMS Route (fallback) ---
    if (!$result) {
        $result = _fast2sms_send($apiKey, $to, $message, 'q');
    }

    return $result;
}

/**
 * Internal helper — sends via Fast2SMS with a given route.
 */
function _fast2sms_send($apiKey, $to, $message, $route) {
    $url = "https://www.fast2sms.com/dev/bulkV2";

    if ($route === 'otp') {
        // OTP route: extract digits from message for OTP, send full message as variables_values
        // Fast2SMS OTP route sends a fixed template with variable substitution
        // We send the message directly using the 'message' field approach
        $fields = [
            "variables_values" => $message,
            "route"            => "otp",
            "numbers"          => $to,
        ];
    } else {
        // Quick SMS (Bulk v2) route
        $fields = [
            "route"    => "q",
            "message"  => $message,
            "language" => "english",
            "flash"    => 0,
            "numbers"  => $to,
        ];
    }

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING       => "",
        CURLOPT_MAXREDIRS      => 10,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => false,   // XAMPP local SSL fix
        CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST  => "POST",
        CURLOPT_POSTFIELDS     => json_encode($fields),
        CURLOPT_HTTPHEADER     => [
            "authorization: " . $apiKey,
            "accept: */*",
            "cache-control: no-cache",
            "content-type: application/json",
        ],
    ]);

    $response = curl_exec($curl);
    $err      = curl_error($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    // Always log full response for debugging
    file_put_contents(__DIR__ . '/sms_debug.log',
        "[" . date('Y-m-d H:i:s') . "] ROUTE=$route | HTTP=$httpCode | To=$to | Response=$response\n",
        FILE_APPEND);

    if ($err) {
        file_put_contents(__DIR__ . '/sms_error.log',
            "[" . date('Y-m-d H:i:s') . "] cURL Error (route=$route): $err\n",
            FILE_APPEND);
        return false;
    }

    $res = json_decode($response, true);

    if (isset($res['return']) && $res['return'] == true) {
        return true;
    } else {
        file_put_contents(__DIR__ . '/sms_error.log',
            "[" . date('Y-m-d H:i:s') . "] Fast2SMS Error (route=$route, HTTP=$httpCode): $response\n",
            FILE_APPEND);
        return false;
    }
}
?>
