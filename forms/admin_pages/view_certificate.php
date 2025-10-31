<?php
session_start();
require_once '../dbconnection.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../admin_login.php");
    exit;
}

if (!isset($_GET['student_id']) || !isset($_GET['course_id'])) {
    die("Invalid request");
}

$studentId = $_GET['student_id'];
$courseId = $_GET['course_id'];

// Fetch certificate details
$stmt = $conn->prepare("
    SELECT c.*, s.St_FirstName, s.St_LastName, co.Co_Title, co.Co_Category
    FROM certificates c
    JOIN students s ON c.St_id = s.St_id
    JOIN courses co ON c.Co_id = co.Co_id
    WHERE c.St_id = ? AND c.Co_id = ?
");
$stmt->bind_param("ii", $studentId, $courseId);
$stmt->execute();
$certificate = $stmt->get_result()->fetch_assoc();

if (!$certificate) {
    die("Certificate not found");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate of Completion</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Times New Roman', Times, serif;
            background: #f0f0f0;
        }
        .certificate-container {
            width: 800px;
            height: 600px;
            margin: 20px auto;
            padding: 40px;
            background: #fff;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            position: relative;
            border: 2px solid #gold;
        }
        .certificate-border {
            position: absolute;
            top: 20px;
            left: 20px;
            right: 20px;
            bottom: 20px;
            border: 2px solid #gold;
            pointer-events: none;
        }
        .certificate-header {
            text-align: center;
            margin-bottom: 40px;
        }
        .certificate-title {
            font-size: 36px;
            color: #2c3e50;
            margin: 0;
            font-weight: bold;
        }
        .certificate-subtitle {
            font-size: 24px;
            color: #7f8c8d;
            margin: 10px 0;
        }
        .certificate-content {
            text-align: center;
            margin: 40px 0;
        }
        .student-name {
            font-size: 32px;
            color: #2c3e50;
            margin: 20px 0;
            font-weight: bold;
        }
        .course-name {
            font-size: 24px;
            color: #34495e;
            margin: 20px 0;
        }
        .certificate-text {
            font-size: 18px;
            color: #7f8c8d;
            line-height: 1.6;
            margin: 20px 0;
        }
        .certificate-footer {
            position: absolute;
            bottom: 40px;
            left: 40px;
            right: 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .signature {
            text-align: center;
            width: 200px;
        }
        .signature-line {
            border-top: 1px solid #2c3e50;
            margin-top: 50px;
            padding-top: 10px;
        }
        .certificate-number {
            position: absolute;
            bottom: 20px;
            right: 20px;
            font-size: 14px;
            color: #7f8c8d;
        }
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background: #2c3e50;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .print-button:hover {
            background: #34495e;
        }
        @media print {
            .print-button {
                display: none;
            }
            body {
                background: white;
            }
            .certificate-container {
                box-shadow: none;
                margin: 0;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <button class="print-button" onclick="window.print()">Print Certificate</button>
    
    <div class="certificate-container">
        <div class="certificate-border"></div>
        
        <div class="certificate-header">
            <h1 class="certificate-title">Certificate of Completion</h1>
            <p class="certificate-subtitle">This is to certify that</p>
        </div>
        
        <div class="certificate-content">
            <div class="student-name">
                <?= htmlspecialchars($certificate['St_FirstName'] . ' ' . $certificate['St_LastName']) ?>
            </div>
            <p class="certificate-text">
                has successfully completed the course
            </p>
            <div class="course-name">
                <?= htmlspecialchars($certificate['Co_Title']) ?>
            </div>
            <p class="certificate-text">
                in <?= htmlspecialchars($certificate['Co_Category']) ?>
            </p>
        </div>
        
        <div class="certificate-footer">
            <div class="signature">
                <div class="signature-line">
                    Course Instructor
                </div>
            </div>
            <div class="signature">
                <div class="signature-line">
                    Program Director
                </div>
            </div>
        </div>
        
        <div class="certificate-number">
            Certificate Number: <?= htmlspecialchars($certificate['certificate_number']) ?>
        </div>
    </div>
</body>
</html> 