<?php
session_start();
require_once '../dbconnection.php';
require_once '../fpdf.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../admin_login.php");
    exit;
}

$message = '';

// Handle approve/reject actions
if (isset($_POST['approve_certificate'])) {
    $studentId = $_POST['student_id'];
    $courseId = $_POST['course_id'];
    
    // Update certificate status to approved
    $stmt = $conn->prepare("UPDATE certificates SET Cert_Status = 'Approved', Cert_ApprovedDate = NOW() WHERE St_id = ? AND Co_id = ?");
    $stmt->bind_param("ii", $studentId, $courseId);
    
    if ($stmt->execute()) {
        $message = '<div class="alert alert-success">Certificate approved successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger">Error approving certificate</div>';
    }
    $stmt->close();
}

if (isset($_POST['reject_certificate'])) {
    $studentId = $_POST['student_id'];
    $courseId = $_POST['course_id'];
    $rejectionReason = $_POST['rejection_reason'];
    
    // Update certificate status to rejected
    $stmt = $conn->prepare("UPDATE certificates SET Cert_Status = 'Rejected', Cert_RejectionReason = ?, Cert_RejectedDate = NOW() WHERE St_id = ? AND Co_id = ?");
    $stmt->bind_param("sii", $rejectionReason, $studentId, $courseId);
    
    if ($stmt->execute()) {
        $message = '<div class="alert alert-success">Certificate rejected successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger">Error rejecting certificate</div>';
    }
    $stmt->close();
}

// Handle direct approve action (generate + approve in one step)
if (isset($_POST['approve_certificate_directly'])) {
    $studentId = $_POST['student_id'];
    $courseId = $_POST['course_id'];
    
    if (checkCourseCompletion($conn, $studentId, $courseId)) {
        // Generate unique certificate number
        $certificateNumber = 'CERT-' . date('Y') . '-' . str_pad($studentId, 4, '0', STR_PAD_LEFT) . '-' . str_pad($courseId, 4, '0', STR_PAD_LEFT);
        
        // Get student and course details
        $stmt = $conn->prepare("SELECT * FROM students WHERE St_id = ?");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $student = $stmt->get_result()->fetch_assoc();
        
        $stmt = $conn->prepare("SELECT * FROM courses WHERE Co_id = ?");
        $stmt->bind_param("i", $courseId);
        $stmt->execute();
        $course = $stmt->get_result()->fetch_assoc();
        
        // Generate PDF certificate
        $filename = generatePDFCertificate($student, $course, $certificateNumber);
        
        // Insert certificate record with approved status
        $stmt = $conn->prepare("INSERT INTO certificates (St_id, Co_id, certificate_number, issue_date, Cert_FilePath, Cert_Status, Cert_ApprovedDate) VALUES (?, ?, ?, NOW(), ?, 'Approved', NOW())");
        $stmt->bind_param("iiss", $studentId, $courseId, $certificateNumber, $filename);
        
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Certificate generated and approved successfully!</div>';
        } else {
            $message = '<div class="alert alert-danger">Error generating and approving certificate</div>';
        }
        $stmt->close();
    } else {
        $message = '<div class="alert alert-danger">Student has not completed all course requirements</div>';
    }
}

// Handle direct reject action (generate + reject in one step)
if (isset($_POST['reject_certificate_directly'])) {
    $studentId = $_POST['student_id'];
    $courseId = $_POST['course_id'];
    $rejectionReason = $_POST['rejection_reason'];
    
    if (checkCourseCompletion($conn, $studentId, $courseId)) {
        // Generate unique certificate number
        $certificateNumber = 'CERT-' . date('Y') . '-' . str_pad($studentId, 4, '0', STR_PAD_LEFT) . '-' . str_pad($courseId, 4, '0', STR_PAD_LEFT);
        
        // Get student and course details
        $stmt = $conn->prepare("SELECT * FROM students WHERE St_id = ?");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $student = $stmt->get_result()->fetch_assoc();
        
        $stmt = $conn->prepare("SELECT * FROM courses WHERE Co_id = ?");
        $stmt->bind_param("i", $courseId);
        $stmt->execute();
        $course = $stmt->get_result()->fetch_assoc();
        
        // Generate PDF certificate
        $filename = generatePDFCertificate($student, $course, $certificateNumber);
        
        // Insert certificate record with rejected status
        $stmt = $conn->prepare("INSERT INTO certificates (St_id, Co_id, certificate_number, issue_date, Cert_FilePath, Cert_Status, Cert_RejectedDate, Cert_RejectionReason) VALUES (?, ?, ?, NOW(), ?, 'Rejected', NOW(), ?)");
        $stmt->bind_param("iisss", $studentId, $courseId, $certificateNumber, $filename, $rejectionReason);
        
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Certificate generated and rejected successfully!</div>';
        } else {
            $message = '<div class="alert alert-danger">Error generating and rejecting certificate</div>';
        }
        $stmt->close();
    } else {
        $message = '<div class="alert alert-danger">Student has not completed all course requirements</div>';
    }
}

