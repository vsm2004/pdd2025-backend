<?php
require 'config.php';
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

$debugFile = __DIR__ . '/debug_payment.txt';

// Log request details
file_put_contents($debugFile, "=== PAYMENT REQUEST ===\n", FILE_APPEND);
file_put_contents($debugFile, "Time: " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
file_put_contents($debugFile, "Method: " . $_SERVER['REQUEST_METHOD'] . "\n", FILE_APPEND);
file_put_contents($debugFile, "POST Data: " . print_r($_POST, true) . "\n", FILE_APPEND);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Extract data
    $booking_id = $_POST['booking_id'] ?? '';
    $user_id = $_POST['user_id'] ?? '';
    $amount = $_POST['amount'] ?? '';
    $payment_mode = $_POST['payment_mode'] ?? $_POST['payment_method'] ?? $_POST['method'] ?? '';
    $room_name = $_POST['room_name'] ?? $_POST['hotel_name'] ?? 'Unknown Room'; // backward compatible
    $place_type = $_POST['place_type'] ?? 'hotel';
    $transaction_id = $_POST['transaction_id'] ?? '';
    $incoming_status = $_POST['status'] ?? '';
    $reason_of_paymentfailure = $_POST['reason_of_paymentfailure'] ?? $_POST['reason_of_payment_failure'] ?? '';

    // Fallbacks
    if (empty($booking_id)) $booking_id = 'temp_' . time();
    if (empty($user_id) || $user_id === '0') $user_id = 1;
    if (empty($amount) || !is_numeric($amount) || floatval($amount) <= 0) $amount = '100';
    if (empty($payment_mode)) $payment_mode = 'CARD';
    if (empty($transaction_id)) $transaction_id = 'TXN' . time() . rand(1000, 9999);

    // Normalize status
    $status_normalized = 'failed';
    $s = strtoupper(trim($incoming_status));
    if ($s === 'SUCCESS' || strtolower($incoming_status) === 'completed') {
        $status_normalized = 'completed';
    } elseif ($s === 'SUBMITTED') {
        $status_normalized = 'pending';
    } elseif ($s === 'CANCELLED' || $s === 'FAILURE' || strtolower($incoming_status) === 'failed') {
        $status_normalized = 'failed';
    } elseif ($s === '') {
        $status_normalized = 'completed';
    }

    // Trim or clear failure reason
    if ($status_normalized !== 'completed') {
        $reason_of_paymentfailure = trim($reason_of_paymentfailure);
    } else {
        $reason_of_paymentfailure = '';
    }

    file_put_contents(
        $debugFile,
        "Processing payment - Booking: $booking_id, User: $user_id, Amount: $amount, Mode: $payment_mode, Room: $room_name, Status(in): $incoming_status, Status(norm): $status_normalized\n",
        FILE_APPEND
    );

    // Insert payment record
    $stmt = $conn->prepare("INSERT INTO payments (booking_id, user_id, amount, payment_mode, transaction_id, room_name, place_type, status, reason_of_paymentfailure) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        file_put_contents($debugFile, "Prepare failed: " . $conn->error . "\n", FILE_APPEND);
        echo json_encode(["status" => false, "message" => "DB prepare error: " . $conn->error]);
        exit;
    }

    $stmt->bind_param("iidssssss", $booking_id, $user_id, $amount, $payment_mode, $transaction_id, $room_name, $place_type, $status_normalized, $reason_of_paymentfailure);

    if ($stmt->execute()) {
        file_put_contents($debugFile, "Payment recorded successfully: $transaction_id | status: $status_normalized\n", FILE_APPEND);
        echo json_encode([
            "status" => true,
            "message" => "Payment processed successfully.",
            "transaction_id" => $transaction_id,
            "payment_mode" => $payment_mode,
            "amount" => $amount,
            "room_name" => $room_name,
            "status_text" => $status_normalized,
            "reason" => $reason_of_paymentfailure
        ]);
    } else {
        file_put_contents($debugFile, "Payment failed to record: " . $stmt->error . "\n", FILE_APPEND);
        echo json_encode([
            "status" => false,
            "message" => "Error recording payment: " . $stmt->error,
            "reason" => $reason_of_paymentfailure
        ]);
    }

    $stmt->close();
    $conn->close();

    file_put_contents($debugFile, "=== PAYMENT END ===\n\n", FILE_APPEND);

} else {
    file_put_contents($debugFile, "Invalid request method: " . $_SERVER['REQUEST_METHOD'] . "\n", FILE_APPEND);
    echo json_encode([
        "status" => false,
        "message" => "Invalid request method."
    ]);
}
?>
