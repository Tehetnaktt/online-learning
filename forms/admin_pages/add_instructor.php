<?php
session_start();
require_once '../dbconnection.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../admin_login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['firstName']);
    $lastName = trim($_POST['lastName']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirmPassword = trim($_POST['confirmPassword']);
    $phoneNumber = trim($_POST['phoneNumber']);
    $gender = trim($_POST['gender']);
    $specialization = trim($_POST['specialization']);
    $bio = trim($_POST['bio'] ?? '');
    $linkedIn = trim($_POST['linkedIn'] ?? '');

    // Validate input
    if (empty($firstName) || empty($lastName) || empty($username) || empty($email) || 
        empty($password) || empty($confirmPassword) || empty($phoneNumber) || 
        empty($gender) || empty($specialization)) {
        $_SESSION['message'] = "All required fields must be filled out";
        $_SESSION['message_type'] = "error";
        header("Location: admin_manage_instructors.php");
        exit;
    }

    if ($password !== $confirmPassword) {
        $_SESSION['message'] = "Passwords do not match";
        $_SESSION['message_type'] = "error";
        header("Location: admin_manage_instructors.php");
        exit;
    }

    // Check if email or username already exists
    $stmt = $conn->prepare("SELECT In_id FROM instructors WHERE In_Email = ? OR In_Username = ?");
    $stmt->bind_param("ss", $email, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $_SESSION['message'] = "Email or username already exists";
        $_SESSION['message_type'] = "error";
        header("Location: admin_manage_instructors.php");
        exit;
    }
    $stmt->close();

    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert new instructor
    $stmt = $conn->prepare("INSERT INTO instructors (In_FirstName, In_LastName, In_Username, In_Email, In_Password, In_PhoneNumber, In_Gender, In_Specialization, In_Bio, In_LinkedIn) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssss", $firstName, $lastName, $username, $email, $hashedPassword, $phoneNumber, $gender, $specialization, $bio, $linkedIn);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Instructor added successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error adding instructor: " . $stmt->error;
        $_SESSION['message_type'] = "error";
    }
    $stmt->close();
}

header("Location: admin_manage_instructors.php");
exit; 