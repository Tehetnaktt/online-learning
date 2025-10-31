<?php
session_start();
require_once 'dbconnection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];

if (!isset($_GET['course_id'])) {
    echo "Course ID missing.";
    exit();
}

$course_id = intval($_GET['course_id']);

// Get current module index
$current_module_index = isset($_GET['module']) ? intval($_GET['module']) : 0;

// Check if student is enrolled in the course
$stmt = $conn->prepare("SELECT * FROM enrollments WHERE St_id = ? AND Co_id = ?");
$stmt->bind_param("ii", $student_id, $course_id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    echo "You are not enrolled in this course.";
    exit();
}
$stmt->close();

// Get completed quizzes for this student
$completed_quizzes = [];
$stmt = $conn->prepare("
    SELECT Mat_id 
    FROM quiz_submissions 
    WHERE St_id = ? AND Co_id = ?
");
$stmt->bind_param("ii", $student_id, $course_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $completed_quizzes[] = $row['Mat_id'];
}
$stmt->close();

// Get course materials with their quizzes
$stmt = $conn->prepare("
    SELECT cm.Mat_Module, cm.Mat_VideoURL, cm.Mat_PDF, cm.Mat_id,
           mq.Question, mq.Correct_Answer, mq.Options
    FROM course_materials cm
    LEFT JOIN module_quizzes mq ON cm.Mat_id = mq.Mat_id
    WHERE cm.Co_id = ?
    ORDER BY cm.Mat_id
");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$result = $stmt->get_result();

// Organize materials and their quizzes
$materials = [];
$material_ids = [];
while ($row = $result->fetch_assoc()) {
    if (!isset($materials[$row['Mat_id']])) {
        $materials[$row['Mat_id']] = [
            'module' => $row['Mat_Module'],
            'video' => $row['Mat_VideoURL'],
            'pdf' => $row['Mat_PDF'],
            'quizzes' => []
        ];
        $material_ids[] = $row['Mat_id'];
    }
    if ($row['Question']) {
        $materials[$row['Mat_id']]['quizzes'][] = [
            'question' => $row['Question'],
            'correct_answer' => $row['Correct_Answer'],
            'options' => json_decode($row['Options'], true)
        ];
    }
}
$stmt->close();

// Convert materials array to indexed array for navigation
$materials_array = array_values($materials);
$total_modules = count($materials_array);

// Get current module
$current_module = isset($materials_array[$current_module_index]) ? $materials_array[$current_module_index] : null;
$current_material_id = isset($material_ids[$current_module_index]) ? $material_ids[$current_module_index] : null;

// Use POSTed material_id and course_id if set (for dashboard modal edits)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['material_id']) && is_numeric($_POST['material_id'])) {
        $current_material_id = intval($_POST['material_id']);
    }
    if (isset($_POST['course_id']) && is_numeric($_POST['course_id'])) {
        $course_id = intval($_POST['course_id']);
    }
}

