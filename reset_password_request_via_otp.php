<?php
/**
 * reset_password_request_via_otp.php
 * - Accepts form-data or JSON with { email }
 * - Generates 6-digit OTP, stores otp and otp_expiry in users table
 * - Sends OTP by mail (mail() used; replace with PHPMailer in production)
 * - Returns JSON: { status: "success"|"error", message: "..." }
 */
include "config.php";  // DB connection
header('Content-Type: application/json');

// Helper to read email from either form-data or raw JSON
function read_email_input() {
    $email = null;
    if (isset($_POST['email'])) $email = trim($_POST['email']);
    if (!$email) {
        $raw = @file_get_contents('php://input');
        $data = json_decode($raw, true);
        if (is_array($data) && isset($data['email'])) $email = trim($data['email']);
    }
    return $email;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = read_email_input();
    if (!$email) {
        echo json_encode(["status" => "error", "message" => "Email required"]);
        exit;
    }

    // Use prepared statements
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) {
        echo json_encode(["status" => "error", "message" => "Email not registered"]);
        exit;
    }

    // generate 6-digit OTP and expiry
    $otp = rand(100000, 999999);
    $expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));

    $update = $conn->prepare("UPDATE users SET otp = ?, otp_expiry = ? WHERE email = ?");
    $update->bind_param("sss", $otp, $expiry, $email);
    if (!$update->execute()) {
        echo json_encode(["status" => "error", "message" => "DB error: " . $conn->error]);
        exit;
    }

    // Send OTP via mail() - replace with PHPMailer if available
    $subject = "Your StayGenie Password Reset OTP";
    $body = "Your OTP for password reset is: $otp\nThis will expire in 10 minutes.";
    $headers = "From: no-reply@staygenie.example";
    @mail($email, $subject, $body, $headers);

    echo json_encode(["status" => "success", "message" => "OTP sent to email."]);
    exit;
}
// If not POST
echo json_encode(["status" => "error", "message" => "Invalid request method"]);
exit;
?>
