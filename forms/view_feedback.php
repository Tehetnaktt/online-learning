<?php
session_start();
require_once 'dbconnection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

if ($course_id <= 0) {
    echo "Invalid course selected.";
    exit();
}

// Step 1: Check count of unseen feedbacks for this student (all courses)
$stmt = $conn->prepare("SELECT COUNT(*) as unseen_count FROM submitted_assignments WHERE St_id = ? AND Sa_Feedback_Seen = 0 AND Sa_Feedback IS NOT NULL");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$unseen = $result->fetch_assoc()['unseen_count'];
$stmt->close();

// Step 2: Mark all unseen feedbacks as seen (student has now viewed feedback page)
$stmt = $conn->prepare("UPDATE submitted_assignments SET Sa_Feedback_Seen = 1 WHERE St_id = ? AND Sa_Feedback_Seen = 0");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$stmt->close();

// Fetch assignments for the course
$stmt = $conn->prepare("SELECT As_id, As_Title FROM assignments WHERE Co_id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$assignments_result = $stmt->get_result();
$assignments = $assignments_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

?>

<!DOCTYPE html>
<html>
<head>
    <title>View Feedback</title>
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
        .feedback-header {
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

        /* Feedback Container */
        .feedback-container {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .assignment-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            background: #fff;
            transition: all 0.3s ease;
        }

        .assignment-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .assignment-title {
            color: #2c3e50;
            font-size: 1.4rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #6C5CE7;
        }

        .submission-info {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .feedback-content {
            background: #f0f0ff;
            padding: 1.5rem;
            border-radius: 8px;
            border-left: 4px solid #6C5CE7;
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
            margin-top: 1rem;
            transition: all 0.3s ease;
        }

        .back-link:hover {
            background: #2980b9;
            transform: translateY(-2px);
            color: white;
        }

        .notification-alert {
            background: #fff3cd;
            color: #856404;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .download-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #6C5CE7;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .download-link:hover {
            color: #5849c4;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <!-- Header Section -->
    <div class="feedback-header">
        <div class="header-content">
            <h1>Feedback for Your Assignments</h1>
            <p>Review instructor comments and suggestions for your submitted work</p>
        </div>
        <img src="../assets/img/pic/illu5.jpg" alt="Feedback Illustration" class="header-illustration">
    </div>

    <!-- Notification Alert for New Feedback -->
    <?php if ($unseen > 0): ?>
        <div class="notification-alert">
            <i class="bi bi-bell-fill"></i>
            You have <?= $unseen ?> new feedback <?= $unseen > 1 ? 'messages' : 'message' ?>!
        </div>
    <?php endif; ?>

    <div class="feedback-container">
        <?php if (empty($assignments)): ?>
            <p>No assignments found for this course.</p>
        <?php else: ?>
            <?php foreach ($assignments as $assignment): ?>
                <div class="assignment-card">
                    <h2 class="assignment-title"><?= htmlspecialchars($assignment['As_Title']) ?></h2>

                    <?php
                    // Fetch student's submission and feedback for this assignment
                    $stmt = $conn->prepare("
                        SELECT Sa_FileURL, Sa_SubmittedAt, Sa_Feedback
                        FROM submitted_assignments
                        WHERE St_id = ? AND As_id = ?
                    ");
                    $stmt->bind_param("ii", $student_id, $assignment['As_id']);
                    $stmt->execute();
                    $submission = $stmt->get_result()->fetch_assoc();
                    $stmt->close();
                    ?>

                    <?php if (!$submission): ?>
                        <p><em>You have not submitted this assignment yet.</em></p>
                    <?php else: ?>
                        <div class="submission-info">
                            <p><strong>Submitted at:</strong> <?= htmlspecialchars($submission['Sa_SubmittedAt']) ?></p>
                            <p>
                                <a href="<?= htmlspecialchars($submission['Sa_FileURL']) ?>" class="download-link" target="_blank">
                                    <i class="bi bi-file-earmark-pdf"></i>
                                    View/Download Your Submission
                                </a>
                            </p>
                        </div>
                        <div class="feedback-content">
                            <h4><i class="bi bi-chat-square-text"></i> Instructor Feedback:</h4>
                            <?= nl2br(htmlspecialchars($submission['Sa_Feedback'] ?: 'No feedback yet.')) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <a href="./dashboards/student_dashboard.php" class="back-link">
        <i class="bi bi-arrow-left"></i>
        Back to Dashboard
    </a>
</body>
</html>