// Get course name
$stmt = $conn->prepare("SELECT Co_ClassName FROM courses WHERE Co_id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$course_result = $stmt->get_result();
$course_name = $course_result->fetch_assoc()['Co_ClassName'];
$stmt->close();

// --- JOURNAL LOGIC (NEW) ---
$journal_message = '';
$journal = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['journal_action'])) {
            $title = trim($_POST['journal_title']);
            $content = trim($_POST['journal_content']);
            if (!empty($title) && !empty($content)) {
        if ($_POST['journal_action'] === 'save') {
            // Check if journal exists
            $stmt = $conn->prepare("SELECT id FROM journals WHERE student_id = ? AND course_id = ? AND material_id = ?");
            $stmt->bind_param("iii", $student_id, $course_id, $current_material_id);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                // Update
                $stmt->bind_result($jid); $stmt->fetch(); $stmt->close();
                $stmt2 = $conn->prepare("UPDATE journals SET title=?, content=?, updated_at=NOW() WHERE id=?");
                $stmt2->bind_param("ssi", $title, $content, $jid);
                $stmt2->execute(); $stmt2->close();
                $journal_message = "Journal updated!";
                } else {
                $stmt->close();
                // Insert
                $stmt2 = $conn->prepare("INSERT INTO journals (student_id, course_id, material_id, title, content) VALUES (?, ?, ?, ?, ?)");
                $stmt2->bind_param("iiiss", $student_id, $course_id, $current_material_id, $title, $content);
                $stmt2->execute(); $stmt2->close();
                $journal_message = "Journal saved!";
            }
        }
            } else {
        $journal_message = "Title and content required.";
            }
}
// Fetch existing journal for this student/material
$stmt = $conn->prepare("SELECT id, title, content, created_at, updated_at FROM journals WHERE student_id = ? AND course_id = ? AND material_id = ? LIMIT 1");
$stmt->bind_param("iii", $student_id, $course_id, $current_material_id);
$stmt->execute();
$result = $stmt->get_result();
$journal = $result->fetch_assoc();
$stmt->close();

// --- QUIZ LOGIC ---

// Handle quiz retake request. This will delete the submission and reload the page.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['retake_quiz'])) {
    $stmt = $conn->prepare("DELETE FROM quiz_submissions WHERE St_id = ? AND Co_id = ? AND Mat_id = ?");
    $stmt->bind_param("iii", $student_id, $course_id, $current_material_id);
    $stmt->execute();
    $stmt->close();

    // Redirect to the same module page to show a fresh quiz, and scroll to it.
    $redirect_url = "course_materials_view.php?course_id=$course_id&module=$current_module_index#quiz-section";
    header("Location: $redirect_url");
    exit();
}

// Handle a new quiz submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_quiz'])) {
    $submitted_answers = $_POST['answers'] ?? [];
    $score = 0;
    $total = count($current_module['quizzes']);

    if ($total > 0) {
        foreach ($current_module['quizzes'] as $quiz) {
            if (isset($submitted_answers[$quiz['question']]) && $submitted_answers[$quiz['question']] === $quiz['correct_answer']) {
                $score++;
            }
        }
        $percentage = ($score / $total) * 100;
    } else {
        $percentage = 0; // Or 100, depending on desired behavior for no-quiz modules
    }
    
    $answers_json = json_encode($submitted_answers);

    // NOTE: This requires an 'answers' column (TEXT or JSON) in the 'quiz_submissions' table.
    $stmt = $conn->prepare("INSERT INTO quiz_submissions (St_id, Co_id, Mat_id, Score, answers) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iiids", $student_id, $course_id, $current_material_id, $percentage, $answers_json);
    $stmt->execute();
    $stmt->close();

    // Redirect to show results and scroll down to the quiz section.
    $redirect_url = "course_materials_view.php?course_id=$course_id&module=$current_module_index#quiz-section";
    header("Location: $redirect_url");
    exit();
}

// Fetch existing submission to see if quiz was already attempted
// NOTE: This requires an 'answers' column (TEXT or JSON) in the 'quiz_submissions' table.
$stmt = $conn->prepare("SELECT Score, answers FROM quiz_submissions WHERE St_id = ? AND Co_id = ? AND Mat_id = ? LIMIT 1");
$stmt->bind_param("iii", $student_id, $course_id, $current_material_id);
$stmt->execute();
$submission_result = $stmt->get_result();
$submission = $submission_result->fetch_assoc();
$stmt->close();

$quiz_attempted = !!$submission;
$quiz_feedback = [];
$submitted_answers = [];
$message = null;

