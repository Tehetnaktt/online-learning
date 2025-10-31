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

// Handle course deletion
if (isset($_POST['delete_course'])) {
    $course_id = $_POST['course_id'];
    
    // First check if the course belongs to this instructor
    $check_stmt = $conn->prepare("SELECT Co_Image FROM courses WHERE Co_id = ? AND In_id = ?");
    $check_stmt->bind_param("ii", $course_id, $instructor_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        $course = $result->fetch_assoc();
        
        // Delete course image if exists
        if (!empty($course['Co_Image'])) {
            $image_path = "../" . $course['Co_Image'];
            if (file_exists($image_path)) {
                unlink($image_path);
            }
        }
        
        // Delete the course
        $delete_stmt = $conn->prepare("DELETE FROM courses WHERE Co_id = ?");
        $delete_stmt->bind_param("i", $course_id);
        
        if ($delete_stmt->execute()) {
            $message = "✅ Course deleted successfully!";
        } else {
            $message = "❌ Error deleting course: " . $delete_stmt->error;
        }
        $delete_stmt->close();
    }
    $check_stmt->close();
}

// Handle course update
if (isset($_POST['update_course'])) {
    $course_id = $_POST['course_id'];
    $className = $_POST['class_name'];
    $duration = $_POST['duration'];
    $overview = $_POST['overview'];
    $curriculum = $_POST['curriculum'];
    $category = $_POST['category'];
    
    // Check if the course belongs to this instructor
    $check_stmt = $conn->prepare("SELECT Co_Image FROM courses WHERE Co_id = ? AND In_id = ?");
    $check_stmt->bind_param("ii", $course_id, $instructor_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        $course = $result->fetch_assoc();
        $course_image = $course['Co_Image'];
        
        // Handle new image upload if provided
        if (isset($_FILES['course_image']) && $_FILES['course_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/course_images/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['course_image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                // Delete old image if exists
                if (!empty($course_image)) {
                    $old_image_path = "../" . $course_image;
                    if (file_exists($old_image_path)) {
                        unlink($old_image_path);
                    }
                }
                
                $new_filename = 'course_' . time() . '_' . uniqid() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['course_image']['tmp_name'], $upload_path)) {
                    $course_image = 'uploads/course_images/' . $new_filename;
                } else {
                    $message = "❌ Error uploading new course image.";
                }
            } else {
                $message = "❌ Invalid image format. Allowed formats: JPG, JPEG, PNG, GIF, WEBP";
            }
        }
        
        if (empty($message)) {
            $update_stmt = $conn->prepare("UPDATE courses SET Co_ClassName=?, Co_Duration=?, Co_Description=?, Co_Curriculum=?, Co_Category=?, Co_Image=? WHERE Co_id=? AND In_id=?");
            $update_stmt->bind_param("ssssssii", $className, $duration, $overview, $curriculum, $category, $course_image, $course_id, $instructor_id);
            
            if ($update_stmt->execute()) {
                $message = "✅ Course updated successfully!";
            } else {
                $message = "❌ Error updating course: " . $update_stmt->error;
            }
            $update_stmt->close();
        }
    }
    $check_stmt->close();
}

