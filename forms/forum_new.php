<?php
require_once 'dbconnection.php';
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    die('Only instructors can create forums.');
}
// Fetch instructor's courses
$stmt = $conn->prepare("SELECT Co_id, Co_ClassName FROM courses WHERE In_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$courses = $stmt->get_result();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $course_id = intval($_POST['course_id']);
    $instructor_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("INSERT INTO forum_topics (student_id, title, content, course_id) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("issi", $instructor_id, $title, $content, $course_id);
    $stmt->execute();
    header("Location: forum.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Forum Topic</title>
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
        .forum-header {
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
        .form-container {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 0.5rem;
            display: block;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #6C5CE7;
            box-shadow: 0 0 0 0.2rem rgba(108, 92, 231, 0.25);
        }

        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }

        .btn-submit {
            background: #6C5CE7;
            color: white;
            padding: 0.8rem 2rem;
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

        .btn-submit:hover {
            background: #5849c4;
            transform: translateY(-2px);
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: #3498db;
            color: white;
            padding: 0.8rem 1.2rem;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
            margin-top: 1rem;
        }

        .btn-back:hover {
            background: #2980b9;
            transform: translateY(-2px);
            color: white;
        }
    </style>
</head>
<body>
    <!-- Header Section -->
    <div class="forum-header">
        <div class="header-content">
            <h1>Create New Forum Topic</h1>
        </div>
    </div>

    <div class="form-container">
        <form method="post">
            <div class="form-group">
                <label class="form-label">Select Course</label>
                <select name="course_id" class="form-control" required>
                    <option value="">Choose a course for this topic</option>
                    <?php while($course = $courses->fetch_assoc()): ?>
                        <option value="<?= $course['Co_id'] ?>"><?= htmlspecialchars($course['Co_ClassName']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Topic Title</label>
                <input name="title" class="form-control" placeholder="Enter a descriptive title for your topic" required>
            </div>

            <div class="form-group">
                <label class="form-label">Content</label>
                <textarea name="content" class="form-control" placeholder="Write your message here..." required></textarea>
            </div>

            <div class="form-group">
                <button type="submit" class="btn-submit">
                    <i class="bi bi-send"></i>
                    Post Topic
                </button>
            </div>
        </form>
    </div>

    <a href="forum.php" class="btn-back">
        <i class="bi bi-arrow-left"></i>
        Back to Forums
    </a>
</body>
</html> 