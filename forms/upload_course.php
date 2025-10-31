<?php
session_start();
require_once 'dbconnection.php';

// Redirect if not logged in or not instructor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    header("Location: ../login.php");
    exit();
}

$instructor_id = $_SESSION['user_id'];
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
        } else {
            $message = "❌ Error: " . $stmt->error;
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Upload Course</title>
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
        input[type="text"], textarea {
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
        input[type="submit"] {
            background-color: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        input[type="submit"]:hover {
            background-color: #45a049;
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
    </style>
</head>
<body>
    <h2>Upload New Course</h2>
    <?php if ($message): ?>
        <div class="message <?php echo strpos($message, '✅') !== false ? 'success' : 'error'; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <div class="form-group">
            <label>Course Name:</label>
            <input type="text" name="class_name" required placeholder="Course Title">
        </div>

        <div class="form-group">
            <label>Course Image:</label>
            <input type="file" name="course_image" accept="image/*" required>
            <small style="color: #666;">Allowed formats: JPG, JPEG, PNG, GIF, WEBP</small>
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
            <textarea name="curriculum" required placeholder="List the topics and modules that will be covered in this course..."></textarea>
        </div>

        <div class="form-group">
            <label>Category:</label>
            <input type="text" name="category" required  placeholder="e.g. Technology, Art...">
        </div>

        <input type="submit" value="Upload Course">
    </form>
</body>
</html>
