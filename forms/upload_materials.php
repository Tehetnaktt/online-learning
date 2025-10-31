<?php
session_start();
require_once 'dbconnection.php';

// Check user role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    header("Location: ../login.php");
    exit();
}

$instructor_id = $_SESSION['user_id'];
$message = "";

// Fetch courses for this instructor to populate dropdown
$courses = [];
$stmt = $conn->prepare("SELECT Co_id, Co_ClassName FROM courses WHERE In_id = ?");
$stmt->bind_param("i", $instructor_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $courses[] = $row;
}
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = $_POST['course_id'];
    $module = $_POST['module'];
    $video = $_POST['video'];
    
    // Handle PDF file upload
    $pdf_path = '';
    if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/materials/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['pdf_file']['name'], PATHINFO_EXTENSION));
        if ($file_extension === 'pdf') {
            $new_filename = uniqid() . '_' . $_FILES['pdf_file']['name'];
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['pdf_file']['tmp_name'], $upload_path)) {
                $pdf_path = $upload_path;
            } else {
                $message = "❌ Error uploading PDF file.";
            }
        } else {
            $message = "❌ Only PDF files are allowed.";
        }
    }
    
    if (empty($message)) {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Insert course material
            $stmt = $conn->prepare("INSERT INTO course_materials (Mat_Module, Mat_VideoURL, Mat_PDF, Co_id) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $module, $video, $pdf_path, $course_id);
            $stmt->execute();
            $material_id = $conn->insert_id;
            
            // Insert quiz questions if provided
            if (isset($_POST['questions']) && is_array($_POST['questions'])) {
                $stmt = $conn->prepare("INSERT INTO module_quizzes (Mat_id, Question, Correct_Answer, Options) VALUES (?, ?, ?, ?)");
                
                foreach ($_POST['questions'] as $index => $question) {
                    if (!empty($question) && !empty($_POST['correct_answers'][$index])) {
                        $options = json_encode($_POST['options'][$index]);
                        $stmt->bind_param("isss", $material_id, $question, $_POST['correct_answers'][$index], $options);
                        $stmt->execute();
                    }
                }
            }
            
            $conn->commit();
            $message = "✅ Material and quiz uploaded successfully!";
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
    <title>Upload Course Materials</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 20px auto;
            padding: 0 20px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="text"], input[type="url"], textarea, select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        .quiz-section {
            border: 1px solid #ddd;
            padding: 15px;
            margin: 10px 0;
            border-radius: 4px;
        }
        .question-group {
            margin-bottom: 15px;
            padding: 10px;
            background: #f9f9f9;
            border-radius: 4px;
        }
        .option-group {
            margin-left: 20px;
        }
        .add-question {
            background-color: #4CAF50;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin: 10px 0;
        }
        .remove-question {
            background-color: #f44336;
            color: white;
            padding: 5px 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-left: 10px;
        }
        input[type="submit"] {
            background-color: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            width: 100%;
        }
        .message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .success {
            background-color: #dff0d8;
            color: #3c763d;
        }
        .error {
            background-color: #f2dede;
            color: #a94442;
        }
        .file-upload {
            border: 2px dashed #ddd;
            padding: 20px;
            text-align: center;
            border-radius: 4px;
            cursor: pointer;
        }
        .file-upload:hover {
            border-color: #4CAF50;
        }
    </style>
</head>
<body>
    <h2>Upload Course Material</h2>
    <?php if ($message): ?>
        <div class="message <?php echo strpos($message, '✅') !== false ? 'success' : 'error'; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <?php if (count($courses) === 0): ?>
        <p>You have no courses yet. Please <a href="upload_course.php">create a course</a> first.</p>
    <?php else: ?>
        <form method="post" id="materialForm" enctype="multipart/form-data">
            <div class="form-group">
                <label>Select Course:</label>
                <select name="course_id" required>
                    <option value="">-- Select Course --</option>
                    <?php foreach ($courses as $course): ?>
                        <option value="<?php echo $course['Co_id']; ?>"><?php echo htmlspecialchars($course['Co_ClassName']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Module Title:</label>
                <input type="text" name="module" required placeholder="Enter module title">
            </div>

            <div class="form-group">
                <label>Video URL:</label>
                <input type="url" name="video" placeholder="https://..." required>
            </div>

            <div class="form-group">
                <label>Upload PDF Material:</label>
                <div class="file-upload">
                    <input type="file" name="pdf_file" accept=".pdf" required>
                    <p>Click to upload or drag and drop a PDF file</p>
                </div>
            </div>

            <div class="quiz-section">
                <h3>Module Quiz</h3>
                <div id="questions-container">
                    <!-- Questions will be added here dynamically -->
                </div>
                <button type="button" class="add-question" onclick="addQuestion()">Add Question</button>
            </div>

            <input type="submit" value="Upload Material">
        </form>
    <?php endif; ?>

    <script>
        function addQuestion() {
            const container = document.getElementById('questions-container');
            const questionIndex = container.children.length;
            
            const questionDiv = document.createElement('div');
            questionDiv.className = 'question-group';
            questionDiv.innerHTML = `
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <label>Question ${questionIndex + 1}:</label>
                    <button type="button" class="remove-question" onclick="this.parentElement.parentElement.remove()">Remove</button>
                </div>
                <input type="text" name="questions[]" required placeholder="Enter question">
                <div class="option-group">
                    <label>Options:</label>
                    <input type="text" name="options[${questionIndex}][]" required placeholder="Option 1">
                    <input type="text" name="options[${questionIndex}][]" required placeholder="Option 2">
                    <input type="text" name="options[${questionIndex}][]" required placeholder="Option 3">
                    <input type="text" name="options[${questionIndex}][]" required placeholder="Option 4">
                </div>
                <div style="margin-top: 10px;">
                    <label>Correct Answer:</label>
                    <input type="text" name="correct_answers[]" required placeholder="Enter the correct answer">
                </div>
            `;
            
            container.appendChild(questionDiv);
        }
    </script>
</body>
</html>

