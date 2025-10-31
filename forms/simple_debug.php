<?php
session_start();
require_once 'dbconnection.php';

echo "<h1>Simple Certificate Debug</h1>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "Not logged in";
    exit();
}

$student_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 1;

echo "<p>Student ID: $student_id</p>";
echo "<p>Course ID: $course_id</p>";

// 1. Check assignments
echo "<h2>1. Assignments</h2>";
try {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM assignments WHERE Co_id = ?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $total_assignments = $stmt->get_result()->fetch_assoc()['total'];
    echo "<p>Total assignments: $total_assignments</p>";
    
    $stmt = $conn->prepare("
        SELECT COUNT(*) as graded 
        FROM submitted_assignments sa 
        JOIN assignments a ON sa.As_id = a.As_id 
        WHERE sa.St_id = ? AND a.Co_id = ? AND sa.Sa_Grade IS NOT NULL
    ");
    $stmt->bind_param("ii", $student_id, $course_id);
    $stmt->execute();
    $graded_assignments = $stmt->get_result()->fetch_assoc()['graded'];
    echo "<p>Graded assignments: $graded_assignments</p>";
    
    $assignments_ok = ($total_assignments == $graded_assignments);
    echo "<p>Assignments requirement: " . ($assignments_ok ? "✅ PASS" : "❌ FAIL") . "</p>";
} catch (Exception $e) {
    echo "<p>Error checking assignments: " . $e->getMessage() . "</p>";
}

// 2. Check modules
echo "<h2>2. Modules</h2>";
try {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM course_materials WHERE Co_id = ?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $total_modules = $stmt->get_result()->fetch_assoc()['total'];
    echo "<p>Total modules: $total_modules</p>";
    
    $stmt = $conn->prepare("
        SELECT COUNT(*) as completed 
        FROM quiz_submissions 
        WHERE St_id = ? AND Co_id = ? AND Score >= 60
    ");
    $stmt->bind_param("ii", $student_id, $course_id);
    $stmt->execute();
    $completed_modules = $stmt->get_result()->fetch_assoc()['completed'];
    echo "<p>Completed modules: $completed_modules</p>";
    
    $modules_ok = ($total_modules == $completed_modules);
    echo "<p>Modules requirement: " . ($modules_ok ? "✅ PASS" : "❌ FAIL") . "</p>";
} catch (Exception $e) {
    echo "<p>Error checking modules: " . $e->getMessage() . "</p>";
}

// 3. Check quizzes
echo "<h2>3. Quizzes</h2>";
try {
    $stmt = $conn->prepare("
        SELECT COUNT(*) as total 
        FROM module_quizzes mq
        JOIN course_materials cm ON mq.Mat_id = cm.Mat_id
        WHERE cm.Co_id = ?
    ");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $total_quizzes = $stmt->get_result()->fetch_assoc()['total'];
    echo "<p>Total quizzes: $total_quizzes</p>";
    
    $stmt = $conn->prepare("
        SELECT COUNT(*) as completed 
        FROM quiz_submissions 
        WHERE St_id = ? AND Co_id = ? AND Score >= 60
    ");
    $stmt->bind_param("ii", $student_id, $course_id);
    $stmt->execute();
    $completed_quizzes = $stmt->get_result()->fetch_assoc()['completed'];
    echo "<p>Completed quizzes: $completed_quizzes</p>";
    
    $quizzes_ok = ($total_quizzes == $completed_quizzes);
    echo "<p>Quizzes requirement: " . ($quizzes_ok ? "✅ PASS" : "❌ FAIL") . "</p>";
} catch (Exception $e) {
    echo "<p>Error checking quizzes: " . $e->getMessage() . "</p>";
}

// 4. Check exams
echo "<h2>4. Exams</h2>";
try {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM exams WHERE Co_id = ?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $total_exams = $stmt->get_result()->fetch_assoc()['total'];
    echo "<p>Total exams: $total_exams</p>";
    
    $stmt = $conn->prepare("
        SELECT COUNT(*) as completed 
        FROM exam_submissions 
        WHERE St_id = ? AND Co_id = ? AND Score_Percentage >= 60
    ");
    $stmt->bind_param("ii", $student_id, $course_id);
    $stmt->execute();
    $completed_exams = $stmt->get_result()->fetch_assoc()['completed'];
    echo "<p>Completed exams: $completed_exams</p>";
    
    $exams_ok = ($total_exams == $completed_exams);
    echo "<p>Exams requirement: " . ($exams_ok ? "✅ PASS" : "❌ FAIL") . "</p>";
} catch (Exception $e) {
    echo "<p>Error checking exams: " . $e->getMessage() . "</p>";
}

// 5. Check payment
echo "<h2>5. Payment</h2>";
try {
    $stmt = $conn->prepare("
        SELECT Pa_status, Pa_amount 
        FROM payments 
        WHERE Pa_user_id = ? AND Pa_course_id = ?
        ORDER BY Pa_date DESC 
        LIMIT 1
    ");
    $stmt->bind_param("ii", $student_id, $course_id);
    $stmt->execute();
    $payment = $stmt->get_result()->fetch_assoc();
    
    if ($payment) {
        echo "<p>Payment status: " . $payment['Pa_status'] . "</p>";
        echo "<p>Payment amount: " . $payment['Pa_amount'] . "</p>";
        $payment_ok = ($payment['Pa_status'] === 'Completed' || $payment['Pa_status'] === 'success');
    } else {
        echo "<p>No payment record found</p>";
        $payment_ok = false;
    }
    
    echo "<p>Payment requirement: " . ($payment_ok ? "✅ PASS" : "❌ FAIL") . "</p>";
} catch (Exception $e) {
    echo "<p>Error checking payment: " . $e->getMessage() . "</p>";
}

// Overall result
echo "<h2>Overall Result</h2>";
$all_ok = $assignments_ok && $modules_ok && $quizzes_ok && $exams_ok && $payment_ok;
echo "<h3>" . ($all_ok ? "✅ ELIGIBLE FOR CERTIFICATE" : "❌ NOT ELIGIBLE FOR CERTIFICATE") . "</h3>";

echo "<p><a href='javascript:history.back()'>← Go Back</a></p>";
?> 