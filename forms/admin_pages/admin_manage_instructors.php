<?php
session_start();
require_once '../dbconnection.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../admin_login.php");
    exit;
}

$message = '';

// Handle Delete Request
if (isset($_POST['delete_instructor'])) {
    $instructor_id = $_POST['instructor_id'];
    $stmt = $conn->prepare("DELETE FROM instructors WHERE In_id = ?");
    $stmt->bind_param("i", $instructor_id);
    
    if ($stmt->execute()) {
        $message = '<div class="alert alert-success">Instructor deleted successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger">Error deleting instructor</div>';
    }
    $stmt->close();
}

// Handle Edit Request
if (isset($_POST['edit_instructor'])) {
    $instructor_id = $_POST['instructor_id'];
    $firstName = trim($_POST['firstName']);
    $lastName = trim($_POST['lastName']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phoneNumber = trim($_POST['phoneNumber']);
    $gender = trim($_POST['gender']);
    $specialization = trim($_POST['specialization']);
    $bio = trim($_POST['bio'] ?? '');
    $linkedIn = trim($_POST['linkedIn'] ?? '');

    // Validate input
    if (empty($firstName) || empty($lastName) || empty($username) || empty($email) || 
        empty($phoneNumber) || empty($gender) || empty($specialization)) {
        $message = '<div class="alert alert-danger">All required fields are required</div>';
    } else {
        // Check if email or username already exists for other instructors
        $stmt = $conn->prepare("SELECT In_id FROM instructors WHERE (In_Email = ? OR In_Username = ?) AND In_id != ?");
        $stmt->bind_param("ssi", $email, $username, $instructor_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $message = '<div class="alert alert-danger">Email or username already exists</div>';
        } else {
            // Update instructor
            $stmt = $conn->prepare("UPDATE instructors SET In_FirstName = ?, In_LastName = ?, In_Username = ?, In_Email = ?, In_PhoneNumber = ?, In_Gender = ?, In_Specialization = ?, In_Bio = ?, In_LinkedIn = ? WHERE In_id = ?");
            $stmt->bind_param("sssssssssi", $firstName, $lastName, $username, $email, $phoneNumber, $gender, $specialization, $bio, $linkedIn, $instructor_id);
            
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success">Instructor updated successfully!</div>';
            } else {
                $message = '<div class="alert alert-danger">Error updating instructor</div>';
            }
        }
        $stmt->close();
    }
}

// Handle form submission for new instructor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['edit_instructor']) && !isset($_POST['delete_instructor'])) {
    $firstName = trim($_POST['firstName']);
    $lastName = trim($_POST['lastName']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirmPassword = trim($_POST['confirmPassword']);
    $phoneNumber = trim($_POST['phoneNumber']);
    $gender = trim($_POST['gender']);
    $specialization = trim($_POST['specialization']);
    $bio = trim($_POST['bio'] ?? '');
    $linkedIn = trim($_POST['linkedIn'] ?? '');

    // Validate input
    if (empty($firstName) || empty($lastName) || empty($username) || empty($email) || 
        empty($password) || empty($confirmPassword) || empty($phoneNumber) || 
        empty($gender) || empty($specialization)) {
        $message = '<div class="alert alert-danger">All required fields are required</div>';
    } elseif ($password !== $confirmPassword) {
        $message = '<div class="alert alert-danger">Passwords do not match</div>';
    } else {
        // Check if email or username already exists
        $stmt = $conn->prepare("SELECT In_id FROM instructors WHERE In_Email = ? OR In_Username = ?");
        $stmt->bind_param("ss", $email, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $message = '<div class="alert alert-danger">Email or username already exists</div>';
        } else {
            // Hash password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new instructor
            $stmt = $conn->prepare("INSERT INTO instructors (In_FirstName, In_LastName, In_Username, In_Email, In_Password, In_PhoneNumber, In_Gender, In_Specialization, In_Bio, In_LinkedIn) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssssss", $firstName, $lastName, $username, $email, $hashedPassword, $phoneNumber, $gender, $specialization, $bio, $linkedIn);
            
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success">Instructor registered successfully!</div>';
                // Clear form data
                $_POST = array();
            } else {
                $message = '<div class="alert alert-danger">Error registering instructor</div>';
            }
        }
        $stmt->close();
    }
}

