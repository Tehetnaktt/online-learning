<?php
session_start();
require_once 'dbconnection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    header("Location: login.php");
    exit();
}

$instructor_id = $_SESSION['user_id'];

// Handle feedback submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_feedback'])) {
    $submission_id = $_POST['submission_id'];
    $feedback = $_POST['feedback'];
    $grade = $_POST['grade'];

    $stmt = $conn->prepare("UPDATE submitted_assignments SET Sa_Feedback = ?, Sa_Grade = ? WHERE Sa_id = ?");
    $stmt->bind_param("ssi", $feedback, $grade, $submission_id);
    if ($stmt->execute()) {
        $message = "Feedback and grade saved successfully.";
    } else {
        $message = "Error saving feedback: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch assignments created by this instructor
$stmt = $conn->prepare("
    SELECT a.As_id, a.As_Title, c.Co_ClassName
    FROM assignments a
    JOIN courses c ON a.Co_id = c.Co_id
    WHERE c.In_id = ?
");
$stmt->bind_param("i", $instructor_id);
$stmt->execute();
$assignments_result = $stmt->get_result();
$assignments = $assignments_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// For each assignment, fetch submissions
$submissions_by_assignment = [];

foreach ($assignments as $assignment) {
    $stmt = $conn->prepare("
        SELECT sa.Sa_id, sa.St_id, sa.Sa_FileURL, sa.Sa_SubmittedAt, sa.Sa_Feedback, sa.Sa_Grade,
               s.St_Username AS student_username

        FROM submitted_assignments sa
        JOIN students s ON sa.St_id = s.St_id
        WHERE sa.As_id = ?
        ORDER BY sa.Sa_SubmittedAt DESC
    ");
    $stmt->bind_param("i", $assignment['As_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $submissions_by_assignment[$assignment['As_id']] = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Review Submissions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6C5CE7;
            --secondary-color: #a8a4e9;
            --background-color: #f8f9fa;
            --text-color: #2d3436;
            --border-radius: 12px;
            --box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--background-color);
            color: var(--text-color);
            line-height: 1.6;
            margin: 0;
            padding: 2rem;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.25rem 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--box-shadow);
        }

        .header-title {
            color: var(--primary-color);
            font-size: 2rem;
            margin: 0;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .assignment-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--box-shadow);
        }

        .assignment-header {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            color: var(--primary-color);
            font-size: 1.5rem;
            font-weight: 600;
        }

        .submission {
            background: var(--background-color);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .submission:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

                 .submission-info {
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 2rem;
            flex-wrap: wrap;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-color);
            white-space: nowrap;
        }

        .info-item i {
            color: var(--primary-color);
            font-size: 1.1rem;
        }

        .file-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            padding: 0.5rem 1rem;
            background: white;
            border-radius: var(--border-radius);
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .file-link:hover {
            background: var(--secondary-color);
            color: white;
        }

        .feedback-form {
            margin-top: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-color);
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.2s ease;
            font-family: inherit;
        }

                 textarea.form-control {
            min-height: 80px;
            resize: vertical;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px var(--secondary-color);
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius);
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.2s ease;
            border: none;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--secondary-color);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            margin-top: 2rem;
            transition: color 0.2s ease;
        }

        .back-link:hover {
            color: var(--secondary-color);
        }

        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-success {
            background-color: #d1fae5;
            color: #065f46;
        }

        .alert-error {
            background-color: #fee2e2;
            color: #991b1b;
        }

        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }

            .assignment-section {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-section">
            <h1 class="header-title">
                <i class="bi bi-check-square"></i>
                Review Submissions
            </h1>
        </div>

        <?php if (isset($message)): ?>
            <div class="alert <?php echo strpos($message, 'successfully') !== false ? 'alert-success' : 'alert-error'; ?>">
                <i class="bi <?php echo strpos($message, 'successfully') !== false ? 'bi-check-circle' : 'bi-exclamation-triangle'; ?>"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($assignments)): ?>
            <div class="assignment-section">
                <p>No assignments found.</p>
            </div>
        <?php else: ?>
            <?php foreach ($assignments as $assignment): ?>
                <div class="assignment-section">
                    <div class="assignment-header">
                        <i class="bi bi-file-text"></i>
                        <?= htmlspecialchars($assignment['Co_ClassName']) ?> - <?= htmlspecialchars($assignment['As_Title']) ?>
                    </div>

                    <?php if (empty($submissions_by_assignment[$assignment['As_id']])): ?>
                        <p>No submissions yet.</p>
                    <?php else: ?>
                        <?php foreach ($submissions_by_assignment[$assignment['As_id']] as $submission): ?>
                            <div class="submission">
                                <div class="submission-info">
                                    <div class="info-item">
                                        <i class="bi bi-person"></i>
                                        <strong>Student:</strong> <?= htmlspecialchars($submission['student_username']) ?>
                                    </div>
                                    <div class="info-item">
                                        <i class="bi bi-calendar"></i>
                                        <?= date('M d, Y H:i', strtotime($submission['Sa_SubmittedAt'])) ?>
                                    </div>
                                    <?php if ($submission['Sa_Grade'] !== null): ?>
                                        <div class="info-item">
                                            <i class="bi bi-star-fill" style="color: #fbbf24;"></i>
                                            <strong>Grade:</strong> <?= htmlspecialchars($submission['Sa_Grade']) ?>/100
                                        </div>
                                    <?php else: ?>
                                        <div class="info-item">
                                            <i class="bi bi-exclamation-triangle" style="color: #f59e0b;"></i>
                                            <strong>Status:</strong> Not Graded
                                        </div>
                                    <?php endif; ?>
                                    <a href="<?= htmlspecialchars($submission['Sa_FileURL']) ?>" class="file-link" target="_blank">
                                        <i class="bi bi-file-earmark-pdf"></i>
                                        View PDF
                                    </a>
                                </div>

                                <form method="POST" action="review_submissions.php" class="feedback-form">
                                    <input type="hidden" name="submission_id" value="<?= $submission['Sa_id'] ?>">
                                    <div class="form-group">
                                        <label for="grade_<?= $submission['Sa_id'] ?>">Grade (0-100):</label>
                                        <input type="number" name="grade" id="grade_<?= $submission['Sa_id'] ?>" class="form-control" min="0" max="100" step="0.1" value="<?= htmlspecialchars($submission['Sa_Grade'] ?? '') ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="feedback_<?= $submission['Sa_id'] ?>">Feedback:</label>
                                        <textarea name="feedback" id="feedback_<?= $submission['Sa_id'] ?>" class="form-control" required><?= htmlspecialchars($submission['Sa_Feedback']) ?></textarea>
                                    </div>
                                    <button type="submit" name="submit_feedback" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i>
                                        Save Feedback & Grade
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <a href="./dashboards/instructor_dashboard.php" class="back-link">
            <i class="bi bi-arrow-left"></i>
            Back to Dashboard
        </a>
    </div>
</body>
</html>
