<?php
session_start();
require_once 'dbconnection.php';

// Check user role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$message = "";
$message_type = "";

// Get course details if course_id is provided
$course_details = null;
if (isset($_GET['id'])) {
    $course_id = $_GET['id'];
    $stmt = $conn->prepare("SELECT c.*, i.In_FirstName, i.In_LastName 
                           FROM courses c 
                           LEFT JOIN instructors i ON c.In_id = i.In_id 
                           WHERE c.Co_id = ? AND c.Co_Status = 'Published'");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $course_details = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Handle enrollment form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = $_POST['course_id'];
    $payment_method = $_POST['payment_method'];
    $phone_number = $_POST['phone_number'];

    // Validate phone number for Telebirr
    if ($payment_method === 'telebirr' && !preg_match('/^09[0-9]{8}$/', $phone_number)) {
        $message = "❌ Please enter a valid Telebirr phone number (09XXXXXXXX)";
        $message_type = "error";
    } else {
        // Check again to avoid duplicate enrollment
        $check_stmt = $conn->prepare("SELECT * FROM enrollments WHERE St_id = ? AND Co_id = ? ");
        $check_stmt->bind_param("ii", $student_id, $course_id);
        $check_stmt->execute();
        $check_stmt->store_result();
        
        if ($check_stmt->num_rows > 0) {
            $message = "❌ You are already enrolled in this course.";
            $message_type = "error";
        } else {
            // --- Simulate Telebirr Payment ---
            // For demo: always succeed (set to 'failed' to simulate failure)
            $payment_status = 'success';
            $payment_amount = isset($course_details['Co_Price']) ? $course_details['Co_Price'] : 0;
            $payment_message = '';

            // Insert payment record
            $pay_stmt = $conn->prepare("INSERT INTO payments (Pa_user_id, Pa_course_id, Pa_amount, Pa_method, Pa_status, Pa_date) VALUES (?, ?, ?, ?, ?, NOW())");
            $pay_stmt->bind_param("iidss", $student_id, $course_id, $payment_amount, $payment_method, $payment_status);
            if ($pay_stmt->execute()) {
                if ($payment_status === 'success') {
                    // Payment succeeded, enroll student
                    $insert_stmt = $conn->prepare("INSERT INTO enrollments (St_id, Co_id, En_EnrolledAt) VALUES (?, ?, NOW())");
                    $insert_stmt->bind_param("ii", $student_id, $course_id);
                    if ($insert_stmt->execute()) {
                        $message = "✅ Payment successful! You are now enrolled. Redirecting to your dashboard...";
                        $message_type = "success";
                        header("Refresh:2; url=dashboards/student_dashboard.php");
                    } else {
                        $message = "❌ Payment succeeded, but enrollment failed: " . $insert_stmt->error;
                        $message_type = "error";
                    }
                    $insert_stmt->close();
                } else {
                    // Payment failed
                    $message = "❌ Payment failed or was cancelled. You have not been enrolled.";
                    $message_type = "error";
                }
            } else {
                $message = "❌ Payment record failed: " . $pay_stmt->error;
                $message_type = "error";
            }
            $pay_stmt->close();
        }
        $check_stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enroll in Course - STAY EDU</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
        }
        .enrollment-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .course-header {
            background: linear-gradient(135deg, #a861da 0%, #6C5CE7 100%);
            color: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
        }
        .course-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 1rem;
        }
        .payment-option {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .payment-option:hover {
            border-color: #a861da;
        }
        .payment-option.selected {
            border-color: #a861da;
            background-color: #f8f5ff;
        }
        .btn-enroll {
            background-color: #a861da;
            border-color: #a861da;
            padding: 0.8rem 2rem;
            font-weight: 500;
        }
        .btn-enroll:hover {
            background-color: #8a4db8;
            border-color: #8a4db8;
        }
        .alert {
            border-radius: 10px;
            margin-bottom: 1rem;
        }
        .alert-success {
            background: #f3e6ff !important;
            color: #800080 !important;
            border: 1px solid #d1aaff !important;
        }
        .telebirr-logo {
            width: 40px;
            height: 40px;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="enrollment-container">
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($course_details): ?>
            <div class="course-header">
                <h2><?php echo htmlspecialchars($course_details['Co_ClassName']); ?></h2>
                <p class="mb-0">Instructor: <?php echo htmlspecialchars($course_details['In_FirstName'] . ' ' . $course_details['In_LastName']); ?></p>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <img src="<?php echo htmlspecialchars($course_details['Co_Image']); ?>" alt="Course Image" class="course-image">
                </div>
                <div class="col-md-6">
                    <h4>Course Details</h4>
                    <p><?php echo htmlspecialchars($course_details['Co_Description']); ?></p>
                    <div class="mb-3">
                        <strong>Category:</strong> <?php echo htmlspecialchars($course_details['Co_Category']); ?>
                    </div>
                    <div class="mb-3">
                        <strong>Price:</strong> ETB <?php echo isset($course_details['Co_Price']) ? number_format($course_details['Co_Price'], 2) : 'N/A'; ?>
                    </div>
                </div>
            </div>

            <form method="post" class="mt-4">
                <input type="hidden" name="course_id" value="<?php echo $course_details['Co_id']; ?>">
                
                <h4 class="mb-3">Payment Method</h4>
                <div class="payment-options">
                    <div class="payment-option selected" onclick="selectPayment('telebirr')">
                        <div class="d-flex align-items-center">
                            <img src="../assets/img/telebirr-logo.png" alt="Telebirr" class="telebirr-logo">
                            <div>
                                <h5 class="mb-1">Telebirr</h5>
                                <p class="mb-0 text-muted">Pay using your Telebirr account</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="telebirr-details" class="mt-3">
                    <div class="mb-3">
                        <label for="phone_number" class="form-label">Telebirr Phone Number</label>
                        <input type="tel" class="form-control" id="phone_number" name="phone_number" 
                               placeholder="09XXXXXXXX" pattern="09[0-9]{8}" required>
                        <div class="form-text">Enter your Telebirr-registered phone number</div>
                    </div>
                </div>

                <input type="hidden" name="payment_method" id="payment_method" value="telebirr">
                
                <div class="d-grid gap-2 mt-4">
                    <button type="submit" class="btn btn-primary btn-enroll">
                        <i class="bi bi-lock-fill me-2"></i>Complete Enrollment
                    </button>
                </div>
            </form>
        <?php else: ?>
            <?php
            header("Location: ../courses.php");
            exit();
            ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectPayment(method) {
            document.getElementById('payment_method').value = method;
            document.querySelectorAll('.payment-option').forEach(option => {
                option.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
        }
    </script>
</body>
</html>
