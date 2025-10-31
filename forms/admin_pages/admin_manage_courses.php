<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}
require_once '../dbconnection.php';

$message = '';

// Handle form POST submission to update course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_course'])) {
    $id = intval($_POST['Co_id']);
    $title = $conn->real_escape_string($_POST['Co_ClassName']);
    $desc = $conn->real_escape_string($_POST['Co_Description']);
    $duration = $conn->real_escape_string($_POST['Co_Duration']);
    $category = $conn->real_escape_string($_POST['Co_Category']);
    $price = isset($_POST['Co_Price']) ? floatval($_POST['Co_Price']) : 0;
    $status = isset($_POST['Co_Status']) ? $_POST['Co_Status'] : 'Pending Review';
    $valid_statuses = ['Pending Review', 'Published'];
    if ($price < 0) {
        $_SESSION['message'] = "Price must be a positive number.";
        $_SESSION['message_type'] = "error";
    } elseif (!in_array($status, $valid_statuses)) {
        $_SESSION['message'] = "Invalid status value.";
        $_SESSION['message_type'] = "error";
    } else {
        $update_sql = "UPDATE courses SET 
                        Co_ClassName='$title',
                        Co_Description='$desc',
                        Co_Duration='$duration',
                        Co_Category='$category',
                        Co_Price=$price,
                        Co_Status='$status'
                        WHERE Co_id=$id";
        if ($conn->query($update_sql)) {
            $_SESSION['message'] = "Course updated successfully!";
            $_SESSION['message_type'] = "success";
            header("Location: admin_manage_courses.php");
            exit;
        } else {
            $_SESSION['message'] = "Error updating course: " . $conn->error;
            $_SESSION['message_type'] = "error";
        }
    }
}

// Count pending review courses for badge
$pending_count = 0;
$pending_result = $conn->query("SELECT COUNT(*) as cnt FROM courses WHERE Co_Status='Pending Review'");
if ($pending_result) {
    $row = $pending_result->fetch_assoc();
    $pending_count = $row['cnt'];
}

// Filtering
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';
$where = '';
if ($filter === 'pending') {
    $where = "WHERE c.Co_Status='Pending Review'";
}

// Fetch courses for display
$query = "
SELECT 
    c.Co_id,
    c.Co_ClassName,
    c.Co_Description,
    c.Co_Duration,
    c.Co_Category,
    c.Co_Price,
    c.Co_Status,
    CONCAT(i.In_FirstName, ' ', i.In_LastName) as Instructor_Name,
    COUNT(DISTINCT en.St_id) as Enrolled_Students
