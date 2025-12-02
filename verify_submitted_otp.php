<?php
/**
 * verify_submitted_otp.php
 * - Accepts form-data or raw JSON with { email, otp }
 * - Returns unified JSON responses
 */
include "config.php";  // DB connection
header('Content-Type: application/json');

function read_input() {
    $email = $_POST['email'] ?? null;
    $otp = $_POST['otp'] ?? null;
    if (!$email || !$otp) {
        $raw = @file_get_contents('php://input');
        $data = json_decode($raw, true);
        if (is_array($data)) {
            $email = $data['email'] ?? $email;
            $otp = $data['otp'] ?? $otp;
        }
    }
    return [$email, $otp];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    list($email, $otp) = read_input();
    if (!$email || !$otp) {
        echo json_encode(["status" => "error", "message" => "Email and OTP required", "options" => ["re_enter", "regenerate"]]);
        exit;
    }

    // prepared statement to fetch otp and expiry
    $stmt = $conn->prepare("SELECT otp, otp_expiry FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) {
        echo json_encode(["status" => "error", "message" => "Email not registered", "options" => ["re_enter"]]);
        exit;
    }

    $row = $res->fetch_assoc();
    $dbOtp = $row['otp'];
    $expiry = $row['otp_expiry'];

    if (trim($otp) !== trim($dbOtp)) {
        echo json_encode(["status" => "error", "message" => "Invalid OTP", "options" => ["re_enter", "regenerate"]]);
        exit;
    }

    if (strtotime($expiry) < time()) {
        echo json_encode(["status" => "error", "message" => "OTP expired", "options" => ["re_enter", "regenerate"]]);
        exit;
    }

    // success: OTP valid and not expired. Frontend should now navigate to confirm_save_password_by_typingtwice.php
    echo json_encode(["status" => "success", "message" => "OTP verified"]);
    exit;
}

echo json_encode(["status" => "error", "message" => "Invalid request method"]);
exit;
?>
