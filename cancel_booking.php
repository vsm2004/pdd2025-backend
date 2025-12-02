<?php
require 'config.php';
header('Content-Type: application/json');

// Unified response
function respond($status, $message, $data = []) {
    echo json_encode(['status' => $status, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

// Input (supports form or raw JSON)
$booking_id = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = $_POST['booking_id'] ?? null;
    if (!$booking_id) {
        $raw = file_get_contents('php://input');
        $json = json_decode($raw, true);
        if (is_array($json)) {
            $booking_id = $json['booking_id'] ?? null;
        }
    }
} else {
    $booking_id = $_GET['booking_id'] ?? null;
}

if (!$booking_id) {
    respond(false, 'booking_id is required');
}

// Cancel booking: set status=cancelled if exists
$stmt = $conn->prepare("UPDATE bookings SET status='cancelled' WHERE booking_id=?");
if (!$stmt) {
    respond(false, 'DB prepare failed: ' . $conn->error);
}
$stmt->bind_param('s', $booking_id);
if (!$stmt->execute()) {
    respond(false, 'DB execute failed: ' . $stmt->error);
}

if ($stmt->affected_rows > 0) {
    respond(true, 'Booking cancelled', ['booking_id' => $booking_id]);
} else {
    respond(false, 'No booking updated (invalid booking_id?)');
}

$stmt->close();
$conn->close();
?>


