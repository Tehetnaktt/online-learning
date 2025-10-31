<?php
session_start();
require_once '../dbconnection.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../admin_login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $instructor_id = $_POST['instructor_id'];
    $firstName = trim($_POST['firstName']);
    $lastName = trim($_POST['lastName']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phoneNumber = trim($_POST['phoneNumber']);
    $gender = trim($_POST['gender']);
    $specialization = trim($_POST['specialization']);
    $bio = trim($_POST['bio'] ?? '');
    $linkedIn = trim($_POST['linkedIn'] ?? '');

    // Validate input
    if (empty($firstName) || empty($lastName) || empty($username) || empty($email) || 
        empty($phoneNumber) || empty($gender) || empty($specialization)) {
        $_SESSION['message'] = "All required fields must be filled out";
        $_SESSION['message_type'] = "error";
        header("Location: admin_manage_instructors.php");
        exit;
    }

    // Check if email or username already exists for other instructors
    $stmt = $conn->prepare("SELECT In_id FROM instructors WHERE (In_Email = ? OR In_Username = ?) AND In_id != ?");
    $stmt->bind_param("ssi", $email, $username, $instructor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $_SESSION['message'] = "Email or username already exists";
        $_SESSION['message_type'] = "error";
        header("Location: admin_manage_instructors.php");
        exit;
    }
    $stmt->close();

    // Update instructor
    $stmt = $conn->prepare("UPDATE instructors SET In_FirstName = ?, In_LastName = ?, In_Username = ?, In_Email = ?, In_PhoneNumber = ?, In_Gender = ?, In_Specialization = ?, In_Bio = ?, In_LinkedIn = ? WHERE In_id = ?");
    $stmt->bind_param("sssssssssi", $firstName, $lastName, $username, $email, $phoneNumber, $gender, $specialization, $bio, $linkedIn, $instructor_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Instructor updated successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error updating instructor: " . $stmt->error;
        $_SESSION['message_type'] = "error";
    }
    $stmt->close();
}

header("Location: admin_manage_instructors.php");
exit; 