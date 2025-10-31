<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];

if ($role === 'student') {
    header("Location: dashboards/student_dashboard.php");
    exit;
} elseif ($role === 'instructor') {
    header("Location: dashboards/instructor_dashboard.php");
    exit;
} else {
    echo "⚠️ Unknown role!";
}
