<?php
// Database credentials
$host = "localhost"; // or "127.0.0.1"
$user = "root"; // your phpMyAdmin username
$password = ""; // your phpMyAdmin password (default is empty for XAMPP)
$database = "stay"; // your database name
$port = 3307; // MySQL default port

// Create connection
$conn = new mysqli($host, $user, $password, $database, $port);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Log success message
error_log("Database connected successfully.");
?>