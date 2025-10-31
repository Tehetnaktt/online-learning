<?php
session_start();
require_once 'dbconnection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$submission_id = isset($_GET['submission_id']) ? intval($_GET['submission_id']) : 0;
$student_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT 
        es.Score, es.Total_Questions, es.Score_Percentage, es.Grade,
        c.Co_ClassName,
        e.Passing_Score
    FROM exam_submissions es
    JOIN courses c ON es.Co_id = c.Co_id
    JOIN exams e ON es.Exam_id = e.Exam_id
    WHERE es.Submission_id = ? AND es.St_id = ?
");
$stmt->bind_param("ii", $submission_id, $student_id);
$stmt->execute();
$result = $stmt->get_result();
$submission_data = $result->fetch_assoc();

if (!$submission_data) {
    die("Could not find your exam result.");
}

$is_pass = ($submission_data['Grade'] === 'Pass');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Exam Result</title>
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Poppins', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .result-container {
            max-width: 600px;
            width: 100%;
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        .result-icon {
            font-size: 5rem;
            padding: 2rem;
            border-radius: 50%;
            display: inline-block;
            margin-bottom: 1.5rem;
        }
        .result-icon.pass {
            background-color: #e6fffa;
            color: #10B981;
        }
        .result-icon.fail {
            background-color: #fff1f2;
            color: #EF4444;
        }
        .result-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        .result-title.pass { color: #10B981; }
        .result-title.fail { color: #EF4444; }
        .result-details {
            font-size: 1.1rem;
            color: #555;
            margin-bottom: 2rem;
        }
        .score-display {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 1.5rem 0;
            padding: 1rem;
            border-radius: 12px;
            background: #f8f9fa;
        }
        .btn-dashboard {
            background: #6C5CE7;
            color: white;
            padding: 0.8rem 2rem;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-block;
            margin-top: 1rem;
        }
        .btn-dashboard:hover {
            background: #5848c5;
        }
    </style>
</head>
<body>

<div class="result-container">
    <div class="result-icon <?= $is_pass ? 'pass' : 'fail' ?>">
        <i class="bi <?= $is_pass ? 'bi-check-circle-fill' : 'bi-x-circle-fill' ?>"></i>
    </div>
    <h1 class="result-title <?= $is_pass ? 'pass' : 'fail' ?>">
        You <?= $is_pass ? 'Passed' : 'Failed' ?>
    </h1>
    <p class="result-details">
        Here is your result for the "<?= htmlspecialchars($submission_data['Co_ClassName']) ?>" final exam.
    </p>

    <div class="score-display">
        Your Score: <strong><?= round($submission_data['Score_Percentage'], 2) ?>%</strong>
        (<?= $submission_data['Score'] ?> out of <?= $submission_data['Total_Questions'] ?> correct)
    </div>

    <p class="text-muted">Passing Score was: <?= $submission_data['Passing_Score'] ?>%</p>

    <a href="dashboards/student_dashboard.php" class="btn-dashboard">
        Back to Dashboard
    </a>
</div>

</body>
</html> 