<?php
// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'manusaipdd';

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die(json_encode([
        "status" => false,
        "message" => "Database connection failed: " . $conn->connect_error
    ]));
}

// Set charset to utf8
$conn->set_charset("utf8");
?>
