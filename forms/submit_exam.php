<?php
session_start();
require_once 'dbconnection.php';

// Ensure user is a logged-in student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request method.");
}

$student_id = $_SESSION['user_id'];
$exam_id = isset($_POST['exam_id']) ? intval($_POST['exam_id']) : 0;
$course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : 0;
$submitted_answers = isset($_POST['answers']) ? $_POST['answers'] : [];

// --- 1. Fetch Exam Details & Correct Answers ---
$stmt = $conn->prepare("
    SELECT e.Passing_Score, eq.Eq_id, eq.Options, eq.Correct_Answer
    FROM exams e
    JOIN exam_questions eq ON e.Exam_id = eq.Exam_id
    WHERE e.Exam_id = ?
");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$result = $stmt->get_result();
$questions_data = $result->fetch_all(MYSQLI_ASSOC);

if (empty($questions_data)) {
    die("Error: Could not retrieve exam information.");
}

$passing_score_percent = $questions_data[0]['Passing_Score'];
$total_questions = count($questions_data);
$correct_answers_map = [];
foreach ($questions_data as $q) {
    $correct_answers_map[$q['Eq_id']] = [
        'options' => json_decode($q['Options'], true),
        'correct' => $q['Correct_Answer']
    ];
}

// --- 2. Calculate Score ---
// This part assumes the stored correct answer is the exact text of the option.
$score = 0;
foreach ($submitted_answers as $question_id => $student_answer_index) {
    if (isset($correct_answers_map[$question_id])) {
        $question_info = $correct_answers_map[$question_id];
        $student_answer_text = $question_info['options'][$student_answer_index] ?? null;
        $correct_answer_text = $question_info['correct'];

        // Case-insensitive and trim-safe comparison
        if ($student_answer_text !== null && strcasecmp(trim($student_answer_text), trim($correct_answer_text)) == 0) {
            $score++;
        }
    }
}

// --- 3. Determine Grade ---
$score_percent = ($total_questions > 0) ? ($score / $total_questions) * 100 : 0;
$grade = ($score_percent >= $passing_score_percent) ? 'Pass' : 'Fail';

// --- 4. Save Submission ---
$stmt = $conn->prepare("
    INSERT INTO exam_submissions (Exam_id, St_id, Co_id, Score, Total_Questions, Score_Percentage, Grade, Submission_Date)
    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
");
$stmt->bind_param("iiiiids", $exam_id, $student_id, $course_id, $score, $total_questions, $score_percent, $grade);
$stmt->execute();
$submission_id = $conn->insert_id;
$stmt->close();

// --- 5. Redirect to Results Page ---
header("Location: exam_result.php?submission_id=" . $submission_id);
exit();
?> 