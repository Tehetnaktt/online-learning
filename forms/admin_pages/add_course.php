<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

require_once '../dbconnection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $className = trim($_POST['Co_ClassName']);
    $description = trim($_POST['Co_Description']);
    $duration = trim($_POST['Co_Duration']);
    $category = trim($_POST['Co_Category']);
    $instructorId = intval($_POST['In_id']);
    $createdDate = date("Y-m-d H:i:s");

    // Insert new course
    $stmt = $conn->prepare("INSERT INTO courses (Co_ClassName, Co_Description, Co_Duration, Co_Category, In_id, Co_CreatedDate) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssis", $className, $description, $duration, $category, $instructorId, $createdDate);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Course added successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error adding course: " . $stmt->error;
        $_SESSION['message_type'] = "error";
    }
    $stmt->close();
}

header("Location: admin_manage_courses.php");
exit; 