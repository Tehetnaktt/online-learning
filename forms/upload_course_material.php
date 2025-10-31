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
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'upload_course';

// Handle course upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_course'])) {
    $className = $_POST['class_name'];
    $duration = $_POST['duration'];
    $overview = $_POST['overview'];
    $curriculum = $_POST['curriculum'];
    $category = $_POST['category'];
    $course_image = '';

    // Handle course image upload
    if (isset($_FILES['course_image']) && $_FILES['course_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/course_images/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['course_image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            $new_filename = 'course_' . time() . '_' . uniqid() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['course_image']['tmp_name'], $upload_path)) {
                $course_image = 'uploads/course_images/' . $new_filename;
            } else {
                $message = "❌ Error uploading course image.";
            }
        } else {
            $message = "❌ Invalid image format. Allowed formats: JPG, JPEG, PNG, GIF, WEBP";
        }
    }

    if (empty($message)) {
        $stmt = $conn->prepare("INSERT INTO courses (Co_ClassName, Co_Duration, Co_Description, Co_Curriculum, Co_Category, Co_Image, In_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssi", $className, $duration, $overview, $curriculum, $category, $course_image, $instructor_id);

        if ($stmt->execute()) {
            $message = "✅ Course uploaded successfully!";
            $active_tab = 'upload_material'; // Switch to materials tab after course creation
        } else {
            $message = "❌ Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Handle material upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_material'])) {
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
                        $options = $_POST['options'][$index];
                        $correct_answer_option = $_POST['correct_answers'][$index];
                        
                        // Map the option reference to actual option text
                        $correct_answer_text = '';
                        switch ($correct_answer_option) {
                            case 'option1':
                                $correct_answer_text = $options[0];
                                break;
                            case 'option2':
                                $correct_answer_text = $options[1];
                                break;
                            case 'option3':
                                $correct_answer_text = $options[2];
                                break;
                            case 'option4':
                                $correct_answer_text = $options[3];
                                break;
                        }
                        
                        $options_json = json_encode($options);
                        $stmt->bind_param("isss", $material_id, $question, $correct_answer_text, $options_json);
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

// Fetch courses for this instructor
$courses = [];
$stmt = $conn->prepare("SELECT Co_id, Co_ClassName FROM courses WHERE In_id = ? ORDER BY Co_ClassName");
$stmt->bind_param("i", $instructor_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $courses[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Upload Course & Materials</title>
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        .tabs {
            display: flex;
            margin-bottom: 20px;
            background: white;
            padding: 10px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            border-radius: 6px;
            margin-right: 10px;
            transition: all 0.3s;
        }
        .tab.active {
            background: #6C5CE7;
            color: white;
        }
        .tab:hover:not(.active) {
            background: #f0f0f0;
        }
        .tab-content {
            display: none;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .tab-content.active {
            display: block;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }
        input[type="text"],
        input[type="url"],
        textarea,
        select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }
        input[type="text"]:focus,
        input[type="url"]:focus,
        textarea:focus,
        select:focus {
            border-color: #6C5CE7;
            outline: none;
        }
        textarea {
            min-height: 120px;
            resize: vertical;
        }
        .file-upload {
            border: 2px dashed #ddd;
            padding: 20px;
            text-align: center;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .file-upload:hover {
            border-color: #6C5CE7;
            background: #f8f9fa;
        }
        .quiz-section {
            border: 1px solid #ddd;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
        }
        .question-group {
            background: #f8f9fa;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 6px;
        }
        .option-group {
            margin-left: 20px;
            margin-top: 10px;
        }
        .option-group .form-group {
            margin-bottom: 15px;
        }
        .option-group label {
            font-weight: 600;
            color: #555;
        }
        .option-group input[type="text"] {
            border-left: 4px solid #6C5CE7;
        }
        .correct-answer-select {
            border-left: 4px solid #28a745;
            font-weight: 500;
        }
        .correct-answer-select:focus {
            border-color: #28a745;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #6C5CE7;
            color: white;
        }
        .btn-primary:hover {
            background: #5a4ed1;
        }
        .btn-secondary {
            background: #f0f0f0;
            color: #333;
        }
        .btn-secondary:hover {
            background: #e0e0e0;
        }
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 6px;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
        }
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #6C5CE7;
            text-decoration: none;
            margin-top: 20px;
            padding: 10px 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        .back-link:hover {
            color: white;
            background: #6C5CE7;
            transform: translateY(-2px);
        }
        .footer {
            text-align: center;
            margin-top: 40px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="tabs">
            <div class="tab <?php echo $active_tab === 'upload_course' ? 'active' : ''; ?>" 
                 onclick="switchTab('upload_course')">
                Course Details
            </div>
            <div class="tab <?php echo $active_tab === 'upload_material' ? 'active' : ''; ?>" 
                 onclick="switchTab('upload_material')">
                Upload Course Materials
            </div>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo strpos($message, '✅') !== false ? 'success' : 'error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Course Details Tab -->
        <div id="upload_course" class="tab-content <?php echo $active_tab === 'upload_course' ? 'active' : ''; ?>">
            <h2>Course Details</h2>
            <form method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Course Name:</label>
                    <input type="text" name="class_name" required placeholder="Enter course title">
                </div>

                <div class="form-group">
                    <label>Course Image:</label>
                    <div class="file-upload">
                        <input type="file" name="course_image" accept="image/*" required>
                        <p>Click to upload or drag and drop an image</p>
                        <small>Allowed formats: JPG, JPEG, PNG, GIF, WEBP</small>
                    </div>
                </div>

                <div class="form-group">
                    <label>Duration:</label>
                    <input type="text" name="duration" required placeholder="e.g. 4 weeks">
                </div>

                <div class="form-group">
                    <label>Course Overview:</label>
                    <textarea name="overview" required placeholder="Provide a brief overview of the course..."></textarea>
                </div>

                <div class="form-group">
                    <label>Course Curriculum:</label>
                    <textarea name="curriculum" required placeholder="List the topics and modules that will be covered..."></textarea>
                </div>

                <div class="form-group">
                    <label>Category:</label>
                    <input type="text" name="category" required placeholder="e.g. Technology, Art...">
                </div>

                <button type="submit" name="upload_course" class="btn btn-primary">Save Course Details</button>
            </form>
        </div>

        <!-- Upload Materials Tab -->
        <div id="upload_material" class="tab-content <?php echo $active_tab === 'upload_material' ? 'active' : ''; ?>">
            <h2>Upload Course Materials</h2>
            <?php if (empty($courses)): ?>
                <div class="message">
                    <p>You have no courses yet. Please create a course first.</p>
                </div>
            <?php else: ?>
                <form method="post" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Select Course:</label>
                        <select name="course_id" required>
                            <option value="">-- Select Course --</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['Co_id']; ?>">
                                    <?php echo htmlspecialchars($course['Co_ClassName']); ?>
                                </option>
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
                        <button type="button" class="btn btn-secondary" onclick="addQuestion()">
                            Add Question
                        </button>
                    </div>

                    <button type="submit" name="upload_material" class="btn btn-primary">
                        Upload Material
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="container">
        <div class="footer">
            <a href="./dashboards/instructor_dashboard.php" class="back-link">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <script>
        function switchTab(tabId) {
            // Update URL without reloading
            const url = new URL(window.location);
            url.searchParams.set('tab', tabId);
            window.history.pushState({}, '', url);

            // Update active states
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            document.querySelector(`.tab[onclick="switchTab('${tabId}')"]`).classList.add('active');
            document.getElementById(tabId).classList.add('active');
        }

        function addQuestion() {
            const container = document.getElementById('questions-container');
            const questionIndex = container.children.length;
            
            const questionGroup = document.createElement('div');
            questionGroup.className = 'question-group';
            questionGroup.innerHTML = `
                <div class="form-group">
                    <label>Question ${questionIndex + 1}:</label>
                    <input type="text" name="questions[]" required placeholder="Enter your question">
                </div>
                
                <div class="option-group">
                    <div class="form-group">
                        <label>Option 1:</label>
                        <input type="text" name="options[${questionIndex}][]" required placeholder="Enter option 1">
                    </div>
                    
                    <div class="form-group">
                        <label>Option 2:</label>
                        <input type="text" name="options[${questionIndex}][]" required placeholder="Enter option 2">
                    </div>
                    
                    <div class="form-group">
                        <label>Option 3:</label>
                        <input type="text" name="options[${questionIndex}][]" required placeholder="Enter option 3">
                    </div>
                    
                    <div class="form-group">
                        <label>Option 4:</label>
                        <input type="text" name="options[${questionIndex}][]" required placeholder="Enter option 4">
                    </div>
                    
                    <div class="form-group">
                        <label>Correct Answer:</label>
                        <select name="correct_answers[]" required class="correct-answer-select">
                            <option value="">-- Select Correct Answer --</option>
                            <option value="option1">Option 1</option>
                            <option value="option2">Option 2</option>
                            <option value="option3">Option 3</option>
                            <option value="option4">Option 4</option>
                        </select>
                    </div>
                </div>
                
                <button type="button" class="btn btn-secondary" onclick="this.parentElement.remove()">
                    Remove Question
                </button>
            `;
            
            container.appendChild(questionGroup);
        }
    </script>
</body>
</html> 