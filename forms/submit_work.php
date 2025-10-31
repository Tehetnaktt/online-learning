<?php
session_start();
require_once 'dbconnection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];

// Get all assignments for student's enrolled courses
$stmt = $conn->prepare("
    SELECT a.As_id, a.As_Title, c.Co_ClassName
    FROM assignments a
    JOIN courses c ON a.Co_id = c.Co_id
    JOIN enrollments e ON c.Co_id = e.Co_id
    WHERE e.St_id = ?
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$assignments = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Submit Assignment Work</title>
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 20px;
        }

        /* Header Section */
        .submit-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .header-content {
            flex: 1;
        }

        .header-content h1 {
            color: #2c3e50;
            margin: 0;
            font-size: 1.8rem;
            margin-bottom: 0.3rem;
        }

        .header-content p {
            color: #666;
            margin: 0;
            font-size: 1rem;
        }

        .header-illustration {
            width: 150px;
            height: 150px;
            object-fit: contain;
            margin-left: 2rem;
        }

        /* Form Container */
        .submit-form-container {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            max-width: 800px;
            margin: 0 auto;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .form-select {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            font-size: 1rem;
            color: #2c3e50;
            margin-bottom: 1rem;
            transition: border-color 0.3s ease;
        }

        .form-select:focus {
            outline: none;
            border-color: #6C5CE7;
        }

        .file-upload {
            display: block;
            width: 100%;
            padding: 1rem;
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .file-upload:hover {
            border-color: #6C5CE7;
            background: #f0f0ff;
        }

        .file-upload i {
            font-size: 2rem;
            color: #6C5CE7;
            margin-bottom: 0.5rem;
        }

        .submit-btn {
            background: #6C5CE7;
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .submit-btn:hover {
            background: #5849c4;
            transform: translateY(-2px);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: #3498db;
            color: white;
            padding: 0.8rem 1.2rem;
            border-radius: 8px;
            text-decoration: none;
            margin-top: 2rem;
            transition: all 0.3s ease;
        }

        .back-link:hover {
            background: #2980b9;
            transform: translateY(-2px);
            color: white;
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <!-- Header Section -->
    <div class="submit-header">
        <div class="header-content">
            <h1>Submit Your Assignment</h1>
            <p>Upload your completed work in PDF format</p>
        </div>
        <img src="assets/img/pic/illu5.jpg" alt="Submit Work Illustration" class="header-illustration">
    </div>

    <?php if (empty($assignments)): ?>
        <div class="submit-form-container">
            <p>You have no assignments to submit.</p>
        </div>
    <?php else: ?>
        <div class="submit-form-container">
            <form action="submit_work.php" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="assignment" class="form-label">Select Assignment:</label>
                    <select name="assignment_id" id="assignment" class="form-select" required>
                        <?php foreach ($assignments as $assignment): ?>
                            <option value="<?= $assignment['As_id'] ?>">
                                <?= htmlspecialchars($assignment['Co_ClassName']) ?> - <?= htmlspecialchars($assignment['As_Title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="file" class="form-label">Upload your work:</label>
                    <label class="file-upload">
                        <i class="bi bi-cloud-upload"></i>
                        <div>Drag and drop your PDF file here or click to browse</div>
                        <input type="file" name="file" id="file" accept="application/pdf" required 
                               style="display: none;" onchange="updateFileName(this)">
                        <div id="file-name" style="margin-top: 0.5rem; color: #666;"></div>
                    </label>
                </div>

                <button type="submit" name="submit" class="submit-btn">
                    <i class="bi bi-cloud-upload"></i>
                    Submit Assignment
                </button>
            </form>
        </div>
    <?php endif; ?>

    <a href="./dashboards/student_dashboard.php" class="back-link">
        <i class="bi bi-arrow-left"></i>
        Back to Dashboard
    </a>

    <script>
        function updateFileName(input) {
            const fileName = input.files[0]?.name;
            document.getElementById('file-name').textContent = fileName || '';
        }
    </script>
</body>
</html>

<?php
// Handle the form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $assignment_id = $_POST['assignment_id'];

    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['file']['tmp_name'];
        $fileName = basename($_FILES['file']['name']);
        $fileSize = $_FILES['file']['size'];
        $fileType = $_FILES['file']['type'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        // Validate file type
        $allowedExtensions = ['pdf'];
        if (!in_array($fileExtension, $allowedExtensions)) {
            echo "<div class='alert alert-error'><i class='bi bi-exclamation-triangle'></i> Only PDF files are allowed.</div>";
            exit;
        }

        // Generate a unique file name to avoid collisions
        $newFileName = $student_id . '_' . $assignment_id . '_' . time() . '.' . $fileExtension;
        $uploadDir = '../uploads/submissions/';
        $destPath = $uploadDir . $newFileName;

        if (move_uploaded_file($fileTmpPath, $destPath)) {
            $stmt = $conn->prepare("INSERT INTO submitted_assignments (St_id, As_id, Sa_FileURL, Sa_SubmittedAt) VALUES (?, ?, ?, NOW())");
            $stmt->bind_param("iis", $student_id, $assignment_id, $destPath);
            if ($stmt->execute()) {
                echo "<div class='alert alert-success'><i class='bi bi-check-circle'></i> Assignment submitted successfully!</div>";
            } else {
                echo "<div class='alert alert-error'><i class='bi bi-exclamation-triangle'></i> Database error: " . $stmt->error . "</div>";
            }
            $stmt->close();
        } else {
            echo "<div class='alert alert-error'><i class='bi bi-exclamation-triangle'></i> Failed to move uploaded file.</div>";
        }
    } else {
        echo "<div class='alert alert-error'><i class='bi bi-exclamation-triangle'></i> No file uploaded or upload error.</div>";
    }
}
?>
