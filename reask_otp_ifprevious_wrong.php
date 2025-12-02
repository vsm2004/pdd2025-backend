<?php
/**
 * reask_otp_ifprevious_wrong.php
 * - Generates a new OTP for the given email and emails it
 * - Accepts form-data or raw JSON
 */
include "config.php";  // DB connection
header('Content-Type: application/json');

function read_email() {
    $email = $_POST['email'] ?? null;
    if (!$email) {
        $raw = @file_get_contents('php://input');
        $data = json_decode($raw, true);
        if (is_array($data)) $email = $data['email'] ?? $email;
    }
    return $email;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = read_email();
    if (!$email) {
        echo json_encode(["status" => "error", "message" => "Email required"]);
        exit;
    }

    // Check user exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) {
        echo json_encode(["status" => "error", "message" => "Email not registered"]);
        exit;
    }

    $otp = rand(100000, 999999);
    $expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));

    $update = $conn->prepare("UPDATE users SET otp = ?, otp_expiry = ? WHERE email = ?");
    $update->bind_param("sss", $otp, $expiry, $email);
    if (!$update->execute()) {
        echo json_encode(["status" => "error", "message" => "DB error: " . $conn->error]);
        exit;
    }

    // Send OTP
    $subject = "Your new StayGenie OTP";
    $body = "Your new OTP is: $otp\nThis will expire in 10 minutes.";
    @mail($email, $subject, $body, "From: no-reply@staygenie.example");

    echo json_encode(["status" => "success", "message" => "New OTP sent to email."]);
    exit;
}

echo json_encode(["status" => "error", "message" => "Invalid request method"]);
exit;
?>
