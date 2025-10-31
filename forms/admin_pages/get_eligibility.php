<?php
session_start();
require_once '../dbconnection.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit('Unauthorized');
}

// Get student and course IDs
$studentId = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;
$courseId = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

if (!$studentId || !$courseId) {
    http_response_code(400);
    exit('Invalid parameters');
}

// Function to get detailed student eligibility
function getStudentEligibility($conn, $studentId, $courseId) {
    $eligibility = [];
    
    // Check course progress (modules completed)
    $stmt = $conn->prepare("
        SELECT 
            (SELECT COUNT(*) FROM course_materials WHERE Co_id = ?) as total_modules,
            (SELECT COUNT(*) FROM quiz_submissions WHERE St_id = ? AND Co_id = ?) as completed_modules
    ");
    $stmt->bind_param("iii", $courseId, $studentId, $courseId);
    $stmt->execute();
    $progress = $stmt->get_result()->fetch_assoc();
    $eligibility['course_progress'] = [
        'completed' => $progress['completed_modules'],
        'total' => $progress['total_modules'],
        'percentage' => $progress['total_modules'] > 0 ? round(($progress['completed_modules'] / $progress['total_modules']) * 100, 1) : 0
    ];
    
    // Check exam status
    $stmt = $conn->prepare("
        SELECT es.Score_Percentage, es.Grade, es.Submission_Date
        FROM exam_submissions es
        WHERE es.St_id = ? AND es.Co_id = ?
        ORDER BY es.Submission_Date DESC
        LIMIT 1
    ");
    $stmt->bind_param("ii", $studentId, $courseId);
    $stmt->execute();
    $exam = $stmt->get_result()->fetch_assoc();
    $eligibility['exam_status'] = $exam ? [
        'taken' => true,
        'score' => $exam['Score_Percentage'],
        'grade' => $exam['Grade'],
        'date' => $exam['Submission_Date']
    ] : ['taken' => false];
    
    // Check payment status
    $stmt = $conn->prepare("
        SELECT Pa_status, Pa_amount, Pa_date
        FROM payments
        WHERE Pa_user_id = ? AND Pa_course_id = ?
        ORDER BY Pa_date DESC
        LIMIT 1
    ");
    $stmt->bind_param("ii", $studentId, $courseId);
    $stmt->execute();
    $payment = $stmt->get_result()->fetch_assoc();
    $eligibility['payment_status'] = $payment ? [
        'paid' => $payment['Pa_status'] === 'Completed',
        'amount' => $payment['Pa_amount'],
        'date' => $payment['Pa_date'],
        'status' => $payment['Pa_status']
    ] : ['paid' => false];
    
    return $eligibility;
}

// Get eligibility data
$eligibility = getStudentEligibility($conn, $studentId, $courseId);

// Return JSON response
header('Content-Type: application/json');
echo json_encode($eligibility);
?> 