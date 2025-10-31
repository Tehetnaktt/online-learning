<?php
session_start();
require_once 'dbconnection.php';

// Check if user is logged in and is an instructor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    header("Location: ../login.php");
    exit();
}

$instructor_id = $_SESSION['user_id'];
$message = "";
$selected_course_has_exam = false;
$selected_course_name = "";

// Fetch instructor's courses
$stmt = $conn->prepare("SELECT Co_id, Co_ClassName FROM courses WHERE In_id = ?");
$stmt->bind_param("i", $instructor_id);
$stmt->execute();
$courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Check if selected course has an exam (for AJAX or form submission)
if (isset($_POST['course_id']) || isset($_GET['course_id'])) {
    $check_course_id = isset($_POST['course_id']) ? $_POST['course_id'] : $_GET['course_id'];
    
    $check_stmt = $conn->prepare("
        SELECT c.Co_ClassName 
        FROM exams e 
        JOIN courses c ON e.Co_id = c.Co_id 
        WHERE e.Co_id = ? AND c.In_id = ?
    ");
    $check_stmt->bind_param("ii", $check_course_id, $instructor_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    if ($result->num_rows > 0) {
        $selected_course_has_exam = true;
        $selected_course_name = $result->fetch_assoc()['Co_ClassName'];
    }
    $check_stmt->close();
}

// Handle exam submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_exam'])) {
    $course_id = $_POST['course_id'];
    
    // Check if this specific course already has an exam
    $check_stmt = $conn->prepare("SELECT COUNT(*) FROM exams WHERE Co_id = ?");
    $check_stmt->bind_param("i", $course_id);
    $check_stmt->execute();
    $check_stmt->bind_result($exam_count);
    $check_stmt->fetch();
    $check_stmt->close();
    
    if ($exam_count > 0) {
        $message = "❌ An exam already exists for this course. Only one exam per course is allowed.";
    } else {
        $exam_title = $_POST['exam_title'];
        $exam_duration = $_POST['exam_duration'];
        $passing_score = $_POST['passing_score'];
        $questions = $_POST['questions'];
        $options = $_POST['options'];
        $correct_answers = $_POST['correct_answers'];
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Insert exam template with new details
            $stmt = $conn->prepare("INSERT INTO exams (Co_id, Exam_Title, Exam_Duration, Passing_Score, Exam_Date) VALUES (?, ?, ?, ?, NOW())");
            $stmt->bind_param("isid", $course_id, $exam_title, $exam_duration, $passing_score);
            $stmt->execute();
            $exam_id = $conn->insert_id;
            
            // Insert questions into exam_questions table
            $stmt = $conn->prepare("INSERT INTO exam_questions (Exam_id, Question, Options, Correct_Answer) VALUES (?, ?, ?, ?)");
            
            foreach ($questions as $index => $question) {
                if (!empty($question) && !empty($correct_answers[$index])) {
                    $options_json = json_encode($options[$index]);
                    $stmt->bind_param("isss", $exam_id, $question, $options_json, $correct_answers[$index]);
                    $stmt->execute();
                }
            }
            
            $conn->commit();
            $message = "✅ Exam uploaded successfully!";
        } catch (Exception $e) {
            $conn->rollback();
            $message = "❌ Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Upload Exam</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6C5CE7;
            --secondary-color: #a8a4e9;
            --success-color: #10B981;
            --danger-color: #EF4444;
            --warning-color: #F59E0B;
            --background-color: #f8f9fa;
            --text-color: #2d3436;
            --border-radius: 12px;
            --box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            --transition: all 0.3s ease;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            /* background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); */
            color: var(--text-color);
            line-height: 1.6;
            margin: 0;
            padding: 2rem;
            min-height: 100vh;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .header-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--box-shadow);
            text-align: center;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .header-title {
            color: var(--primary-color);
            font-size: 2.5rem;
            margin: 0;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
        }

        .header-title i {
            font-size: 2.2rem;
        }

        .form-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 2.5rem;
            box-shadow: var(--box-shadow);
            border: 1px solid rgba(255,255,255,0.2);
        }

        .form-group {
            margin-bottom: 2rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.75rem;
            color: var(--text-color);
            font-weight: 600;
            font-size: 1.1rem;
        }

        .form-control {
            width: 100%;
            padding: 1rem 1.25rem;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: var(--transition);
            background: #fafbfc;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(108, 92, 231, 0.1);
            background: white;
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%236C5CE7' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14L2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            padding-right: 3rem;
        }

        .question-group {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: var(--transition);
            border: 1px solid #e2e8f0;
        }

        .question-group:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e2e8f0;
        }

        .question-title {
            color: var(--primary-color);
            font-size: 1.4rem;
            font-weight: 700;
            margin: 0;
        }

        .option-group {
            margin-left: 1rem;
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
        }

        .option-group label {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 1rem;
            display: block;
        }

        .option-group .form-control {
            margin-bottom: 0.75rem;
            background: white;
        }

        .option-group .form-control:last-child {
            margin-bottom: 0;
        }

        .btn {
            padding: 0.875rem 1.75rem;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            transition: var(--transition);
            border: none;
            text-decoration: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }

        .btn-add-question {
            background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
            color: white;
            margin: 1.5rem 0;
            padding: 1rem 2rem;
            font-size: 1.1rem;
        }

        .btn-add-question:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: white;
        }

        .btn-remove-question {
            background: linear-gradient(135deg, var(--danger-color) 0%, #DC2626 100%);
            color: white;
            padding: 0.6rem 1.2rem;
            font-size: 0.9rem;
        }

        .btn-remove-question:hover {
            background: linear-gradient(135deg, #DC2626 0%, #B91C1C 100%);
            color: white;
        }

        .btn-submit {
            background: linear-gradient(135deg, var(--primary-color) 0%, #5848c5 100%);
            color: white;
            width: 100%;
            margin-top: 2rem;
            padding: 1.25rem 2rem;
            font-size: 1.2rem;
            justify-content: center;
        }

        .btn-submit:hover {
            background: linear-gradient(135deg, #5848c5 0%, #4c3fd1 100%);
            color: white;
        }

        .btn-submit:disabled {
            background: #9CA3AF;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .alert {
            padding: 1.25rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            border: none;
            font-weight: 500;
        }

        .alert-success {
            background: linear-gradient(135deg, #D1FAE5 0%, #A7F3D0 100%);
            color: #065F46;
            border-left: 4px solid var(--success-color);
        }

        .alert-danger {
            background: linear-gradient(135deg, #FEE2E2 0%, #FECACA 100%);
            color: #991B1B;
            border-left: 4px solid var(--danger-color);
        }

        .alert-warning {
            background: linear-gradient(135deg, #FEF3C7 0%, #FDE68A 100%);
            color: #92400E;
            border-left: 4px solid var(--warning-color);
        }

        .course-exists-notice {
            background: linear-gradient(135deg, #FEF3C7 0%, #FDE68A 100%);
            border: 2px solid var(--warning-color);
            color: #92400E;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            text-align: center;
            display: none;
            box-shadow: 0 4px 15px rgba(245, 158, 11, 0.2);
        }

        .course-exists-notice.show {
            display: block;
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .course-exists-notice i {
            font-size: 3rem;
            margin-bottom: 1rem;
            display: block;
            color: var(--warning-color);
        }

        .course-exists-notice h3 {
            margin: 0 0 1rem 0;
            color: #92400E;
            font-weight: 700;
        }

        .form-disabled {
            opacity: 0.6;
            pointer-events: none;
            filter: grayscale(30%);
        }

        .form-disabled .question-group {
            transform: none !important;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }
            
            .header-title {
                font-size: 2rem;
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .form-section {
                padding: 1.5rem;
            }
            
            .question-group {
                padding: 1.5rem;
            }
            
            .option-group {
                margin-left: 0;
                margin-top: 1rem;
            }
            
            .question-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #5848c5;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header-section">
        <h1 class="header-title">
            <i class="bi bi-file-earmark-text"></i>
            Upload Final Exam
        </h1>
        <p style="color: #666; margin: 1rem 0 0 0; font-size: 1.1rem;">
            Create comprehensive exams for your students with multiple choice questions
        </p>
    </div>

    <?php if ($message): ?>
        <div class="alert <?= strpos($message, '✅') !== false ? 'alert-success' : 'alert-danger' ?>">
            <i class="bi <?= strpos($message, '✅') !== false ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?>"></i>
            <?= $message ?>
        </div>
    <?php endif; ?>

    <div class="form-section">
        <form method="POST" id="examForm">
            <div class="form-group">
                <label for="course_id">
                    <i class="bi bi-book"></i> Select Course:
                </label>
                <select name="course_id" id="course_id" class="form-control" required onchange="checkCourseExam()">
                    <option value="">Choose a course...</option>
                    <?php foreach ($courses as $course): ?>
                        <?php
                        // Check if this course already has an exam
                        $check_stmt = $conn->prepare("SELECT COUNT(*) FROM exams WHERE Co_id = ?");
                        $check_stmt->bind_param("i", $course['Co_id']);
                        $check_stmt->execute();
                        $check_stmt->bind_result($has_exam);
                        $check_stmt->fetch();
                        $check_stmt->close();
                        ?>
                        <option value="<?= $course['Co_id'] ?>" data-has-exam="<?= $has_exam ?>" data-course-name="<?= htmlspecialchars($course['Co_ClassName']) ?>">
                            <?= htmlspecialchars($course['Co_ClassName']) ?>
                            <?= $has_exam ? ' (Exam already uploaded)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="courseExistsNotice" class="course-exists-notice">
                <i class="bi bi-exclamation-triangle"></i>
                <h3>Exam Already Exists</h3>
                <p>You have already uploaded an exam for the course: <strong id="existingCourseName"></strong></p>
                <p>Only one exam per course is allowed. Please select a different course.</p>
            </div>

            <div id="examFormContent">
                <div class="form-group">
                    <label for="exam_title">
                        <i class="bi bi-pencil"></i> Exam Title:
                    </label>
                    <input type="text" name="exam_title" id="exam_title" class="form-control" placeholder="Enter exam title..." required>
                </div>

                <div class="form-group">
                    <label for="exam_duration">
                        <i class="bi bi-clock"></i> Duration (minutes):
                    </label>
                    <input type="number" name="exam_duration" id="exam_duration" class="form-control" min="1" placeholder="e.g., 60" required>
                </div>

                <div class="form-group">
                    <label for="passing_score">
                        <i class="bi bi-percent"></i> Passing Score (%):
                    </label>
                    <input type="number" name="passing_score" id="passing_score" class="form-control" min="1" max="100" placeholder="e.g., 70" required>
                </div>

                <div id="questions-container">
                    <!-- Questions will be added here -->
                </div>

                <button type="button" class="btn btn-add-question" onclick="addQuestion()">
                    <i class="bi bi-plus-circle"></i>
                    Add Question
                </button>

                <button type="submit" name="submit_exam" class="btn btn-submit" id="submitBtn" disabled>
                    <i class="bi bi-cloud-upload"></i>
                    Upload Exam
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let questionCount = 0;

function checkCourseExam() {
    const courseSelect = document.getElementById('course_id');
    const selectedOption = courseSelect.options[courseSelect.selectedIndex];
    const hasExam = selectedOption.getAttribute('data-has-exam') === '1';
    const courseName = selectedOption.getAttribute('data-course-name');
    
    const notice = document.getElementById('courseExistsNotice');
    const formContent = document.getElementById('examFormContent');
    const existingCourseName = document.getElementById('existingCourseName');
    
    if (hasExam) {
        notice.classList.add('show');
        formContent.classList.add('form-disabled');
        existingCourseName.textContent = courseName;
    } else {
        notice.classList.remove('show');
        formContent.classList.remove('form-disabled');
    }
}

function addQuestion() {
    questionCount++;
    const container = document.getElementById('questions-container');
    
    const questionDiv = document.createElement('div');
    questionDiv.className = 'question-group';
    questionDiv.innerHTML = `
        <div class="question-header">
            <h3 class="question-title">Question ${questionCount}</h3>
            <button type="button" class="btn btn-remove-question" onclick="removeQuestion(this)">
                <i class="bi bi-trash"></i>
                Remove
            </button>
        </div>
        <div class="form-group">
            <label><i class="bi bi-question-circle"></i> Question:</label>
            <textarea name="questions[]" class="form-control" rows="3" placeholder="Enter your question here..." required></textarea>
        </div>
        <div class="option-group">
            <label><i class="bi bi-list-check"></i> Options:</label>
            <input type="text" name="options[${questionCount-1}][]" class="form-control option-input" placeholder="Option 1" required onchange="updateCorrectAnswerDropdown(${questionCount-1})">
            <input type="text" name="options[${questionCount-1}][]" class="form-control option-input" placeholder="Option 2" required onchange="updateCorrectAnswerDropdown(${questionCount-1})">
            <input type="text" name="options[${questionCount-1}][]" class="form-control option-input" placeholder="Option 3" required onchange="updateCorrectAnswerDropdown(${questionCount-1})">
            <input type="text" name="options[${questionCount-1}][]" class="form-control option-input" placeholder="Option 4" required onchange="updateCorrectAnswerDropdown(${questionCount-1})">
        </div>
        <div class="form-group">
            <label><i class="bi bi-check-circle"></i> Correct Answer:</label>
            <select name="correct_answers[]" class="form-control correct-answer-dropdown" required>
                <option value="">Select the correct answer...</option>
            </select>
        </div>
    `;
    
    container.appendChild(questionDiv);
    updateSubmitButton();
}

function updateCorrectAnswerDropdown(questionIndex) {
    const questionGroup = document.querySelectorAll('.question-group')[questionIndex];
    const optionInputs = questionGroup.querySelectorAll('.option-input');
    const correctAnswerDropdown = questionGroup.querySelector('.correct-answer-dropdown');
    
    // Clear existing options except the first one
    correctAnswerDropdown.innerHTML = '<option value="">Select the correct answer...</option>';
    
    // Add options based on what's entered
    optionInputs.forEach((input, index) => {
        if (input.value.trim() !== '') {
            const option = document.createElement('option');
            option.value = input.value.trim();
            option.textContent = input.value.trim();
            correctAnswerDropdown.appendChild(option);
        }
    });
}

function removeQuestion(button) {
    button.closest('.question-group').remove();
    updateSubmitButton();
}

function updateSubmitButton() {
    const questions = document.querySelectorAll('.question-group');
    const submitBtn = document.getElementById('submitBtn');
    const formDisabled = document.getElementById('examFormContent').classList.contains('form-disabled');
    submitBtn.disabled = questions.length === 0 || formDisabled;
}

// Add initial question
addQuestion();
</script>

</body>
</html> 