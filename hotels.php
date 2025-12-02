<?php
require 'config.php';
header('Content-Type: application/json');

// ✅ Unified response helper
function respond($status, $message, $data = []) {
    echo json_encode(['status' => $status, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

// ✅ Database connection check
if (!isset($conn) || !$conn || $conn->connect_errno) {
    respond('error', 'Database connection not available');
}

// ✅ Read inputs (supports POST form, raw JSON, or GET)
$destination = null;
$voice_input = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $destination = $_POST['destination'] ?? null;
    $voice_input = $_POST['voice_input'] ?? null;

    // Try to parse raw JSON body if fields missing
    if (!$destination || !$voice_input) {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
            $destination = $destination ?? ($data['destination'] ?? null);
            $voice_input = $voice_input ?? ($data['voice_input'] ?? null);
        }
    }
} else {
    $destination = $_GET['destination'] ?? null;
    $voice_input = $_GET['voice_input'] ?? null;
}

// ✅ Sanitize & validate inputs
$destination = is_string($destination) ? trim($destination) : '';
$voice_input = is_string($voice_input) ? trim($voice_input) : '';

if ($destination !== '' && strlen($destination) > 200) {
    respond('error', 'Destination value too long');
}
if ($voice_input !== '' && strlen($voice_input) > 200) {
    respond('error', 'Voice input value too long');
}

// ✅ Build SQL dynamically
$params = [];
$types = '';
$sql = "SELECT * FROM hotels";
$where = [];

// Destination filter
if ($destination !== '') {
    $where[] = "location LIKE ?";
    $params[] = '%' . $destination . '%';
    $types .= 's';
}

// Voice or keyword-based filter
if ($voice_input !== '') {
    $where[] = "(name LIKE ? OR amenities LIKE ? OR address LIKE ?)";
    $searchParam = '%' . $voice_input . '%';
    array_push($params, $searchParam, $searchParam, $searchParam);
    $types .= 'sss';
}

// Apply filters or fallback to default
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
} else {
    $sql .= ' LIMIT 5';
}

$stmt = $conn->prepare($sql);
if (!$stmt) {
    respond('error', 'DB prepare failed: ' . $conn->error);
}

// ✅ Bind parameters safely
if ($params) {
    $bind_names[] = $types;
    foreach ($params as $i => $param) {
        $bind_var = 'param' . $i;
        $$bind_var = $param;
        $bind_names[] = &$$bind_var;
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_names);
}

// ✅ Execute and handle DB errors
if (!$stmt->execute()) {
    respond('error', 'DB execute failed: ' . $stmt->error);
}

$result = $stmt->get_result();
$hotels = [];
while ($row = $result->fetch_assoc()) {
    $hotels[] = $row;
}

// ✅ Response handling
if (empty($hotels)) {
    respond('success', 'No hotels found', []);
} else {
    respond('success', count($hotels) . ' hotels found', $hotels);
}

// ✅ Close connections
$stmt->close();
$conn->close();
?>