// Handle certificate generation
if (isset($_POST['generate_certificate'])) {
    $studentId = $_POST['student_id'];
    $courseId = $_POST['course_id'];
    
    if (checkCourseCompletion($conn, $studentId, $courseId)) {
        // Generate unique certificate number
        $certificateNumber = 'CERT-' . date('Y') . '-' . str_pad($studentId, 4, '0', STR_PAD_LEFT) . '-' . str_pad($courseId, 4, '0', STR_PAD_LEFT);
        
        // Get student and course details
        $stmt = $conn->prepare("SELECT * FROM students WHERE St_id = ?");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $student = $stmt->get_result()->fetch_assoc();
        
        $stmt = $conn->prepare("SELECT * FROM courses WHERE Co_id = ?");
        $stmt->bind_param("i", $courseId);
        $stmt->execute();
        $course = $stmt->get_result()->fetch_assoc();
        
        // Generate PDF certificate
        $filename = generatePDFCertificate($student, $course, $certificateNumber);
        
        // Insert certificate record with pending status and file path
        $stmt = $conn->prepare("INSERT INTO certificates (St_id, Co_id, certificate_number, issue_date, Cert_FilePath, Cert_Status) VALUES (?, ?, ?, NOW(), ?, 'Pending')");
        $stmt->bind_param("iiss", $studentId, $courseId, $certificateNumber, $filename);
        
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Certificate generated and pending approval!</div>';
        } else {
            $message = '<div class="alert alert-danger">Error generating certificate</div>';
        }
        $stmt->close();
    } else {
        $message = '<div class="alert alert-danger">Student has not completed all course requirements</div>';
    }
}

// Fetch students with their course progress and certificate status
$students = [];
$sql = "SELECT s.St_id, s.St_FirstName, s.St_LastName, c.Co_id, c.Co_ClassName,
        (SELECT COUNT(*) FROM certificates WHERE St_id = s.St_id AND Co_id = c.Co_id) as has_certificate,
        (SELECT Cert_Status FROM certificates WHERE St_id = s.St_id AND Co_id = c.Co_id ORDER BY issue_date DESC LIMIT 1) as cert_status
        FROM students s
        JOIN enrollments e ON s.St_id = e.St_id
        JOIN courses c ON e.Co_id = c.Co_id
        ORDER BY s.St_FirstName, s.St_LastName";
$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}

// Function to generate PDF certificate
function generatePDFCertificate($student, $course, $certificateNumber) {
    // Create new PDF document
    $pdf = new FPDF('L', 'mm', 'A4');
    $pdf->AddPage();
    
    // Add border
    $pdf->SetLineWidth(2);
    $pdf->Rect(10, 10, 277, 190);
    
    // Add content
    $pdf->SetFont('Arial', 'B', 24);
    $pdf->Cell(0, 20, 'Certificate of Completion', 0, 1, 'C');
    
    $pdf->SetFont('Arial', '', 16);
    $pdf->Cell(0, 20, 'This is to certify that', 0, 1, 'C');
    
    $pdf->SetFont('Arial', 'B', 20);
    $pdf->Cell(0, 20, $student['St_FirstName'] . ' ' . $student['St_LastName'], 0, 1, 'C');
    
    $pdf->SetFont('Arial', '', 16);
    $pdf->Cell(0, 20, 'has successfully completed the course', 0, 1, 'C');
    
    $pdf->SetFont('Arial', 'B', 18);
    $pdf->Cell(0, 20, $course['Co_ClassName'], 0, 1, 'C');
    
    $pdf->SetFont('Arial', '', 14);
    $pdf->Cell(0, 20, 'Certificate Number: ' . $certificateNumber, 0, 1, 'C');
    
    $pdf->Cell(0, 20, 'Date: ' . date('F d, Y'), 0, 1, 'C');
    
    // Create directory if it doesn't exist
    $uploadDir = '../uploads/certificates/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Generate unique filename
    $filename = 'certificate_' . $student['St_id'] . '_' . $course['Co_id'] . '_' . time() . '.pdf';
    $filepath = $uploadDir . $filename;
    
    // Save PDF
    $pdf->Output('F', $filepath);
    
    return $filename;
}

