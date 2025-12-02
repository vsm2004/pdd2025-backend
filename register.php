<?php
include 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $auth_type = $_POST['auth_type'] ?? 'manual'; // can be 'manual' or 'google'

    // Step 1: Validate core fields
    if (empty($email)) {
        echo json_encode([
            "status" => false,
            "message" => "Email is required."
        ]);
        exit;
    }

    // Step 2: Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode([
            "status" => false,
            "message" => "Invalid email format."
        ]);
        exit;
    }

    // Step 3: Check for existing user
    $check = $conn->prepare("SELECT id, name, auth_type FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        $existing = $result->fetch_assoc();
        if ($auth_type === 'google' && $existing['auth_type'] === 'google') {
            echo json_encode([
                "status" => true,
                "message" => "Welcome back, {$existing['name']}.",
                "user" => [
                    "id" => $existing['id'],
                    "name" => $existing['name'],
                    "email" => $email
                ]
            ]);
        } else {
            echo json_encode([
                "status" => false,
                "message" => "Email already registered. Please log in."
            ]);
        }
        $check->close();
        $conn->close();
        exit;
    }

    // Step 4: Handle new users
    if ($auth_type === 'manual') {
        if (empty($name) || empty($password)) {
            echo json_encode([
                "status" => false,
                "message" => "Name and password are required for manual registration."
            ]);
            exit;
        }
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    } else {
        // For Google or other OAuth, generate dummy password
        $name = $name ?: "Google User";
        $hashed_password = password_hash(bin2hex(random_bytes(10)), PASSWORD_DEFAULT);
    }

    // Step 5: Insert into database
    $insert = $conn->prepare("INSERT INTO users (name, email, password, auth_type) VALUES (?, ?, ?, ?)");
    $insert->bind_param("ssss", $name, $email, $hashed_password, $auth_type);

    if ($insert->execute()) {
        echo json_encode([
            "status" => true,
            "message" => "Registration successful.",
            "user" => [
                "id" => $conn->insert_id,
                "name" => $name,
                "email" => $email
            ]
        ]);
    } else {
        echo json_encode([
            "status" => false,
            "message" => "Error during registration. Please try again later."
        ]);
    }

    $check->close();
    $insert->close();
} else {
    echo json_encode([
        "status" => false,
        "message" => "Invalid request method."
    ]);
}

$conn->close();
?>
