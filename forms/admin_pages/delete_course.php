<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

require_once '../dbconnection.php';

if (!isset($_GET['id'])) {
    header("Location: manage_courses.php");
    exit;
}

$courseId = intval($_GET['id']);

// Delete course
$sql = "DELETE FROM courses WHERE Co_id = $courseId";
if ($conn->query($sql)) {
    $_SESSION['message'] = "Course deleted successfully.";
} else {
    $_SESSION['message'] = "Error deleting course: " . $conn->error;
}

header("Location: manage_courses.php");
exit;