// Fetch all courses for this instructor
$stmt = $conn->prepare("SELECT * FROM courses WHERE In_id = ? ORDER BY Co_id DESC");
$stmt->bind_param("i", $instructor_id);
$stmt->execute();
$courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Courses</title>
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6C5CE7;
            --secondary-color: #a29bfe;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .page-title {
            color: var(--primary-color);
            font-size: 1.8rem;
            margin: 0;
        }

        .course-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 25px;
            overflow: hidden;
            transition: transform 0.3s;
        }

        .course-card:hover {
            transform: translateY(-5px);
        }

        .course-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .course-content {
            padding: 1.5rem;
        }

        .course-title {
            color: var(--primary-color);
            font-size: 1.25rem;
            margin: 0 0 1rem 0;
        }

        .course-info {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #666;
        }

        .info-item i {
            color: var(--primary-color);
            font-size: 1.1rem;
        }

        .course-description {
            color: #666;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .course-actions {
            padding: 1rem 1.5rem;
            background: #f8f9fa;
            border-top: 1px solid #eee;
            display: flex;
            gap: 1rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .btn-edit {
            background: var(--primary-color);
            color: white;
        }

        .btn-edit:hover {
            background: #5a4ed1;
            color: white;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
            color: white;
        }

        .modal-content {
            border-radius: 12px;
            border: none;
        }

        .modal-header {
            background: var(--primary-color);
            color: white;
            border-radius: 12px 12px 0 0;
            padding: 1rem 1.5rem;
        }

        .modal-title {
            font-size: 1.25rem;
            margin: 0;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-label {
            color: #333;
            margin-bottom: 0.5rem;
            display: block;
        }

        .form-control {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 6px;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            outline: none;
        }

        .modal-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid #eee;
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
        }

        .footer {
            text-align: center;
            margin-top: 40px;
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

        .header-section {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .header-title {
            color: var(--primary-color);
            font-size: 2rem;
            margin: 0;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-section">
            <h1 class="header-title">Manage Your Courses</h1>
        </div>
        
        <?php if ($message): ?>
            <div class="alert <?php echo strpos($message, '✅') !== false ? 'alert-success' : 'alert-danger'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <?php foreach ($courses as $course): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="course-card">
                        <img src="<?php echo !empty($course['Co_Image']) ? '../' . htmlspecialchars($course['Co_Image']) : '../assets/img/default-course.jpg'; ?>" 
                             class="course-image" 
                             alt="<?php echo htmlspecialchars($course['Co_ClassName']); ?>">
                        
                        <div class="course-content">
                            <h3 class="course-title"><?php echo htmlspecialchars($course['Co_ClassName']); ?></h3>
                            <div class="course-info">
                                <div class="info-item">
                                    <i class="bi bi-clock"></i>
                                    <span><?php echo htmlspecialchars($course['Co_Duration']); ?></span>
                                </div>
                                <div class="info-item">
                                    <i class="bi bi-tag"></i>
                                    <span><?php echo htmlspecialchars($course['Co_Category']); ?></span>
                                </div>
                            </div>
                            <p class="course-description"><?php echo htmlspecialchars($course['Co_Description']); ?></p>
                        </div>
                        
                        <div class="course-actions">
                            <button class="btn btn-edit" 
                                    onclick="editCourse(<?php echo htmlspecialchars(json_encode($course)); ?>)">
                                <i class="bi bi-pencil-square"></i> Edit Course
                            </button>
                            <button class="btn btn-delete" 
                                    onclick="deleteCourse(<?php echo $course['Co_id']; ?>, '<?php echo htmlspecialchars($course['Co_ClassName']); ?>')">
                                <i class="bi bi-trash"></i> Delete Course
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Edit Course Modal -->
        <div class="modal fade" id="editCourseModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Course</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form id="editCourseForm" method="post" enctype="multipart/form-data">
                            <input type="hidden" name="course_id" id="edit_course_id">
                            
                            <div class="form-group">
                                <label class="form-label">Course Name:</label>
                                <input type="text" class="form-control" name="class_name" id="edit_class_name" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Course Image:</label>
                                <input type="file" class="form-control" name="course_image" accept="image/*">
                                <small class="text-muted">Leave empty to keep current image</small>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Duration:</label>
                                <input type="text" class="form-control" name="duration" id="edit_duration" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Course Overview:</label>
                                <textarea class="form-control" name="overview" id="edit_overview" rows="3" required></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Course Curriculum:</label>
                                <textarea class="form-control" name="curriculum" id="edit_curriculum" rows="3" required></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Category:</label>
                                <input type="text" class="form-control" name="category" id="edit_category" required>
                            </div>
                            
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="update_course" class="btn btn-primary">Update Course</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer">
            <a href="./dashboards/instructor_dashboard.php" class="back-link">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
        function editCourse(course) {
            document.getElementById('edit_course_id').value = course.Co_id;
            document.getElementById('edit_class_name').value = course.Co_ClassName;
            document.getElementById('edit_duration').value = course.Co_Duration;
            document.getElementById('edit_overview').value = course.Co_Description;
            document.getElementById('edit_curriculum').value = course.Co_Curriculum;
            document.getElementById('edit_category').value = course.Co_Category;
            
            new bootstrap.Modal(document.getElementById('editCourseModal')).show();
        }

        function deleteCourse(courseId, courseName) {
            if (confirm(`Are you sure you want to delete the course "${courseName}"?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="delete_course" value="1">
                    <input type="hidden" name="course_id" value="${courseId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html> 