FROM courses c
LEFT JOIN instructors i ON c.In_id = i.In_id
LEFT JOIN enrollments en ON c.Co_id = en.Co_id
$where
GROUP BY c.Co_id, c.Co_ClassName, c.Co_Description, c.Co_Duration, c.Co_Category, c.Co_Price, c.Co_Status, i.In_FirstName, i.In_LastName
ORDER BY c.Co_id ASC
";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Courses</title>
    <link href="../../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6C5CE7;
            --secondary-color: #a29bfe;
            --success-color: #00b894;
            --danger-color: #d63031;
            --warning-color: #fdcb6e;
            --info-color: #0984e3;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 20px;
        }

        .page-header {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-header h2 {
            margin: 0;
            color: var(--primary-color);
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .content-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 0;
        }

        .table th {
            background-color: #f8f9fa;
            color: #495057;
            font-weight: 600;
            padding: 1rem;
            border-bottom: 2px solid #dee2e6;
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #dee2e6;
        }

        .table tbody tr:hover {
            background-color: #f8f9fa;
        }

        .btn-action {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            text-decoration: none;
            margin-right: 0.5rem;
        }

        .btn-edit {
            background-color: var(--info-color);
            color: white;
        }

        .btn-edit:hover {
            background-color: #0873c4;
            color: white;
        }

        .btn-delete {
            background-color: var(--danger-color);
            color: white;
        }

        .btn-delete:hover {
            background-color: #c23616;
            color: white;
        }

        .btn-add {
            background-color: var(--success-color);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .btn-add:hover {
            background-color: #00a884;
            color: white;
            transform: translateY(-2px);
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 2rem;
            border-radius: 10px;
            width: 90%;
            max-width: 600px;
            position: relative;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .close {
            position: absolute;
            top: 1rem;
            right: 1.5rem;
            color: #666;
            font-size: 1.5rem;
            cursor: pointer;
            transition: color 0.3s;
        }

        .close:hover {
            color: var(--danger-color);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2d3436;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.2s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(108, 92, 231, 0.1);
        }

        .btn-submit {
            background-color: var(--primary-color);
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
        }

        .btn-submit:hover {
            background-color: var(--secondary-color);
            transform: translateY(-2px);
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        @media (max-width: 768px) {
            body {
                padding: 0;
            }

            .page-header {
                padding: 1rem;
                margin-bottom: 1rem;
            }

            .content-card {
                padding: 1rem;
                border-radius: 10px;
            }
        }

        .btn-edit-custom {
            background-color: #6C5CE7 !important;
            color: #fff !important;
            border: none;
        }
        .btn-edit-custom:hover, .btn-edit-custom:focus {
            background-color: #4a3fd1 !important;
            color: #fff !important;
        }
        @media (max-width: 600px) {
            .btn-action {
                display: block;
                width: 100%;
                margin-bottom: 0.5rem;
                margin-right: 0;
            }
            td:last-child {
                min-width: 120px;
                display: flex;
                flex-direction: column;
                gap: 0.5rem;
                align-items: stretch;
                justify-content: center;
            }
        }

        .action-buttons {
            display: flex;
            flex-direction: row;
            gap: 0.5rem;
            align-items: center;
            justify-content: flex-start;
        }
        @media (max-width: 600px) {
            .action-buttons {
                flex-direction: column;
                align-items: stretch;
            }
            td:last-child {
                min-width: 130px;
                display: block;
            }
        }
    </style>
</head>
<body>
    <div class="page-header">
        <h2>
            <i class="bi bi-book"></i>
            Manage Courses
            <span class="badge bg-warning text-dark ms-2" style="font-size:1rem;">Pending Review: <?php echo $pending_count; ?></span>
        </h2>
        <div>
            <a href="admin_manage_courses.php" class="btn btn-outline-secondary btn-sm <?php if(!$filter) echo 'active'; ?>">All</a>
            <a href="admin_manage_courses.php?filter=pending" class="btn btn-outline-warning btn-sm <?php if($filter==='pending') echo 'active'; ?>">Pending Only</a>
        </div>
        <button class="btn btn-edit-custom btn-add" onclick="openAddModal()">
            <i class="bi bi-plus-circle"></i>
            Add New Course
        </button>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert <?= $_SESSION['message_type'] === 'success' ? 'alert-success' : 'alert-danger' ?>">
            <i class="bi <?= $_SESSION['message_type'] === 'success' ? 'bi-check-circle' : 'bi-exclamation-triangle' ?>"></i>
            <?= $_SESSION['message'] ?>
        </div>
        <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
    <?php endif; ?>

    <div class="content-card">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Course Name</th>
                        <th>Description</th>
                        <th>Duration</th>
                        <th>Category</th>
                        <th>Price (ETB)</th>
                        <th>Status</th>
                        <th>Instructor</th>
                        <th>Enrolled Students</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <form method="post">
                                    <input type="hidden" name="Co_id" value="<?php echo $row['Co_id']; ?>">
                                    <td><?php echo htmlspecialchars($row['Co_id']); ?></td>
                                    <td><input type="text" name="Co_ClassName" value="<?php echo htmlspecialchars($row['Co_ClassName']); ?>" class="form-control" required></td>
                                    <td><textarea name="Co_Description" class="form-control" rows="2" required><?php echo htmlspecialchars($row['Co_Description']); ?></textarea></td>
                                    <td><input type="text" name="Co_Duration" value="<?php echo htmlspecialchars($row['Co_Duration']); ?>" class="form-control" required></td>
                                    <td><input type="text" name="Co_Category" value="<?php echo htmlspecialchars($row['Co_Category']); ?>" class="form-control" required></td>
                                    <td><input type="number" name="Co_Price" value="<?php echo htmlspecialchars($row['Co_Price']); ?>" class="form-control" min="0" step="0.01" required></td>
                                    <td>
                                        <select name="Co_Status" class="form-select" required>
                                            <option value="Pending Review" <?php if($row['Co_Status']==='Pending Review') echo 'selected'; ?>>Pending Review</option>
                                            <option value="Published" <?php if($row['Co_Status']==='Published') echo 'selected'; ?>>Published</option>
                                        </select>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['Instructor_Name'] ?: 'N/A'); ?></td>
                                    <td><?php echo $row['Enrolled_Students']; ?></td>
                                    <td><button type="submit" name="update_course" class="btn btn-success btn-sm">Save</button></td>
                                </form>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" style="text-align: center;">No courses found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeEditModal()">&times;</span>
            <h3 style="color: var(--primary-color); margin-bottom: 1.5rem;">Edit Course</h3>
            <form method="POST" action="admin_manage_courses.php">
                <input type="hidden" name="Co_id" id="edit_id">
                <div class="form-group">
                    <label for="edit_name">Course Name</label>
                    <input type="text" class="form-control" name="Co_ClassName" id="edit_name" required>
                </div>
                <div class="form-group">
                    <label for="edit_desc">Description</label>
                    <textarea class="form-control" name="Co_Description" id="edit_desc" rows="3" required></textarea>
                </div>
                <div class="form-group">
                    <label for="edit_duration">Duration</label>
                    <input type="text" class="form-control" name="Co_Duration" id="edit_duration" required>
                </div>
                <div class="form-group">
                    <label for="edit_category">Category</label>
                    <input type="text" class="form-control" name="Co_Category" id="edit_category" required>
                </div>
                <button type="submit" name="update_course" class="btn-submit">
                    <i class="bi bi-save"></i>
                    Save Changes
                </button>
            </form>
        </div>
    </div>

    <!-- Add Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddModal()">&times;</span>
            <h3 style="color: var(--primary-color); margin-bottom: 1.5rem;">Add New Course</h3>
            <form method="POST" action="add_course.php">
                <div class="form-group">
                    <label for="add_name">Course Name</label>
                    <input type="text" class="form-control" name="Co_ClassName" id="add_name" required>
                </div>
                <div class="form-group">
                    <label for="add_desc">Description</label>
                    <textarea class="form-control" name="Co_Description" id="add_desc" rows="3" required></textarea>
                </div>
                <div class="form-group">
                    <label for="add_duration">Duration</label>
                    <input type="text" class="form-control" name="Co_Duration" id="add_duration" required>
                </div>
                <div class="form-group">
                    <label for="add_category">Category</label>
                    <input type="text" class="form-control" name="Co_Category" id="add_category" required>
                </div>
                <div class="form-group">
                    <label for="add_instructor">Instructor</label>
                    <select class="form-control" name="In_id" id="add_instructor" required>
                        <option value="">Select Instructor</option>
                        <?php
                        $instructors = $conn->query("SELECT In_id, CONCAT(In_FirstName, ' ', In_LastName) as name FROM instructors ORDER BY In_FirstName");
                        while ($instructor = $instructors->fetch_assoc()) {
                            echo "<option value='{$instructor['In_id']}'>{$instructor['name']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <button type="submit" class="btn-submit">
                    <i class="bi bi-plus-circle"></i>
                    Add Course
                </button>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(id, name, desc, duration, category) {
            document.getElementById("edit_id").value = id;
            document.getElementById("edit_name").value = name;
            document.getElementById("edit_desc").value = desc;
            document.getElementById("edit_duration").value = duration;
            document.getElementById("edit_category").value = category;
            document.getElementById("editModal").style.display = "block";
        }

        function closeEditModal() {
            document.getElementById("editModal").style.display = "none";
        }

        function openAddModal() {
            document.getElementById("addModal").style.display = "block";
        }

        function closeAddModal() {
            document.getElementById("addModal").style.display = "none";
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target == document.getElementById("editModal")) {
                closeEditModal();
            }
            if (event.target == document.getElementById("addModal")) {
                closeAddModal();
            }
        }

        // Bootstrap tooltips
        document.addEventListener('DOMContentLoaded', function () {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle=\"tooltip\"]'));
            tooltipTriggerList.forEach(function (tooltipTriggerEl) {
                new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>
</body>
</html>
