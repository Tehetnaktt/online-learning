<?php
session_start();
require_once '../dbconnection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

$id = $_POST['id'] ?? null;
$username = $_POST['username'] ?? '';
$email = $_POST['email'] ?? '';

if ($id && $username && $email) {
    $stmt = $conn->prepare("UPDATE instructors SET In_Username = ?, In_Email = ? WHERE In_id = ?");
    $stmt->bind_param("ssi", $username, $email, $id);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Instructor updated successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Failed to update instructor.";
        $_SESSION['message_type'] = "error";
    }
}

header("Location: admin_manage_instructors.php");
exit;
