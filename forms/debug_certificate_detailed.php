<?php
session_start();
require_once 'dbconnection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

if (!$course_id) {
    echo "Course ID required.";
    exit();
}

// Get course name
$stmt = $conn->prepare("SELECT Co_ClassName FROM courses WHERE Co_id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$course_name = $stmt->get_result()->fetch_assoc()['Co_ClassName'];
$stmt->close();

echo "<h1>Detailed Certificate Requirements Debug</h1>";
echo "<h2>Course: " . htmlspecialchars($course_name) . "</h2>";
echo "<h3>Student ID: " . $student_id . "</h3>";

// 1. Check assignments in detail
echo "<h3>1. ASSIGNMENTS CHECK</h3>";
$stmt = $conn->prepare("
    SELECT a.As_id, a.As_Title, 
           sa.Sa_id, sa.Sa_Grade, sa.Sa_Feedback, sa.Sa_SubmittedAt
    FROM assignments a
    LEFT JOIN submitted_assignments sa ON a.As_id = sa.As_id AND sa.St_id = ?
    WHERE a.Co_id = ?
    ORDER BY a.As_id
");
$stmt->bind_param("ii", $student_id, $course_id);
$stmt->execute();
$assignments_result = $stmt->get_result();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Assignment ID</th><th>Title</th><th>Submission ID</th><th>Grade</th><th>Feedback</th><th>Submitted At</th><th>Status</th></tr>";

$total_assignments = 0;
$graded_assignments = 0;

while ($row = $assignments_result->fetch_assoc()) {
    $total_assignments++;
    $status = "Not Submitted";
    $grade_display = "N/A";
    
    if ($row['Sa_id']) {
        if ($row['Sa_Grade'] !== null) {
            $status = "✅ Graded";
            $graded_assignments++;
            $grade_display = $row['Sa_Grade'];
        } else {
            $status = "❌ Submitted but Not Graded";
            $grade_display = "NULL";
        }
    }
    
    echo "<tr>";
    echo "<td>" . $row['As_id'] . "</td>";
    echo "<td>" . htmlspecialchars($row['As_Title']) . "</td>";
    echo "<td>" . ($row['Sa_id'] ? $row['Sa_id'] : 'N/A') . "</td>";
    echo "<td>" . $grade_display . "</td>";
    echo "<td>" . htmlspecialchars($row['Sa_Feedback'] ?? 'N/A') . "</td>";
    echo "<td>" . ($row['Sa_SubmittedAt'] ?? 'N/A') . "</td>";
    echo "<td>" . $status . "</td>";
    echo "</tr>";
}
echo "</table>";
echo "<p><strong>Total Assignments:</strong> $total_assignments</p>";
echo "<p><strong>Graded Assignments:</strong> $graded_assignments</p>";
echo "<p><strong>Assignment Requirement Met:</strong> " . ($total_assignments == $graded_assignments ? "✅ YES" : "❌ NO") . "</p>";

// 2. Check modules in detail
echo "<h3>2. MODULES CHECK</h3>";
$stmt = $conn->prepare("
    SELECT cm.Mat_id, cm.Mat_Module,
           qs.id as quiz_submission_id, qs.Score, qs.Submission_Date
    FROM course_materials cm
    LEFT JOIN quiz_submissions qs ON cm.Mat_id = qs.Mat_id AND qs.St_id = ?
    WHERE cm.Co_id = ?
    ORDER BY cm.Mat_id
");
$stmt->bind_param("ii", $student_id, $course_id);
$stmt->execute();
$modules_result = $stmt->get_result();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Module ID</th><th>Module Title</th><th>Quiz Submission ID</th><th>Score</th><th>Submission Date</th><th>Status</th></tr>";

$total_modules = 0;
$completed_modules = 0;

while ($row = $modules_result->fetch_assoc()) {
    $total_modules++;
    $status = "Not Attempted";
    $score_display = "N/A";
    
    if ($row['quiz_submission_id']) {
        if ($row['Score'] >= 60) {
            $status = "✅ Completed (Score ≥ 60%)";
            $completed_modules++;
            $score_display = $row['Score'] . "%";
        } else {
            $status = "❌ Failed (Score < 60%)";
            $score_display = $row['Score'] . "%";
        }
    }
    
    echo "<tr>";
    echo "<td>" . $row['Mat_id'] . "</td>";
    echo "<td>" . htmlspecialchars($row['Mat_Module']) . "</td>";
    echo "<td>" . ($row['quiz_submission_id'] ? $row['quiz_submission_id'] : 'N/A') . "</td>";
    echo "<td>" . $score_display . "</td>";
    echo "<td>" . ($row['Submission_Date'] ?? 'N/A') . "</td>";
    echo "<td>" . $status . "</td>";
    echo "</tr>";
}
echo "</table>";
echo "<p><strong>Total Modules:</strong> $total_modules</p>";
echo "<p><strong>Completed Modules:</strong> $completed_modules</p>";
echo "<p><strong>Module Requirement Met:</strong> " . ($total_modules == $completed_modules ? "✅ YES" : "❌ NO") . "</p>";

// 3. Check quizzes in detail
echo "<h3>3. QUIZZES CHECK</h3>";
$stmt = $conn->prepare("
    SELECT mq.Quiz_id, mq.Question, cm.Mat_Module,
           qs.id as quiz_submission_id, qs.Score, qs.Submission_Date
    FROM module_quizzes mq
    JOIN course_materials cm ON mq.Mat_id = cm.Mat_id
    LEFT JOIN quiz_submissions qs ON mq.Mat_id = qs.Mat_id AND qs.St_id = ?
    WHERE cm.Co_id = ?
    ORDER BY mq.Quiz_id
");
$stmt->bind_param("ii", $student_id, $course_id);
$stmt->execute();
$quizzes_result = $stmt->get_result();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Quiz ID</th><th>Question</th><th>Module</th><th>Quiz Submission ID</th><th>Score</th><th>Submission Date</th><th>Status</th></tr>";

$total_quizzes = 0;
$completed_quizzes = 0;

while ($row = $quizzes_result->fetch_assoc()) {
    $total_quizzes++;
    $status = "Not Attempted";
    $score_display = "N/A";
    
    if ($row['quiz_submission_id']) {
        if ($row['Score'] >= 60) {
            $status = "✅ Passed (Score ≥ 60%)";
            $completed_quizzes++;
            $score_display = $row['Score'] . "%";
        } else {
            $status = "❌ Failed (Score < 60%)";
            $score_display = $row['Score'] . "%";
        }
    }
    
    echo "<tr>";
    echo "<td>" . $row['Quiz_id'] . "</td>";
    echo "<td>" . htmlspecialchars(substr($row['Question'], 0, 50)) . "...</td>";
    echo "<td>" . htmlspecialchars($row['Mat_Module']) . "</td>";
    echo "<td>" . ($row['quiz_submission_id'] ? $row['quiz_submission_id'] : 'N/A') . "</td>";
    echo "<td>" . $score_display . "</td>";
    echo "<td>" . ($row['Submission_Date'] ?? 'N/A') . "</td>";
    echo "<td>" . $status . "</td>";
    echo "</tr>";
}
echo "</table>";
echo "<p><strong>Total Quizzes:</strong> $total_quizzes</p>";
echo "<p><strong>Completed Quizzes:</strong> $completed_quizzes</p>";
echo "<p><strong>Quiz Requirement Met:</strong> " . ($total_quizzes == $completed_quizzes ? "✅ YES" : "❌ NO") . "</p>";

// 4. Check exams in detail
echo "<h3>4. EXAMS CHECK</h3>";
$stmt = $conn->prepare("
    SELECT e.Exam_id, e.Exam_Title, e.Exam_Score, e.Exam_Date
    FROM exams e
    WHERE e.Co_id = ? AND e.St_id = ?
    ORDER BY e.Exam_id
");
$stmt->bind_param("ii", $course_id, $student_id);
$stmt->execute();
$exams_result = $stmt->get_result();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Exam ID</th><th>Exam Title</th><th>Score</th><th>Exam Date</th><th>Status</th></tr>";

$total_exams = 0;
$completed_exams = 0;

while ($row = $exams_result->fetch_assoc()) {
    $total_exams++;
    $status = "Not Attempted";
    $score_display = "N/A";
    
    if ($row['Exam_Score'] !== null) {
        if ($row['Exam_Score'] >= 60) {
            $status = "✅ Passed (Score ≥ 60%)";
            $completed_exams++;
            $score_display = $row['Exam_Score'] . "%";
        } else {
            $status = "❌ Failed (Score < 60%)";
            $score_display = $row['Exam_Score'] . "%";
        }
    }
    
    echo "<tr>";
    echo "<td>" . $row['Exam_id'] . "</td>";
    echo "<td>" . htmlspecialchars($row['Exam_Title']) . "</td>";
    echo "<td>" . $score_display . "</td>";
    echo "<td>" . ($row['Exam_Date'] ?? 'N/A') . "</td>";
    echo "<td>" . $status . "</td>";
    echo "</tr>";
}
echo "</table>";
echo "<p><strong>Total Exams:</strong> $total_exams</p>";
echo "<p><strong>Completed Exams:</strong> $completed_exams</p>";
echo "<p><strong>Exam Requirement Met:</strong> " . ($total_exams == $completed_exams ? "✅ YES" : "❌ NO") . "</p>";

// 5. Check payment
echo "<h3>5. PAYMENT CHECK</h3>";
$stmt = $conn->prepare("
    SELECT Pa_status, Pa_amount, Pa_date
    FROM payments
    WHERE Pa_user_id = ? AND Pa_course_id = ?
    ORDER BY Pa_date DESC
    LIMIT 1
");
$stmt->bind_param("ii", $student_id, $course_id);
$stmt->execute();
$payment_result = $stmt->get_result();
$payment = $payment_result->fetch_assoc();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Status</th><th>Amount</th><th>Date</th><th>Payment Requirement Met</th></tr>";

if ($payment) {
    $payment_status = $payment['Pa_status'] === 'Completed' ? "✅ YES" : "❌ NO";
    echo "<tr>";
    echo "<td>" . htmlspecialchars($payment['Pa_status']) . "</td>";
    echo "<td>" . htmlspecialchars($payment['Pa_amount']) . "</td>";
    echo "<td>" . htmlspecialchars($payment['Pa_date']) . "</td>";
    echo "<td>" . $payment_status . "</td>";
    echo "</tr>";
} else {
    echo "<tr><td colspan='4'>No payment record found</td></tr>";
}
echo "</table>";

// 6. Overall summary
echo "<h3>6. OVERALL SUMMARY</h3>";
$assignments_ok = ($total_assignments == $graded_assignments);
$modules_ok = ($total_modules == $completed_modules);
$quizzes_ok = ($total_quizzes == $completed_quizzes);
$exams_ok = ($total_exams == $completed_exams);
$payment_ok = ($payment && $payment['Pa_status'] === 'Completed');

$all_requirements_met = $assignments_ok && $modules_ok && $quizzes_ok && $exams_ok && $payment_ok;

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Requirement</th><th>Status</th><th>Details</th></tr>";
echo "<tr><td>Assignments</td><td>" . ($assignments_ok ? "✅ PASS" : "❌ FAIL") . "</td><td>$graded_assignments/$total_assignments graded</td></tr>";
echo "<tr><td>Modules</td><td>" . ($modules_ok ? "✅ PASS" : "❌ FAIL") . "</td><td>$completed_modules/$total_modules completed</td></tr>";
echo "<tr><td>Quizzes</td><td>" . ($quizzes_ok ? "✅ PASS" : "❌ FAIL") . "</td><td>$completed_quizzes/$total_quizzes passed</td></tr>";
echo "<tr><td>Exams</td><td>" . ($exams_ok ? "✅ PASS" : "❌ FAIL") . "</td><td>$completed_exams/$total_exams passed</td></tr>";
echo "<tr><td>Payment</td><td>" . ($payment_ok ? "✅ PASS" : "❌ FAIL") . "</td><td>" . ($payment ? $payment['Pa_status'] : 'No payment') . "</td></tr>";
echo "</table>";

echo "<h2>FINAL RESULT: " . ($all_requirements_met ? "✅ ELIGIBLE FOR CERTIFICATE" : "❌ NOT ELIGIBLE FOR CERTIFICATE") . "</h2>";

echo "<p><a href='javascript:history.back()'>← Go Back</a></p>";
?> 