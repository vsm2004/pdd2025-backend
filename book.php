<?php
header('Content-Type: application/json');
require 'config.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

$debugFile = __DIR__ . '/debug_post.txt';

// Log request details
file_put_contents($debugFile, "=== BOOKING REQUEST ===\n", FILE_APPEND);
file_put_contents($debugFile, "Time: " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
file_put_contents($debugFile, "Method: " . $_SERVER['REQUEST_METHOD'] . "\n", FILE_APPEND);
file_put_contents($debugFile, "POST Data: " . print_r($_POST, true) . "\n", FILE_APPEND);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => false, 'message' => 'Not a POST request']);
    exit;
}

if (empty($_POST)) {
    http_response_code(400);
    echo json_encode(['status' => false, 'message' => 'No POST data received']);
    exit;
}

// Extract and validate data with fallbacks
$user_id = (int)($_POST['user_id'] ?? 0);
$place_id = (int)($_POST['place_id'] ?? 1);
$room_name = trim($_POST['room_name'] ?? 'Default Room');
$place_type = trim($_POST['place_type'] ?? 'hotel');
$price = (float)($_POST['price'] ?? 100);
$check_in = $_POST['check_in'] ?? date('Y-m-d', strtotime('+1 day'));
$check_out = $_POST['check_out'] ?? date('Y-m-d', strtotime('+2 days'));
$location = trim($_POST['location'] ?? 'Unknown Location');
$features = trim($_POST['features'] ?? 'Standard amenities');

// Validate user_id
if (empty($user_id)) {
    $user_id = 1; // Default user
    file_put_contents($debugFile, "Warning: Invalid user_id, using default: $user_id\n", FILE_APPEND);
}

// Validate price
if (!is_numeric((string)$price) || floatval($price) <= 0) {
    $price = 100; // Default price
    file_put_contents($debugFile, "Warning: Invalid price, using default: $price\n", FILE_APPEND);
}

// Validate dates
$ci = strtotime($check_in);
$co = strtotime($check_out);
if ($ci === false || $co === false || $co <= $ci) {
    http_response_code(400);
    echo json_encode(['status' => false, 'message' => 'Invalid check-in/check-out dates']);
    exit;
}

// Generate booking ID
$booking_id = 'BK' . time() . rand(1000, 9999);

// Insert booking
$stmt = $conn->prepare("INSERT INTO bookings (user_id, place_id, room_name, place_type, price, check_in, check_out, location, features, booking_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
$stmt->bind_param("isssdsssss", $user_id, $place_id, $room_name, $place_type, $price, $check_in, $check_out, $location, $features, $booking_id);

if ($stmt->execute()) {
    file_put_contents($debugFile, "Booking created successfully: $booking_id\n", FILE_APPEND);
    echo json_encode([
        'status' => true,
        'message' => 'Booking created successfully',
        'booking_id' => $booking_id
    ]);
} else {
    file_put_contents($debugFile, "Booking failed: " . $stmt->error . "\n", FILE_APPEND);
    http_response_code(500);
    echo json_encode([
        'status' => false,
        'message' => 'Error creating booking: ' . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>