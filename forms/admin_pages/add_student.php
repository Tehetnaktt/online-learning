<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

require_once '../dbconnection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstname = trim($_POST['firstname']);
    $lastname = trim($_POST['lastname']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);
    $phone = trim($_POST['phone']);
    $gender = $_POST['gender'];
    $created_at = date("Y-m-d H:i:s");

    // Check if email or username already exists
    $stmt = $conn->prepare("SELECT St_id FROM students WHERE St_Email = ? OR St_Username = ?");
    $stmt->bind_param("ss", $email, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $_SESSION['message'] = "Email or username already exists";
        $_SESSION['message_type'] = "error";
    } else {
        // Insert new student
        $stmt = $conn->prepare("INSERT INTO students (St_FirstName, St_LastName, St_Email, St_Username, St_Password, St_PhoneNumber, St_Gender, St_CreatedDate) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssss", $firstname, $lastname, $email, $username, $password, $phone, $gender, $created_at);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Student added successfully!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Error adding student: " . $stmt->error;
            $_SESSION['message_type'] = "error";
        }
    }
    $stmt->close();
}

header("Location: admin_manage_students.php");
exit; 