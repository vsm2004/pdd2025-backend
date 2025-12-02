<?php
header('Content-Type: application/json');
require 'config.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

// Collect incoming POST data
$hotelName = $_POST['hotel_name'] ?? '';
$checkIn = $_POST['check_in'] ?? '';
$checkOut = $_POST['check_out'] ?? '';
$roomType = $_POST['room_type'] ?? '';
$totalAmount = $_POST['total_amount'] ?? '';

if (empty($hotelName) || empty($checkIn) || empty($checkOut)) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
    exit;
}

// Prepare data to send to book.php
$postData = [
    'hotel_name' => $hotelName,
    'check_in' => $checkIn,
    'check_out' => $checkOut,
    'room_type' => $roomType,
    'total_amount' => $totalAmount
];

// URL to the actual booking endpoint (build dynamically)
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
$bookUrl = $scheme . '://' . $host . ($basePath ? $basePath : '') . '/book.php';

// Initialize cURL
$ch = curl_init($bookUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);

// Execute the request and get response
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if ($response === false) {
    echo json_encode(['status' => 'error', 'message' => 'Failed to contact booking service', 'error' => curl_error($ch)]);
} else {
    // Forward the same response from book.php
    http_response_code($httpCode);
    echo $response;
}

curl_close($ch);
?>
