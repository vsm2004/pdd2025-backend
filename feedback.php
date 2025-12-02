<?php
require 'config.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents("php://input"), true);

$user_id = $input['user_id'] ?? '';
$feedback = $input['feedback'] ?? '';

if (empty($user_id) || empty($feedback)) {
    echo json_encode([
        "status" => false,
        "message" => "User ID and feedback are required."
    ]);
    exit;
}

// Call Flask for analysis
$flaskUrl = 'http://127.0.0.1:5000/analyze_feedback';
$ch = curl_init($flaskUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['text' => $feedback]));
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
$analysisRaw = curl_exec($ch);
$analysis = null;
if ($analysisRaw !== false) {
    $analysis = json_decode($analysisRaw, true);
}
curl_close($ch);

$sentiment = $analysis['data']['sentiment'] ?? null;
$confidence = $analysis['data']['confidence'] ?? null;

$stmt = $conn->prepare("INSERT INTO feedback (user_id, feedback_text, sentiment, sentiment_confidence) VALUES (?, ?, ?, ?)");
$stmt->bind_param("issd", $user_id, $feedback, $sentiment, $confidence);

if ($stmt->execute()) {
    echo json_encode([
        "status" => true,
        "message" => "Thanks for your feedback!",
        "data" => [
            "sentiment" => $sentiment,
            "confidence" => $confidence
        ]
    ]);
} else {
    echo json_encode([
        "status" => false,
        "message" => "Failed to submit feedback."
    ]);
}

$stmt->close();
$conn->close();
?>
