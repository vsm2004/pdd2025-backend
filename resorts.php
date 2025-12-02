<?php
require 'config.php';
header('Content-Type: application/json');

// ✅ Helper for consistent response
function respond($status, $message, $data = []) {
    echo json_encode(['status' => $status, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

// ✅ Read input (POST, JSON, or GET)
$destination = null;
$voice_input = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $destination = $_POST['destination'] ?? null;
    $voice_input = $_POST['voice_input'] ?? null;

    if (!$destination && !$voice_input) {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        if (is_array($data)) {
            $destination = $data['destination'] ?? null;
            $voice_input = $data['voice_input'] ?? null;
        }
    }
} else {
    $destination = $_GET['destination'] ?? null;
    $voice_input = $_GET['voice_input'] ?? null;
}

// ✅ Database connection check
if (!isset($conn) || !$conn) {
    respond('error', 'Database connection not available');
}

// ✅ Sanitize inputs
$destination = is_string($destination) ? trim($destination) : '';
$voice_input = is_string($voice_input) ? trim($voice_input) : '';

if (strlen($destination) > 200) {
    respond('error', 'Destination too long');
}

// ✅ Build SQL
$params = [];
$types = '';
$sql = "SELECT * FROM resorts";
$where = [];

if ($destination !== '') {
    $where[] = "location LIKE ?";
    $params[] = "%$destination%";
    $types .= 's';
}

if ($voice_input !== '') {
    $where[] = "(name LIKE ? OR amenities LIKE ? OR address LIKE ?)";
    $search = "%$voice_input%";
    array_push($params, $search, $search, $search);
    $types .= 'sss';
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

if ($params) {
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
$resorts = [];
while ($row = $result->fetch_assoc()) {
    if (empty($row['price']) || $row['price'] == 0) {
        $row['price'] = rand(800, 2000);
    }
    $resorts[] = $row;
}

if (empty($resorts)) {
    respond('success', 'No resorts found', []);
} else {
    respond('success', count($resorts) . ' resorts found', $resorts);
}

$stmt->close();
$conn->close();
?>
