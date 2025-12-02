<?php
require 'config.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents("php://input"), true);
$voice_input = strtolower(trim($input['voice_input'] ?? ''));

// Proxy to Flask AI endpoint
$flaskUrl = "http://127.0.0.1:5000/voice_process";
$ch = curl_init($flaskUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['voice_input' => $voice_input]));
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);

$result = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
if ($result === false) {
    echo json_encode(['status' => false, 'message' => 'AI service unreachable', 'data' => ['error' => curl_error($ch)]]);
    curl_close($ch);
    exit;
}
curl_close($ch);

http_response_code($httpCode);
echo $result;
?>