// Fetch existing instructors with more details
$instructors = [];
$query = "SELECT i.*, 
          COUNT(DISTINCT c.Co_id) as course_count,
          COUNT(DISTINCT e.En_id) as total_students
          FROM instructors i
          LEFT JOIN courses c ON i.In_id = c.In_id
          LEFT JOIN enrollments e ON c.Co_id = e.Co_id
          GROUP BY i.In_id
          ORDER BY i.In_id DESC";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $instructors[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Instructors</title>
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
            padding: 2rem;
        }

        .page-header {
            background: white;
            border-radius: 15px;
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-header h2 {
            color: var(--primary-color);
            margin: 0;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .add-instructor-btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
        border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .add-instructor-btn:hover {
            background-color: var(--secondary-color);
            color: white;
            transform: translateY(-2px);
        }

        .content-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .table {
            width: 100%;
            margin-bottom: 0;
        }

        .table th {
            background-color: #f8f9fa;
            color: #2d3436;
            font-weight: 600;
            border-bottom: 2px solid #dee2e6;
        }

        .table td {
            vertical-align: middle;
        }

        .btn-action {
            padding: 0.375rem 0.75rem;
            border-radius: 6px;
            border: none;
            font-size: 0.875rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            text-decoration: none;
            margin-right: 0.5rem;
            box-shadow: 0 1px 2px rgba(44,62,80,0.05);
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

        .instructor-stats {
            display: flex;
            gap: 1rem;
            margin-top: 0.5rem;
        }

        .stat-badge {
            background-color: #f8f9fa;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            color: #2d3436;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .stat-badge i {
            color: var(--primary-color);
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
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            position: relative;
        }

        .close {
            position: absolute;
            right: 1.5rem;
            top: 1.5rem;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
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
            padding: 0.75rem;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            outline: none;
        }

        .btn-submit {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .btn-submit:hover {
            background-color: var(--secondary-color);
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

        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }

            .page-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .table {
                display: block;
                overflow-x: auto;
            }

            .btn-action {
                padding: 0.4rem 0.8rem;
                font-size: 0.8rem;
            }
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
    </style>
</head>
<body>
    <div class="page-header">
        <h2>
            <i class="bi bi-person-workspace"></i>
            Manage Instructors
        </h2>
        <button class="add-instructor-btn" onclick="openAddModal()">
            <i class="bi bi-plus-lg"></i>
            Add New Instructor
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
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Specialization</th>
                        <th>Stats</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($instructors as $instructor): ?>
                        <tr>
                        <td><?= $instructor['In_id'] ?></td>
                            <td><?= htmlspecialchars($instructor['In_FirstName'] . ' ' . $instructor['In_LastName']) ?></td>
                            <td><?= htmlspecialchars($instructor['In_Username']) ?></td>
                            <td><?= htmlspecialchars($instructor['In_Email']) ?></td>
                            <td><?= htmlspecialchars($instructor['In_Specialization']) ?></td>
                        <td>
                            <div class="instructor-stats">
                                <span class="stat-badge">
                                    <i class="bi bi-book"></i>
                                    <?= $instructor['course_count'] ?> Courses
                                </span>
                                <span class="stat-badge">
                                    <i class="bi bi-people"></i>
                                    <?= $instructor['total_students'] ?> Students
                                </span>
                            </div>
                            </td>
                            <td>
                            <button class="btn btn-edit-custom btn-sm btn-action" data-bs-toggle="tooltip" data-bs-placement="top" title="Edit Instructor" onclick="openEditModal(<?= htmlspecialchars(json_encode($instructor)) ?>)">
                                <i class="bi bi-pencil"></i>
                                    Edit
                                </button>
                            <a href="delete_instructor.php?id=<?= $instructor['In_id'] ?>" class="btn btn-danger btn-sm btn-action" data-bs-toggle="tooltip" data-bs-placement="top" title="Delete Instructor" onclick="return confirm('Are you sure you want to delete this instructor?')">
                                <i class="bi bi-trash"></i>
                                Delete
                            </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
    </div>

    <!-- Add Instructor Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddModal()">&times;</span>
            <h3 style="color: var(--primary-color); margin-bottom: 1.5rem;">Add New Instructor</h3>
            <form method="POST" action="add_instructor.php">
                <div class="form-group">
                    <label for="firstName">First Name</label>
                    <input type="text" class="form-control" name="firstName" id="firstName" required>
                </div>
                <div class="form-group">
                    <label for="lastName">Last Name</label>
                    <input type="text" class="form-control" name="lastName" id="lastName" required>
                </div>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" class="form-control" name="username" id="username" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" class="form-control" name="email" id="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" class="form-control" name="password" id="password" required>
                </div>
                <div class="form-group">
                    <label for="confirmPassword">Confirm Password</label>
                    <input type="password" class="form-control" name="confirmPassword" id="confirmPassword" required>
                </div>
                <div class="form-group">
                    <label for="phoneNumber">Phone Number</label>
                    <input type="tel" class="form-control" name="phoneNumber" id="phoneNumber" required>
                </div>
                <div class="form-group">
                    <label for="gender">Gender</label>
                    <select class="form-control" name="gender" id="gender" required>
                        <option value="">Select Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="specialization">Specialization</label>
                    <input type="text" class="form-control" name="specialization" id="specialization" required>
                </div>
                <div class="form-group">
                    <label for="bio">Bio</label>
                    <textarea class="form-control" name="bio" id="bio" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label for="linkedIn">LinkedIn Profile</label>
                    <input type="url" class="form-control" name="linkedIn" id="linkedIn">
                </div>
                <button type="submit" class="btn-submit">
                    <i class="bi bi-person-plus"></i>
                    Add Instructor
                </button>
            </form>
        </div>
    </div>

    <!-- Edit Instructor Modal -->
    <div id="editModal" class="modal">
            <div class="modal-content">
            <span class="close" onclick="closeEditModal()">&times;</span>
            <h3 style="color: var(--primary-color); margin-bottom: 1.5rem;">Edit Instructor</h3>
            <form method="POST" action="edit_instructor.php">
                <input type="hidden" name="instructor_id" id="edit_instructor_id">
                <div class="form-group">
                    <label for="edit_firstName">First Name</label>
                    <input type="text" class="form-control" name="firstName" id="edit_firstName" required>
                </div>
                <div class="form-group">
                    <label for="edit_lastName">Last Name</label>
                    <input type="text" class="form-control" name="lastName" id="edit_lastName" required>
                        </div>
                <div class="form-group">
                    <label for="edit_username">Username</label>
                    <input type="text" class="form-control" name="username" id="edit_username" required>
                        </div>
                <div class="form-group">
                    <label for="edit_email">Email</label>
                    <input type="email" class="form-control" name="email" id="edit_email" required>
                        </div>
                <div class="form-group">
                    <label for="edit_phoneNumber">Phone Number</label>
                    <input type="tel" class="form-control" name="phoneNumber" id="edit_phoneNumber" required>
                        </div>
                <div class="form-group">
                    <label for="edit_gender">Gender</label>
                    <select class="form-control" name="gender" id="edit_gender" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                <div class="form-group">
                    <label for="edit_specialization">Specialization</label>
                    <input type="text" class="form-control" name="specialization" id="edit_specialization" required>
                        </div>
                <div class="form-group">
                    <label for="edit_bio">Bio</label>
                    <textarea class="form-control" name="bio" id="edit_bio" rows="3"></textarea>
                        </div>
                <div class="form-group">
                    <label for="edit_linkedIn">LinkedIn Profile</label>
                    <input type="url" class="form-control" name="linkedIn" id="edit_linkedIn">
                        </div>
                <button type="submit" class="btn-submit">
                    <i class="bi bi-save"></i>
                    Save Changes
                </button>
                </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById("addModal").style.display = "block";
        }

        function closeAddModal() {
            document.getElementById("addModal").style.display = "none";
        }

        function openEditModal(instructor) {
            document.getElementById("edit_instructor_id").value = instructor.In_id;
            document.getElementById("edit_firstName").value = instructor.In_FirstName;
            document.getElementById("edit_lastName").value = instructor.In_LastName;
            document.getElementById("edit_username").value = instructor.In_Username;
            document.getElementById("edit_email").value = instructor.In_Email;
            document.getElementById("edit_phoneNumber").value = instructor.In_PhoneNumber;
            document.getElementById("edit_gender").value = instructor.In_Gender;
            document.getElementById("edit_specialization").value = instructor.In_Specialization;
            document.getElementById("edit_bio").value = instructor.In_Bio || '';
            document.getElementById("edit_linkedIn").value = instructor.In_LinkedIn || '';
            document.getElementById("editModal").style.display = "block";
        }

        function closeEditModal() {
            document.getElementById("editModal").style.display = "none";
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target == document.getElementById("addModal")) {
                closeAddModal();
            }
            if (event.target == document.getElementById("editModal")) {
                closeEditModal();
            }
        }

        // Bootstrap tooltips
        document.addEventListener('DOMContentLoaded', function () {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.forEach(function (tooltipTriggerEl) {
                new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>
</body>
</html>
