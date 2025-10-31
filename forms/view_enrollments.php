<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    header("Location: login.php");
    exit;
}

require_once 'dbconnection.php'; // Make sure this connects to your DB

$instructor_id = $_SESSION['user_id'];

// Fetch courses by this instructor
$courseQuery = $conn->prepare("
    SELECT Co_id, Co_ClassName 
    FROM courses 
    WHERE In_id = ?
");
$courseQuery->bind_param("i", $instructor_id);
$courseQuery->execute();
$courseResult = $courseQuery->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Enrollments</title>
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
        }

        .course-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--box-shadow);
        }

        .course-title {
            color: var(--primary-color);
            font-size: 1.5rem;
            margin: 0 0 1.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .student-item {
            background: var(--background-color);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .student-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .student-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }

        .student-info span {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .progress-container {
            background: white;
            padding: 1rem;
            border-radius: var(--border-radius);
        }

        .progress-bar {
            height: 8px;
            background-color: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
            margin: 0.5rem 0;
        }

        .progress-fill {
            height: 100%;
            background-color: var(--primary-color);
            border-radius: 4px;
            transition: width 0.3s ease;
        }

        .progress-details {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            color: #6c757d;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .progress-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .progress-complete {
            color: #2ecc71;
        }

        .progress-incomplete {
            color: #e74c3c;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background-color: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: var(--border-radius);
            margin-top: 2rem;
            transition: background-color 0.2s ease;
        }

        .back-link:hover {
            background-color: var(--secondary-color);
            color: white;
        }

        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
        }

        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }

            .student-info {
                flex-direction: column;
                align-items: flex-start;
            }

            .progress-details {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-section">
            <h1 class="header-title">View Enrollments</h1>
        </div>

        <?php while ($course = $courseResult->fetch_assoc()): ?>
            <div class="course-section">
                <h3 class="course-title">
                    <i class="bi bi-book"></i>
                    <?= htmlspecialchars($course['Co_ClassName']) ?>
                </h3>
                
                <?php
                $enrollmentQuery = $conn->prepare("
                    SELECT 
                        s.St_FirstName, 
                        s.St_LastName, 
                        s.St_Email, 
                        e.En_EnrolledAt,
                        COUNT(DISTINCT cm.Mat_id) as total_modules,
                        COUNT(DISTINCT qs.Mat_id) as completed_modules,
                        COUNT(DISTINCT a.As_id) as total_assignments,
                        COUNT(DISTINCT sa.As_id) as submitted_assignments
                    FROM enrollments e
                    JOIN students s ON e.St_id = s.St_id
                    LEFT JOIN course_materials cm ON e.Co_id = cm.Co_id
                    LEFT JOIN quiz_submissions qs ON e.Co_id = qs.Co_id AND qs.St_id = s.St_id
                    LEFT JOIN assignments a ON e.Co_id = a.Co_id
                    LEFT JOIN submitted_assignments sa ON a.As_id = sa.As_id AND sa.St_id = s.St_id
                    WHERE e.Co_id = ?
                    GROUP BY s.St_id, s.St_FirstName, s.St_LastName, s.St_Email, e.En_EnrolledAt
                ");
                $enrollmentQuery->bind_param("i", $course['Co_id']);
                $enrollmentQuery->execute();
                $enrollments = $enrollmentQuery->get_result();
                ?>

                <?php if ($enrollments->num_rows > 0): ?>
                    <?php while ($student = $enrollments->fetch_assoc()): ?>
                        <div class="student-item">
                            <div class="student-info">
                                <span>
                                    <i class="bi bi-person"></i>
                                    <?= htmlspecialchars($student['St_FirstName'] . " " . $student['St_LastName']) ?>
                                </span>
                                <span>
                                    <i class="bi bi-envelope"></i>
                                    <?= htmlspecialchars($student['St_Email']) ?>
                                </span>
                                <span>
                                    <i class="bi bi-calendar"></i>
                                    Enrolled: <?= date('M d, Y', strtotime($student['En_EnrolledAt'])) ?>
                                </span>
                            </div>
                            <div class="progress-container">
                                <?php 
                                $total_items = $student['total_modules'] + $student['total_assignments'];
                                $completed_items = $student['completed_modules'] + $student['submitted_assignments'];
                                $progress = $total_items > 0 ? ($completed_items / $total_items) * 100 : 0;
                                $progress = round($progress, 1);
                                ?>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?= $progress ?>%"></div>
                                </div>
                                <div class="progress-details">
                                    <div class="progress-item">
                                        <i class="bi bi-book"></i>
                                        <span>Modules:</span>
                                        <span class="<?= $student['completed_modules'] == $student['total_modules'] ? 'progress-complete' : 'progress-incomplete' ?>">
                                            <?= $student['completed_modules'] ?>/<?= $student['total_modules'] ?>
                                        </span>
                                    </div>
                                    <div class="progress-item">
                                        <i class="bi bi-file-text"></i>
                                        <span>Assignments:</span>
                                        <span class="<?= $student['submitted_assignments'] == $student['total_assignments'] ? 'progress-complete' : 'progress-incomplete' ?>">
                                            <?= $student['submitted_assignments'] ?>/<?= $student['total_assignments'] ?>
                                        </span>
                                    </div>
                                    <div class="progress-item">
                                        <i class="bi bi-graph-up"></i>
                                        <span>Overall Progress:</span>
                                        <span><?= $progress ?>%</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>No students enrolled yet.</p>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>

        <a href="./dashboards/instructor_dashboard.php" class="back-link">
            <i class="bi bi-arrow-left"></i>
            Back to Dashboard
        </a>
    </div>
</body>
</html>
