<?php
// validate_input.php
require 'config.php';
session_start();

header('Content-Type: application/json');

function validate_name($name) {
    if (!preg_match("/^[a-zA-Z]+$/", $name)) {
        return "Name must contain only alphabets (A-Z, a-z)";
    }
    return true;
}

function validate_password($password) {
    if (!preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@#$%&]).{6,8}$/", $password)) {
        return "Password must be 6-8 characters, include uppercase, lowercase, digit, and special character (@, #, $, %, &)";
    }
    return true;
}

function validate_phone($phone) {
    if (!preg_match("/^\d{10}$/", $phone)) {
        return "Phone number must be exactly 10 digits";
    }
    return true;
}

function validate_username($username) {
    if (!preg_match("/^[a-zA-Z0-9]+$/", $username)) {
        return "Username can only contain letters and numbers, no spaces or special characters";
    }
    return true;
}

function validate_email($email) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Invalid email format";
    }
    return true;
}

// Handle incoming registration validation requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read inputs (trim where appropriate)
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    $errors = [];

    $r = validate_name($name);
    if ($r !== true) $errors['name'] = $r;

    $r = validate_username($username);
    if ($r !== true) $errors['username'] = $r;

    $r = validate_password($password);
    if ($r !== true) $errors['password'] = $r;

    $r = validate_email($email);
    if ($r !== true) $errors['email'] = $r;

    $r = validate_phone($phone);
    if ($r !== true) $errors['phone'] = $r;

    if (!empty($errors)) {
        // Return structured JSON errors so frontend can display them by field
        echo json_encode([
            'status' => false,
            'errors' => $errors
        ]);
        exit;
    }

    // All validations passed.
    // Option A: Redirect user to login page (GET). We'll set a short session flag to prefill email if frontend wants.
    $_SESSION['registered_email'] = $email;

    // Send a 303 redirect to the login page. For API clients we also return JSON (some clients expect JSON).
    header('Location: login.php?registered=1', true, 303);
    echo json_encode([
        'status' => true,
        'message' => 'Validation passed. Redirecting to login.'
    ]);
    exit;
} else {
    echo json_encode([
        'status' => false,
        'message' => 'Invalid request method. Use POST to validate registration input.'
    ]);
    exit;
}

// Add more validations here if needed
?>
