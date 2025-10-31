<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

require_once '../dbconnection.php';

$id = $_POST['id'] ?? null;
$username = $_POST['username'] ?? '';
$email = $_POST['email'] ?? '';

if ($id && $username && $email) {
    $stmt = $conn->prepare("UPDATE students SET St_Username = ?, St_Email = ? WHERE St_id = ?");
    $stmt->bind_param("ssi", $username, $email, $id);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Student updated successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Failed to update student.";
        $_SESSION['message_type'] = "error";
    }
}

header("Location: admin_manage_students.php");
exit;
