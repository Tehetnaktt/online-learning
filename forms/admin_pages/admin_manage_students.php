<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}
require_once '../dbconnection.php';
$result = $conn->query("SELECT * FROM students");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Students</title>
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
            padding: 0;
            margin: 0;
            width: 100%;
            min-width: 100%;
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
            width: 100%;
        }

        .page-header h2 {
            color: var(--primary-color);
            margin: 0;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .content-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            width: 100%;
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
            padding: 0.5rem 1rem;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s;
        }

        .btn-edit {
            background-color: var(--info-color);
            color: white;
        }

        .btn-delete {
            background-color: var(--danger-color);
            color: white;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .alert {
            border-radius: 10px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-success {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .alert-danger {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 999;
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
            max-width: 500px;
            position: relative;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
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
    </style>
</head>
<body>
    <div class="page-header">
        <h2>
            <i class="bi bi-mortarboard"></i>
            Manage Students
        </h2>
        <button class="btn btn-edit-custom" onclick="openAddModal()">
            <i class="bi bi-plus-circle"></i>
            Add New Student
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
                        <th>Username</th>
                        <th>Email</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['St_id'] ?></td>
                        <td><?= htmlspecialchars($row['St_Username']) ?></td>
                        <td><?= htmlspecialchars($row['St_Email']) ?></td>
                        <td>
                            <button class="btn btn-edit-custom btn-sm btn-action" data-bs-toggle="tooltip" data-bs-placement="top" title="Edit Student" onclick="openModal(<?= $row['St_id'] ?>, '<?= htmlspecialchars($row['St_Username']) ?>', '<?= htmlspecialchars($row['St_Email']) ?>')">
                                <i class="bi bi-pencil"></i>
                                Edit
                            </button>
                            <a href="delete_student.php?id=<?= $row['St_id'] ?>" class="btn btn-danger btn-sm btn-action" data-bs-toggle="tooltip" data-bs-placement="top" title="Delete Student" onclick="return confirm('Are you sure you want to delete this student?')">
                                <i class="bi bi-trash"></i>
                                Delete
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h3 style="color: var(--primary-color); margin-bottom: 1.5rem;">Edit Student</h3>
            <form method="POST" action="edit_student_modal.php">
                <input type="hidden" name="id" id="modal_id">
                <div class="form-group">
                    <label for="modal_username">Username</label>
                    <input type="text" class="form-control" name="username" id="modal_username" required>
                </div>
                <div class="form-group">
                    <label for="modal_email">Email</label>
                    <input type="email" class="form-control" name="email" id="modal_email" required>
                </div>
                <button type="submit" class="btn-submit">
                    <i class="bi bi-save"></i>
                    Save Changes
                </button>
            </form>
        </div>
    </div>

    <!-- Add Student Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddModal()">&times;</span>
            <h3 style="color: var(--primary-color); margin-bottom: 1.5rem;">Add New Student</h3>
            <form method="POST" action="add_student.php">
                <div class="form-group">
                    <label for="firstname">First Name</label>
                    <input type="text" class="form-control" name="firstname" id="firstname" required>
                </div>
                <div class="form-group">
                    <label for="lastname">Last Name</label>
                    <input type="text" class="form-control" name="lastname" id="lastname" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" class="form-control" name="email" id="email" required>
                </div>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" class="form-control" name="username" id="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" class="form-control" name="password" id="password" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" class="form-control" name="phone" id="phone" required>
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
                <button type="submit" class="btn-submit">
                    <i class="bi bi-person-plus"></i>
                    Add Student
                </button>
            </form>
        </div>
    </div>

    <script>
        function openModal(id, username, email) {
            document.getElementById("modal_id").value = id;
            document.getElementById("modal_username").value = username;
            document.getElementById("modal_email").value = email;
            document.getElementById("editModal").style.display = "block";
        }

        function closeModal() {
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
                closeModal();
            }
            if (event.target == document.getElementById("addModal")) {
                closeAddModal();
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