// If quiz has been attempted, load answers and calculate feedback to display results
if ($quiz_attempted) {
    $submitted_answers = json_decode($submission['answers'], true) ?? [];
    $score = 0;
    $total = count($current_module['quizzes']);

    if ($total > 0) {
        foreach ($current_module['quizzes'] as $quiz) {
            $question_text = $quiz['question'];
            $user_answer = $submitted_answers[$question_text] ?? null;
            $is_correct = ($user_answer !== null && $user_answer === $quiz['correct_answer']);

            if ($is_correct) {
                $score++;
                $quiz_feedback[$question_text] = ['result' => 'Correct'];
            } else {
                $quiz_feedback[$question_text] = [
                    'result' => 'Wrong',
                    'correct_answer' => $quiz['correct_answer']
                ];
            }
        }
        $percentage = round(($score / $total) * 100);
        $message = "Your last score: $score out of $total ($percentage%)";
    }
}


// After journal save, if POST came from dashboard (material_id and course_id set), exit silently (no message, no button)
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['journal_action']) && $_POST['journal_action'] === 'save' &&
    isset($_POST['material_id']) && isset($_POST['course_id']) &&
    basename($_SERVER['HTTP_REFERER'] ?? '') === 'student_dashboard.php'
) {
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Course Materials</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1400px;
            margin: 20px auto;
            padding: 0 20px;
            background-color: #f8f9fa;
        }

        /* Header Section */
        .course-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: white;
            padding: 1.5rem;  /* Decreased padding */
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .course-header-content {
            flex: 1;
        }

        .course-header h1 {
            color: #2c3e50;
            margin: 0;
            font-size: 1.8rem;  /* Decreased font size */
            margin-bottom: 0.3rem;
        }

        .course-header p {
            color: #666;
            margin: 0;
            font-size: 1rem;
        }

        .course-name {
            color: #6C5CE7;
            font-weight: 600;
            margin-bottom: 0.3rem;
        }

        .module-count {
            color: #666;
            font-size: 0.9rem;
        }

        .course-illustration {
            width: 150px;  /* Decreased size */
            height: 150px;  /* Decreased size */
            object-fit: contain;
            margin-left: 2rem;
        }

        .material-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            background-color: #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .material-title {
            color: #2c3e50;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #6C5CE7;
            font-size: 1.5rem;
        }

        .material-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 40px;
        }
        .video-container {
            position: relative;
            padding-bottom: 56.25%;
            height: 0;
            overflow: hidden;
            background: #000;
            margin-top: 10px;
            max-width: 1200px;
            margin: 20px auto;
        }
        .video-container iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: none;
        }
        .pdf-container {
            height: 800px;  /* Increased height */
            border: 1px solid #ddd;
            border-radius: 4px;
            overflow: hidden;
            margin: 20px auto;
            max-width: 1200px;  /* Increased width */
        }
        .pdf-container iframe {
            width: 100%;
            height: 100%;
            border: none;
        }
        .quiz-section {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
        }
        .quiz-question {
            background-color: #f8f9fa;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 4px;
        }
        .quiz-options {
            margin-left: 20px;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #6C5CE7; /* Changed from blue to purple */
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .back-link:hover {
            background-color: #5849c4; /* Darker purple */
        }
        .submit-quiz {
            background-color: #3498db; /* Changed from green to blue */
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 20px;
        }
        .submit-quiz:hover {
            background-color: #2980b9; /* Darker blue */
        }
        .quiz-result {
            margin-top: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 4px;
            text-align: center;
        }
        .download-button {
            display: inline-block;
            padding: 10px 20px;
            background-color: #6C5CE7;  /* Changed color to match STAY theme */
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .download-button:hover {
            background-color: #5849c4;
            transform: translateY(-2px);
        }
        .view-button {
            display: inline-block;
            padding: 10px 20px;
            background-color: #3498db; /* Changed from green to blue */
            color: white;
            text-decoration: none;
            border-radius: 4px;
            transition: all 0.3s ease;
        }
        .view-button:hover {
            background-color: #2980b9; /* Darker blue */
            transform: translateY(-2px);
        }
        .pdf-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1rem;
        }
        .video-section {
            margin-bottom: 40px;
        }
        .fullscreen-button {
            padding: 8px 16px;
            background-color: #3498db; /* Changed from green to blue */
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
        }
        .fullscreen-button:hover {
            background-color: #2980b9; /* Darker blue */
            text-decoration: none;
            color: white;
        }
        .pdf-viewer-container {
            position: relative;
            width: 100%;
            height: 800px;
            margin-bottom: 30px;
        }
        .pdf-viewer {
            width: 100%;
            height: 100%;
            border: none;
        }
        .navigation-buttons {
            display: flex;
            justify-content: space-between;
            margin: 20px 0;
            padding: 20px 0;
            border-top: 1px solid #ddd;
            border-bottom: 1px solid #ddd;
        }
        .nav-button {
            padding: 10px 20px;
            background-color: #6C5CE7; /* Changed from blue to purple */
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-weight: bold;
        }
        .nav-button:hover {
            background-color: #5849c4; /* Darker purple */
        }
        .nav-button.disabled {
            background-color: #bdc3c7;
            cursor: not-allowed;
            pointer-events: none;
        }
        .module-progress {
            text-align: center;
            margin: 10px 0;
            color: #7f8c8d;
        }
        .quiz-required {
            color: #e74c3c;
            font-weight: bold;
            margin: 10px 0;
            text-align: center;
        }
        
        /* Journal Section Styles */
        .journal-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            border: 1px solid #e9ecef;
        }
        
        .journal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .journal-title {
            color: #2c3e50;
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
        }
        
        .journal-toggle {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s;
        }
        
        .journal-toggle:hover {
            background: var(--primary-color-dark);
        }
        
        .journal-form {
            display: none;
            margin-top: 15px;
        }
        
        .journal-form.show {
            display: block;
            animation: slideDown 0.3s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .journal-form input,
        .journal-form textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            margin-bottom: 10px;
            font-family: inherit;
        }
        
        .journal-form textarea {
            resize: vertical;
            min-height: 120px;
        }
        
        .journal-form input:focus,
        .journal-form textarea:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 2px rgba(108, 92, 231, 0.1);
        }
        
        .journal-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-save-journal {
            background: #28a745;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        
        .btn-save-journal:hover {
            background: #218838;
        }
        
        .btn-cancel-journal {
            background: #6c757d;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        
        .btn-cancel-journal:hover {
            background: #5a6268;
        }
        
        .existing-journals {
            margin-top: 20px;
        }
        
        .journal-entry {
            background: white;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid var(--primary-color);
        }
        
        .journal-entry-title {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .journal-entry-content {
            color: #333;
            line-height: 1.5;
            white-space: pre-wrap;
        }
        
        .journal-entry-meta {
            font-size: 0.8rem;
            color: #666;
            margin-top: 8px;
        }

        .custom-dropdown-btn {
            background: #6C5CE7;
            color: #fff;
            border: none;
            border-radius: 12px;
            padding: 0.4rem 1.2rem 0.4rem 1rem;
            font-size: 1rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 1px 4px rgba(108, 92, 231, 0.10);
            transition: background 0.2s, box-shadow 0.2s;
            cursor: pointer;
            min-height: 38px;
        }
        .custom-dropdown-btn:hover, .custom-dropdown-btn:focus {
            background: #5849c4;
            color: #fff;
            box-shadow: 0 2px 8px rgba(108, 92, 231, 0.13);
        }
        .custom-dropdown-btn .bi {
            font-size: 1.15rem;
        }
        .custom-dropdown-arrow {
            margin-left: 0.5rem;
            font-size: 1.1rem;
            transition: transform 0.2s;
        }
        .study-notes-dropdown-wrapper {
            position: relative;
            display: inline-block;
        }
        .study-notes-collapse {
            display: none;
            background: #f8f9fb;
            border: 1px solid #ececec;
            padding: 1.2rem 1rem 1rem 1rem;
            margin-top: 0.3rem;
            max-width: 600px;
            min-width: 350px;
            border-radius: 14px;
            position: absolute;
            top: 100%;
            left: auto;
            right: 0;
            transform: translateX(-20px);
            z-index: 10;
            font-size: 0.97rem;
        }
        .study-notes-collapse.show {
            display: block;
            animation: fadeIn 0.18s;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .study-notes-container {
            position: relative;
            display: flex;
            align-items: center;
            gap: 0.7rem;
            margin-bottom: 0.5rem;
            width: 100%;
            justify-content: space-between;
        }
        .study-notes-collapse .form-control {
            width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }
        .study-notes-collapse textarea.form-control {
            min-height: 180px;
            font-size: 1rem;
        }
        @media (max-width: 600px) {
            .study-notes-collapse {
                left: 0;
                right: auto;
                transform: none;
            }
        }
        .study-notes-header {
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 0.7rem;
            color: #6C5CE7;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .study-notes-divider {
            border: none;
            border-top: 1px solid #e0e0e0;
            margin: 0.7rem 0 1rem 0;
        }
        .study-notes-collapse .form-control {
            border-radius: 10px;
            border: 1px solid #d1d5db;
            background: #fff;
            transition: border-color 0.2s;
            box-shadow: none;
        }
        .study-notes-collapse .form-control:focus {
            border-color: #6C5CE7;
            box-shadow: 0 0 0 2px rgba(108,92,231,0.08);
        }
        .study-notes-collapse .btn-success {
            background: #6C5CE7;
            border: none;
            border-radius: 8px;
            padding: 0.4rem 1.2rem;
            font-weight: 500;
            transition: background 0.2s;
        }
        .study-notes-collapse .btn-success:hover {
            background: #5849c4;
        }
        .study-notes-collapse .btn-outline-secondary {
            border-radius: 8px;
            padding: 0.4rem 1.2rem;
            font-weight: 500;
            border: 1px solid #d1d5db;
            background: #fff;
            color: #6C5CE7;
            transition: background 0.2s, color 0.2s;
        }
        .study-notes-collapse .btn-outline-secondary:hover {
            background: #f0eeff;
            color: #5849c4;
        }
        .study-notes-collapse .mb-2 {
            margin-bottom: 1.1rem !important;
        }
        .study-notes-collapse input[name="journal_title"] {
            height: 30px;
            font-size: 1.08rem;
            padding-top: 0.5rem;
            padding-bottom: 0.5rem;
        }
    </style>
</head>
<body>
    <?php if ($current_module): ?>
    <!-- Course Header -->
    <div class="course-header">
        <div class="course-header-content">
            <h1>Course Materials</h1>
            <p class="course-name"><?= htmlspecialchars($course_name) ?></p>
            <p class="module-count">Module <?= ($current_module_index + 1) ?>/<?= $total_modules ?></p>
        </div>
        <img src="assets\img\pic\illu5.jpg" alt="Course Illustration" class="course-illustration">
    </div>

    <div class="material-card">
        <?php if ($current_module['pdf']): ?>
            <div class="study-notes-container">
                <h2 class="material-title" style="margin-bottom: 0;">PDF Materials</h2>
                <div class="study-notes-dropdown-wrapper">
                    <button class="custom-dropdown-btn" type="button" id="studyNotesBtn" onclick="toggleStudyNotes()">
                       
                        <i class="bi bi-journal-text"></i>
                        Study Notes 
                       
        
                        <span class="custom-dropdown-arrow"><i class="bi bi-chevron-down" id="studyNotesArrow"></i></span>
                    </button>
                    <div class="study-notes-collapse" id="studyNotesCollapse">
                        <hr class="study-notes-divider" />
                        <form method="POST" id="journalFormDropdown">
                            <input type="hidden" name="journal_action" value="save">
                            <div class="mb-2">
                                <input type="text" name="journal_title" class="form-control" placeholder="Note title" required value="<?= htmlspecialchars($journal['title'] ?? '') ?>">
                            </div>
                            <div class="mb-2">
                                <textarea name="journal_content" class="form-control" placeholder="Write your notes" required><?= htmlspecialchars($journal['content'] ?? '') ?></textarea>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="bi bi-check-circle"></i> Save Note
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm ms-2" onclick="clearStudyNoteFields()">
                                        <i class="bi bi-x-circle"></i> Clear
                                    </button>
                                </div>
                            </div>
                        </form>
                        <?php if (!empty($journal_message)): ?>
                            <div class="alert alert-info mt-2 mb-0 p-2">
                                <?= htmlspecialchars($journal_message) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="pdf-container" style="margin-top: 10px;">
                <iframe src="<?= htmlspecialchars($current_module['pdf']) ?>"></iframe>
            </div>
            <div class="pdf-actions">
                <a href="<?= htmlspecialchars($current_module['pdf']) ?>" class="download-button" download>
                    <i class="bi bi-download"></i> Download PDF
                </a>
                <a href="<?= htmlspecialchars($current_module['pdf']) ?>" class="view-button" target="_blank">
                    <i class="bi bi-eye"></i> Open in Browser
                </a>
            </div>
        <?php endif; ?>

        <div class="video-section">
            <h4>Video Lecture</h4>
            <div class="video-container">
                <?php
                $video_url = $current_module['video'];
                $video_id = '';
                if (preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $video_url, $match)) {
                    $video_id = $match[1];
                    $video_url = "https://www.youtube.com/embed/" . $video_id;
                }
                ?>
                <iframe src="<?php echo htmlspecialchars($video_url); ?>" 
                        allowfullscreen></iframe>
            </div>
        </div>

        <?php if (!empty($current_module['quizzes'])): ?>
            <div class="quiz-section" id="quiz-section">
                <h4>Module Quiz</h4>
                <form method="post" action="course_materials_view.php?course_id=<?= $course_id ?>&module=<?= $current_module_index ?>#quiz-section">
                    <input type="hidden" name="module_index" value="<?php echo $current_module_index; ?>">
                    <?php 
                    foreach ($current_module['quizzes'] as $index => $quiz): 
                        $question_text = htmlspecialchars($quiz['question']);
                    ?>
                        <div class="quiz-question">
                            <p><strong>Question <?php echo $index + 1; ?>:</strong> 
                               <?php echo $question_text; ?></p>
                            <div class="quiz-options">
                                <?php foreach ($quiz['options'] as $option): 
                                    $option_value = htmlspecialchars($option);
                                    $is_checked = isset($submitted_answers[$quiz['question']]) && $submitted_answers[$quiz['question']] === $option;
                                ?>
                                    <div>
                                        <input type="radio" 
                                               name="answers[<?php echo $question_text; ?>]" 
                                               value="<?php echo $option_value; ?>"
                                               <?php if ($is_checked) echo 'checked'; ?>
                                               <?php if ($quiz_attempted) echo 'disabled'; ?>
                                               required>
                                        <?php echo $option_value; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php
                            if ($quiz_attempted) {
                                if (isset($quiz_feedback[$quiz['question']])) {
                                    $feedback = $quiz_feedback[$quiz['question']];
                                    if ($feedback['result'] === 'Correct') {
                                        echo '<div style="color: green; margin-top: 10px; font-weight: bold;">Correct!</div>';
                                    } else {
                                        $correct_answer = htmlspecialchars($feedback['correct_answer']);
                                        echo "<div style='color: red; margin-top: 10px; font-weight: bold;'>Wrong. The correct answer is: $correct_answer</div>";
                                    }
                                }
                            }
                            ?>
                        </div>
                    <?php endforeach; ?>

                    <?php if (!$quiz_attempted): ?>
                        <button type="submit" name="submit_quiz" class="submit-quiz">Submit Quiz</button>
                    <?php endif; ?>
                </form>

                <?php if ($quiz_attempted): ?>
                    <div class="quiz-result">
                        <?php echo $message; ?>
                    </div>
                    <form method="post" action="#quiz-section" style="margin-top: 10px;">
                        <button type="submit" name="retake_quiz" class="submit-quiz" style="background-color: #e74c3c;">Retake Quiz</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="navigation-buttons">
        <?php if ($current_module_index > 0): ?>
            <a href="?course_id=<?php echo $course_id; ?>&module=<?php echo $current_module_index - 1; ?>" 
               class="nav-button">
                ← Previous Module
            </a>
        <?php else: ?>
            <span class="nav-button" style="visibility: hidden;">← Previous Module</span>
        <?php endif; ?>

        <?php if ($current_module_index < $total_modules - 1): ?>
            <?php 
            $has_quiz = !empty($current_module['quizzes']);
            $quiz_attempted = in_array($current_material_id, $completed_quizzes);
            $can_proceed = !$has_quiz || $quiz_attempted;

            if ($has_quiz && !$quiz_attempted): 
            ?>
                <div class="quiz-required">
                    You must complete the quiz to proceed to the next module.
                </div>
            <?php endif; ?>
            <a href="?course_id=<?php echo $course_id; ?>&module=<?php echo $current_module_index + 1; ?>" 
               class="nav-button <?php if (!$can_proceed) echo 'disabled'; ?>">
                Next Module →
            </a>
        <?php else: ?>
            <span class="nav-button" style="visibility: hidden;">Next Module →</span>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <a href="./dashboards/student_dashboard.php" class="back-link">Back to My Courses</a>

    <script>
    function toggleFullscreen(button) {
        const container = button.closest('.pdf-container').querySelector('.pdf-viewer-container');
        container.classList.toggle('fullscreen');
        
        if (container.classList.contains('fullscreen')) {
            button.textContent = 'Exit Fullscreen';
            document.body.style.overflow = 'hidden';
        } else {
            button.textContent = 'Fullscreen';
            document.body.style.overflow = '';
        }
    }

    // Add escape key functionality
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const fullscreenContainer = document.querySelector('.pdf-viewer-container.fullscreen');
            if (fullscreenContainer) {
                fullscreenContainer.classList.remove('fullscreen');
                const button = fullscreenContainer.closest('.pdf-container').querySelector('.fullscreen-button');
                button.textContent = 'Fullscreen';
                document.body.style.overflow = '';
            }
        }
    });
    
    // Journal form toggle function
    function toggleJournalForm() {
        const form = document.getElementById('journalForm');
        const toggleBtn = document.querySelector('.journal-toggle');
        
        if (form.classList.contains('show')) {
            form.classList.remove('show');
            toggleBtn.innerHTML = '<i class="bi bi-plus-circle"></i> Add Note';
        } else {
            form.classList.add('show');
            toggleBtn.innerHTML = '<i class="bi bi-x-circle"></i> Cancel';
            form.querySelector('input[name="journal_title"]').focus();
        }
    }

    function toggleStudyNotes() {
        const collapse = document.getElementById('studyNotesCollapse');
        const arrow = document.getElementById('studyNotesArrow');
        if (collapse.classList.contains('show')) {
            collapse.classList.remove('show');
            arrow.style.transform = '';
        } else {
            collapse.classList.add('show');
            arrow.style.transform = 'rotate(180deg)';
        }
    }
    // Optional: close dropdown if clicked outside
    document.addEventListener('click', function(event) {
        const btn = document.getElementById('studyNotesBtn');
        const collapse = document.getElementById('studyNotesCollapse');
        if (!btn.contains(event.target) && !collapse.contains(event.target)) {
            collapse.classList.remove('show');
            document.getElementById('studyNotesArrow').style.transform = '';
        }
    });

    function clearStudyNoteFields() {
        document.querySelector('#journalFormDropdown input[name=journal_title]').value = '';
        document.querySelector('#journalFormDropdown textarea[name=journal_content]').value = '';
    }
    </script>
</body>
</html>
