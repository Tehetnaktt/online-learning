<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}
require_once '../dbconnection.php';

$query = "
SELECT 
    s.St_FirstName,
    s.St_LastName,
    s.St_Username,
    c.Co_ClassName,
    a.As_Title,
    sa.Sa_SubmittedAt,
    sa.Sa_Grade,
    sa.Sa_Feedback,
    i.In_FirstName,
    i.In_LastName
FROM submitted_assignments sa
JOIN students s ON sa.St_id = s.St_id
JOIN assignments a ON sa.As_id = a.As_id
JOIN courses c ON a.Co_id = c.Co_id
JOIN instructors i ON c.In_id = i.In_id
ORDER BY sa.Sa_SubmittedAt DESC
";
$result = $conn->query($query);

// Function to get letter grade based on score
function getLetterGrade($score) {
    if ($score === null || $score === '') return 'Not Graded';
    $score = floatval($score);
    if ($score >= 90) return 'A';
    if ($score >= 80) return 'B';
    if ($score >= 70) return 'C';
    if ($score >= 60) return 'D';
    return 'F';
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Assignment Submissions</title>
    <link href="../../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6C5CE7;
            --secondary-color: #a29bfe;
            --success-color: #00b894;
            --warning-color: #fdcb6e;
            --danger-color: #d63031;
            --info-color: #0984e3;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            margin: 0;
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

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }

        .back-link:hover {
            color: var(--secondary-color);
        }

        .submissions-table {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin: 0;
        }

        th {
            background-color: #f8f9fa;
            color: #2d3436;
            font-weight: 600;
            padding: 1rem;
            text-align: left;
            border-bottom: 2px solid #e9ecef;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid #e9ecef;
            color: #2d3436;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background-color: #f8f9fa;
        }

        .grade-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .grade-A {
            background-color: rgba(0, 184, 148, 0.1);
            color: var(--success-color);
        }

        .grade-B {
            background-color: rgba(9, 132, 227, 0.1);
            color: var(--info-color);
        }

        .grade-C {
            background-color: rgba(253, 203, 110, 0.1);
            color: var(--warning-color);
        }

        .grade-D {
            background-color: rgba(253, 126, 20, 0.1);
            color: #fd7e14;
        }

        .grade-F {
            background-color: rgba(214, 48, 49, 0.1);
            color: var(--danger-color);
        }

        .not-graded {
            background-color: #f8f9fa;
            color: #6c757d;
        }

        .score {
            font-weight: 600;
            color: var(--primary-color);
        }

        .date {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .student-name {
            font-weight: 600;
            color: var(--primary-color);
        }

        .assignment-title {
            font-weight: 500;
            color: #2d3436;
        }

        .feedback {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }

            .page-header {
                padding: 1rem;
            }

            .submissions-table {
                padding: 1rem;
                overflow-x: auto;
            }

            table {
                min-width: 1000px;
            }
        }
    </style>
</head>
<body>
    <div class="page-header">
        <h2>
            <i class="bi bi-file-earmark-text"></i>
            Assignment Submissions
        </h2>
        <a href="javascript:void(0)" onclick="goBackToDashboard()" class="back-link">
            <i class="bi bi-arrow-left"></i>
            Back to Dashboard
        </a>
    </div>

    <div class="submissions-table">
        <table>
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Course</th>
                    <th>Assignment</th>
                    <th>Instructor</th>
                    <th>Submitted Date</th>
                    <th>Grade</th>
                    <th>Feedback</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): 
                    $letterGrade = $row['Sa_Grade'] ? getLetterGrade($row['Sa_Grade']) : 'Not Graded';
                    $gradeClass = $letterGrade !== 'Not Graded' ? 'grade-' . $letterGrade : 'not-graded';
                ?>
                <tr>
                    <td>
                        <div class="student-name"><?= htmlspecialchars($row['St_FirstName'] . ' ' . $row['St_LastName']) ?></div>
                        <div style="font-size: 0.8rem; color: #6c757d;">@<?= htmlspecialchars($row['St_Username']) ?></div>
                    </td>
                    <td><?= htmlspecialchars($row['Co_ClassName']) ?></td>
                    <td class="assignment-title"><?= htmlspecialchars($row['As_Title']) ?></td>
                    <td><?= htmlspecialchars($row['In_FirstName'] . ' ' . $row['In_LastName']) ?></td>
                    <td class="date"><?= $row['Sa_SubmittedAt'] ? date('M d, Y H:i', strtotime($row['Sa_SubmittedAt'])) : 'N/A' ?></td>
                    <td>
                        <span class="grade-badge <?= $gradeClass ?>">
                            <?= $row['Sa_Grade'] ? htmlspecialchars($row['Sa_Grade']) : 'Not Graded' ?>
                        </span>
                    </td>
                    <td class="feedback" title="<?= htmlspecialchars($row['Sa_Feedback'] ?? 'No feedback') ?>">
                        <?= htmlspecialchars($row['Sa_Feedback'] ?? 'No feedback') ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <script>
        function goBackToDashboard() {
            // Check if we're in an iframe
            if (window.parent && window.parent !== window) {
                // We're in an iframe, tell parent to show dashboard
                window.parent.postMessage('showDashboard', '*');
            } else {
                // We're not in an iframe, redirect normally
                window.location.href = '../admin_dashboard.php';
            }
        }
    </script>
</body>
</html>