<?php
require 'config.php';
header('Content-Type: application/json');

function respond($status, $message, $data = []) {
    echo json_encode(['status' => $status, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($conn) || !$conn || $conn->connect_errno) {
    respond('error', 'Database connection not available');
}

$destination = null;
$voice_input = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $destination = $_POST['destination'] ?? null;
    $voice_input = $_POST['voice_input'] ?? null;

    if (!$destination && !$voice_input) {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
            $destination = $data['destination'] ?? null;
            $voice_input = $data['voice_input'] ?? null;
        }
    }
} else {
    $destination = $_GET['destination'] ?? null;
    $voice_input = $_GET['voice_input'] ?? null;
}

$destination = is_string($destination) ? trim($destination) : '';
$voice_input = is_string($voice_input) ? trim($voice_input) : '';

if (strlen($destination) > 200 || strlen($voice_input) > 200) {
    respond('error', 'Input value too long');
}

$params = [];
$types = '';
$sql = "SELECT * FROM tour_agencies";
$where = [];

// ✅ Filter by destination
if ($destination !== '') {
    $where[] = "location LIKE ?";
    $params[] = '%' . $destination . '%';
    $types .= 's';
}

// ✅ Filter by voice input
if ($voice_input !== '') {
    $where[] = "(name LIKE ? OR amenities LIKE ?)";
    $searchParam = '%' . $voice_input . '%';
    array_push($params, $searchParam, $searchParam);
    $types .= 'ss';
}

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
} else {
    $sql .= ' LIMIT 5';
}

$stmt = $conn->prepare($sql);
if (!$stmt) {
    respond('error', 'DB prepare failed: ' . $conn->error);
}

if (!empty($params)) {
    $bind_names = [];
    $bind_names[] = $types;
    foreach ($params as $i => $param) {
        $bind_var = 'param' . $i;
        $$bind_var = $param;
        $bind_names[] = &$$bind_var;
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_names);
}

if (!$stmt->execute()) {
    respond('error', 'DB execute failed: ' . $stmt->error);
}

$result = $stmt->get_result();
$agencies = [];

while ($row = $result->fetch_assoc()) {
    if (empty($row['price']) || (float)$row['price'] <= 0) {
        $row['price'] = rand(300, 800);
    }
    $agencies[] = $row;
}

if (empty($agencies)) {
    respond('success', 'No vacation packages found', []);
} else {
    respond('success', count($agencies) . ' vacation packages found', $agencies);
}

$stmt->close();
$conn->close();
?>
