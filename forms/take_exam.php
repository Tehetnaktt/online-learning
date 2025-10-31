<?php
session_start();
require_once 'dbconnection.php';

// Ensure user is a logged-in student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

// Security Check: Verify student is enrolled in this course
$enroll_check_stmt = $conn->prepare("SELECT COUNT(*) FROM enrollments WHERE St_id = ? AND Co_id = ?");
$enroll_check_stmt->bind_param("ii", $student_id, $course_id);
$enroll_check_stmt->execute();
$enroll_check_stmt->bind_result($enrollment_count);
$enroll_check_stmt->fetch();
$enroll_check_stmt->close();

if ($enrollment_count == 0) {
    die("Access Denied: You are not enrolled in this course.");
}

// Fetch the most recent exam for this course that has questions
$exam_stmt = $conn->prepare("
    SELECT e.Exam_id, c.Co_ClassName
    FROM exams e
    JOIN courses c ON e.Co_id = c.Co_id
    WHERE e.Co_id = ? 
    AND EXISTS (SELECT 1 FROM exam_questions eq WHERE eq.Exam_id = e.Exam_id)
    ORDER BY e.Exam_id DESC
    LIMIT 1
");
$exam_stmt->bind_param("i", $course_id);
$exam_stmt->execute();
$exam_result = $exam_stmt->get_result();
$exam = $exam_result->fetch_assoc();

if (!$exam) {
    die("No exam found for this course.");
}

$exam_id = $exam['Exam_id'];
$course_name = $exam['Co_ClassName'];

// Fetch all questions for this exam
$questions_stmt = $conn->prepare("SELECT Eq_id, Question, Options FROM exam_questions WHERE Exam_id = ? ORDER BY Eq_id");
$questions_stmt->bind_param("i", $exam_id);
$questions_stmt->execute();
$questions_result = $questions_stmt->get_result();
$questions = $questions_result->fetch_all(MYSQLI_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Final Exam: <?= htmlspecialchars($course_name) ?></title>
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Poppins', sans-serif;
        }
        .exam-container {
            max-width: 900px;
            margin: 3rem auto;
            background: white;
            padding: 2rem 3rem;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .exam-header {
            text-align: center;
            margin-bottom: 2rem;
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 1.5rem;
        }
        .exam-header h1 {
            color: #6C5CE7;
            font-weight: 700;
        }
        .question-block {
            margin-bottom: 2.5rem;
            padding: 1.5rem;
            border-radius: 10px;
            background: #fdfdff;
            border: 1px solid #eef;
        }
        .question-text {
            font-weight: 600;
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }
        .options .form-check {
            margin-bottom: 0.75rem;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: background-color 0.2s;
        }
        .options .form-check:hover {
            background-color: #f3f0ff;
        }
        .options .form-check-label {
            margin-left: 0.5rem;
        }
        .btn-submit-exam {
            background: #6C5CE7;
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .btn-submit-exam:hover {
            background: #5848c5;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>

<div class="exam-container">
    <div class="exam-header">
        <h1>Final Exam</h1>
        <p class="lead">Course: <?= htmlspecialchars($course_name) ?></p>
    </div>

    <form action="submit_exam.php" method="POST">
        <input type="hidden" name="exam_id" value="<?= $exam_id ?>">
        <input type="hidden" name="course_id" value="<?= $course_id ?>">

        <?php foreach ($questions as $index => $question): ?>
            <div class="question-block">
                <p class="question-text"><?= ($index + 1) . ". " . htmlspecialchars($question['Question']) ?></p>
                <div class="options">
                    <?php 
                    $options = json_decode($question['Options']);
                    foreach ($options as $opt_index => $option): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="answers[<?= $question['Eq_id'] ?>]" id="q<?= $question['Eq_id'] ?>_opt<?= $opt_index ?>" value="<?= $opt_index ?>" required>
                            <label class="form-check-label" for="q<?= $question['Eq_id'] ?>_opt<?= $opt_index ?>">
                                <?= htmlspecialchars($option) ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="text-center mt-4">
            <button type="submit" class="btn btn-submit-exam">
                <i class="bi bi-check-circle-fill"></i> Submit Exam
            </button>
        </div>
    </form>
</div>

</body>
</html> 