// Function to get detailed student eligibility
function getStudentEligibility($conn, $studentId, $courseId) {
    $eligibility = [];
    
    // Check course progress
    $stmt = $conn->prepare("
        SELECT 
            (SELECT COUNT(*) FROM course_materials WHERE Co_id = ?) as total_modules,
            (SELECT COUNT(*) FROM quiz_submissions WHERE St_id = ? AND Co_id = ?) as completed_modules
    ");
    $stmt->bind_param("iii", $courseId, $studentId, $courseId);
    $stmt->execute();
    $progress = $stmt->get_result()->fetch_assoc();
    $eligibility['course_progress'] = [
        'completed' => $progress['completed_modules'],
        'total' => $progress['total_modules'],
        'percentage' => $progress['total_modules'] > 0 ? round(($progress['completed_modules'] / $progress['total_modules']) * 100, 1) : 0
    ];
    
    // Check exam status
    $stmt = $conn->prepare("
        SELECT es.Score_Percentage, es.Grade, es.Submission_Date
        FROM exam_submissions es
        WHERE es.St_id = ? AND es.Co_id = ?
        ORDER BY es.Submission_Date DESC
        LIMIT 1
    ");
    $stmt->bind_param("ii", $studentId, $courseId);
    $stmt->execute();
    $exam = $stmt->get_result()->fetch_assoc();
    $eligibility['exam_status'] = $exam ? [
        'taken' => true,
        'score' => $exam['Score_Percentage'],
        'grade' => $exam['Grade'],
        'date' => $exam['Submission_Date']
    ] : ['taken' => false];
    
    // Check payment status
    $stmt = $conn->prepare("
        SELECT Pa_status, Pa_amount, Pa_date
        FROM payments
        WHERE Pa_user_id = ? AND Pa_course_id = ?
        ORDER BY Pa_date DESC
        LIMIT 1
    ");
    $stmt->bind_param("ii", $studentId, $courseId);
    $stmt->execute();
    $payment = $stmt->get_result()->fetch_assoc();
    $eligibility['payment_status'] = $payment ? [
        'paid' => $payment['Pa_status'] === 'Completed',
        'amount' => $payment['Pa_amount'],
        'date' => $payment['Pa_date'],
        'status' => $payment['Pa_status']
    ] : ['paid' => false];
    
    return $eligibility;
}

// Function to check if student has completed all requirements
function checkCourseCompletion($conn, $studentId, $courseId) {
    // Check assignments
    $stmt = $conn->prepare("
        SELECT COUNT(*) as total_assignments, 
        (SELECT COUNT(*) FROM submitted_assignments sa 
         JOIN assignments a ON sa.As_id = a.As_id 
         WHERE sa.St_id = ? AND a.Co_id = ? AND sa.Sa_Grade IS NOT NULL) as completed_assignments
        FROM assignments 
        WHERE Co_id = ?
    ");
    $stmt->bind_param("iii", $studentId, $courseId, $courseId);
    $stmt->execute();
    $assignments = $stmt->get_result()->fetch_assoc();
    
    // Check modules
    $stmt = $conn->prepare("
        SELECT COUNT(*) as total_modules,
        (SELECT COUNT(*) FROM quiz_submissions 
         WHERE St_id = ? AND Co_id = ? AND Score >= 60) as completed_modules
        FROM course_materials 
        WHERE Co_id = ?
    ");
    $stmt->bind_param("iii", $studentId, $courseId, $courseId);
    $stmt->execute();
    $modules = $stmt->get_result()->fetch_assoc();
    
    // Check quizzes
    $stmt = $conn->prepare("
        SELECT COUNT(*) as total_quizzes,
        (SELECT COUNT(*) FROM quiz_submissions 
         WHERE St_id = ? AND Co_id = ? AND Score >= 60) as completed_quizzes
        FROM module_quizzes mq
        JOIN course_materials cm ON mq.Mat_id = cm.Mat_id
        WHERE cm.Co_id = ?
    ");
    $stmt->bind_param("iii", $studentId, $courseId, $courseId);
    $stmt->execute();
    $quizzes = $stmt->get_result()->fetch_assoc();
    
    // Check exams
    $stmt = $conn->prepare("
        SELECT COUNT(*) as total_exams,
        (SELECT COUNT(*) FROM exam_submissions 
         WHERE St_id = ? AND Co_id = ? AND Score_Percentage >= 60) as completed_exams
        FROM exams 
        WHERE Co_id = ?
    ");
    $stmt->bind_param("iii", $studentId, $courseId, $courseId);
    $stmt->execute();
    $exams = $stmt->get_result()->fetch_assoc();
    
    // Check payment
    $stmt = $conn->prepare("
        SELECT Pa_status, Pa_amount 
        FROM payments 
        WHERE Pa_user_id = ? AND Pa_course_id = ?
        ORDER BY Pa_date DESC 
        LIMIT 1
    ");
    $stmt->bind_param("ii", $studentId, $courseId);
    $stmt->execute();
    $payment = $stmt->get_result()->fetch_assoc();
    $payment_ok = ($payment && ($payment['Pa_status'] === 'Completed' || $payment['Pa_status'] === 'success'));
    
    return (
        $assignments['total_assignments'] == $assignments['completed_assignments'] &&
        $modules['total_modules'] == $modules['completed_modules'] &&
        $quizzes['total_quizzes'] == $quizzes['completed_quizzes'] &&
        $exams['total_exams'] == $exams['completed_exams'] &&
        $payment_ok
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Certificates</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #858796;
            --success-color: #1cc88a;
            --info-color: #36b9cc;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --light-color: #f8f9fc;
            --dark-color: #5a5c69;
        }

        body {
            background-color: #f8f9fc;
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        .container {
            padding: 2rem;
            max-width: 1400px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e3e6f0;
        }

        .page-title {
            color: var(--dark-color);
            font-size: 1.75rem;
            font-weight: 700;
            margin: 0;
        }

        .card {
            background: white;
            border: none;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            margin-bottom: 1.5rem;
        }

        .card-header {
            background-color: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
            padding: 1rem 1.25rem;
        }

        .card-title {
            color: var(--dark-color);
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0;
        }

        .table {
            margin-bottom: 0;
        }

        .table th {
            background-color: #f8f9fc;
            color: var(--dark-color);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.85rem;
            padding: 1rem;
            border-bottom: 2px solid #e3e6f0;
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
            color: var(--dark-color);
            border-bottom: 1px solid #e3e6f0;
        }

        .certificate-status {
            padding: 0.5rem 1rem;
            border-radius: 50rem;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-completed {
            background-color: #e8f5e9;
            color: #2e7d32;
        }

        .status-pending {
            background-color: #fff3e0;
            color: #ef6c00;
        }

        .status-approved {
            background-color: #e8f5e9;
            color: #2e7d32;
        }

        .status-rejected {
            background-color: #ffebee;
            color: #c62828;
        }

        .btn {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
            font-weight: 600;
            border-radius: 0.35rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0.25rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-success {
            background-color: var(--success-color);
            border-color: var(--success-color);
        }

        .btn-danger {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }

        .btn-warning {
            background-color: var(--warning-color);
            border-color: var(--warning-color);
        }

        .btn i {
            font-size: 1rem;
        }

        .alert {
            border: none;
            border-radius: 0.35rem;
            padding: 1rem 1.25rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .alert-success {
            background-color: #e8f5e9;
            color: #2e7d32;
        }

        .alert-danger {
            background-color: #ffebee;
            color: #c62828;
        }

        .alert i {
            font-size: 1.25rem;
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, #5848c5 100%);
            color: white;
        }

        .eligibility-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            margin-bottom: 0.5rem;
            border-radius: 0.5rem;
            background: #f8f9fc;
        }

        .eligibility-item.success {
            background: #e8f5e9;
            border-left: 4px solid var(--success-color);
        }

        .eligibility-item.warning {
            background: #fff3e0;
            border-left: 4px solid var(--warning-color);
        }

        .eligibility-item.danger {
            background: #ffebee;
            border-left: 4px solid var(--danger-color);
        }

        .progress-bar {
            height: 8px;
            border-radius: 4px;
            background: #e9ecef;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--success-color);
            transition: width 0.3s ease;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }

            .table-responsive {
                margin: 0 -1rem;
            }

            .table th, .table td {
                padding: 0.75rem;
            }

            .btn {
                padding: 0.375rem 0.75rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">Manage Certificates</h1>
        </div>
        
        <?php if ($message): ?>
            <div class="alert <?= strpos($message, 'successfully') !== false ? 'alert-success' : 'alert-danger' ?>">
                <i class="bi <?= strpos($message, 'successfully') !== false ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' ?>"></i>
                <?= strip_tags($message) ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Student Course Progress & Certificate Requests</h2>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>Course</th>
                                <th>Progress</th>
                                <th>Certificate Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-person-circle me-2" style="font-size: 1.25rem; color: var(--primary-color);"></i>
                                        <?= htmlspecialchars($student['St_FirstName'] . ' ' . $student['St_LastName']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-book me-2" style="font-size: 1.25rem; color: var(--primary-color);"></i>
                                        <?= htmlspecialchars($student['Co_ClassName']) ?>
                                    </div>
                                </td>
                                <td>
                                    <?php
                                    $completion = checkCourseCompletion($conn, $student['St_id'], $student['Co_id']);
                                    if ($completion) {
                                        echo '<span class="certificate-status status-completed"><i class="bi bi-check-circle-fill me-1"></i>Completed</span>';
                                    } else {
                                        echo '<span class="certificate-status status-pending"><i class="bi bi-clock-fill me-1"></i>In Progress</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php if ($student['has_certificate'] > 0): ?>
                                        <?php if ($student['cert_status'] === 'Pending'): ?>
                                            <span class="certificate-status status-pending"><i class="bi bi-hourglass-split me-1"></i>Pending Review</span>
                                        <?php elseif ($student['cert_status'] === 'Approved'): ?>
                                            <span class="certificate-status status-approved"><i class="bi bi-award-fill me-1"></i>Approved</span>
                                        <?php elseif ($student['cert_status'] === 'Rejected'): ?>
                                            <span class="certificate-status status-rejected"><i class="bi bi-x-circle-fill me-1"></i>Rejected</span>
                                        <?php else: ?>
                                            <span class="certificate-status status-completed"><i class="bi bi-award-fill me-1"></i>Issued</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="certificate-status status-pending"><i class="bi bi-hourglass-split me-1"></i>Not Requested</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($completion && $student['has_certificate'] == 0): ?>
                                        <!-- Student completed requirements but no certificate record exists -->
                                        <div class="d-flex gap-2">
                                            <form method="POST" action="" style="display: inline;">
                                                <input type="hidden" name="student_id" value="<?= $student['St_id'] ?>">
                                                <input type="hidden" name="course_id" value="<?= $student['Co_id'] ?>">
                                                <button type="submit" name="generate_certificate" class="btn btn-primary">
                                                    <i class="bi bi-file-earmark-pdf"></i>
                                                    Generate Certificate
                                                </button>
                                            </form>
                                            <button class="btn btn-success" onclick="approveCertificateDirectly(<?= $student['St_id'] ?>, <?= $student['Co_id'] ?>, '<?= htmlspecialchars($student['St_FirstName'] . ' ' . $student['St_LastName']) ?>', '<?= htmlspecialchars($student['Co_ClassName']) ?>')">
                                                <i class="bi bi-check-circle"></i>
                                                Approve
                                            </button>
                                            <button class="btn btn-danger" onclick="rejectCertificateDirectly(<?= $student['St_id'] ?>, <?= $student['Co_id'] ?>, '<?= htmlspecialchars($student['St_FirstName'] . ' ' . $student['St_LastName']) ?>', '<?= htmlspecialchars($student['Co_ClassName']) ?>')">
                                                <i class="bi bi-x-circle"></i>
                                                Reject
                                            </button>
                                        </div>
                                    <?php elseif ($student['has_certificate'] > 0): ?>
                                        <?php if ($student['cert_status'] === 'Pending'): ?>
                                            <button class="btn btn-warning" onclick="reviewEligibility(<?= $student['St_id'] ?>, <?= $student['Co_id'] ?>, '<?= htmlspecialchars($student['St_FirstName'] . ' ' . $student['St_LastName']) ?>', '<?= htmlspecialchars($student['Co_ClassName']) ?>')">
                                                <i class="bi bi-eye"></i>
                                                Review Eligibility
                                            </button>
                                        <?php elseif ($student['cert_status'] === 'Approved'): ?>
                                            <button class="btn btn-success" onclick="viewCertificate(<?= $student['St_id'] ?>, <?= $student['Co_id'] ?>)">
                                                <i class="bi bi-download"></i>
                                                Download Certificate
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <!-- Student hasn't completed requirements -->
                                        <span class="text-muted">Requirements not met</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Eligibility Review Modal -->
    <div class="modal fade" id="eligibilityModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-clipboard-check"></i>
                        Student Eligibility Review
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6><i class="bi bi-person"></i> Student Information</h6>
                            <p id="studentInfo" class="mb-0"></p>
                        </div>
                        <div class="col-md-6">
                            <h6><i class="bi bi-book"></i> Course Information</h6>
                            <p id="courseInfo" class="mb-0"></p>
                        </div>
                    </div>
                    
                    <h6><i class="bi bi-list-check"></i> Eligibility Criteria</h6>
                    <div id="eligibilityCriteria"></div>
                    
                    <div class="mt-4" id="approvalActions" style="display: none;">
                        <h6><i class="bi bi-gear"></i> Admin Decision</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <form method="POST" action="">
                                    <input type="hidden" name="student_id" id="modalStudentId">
                                    <input type="hidden" name="course_id" id="modalCourseId">
                                    <button type="submit" name="approve_certificate" class="btn btn-success w-100">
                                        <i class="bi bi-check-circle"></i>
                                        Approve Certificate
                                    </button>
                                </form>
                            </div>
                            <div class="col-md-6">
                                <button type="button" class="btn btn-danger w-100" onclick="showRejectionForm()">
                                    <i class="bi bi-x-circle"></i>
                                    Reject Certificate
                                </button>
                            </div>
                        </div>
                        
                        <div id="rejectionForm" class="mt-3" style="display: none;">
                            <form method="POST" action="">
                                <input type="hidden" name="student_id" id="rejectStudentId">
                                <input type="hidden" name="course_id" id="rejectCourseId">
                                <div class="form-group">
                                    <label for="rejection_reason">Rejection Reason:</label>
                                    <textarea name="rejection_reason" id="rejection_reason" class="form-control" rows="3" required placeholder="Please provide a reason for rejection..."></textarea>
                                </div>
                                <button type="submit" name="reject_certificate" class="btn btn-danger mt-2">
                                    <i class="bi bi-x-circle"></i>
                                    Confirm Rejection
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Direct Rejection Modal -->
    <div class="modal fade" id="directRejectionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-x-circle"></i>
                        Reject Certificate Request
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <h6><i class="bi bi-person"></i> Student Information</h6>
                        <p id="directRejectStudentInfo" class="mb-0"></p>
                    </div>
                    <div class="mb-3">
                        <h6><i class="bi bi-book"></i> Course Information</h6>
                        <p id="directRejectCourseInfo" class="mb-0"></p>
                    </div>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="student_id" id="directRejectStudentId">
                        <input type="hidden" name="course_id" id="directRejectCourseId">
                        <div class="form-group">
                            <label for="direct_rejection_reason">Rejection Reason:</label>
                            <textarea name="rejection_reason" id="direct_rejection_reason" class="form-control" rows="4" required placeholder="Please provide a reason for rejecting this certificate request..."></textarea>
                        </div>
                        <div class="mt-3">
                            <button type="submit" name="reject_certificate_directly" class="btn btn-danger">
                                <i class="bi bi-x-circle"></i>
                                Reject Certificate
                            </button>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewCertificate(studentId, courseId) {
            window.open(`download_certificate.php?student_id=${studentId}&course_id=${courseId}`, '_blank');
        }

        function approveCertificateDirectly(studentId, courseId, studentName, courseName) {
            if (confirm(`Are you sure you want to approve the certificate for ${studentName} in ${courseName}?`)) {
                // Create a form and submit it
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                
                const studentIdInput = document.createElement('input');
                studentIdInput.type = 'hidden';
                studentIdInput.name = 'student_id';
                studentIdInput.value = studentId;
                
                const courseIdInput = document.createElement('input');
                courseIdInput.type = 'hidden';
                courseIdInput.name = 'course_id';
                courseIdInput.value = courseId;
                
                const submitInput = document.createElement('input');
                submitInput.type = 'hidden';
                submitInput.name = 'approve_certificate_directly';
                submitInput.value = '1';
                
                form.appendChild(studentIdInput);
                form.appendChild(courseIdInput);
                form.appendChild(submitInput);
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        function rejectCertificateDirectly(studentId, courseId, studentName, courseName) {
            // Set modal content
            document.getElementById('directRejectStudentInfo').textContent = studentName;
            document.getElementById('directRejectCourseInfo').textContent = courseName;
            document.getElementById('directRejectStudentId').value = studentId;
            document.getElementById('directRejectCourseId').value = courseId;
            
            // Show modal
            new bootstrap.Modal(document.getElementById('directRejectionModal')).show();
        }

        function reviewEligibility(studentId, courseId, studentName, courseName) {
            // Set modal content
            document.getElementById('studentInfo').textContent = studentName;
            document.getElementById('courseInfo').textContent = courseName;
            document.getElementById('modalStudentId').value = studentId;
            document.getElementById('modalCourseId').value = courseId;
            document.getElementById('rejectStudentId').value = studentId;
            document.getElementById('rejectCourseId').value = courseId;
            
            // Fetch eligibility data via AJAX
            fetch(`get_eligibility.php?student_id=${studentId}&course_id=${courseId}`)
                .then(response => response.json())
                .then(data => {
                    displayEligibility(data);
                    document.getElementById('approvalActions').style.display = 'block';
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('eligibilityCriteria').innerHTML = '<div class="alert alert-danger">Error loading eligibility data</div>';
                });
            
            // Show modal
            new bootstrap.Modal(document.getElementById('eligibilityModal')).show();
        }

        function displayEligibility(data) {
            const container = document.getElementById('eligibilityCriteria');
            let html = '';
            
            // Course Progress
            const progressClass = data.course_progress.percentage >= 100 ? 'success' : 'warning';
            html += `
                <div class="eligibility-item ${progressClass}">
                    <div>
                        <strong>Course Progress:</strong> ${data.course_progress.completed}/${data.course_progress.total} modules (${data.course_progress.percentage}%)
                    </div>
                    <div class="progress-bar" style="width: 100px;">
                        <div class="progress-fill" style="width: ${Math.min(data.course_progress.percentage, 100)}%"></div>
                    </div>
                </div>
            `;
            
            // Exam Status
            const examClass = data.exam_status.taken && data.exam_status.grade === 'Pass' ? 'success' : 'danger';
            html += `
                <div class="eligibility-item ${examClass}">
                    <div>
                        <strong>Final Exam:</strong> 
                        ${data.exam_status.taken ? 
                            `Taken (${data.exam_status.score}% - ${data.exam_status.grade})` : 
                            'Not taken yet'
                        }
                    </div>
                    <i class="bi ${data.exam_status.taken && data.exam_status.grade === 'Pass' ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger'}"></i>
                </div>
            `;
            
            // Payment Status
            const paymentClass = data.payment_status.paid ? 'success' : 'danger';
            html += `
                <div class="eligibility-item ${paymentClass}">
                    <div>
                        <strong>Payment Status:</strong> 
                        ${data.payment_status.paid ? 
                            `Paid ($${data.payment_status.amount})` : 
                            'Payment not completed'
                        }
                    </div>
                    <i class="bi ${data.payment_status.paid ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger'}"></i>
                </div>
            `;
            
            container.innerHTML = html;
        }

        function showRejectionForm() {
            document.getElementById('rejectionForm').style.display = 'block';
        }
    </script>
</body>
</html> 