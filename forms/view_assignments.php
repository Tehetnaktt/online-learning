<?php
session_start();
require_once 'dbconnection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['course_id'])) {
    echo "❌ Course ID not provided.";
    exit();
}

$course_id = $_GET['course_id'];

// Fetch assignments for this course
$stmt = $conn->prepare("
    SELECT As_id, As_Title, As_Instructions, As_FilePath, As_UploadedDate 
    FROM assignments 
    WHERE Co_id = ?
    ORDER BY As_UploadedDate DESC
");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$result = $stmt->get_result();
$assignments = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();


// Fetch course title
$course_title = "Unknown Course";
$course_stmt = $conn->prepare("SELECT Co_ClassName FROM courses WHERE Co_id = ?");
$course_stmt->bind_param("i", $course_id);
$course_stmt->execute();
$course_result = $course_stmt->get_result();
if ($row = $course_result->fetch_assoc()) {
    $course_title = $row['Co_ClassName'];
}
$course_stmt->close();

?>

<!DOCTYPE html>
<html>
<head>
    <title>View Assignments</title>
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
        .assignments-header {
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

        .course-name {
            color: #6C5CE7;
            font-weight: 600;
            margin-bottom: 0.3rem;
        }

        .header-illustration {
            width: 150px;
            height: 150px;
            object-fit: contain;
            margin-left: 2rem;
        }

        /* Assignment Cards */
        .assignments-container {
            display: grid;
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .assignment-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .assignment-card:hover {
            transform: translateY(-2px);
        }

        .assignment-title {
            color: #2c3e50;
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #6C5CE7;
        }

        .assignment-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #666;
        }

        .detail-item i {
            color: #6C5CE7;
            font-size: 1.1rem;
        }

        .assignment-instructions {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            color: #666;
        }

        .download-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: #6C5CE7;
            color: white;
            padding: 0.8rem 1.2rem;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .download-btn:hover {
            background: #5849c4;
            transform: translateY(-2px);
            color: white;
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
            margin-top: 2rem;
            transition: all 0.3s ease;
        }

        .back-link:hover {
            background: #2980b9;
            transform: translateY(-2px);
            color: white;
        }
    </style>
</head>
<body>
    <!-- Header Section -->
    <div class="assignments-header">
        <div class="header-content">
            <h1>Assignments</h1>
            <p class="course-name"><?= htmlspecialchars($course_title) ?></p>
        </div>
        <img src="assets/img/pic/illu5.jpg" alt="Assignments Illustration" class="header-illustration">
    </div>

    <?php if (count($assignments) === 0): ?>
        <div class="no-assignments">
        <p>No assignments uploaded yet.</p>
        </div>
    <?php else: ?>
        <div class="assignments-container">
            <?php foreach ($assignments as $assignment): ?>
                <div class="assignment-card">
                    <div class="assignment-title">
                        <?= htmlspecialchars($assignment['As_Title']) ?>
                    </div>
                    
                    <div class="assignment-details">
                        <div class="detail-item">
                            <i class="bi bi-clock"></i>
                            <span>Uploaded: <?= htmlspecialchars($assignment['As_UploadedDate']) ?></span>
                        </div>
                    </div>

                    <div class="assignment-instructions">
                        <i class="bi bi-info-circle"></i>
                        <?= nl2br(htmlspecialchars($assignment['As_Instructions'])) ?>
                    </div>

                    <?php if ($assignment['As_FilePath']): ?>
                        <a href="<?= htmlspecialchars($assignment['As_FilePath']) ?>" class="download-btn" target="_blank">
                            <i class="bi bi-download"></i>
                            Download PDF
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <a href="./dashboards/student_dashboard.php" class="back-link">
        <i class="bi bi-arrow-left"></i>
        Back to Dashboard
    </a>

</body>
</html>
