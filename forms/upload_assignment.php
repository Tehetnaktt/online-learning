<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    header("Location: login.php");
    exit;
}
require 'dbconnection.php'; // Include DB connection

// Fetch instructor's courses
$instructor_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT Co_id, Co_ClassName FROM courses WHERE In_id = ?");
$stmt->bind_param("i", $instructor_id);
$stmt->execute();
$courses = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Upload Assignment</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6C5CE7;
            --secondary-color: #a8a4e9;
            --background-color: #f8f9fa;
            --text-color: #2d3436;
            --border-radius: 12px;
            --box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--background-color);
            color: var(--text-color);
            line-height: 1.6;
            margin: 0;
            padding: 2rem;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
        }

                 .header-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.25rem 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--box-shadow);
        }

        .header-title {
            color: var(--primary-color);
            font-size: 2rem;
            margin: 0;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--box-shadow);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-color);
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.2s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px var(--secondary-color);
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%236C5CE7' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14L2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            padding-right: 2.5rem;
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        .file-upload {
            border: 2px dashed #e2e8f0;
            padding: 2rem;
            text-align: center;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .file-upload:hover {
            border-color: var(--primary-color);
            background-color: #f8f9ff;
        }

        .file-upload i {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .file-upload p {
            margin: 0;
            color: #64748b;
        }

        .submit-btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius);
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: background-color 0.2s ease;
        }

        .submit-btn:hover {
            background-color: var(--secondary-color);
        }

        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-success {
            background-color: #d1fae5;
            color: #065f46;
        }

        .alert-error {
            background-color: #fee2e2;
            color: #991b1b;
        }

        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }

            .form-section {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-section">
            <h1 class="header-title">
                <i class="bi bi-file-earmark-plus"></i>
                Upload Assignment
            </h1>
        </div>

        <div class="form-section">
            <form action="upload_assignment.php" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="course">Course:</label>
                    <select name="course_id" id="course" class="form-control" required>
                        <?php while ($course = $courses->fetch_assoc()): ?>
                            <option value="<?= $course['Co_id'] ?>"><?= htmlspecialchars($course['Co_ClassName']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="title">Assignment Title:</label>
                    <input type="text" name="title" id="title" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="instructions">Instructions:</label>
                    <textarea name="instructions" id="instructions" class="form-control" rows="5" required></textarea>
                </div>

                <div class="form-group">
                    <label>Assignment PDF (optional):</label>
                    <label class="file-upload" for="assignment_file">
                        <i class="bi bi-cloud-upload"></i>
                        <p>Drag and drop your PDF file here or click to browse</p>
                        <input type="file" name="assignment_file" id="assignment_file" accept=".pdf" 
                               style="display: none;" onchange="updateFileName(this)">
                        <p id="file-name" style="margin-top: 0.5rem; color: #666;"></p>
                    </label>
                </div>

                <button type="submit" name="upload" class="submit-btn">
                    <i class="bi bi-cloud-upload"></i>
                    Upload Assignment
                </button>
            </form>
        </div>
    </div>

    <script>
        function updateFileName(input) {
            const fileName = input.files[0]?.name;
            document.getElementById('file-name').textContent = fileName || '';
        }
    </script>
</body>
</html>

<?php
// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload'])) {
    $course_id = $_POST['course_id'];
    $title = $_POST['title'];
    $instructions = $_POST['instructions'];

    $file_path = null;

    // Handle file upload if file exists
    if (!empty($_FILES['assignment_file']['name'])) {
        $upload_dir = 'uploads/assignments/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true); // Create dir if not exist
        }

        $file_name = basename($_FILES['assignment_file']['name']);
        $target_file = $upload_dir . time() . "_" . $file_name;

        if (move_uploaded_file($_FILES['assignment_file']['tmp_name'], $target_file)) {
            $file_path = $target_file;
        } else {
            echo "<div class='alert alert-error'><i class='bi bi-exclamation-triangle'></i> Failed to upload PDF file.</div>";
        }
    }

    // Insert into database
    $stmt = $conn->prepare("INSERT INTO assignments (Co_id, As_Title, As_Instructions, As_FilePath, As_UploadedDate) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("isss", $course_id, $title, $instructions, $file_path);

    if ($stmt->execute()) {
        echo "<div class='alert alert-success'><i class='bi bi-check-circle'></i> Assignment uploaded successfully!</div>";
    } else {
        echo "<div class='alert alert-error'><i class='bi bi-exclamation-triangle'></i> Error: " . $stmt->error . "</div>";
    }
}
?>
