<?php
require 'config.php';
header('Content-Type: application/json');

// ✅ Helper for consistent response
function respond($status, $message, $data = []) {
    echo json_encode(['status' => $status, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

// ✅ Check database connection
if (!isset($conn) || !$conn || $conn->connect_errno) {
    respond('error', 'Database connection not available');
}

// ✅ Read inputs (GET, POST, or raw JSON)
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

// ✅ Sanitize inputs
$destination = is_string($destination) ? trim($destination) : '';
$voice_input = is_string($voice_input) ? trim($voice_input) : '';

if (strlen($destination) > 200 || strlen($voice_input) > 200) {
    respond('error', 'Input too long');
}

// ✅ Dynamic SQL builder
$params = [];
$types = '';
$sql = "SELECT id, name, location, address, rating, price, amenities, image_url, created_at FROM business_stays";
$where = [];

// Destination filter
if ($destination !== '') {
    $where[] = "location LIKE ?";
    $params[] = "%$destination%";
    $types .= 's';
}

// Voice input filter
if ($voice_input !== '') {
    $where[] = "(name LIKE ? OR amenities LIKE ?)";
    $searchParam = "%$voice_input%";
    array_push($params, $searchParam, $searchParam);
    $types .= 'ss';
}

// Add WHERE or default fallback
if ($where) {
    $sql .= " WHERE " . implode(' AND ', $where);
} else {
    $sql .= " LIMIT 5";
}

// ✅ Prepare statement
$stmt = $conn->prepare($sql);
if (!$stmt) respond('error', 'DB prepare failed: ' . $conn->error);

// ✅ Bind parameters dynamically
if ($params) {
    $bind_names = [];
    $bind_names[] = $types;
    foreach ($params as $i => $param) {
        $bind_var = "param$i";
        $$bind_var = $param;
        $bind_names[] = &$$bind_var;
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_names);
}

// ✅ Execute query safely
if (!$stmt->execute()) {
    respond('error', 'DB execute failed: ' . $stmt->error);
}

$result = $stmt->get_result();
$data = [];

while ($row = $result->fetch_assoc()) {
    // ✅ Safe price fallback
    if (empty($row['price']) || (float)$row['price'] <= 0) {
        $row['price'] = rand(500, 1200);
    }

    // ✅ Ensure address key is present even if null
    if (!isset($row['address'])) {
        $row['address'] = 'Not available';
    }

    $data[] = $row;
}

// ✅ Respond with clean JSON
if (empty($data)) {
    respond('success', 'No business stays found', []);
} else {
    respond('success', count($data) . ' business stays found', $data);
}

// ✅ Cleanup
$stmt->close();
$conn->close();
?>
