<?php
session_start();
require_once 'dbconnection.php';

// Check if student is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ./login.php");
    exit;
}

if (!isset($_GET['course_id'])) {
    die("Invalid request");
}

$studentId = $_SESSION['user_id'];
$courseId = $_GET['course_id'];

// Fetch certificate details - only approved certificates
$stmt = $conn->prepare("
    SELECT c.*, s.St_FirstName, s.St_LastName, co.Co_ClassName
    FROM certificates c
    JOIN students s ON c.St_id = s.St_id
    JOIN courses co ON c.Co_id = co.Co_id
    WHERE c.St_id = ? AND c.Co_id = ? AND c.Cert_Status = 'Approved'
");
$stmt->bind_param("ii", $studentId, $courseId);
$stmt->execute();
$certificate = $stmt->get_result()->fetch_assoc();

if (!$certificate) {
    die("Certificate not found or not approved");
}

if (empty($certificate['Cert_FilePath'])) {
    die("Certificate file not found");
}

$filepath = 'uploads/certificates/' . $certificate['Cert_FilePath'];

if (!file_exists($filepath)) {
    die("Certificate file not found on server");
}

// Set headers for PDF download
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="Certificate_' . $certificate['certificate_number'] . '.pdf"');
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

// Output PDF file
readfile($filepath);
exit;
?> 