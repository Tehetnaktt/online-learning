<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

require_once '../dbconnection.php';

// Function to display star rating
function displayRating($rating) {
    $rating = intval($rating);
    $stars = '';
 for ($i = 1; $i <= 5; $i++) {
     if ($i <= $rating) {
            $stars .= '<i class="bi bi-star-fill text-warning"></i>';
     } else {
            $stars .= '<i class="bi bi-star text-warning"></i>';
     }
 }
    return $stars;
}

$sql = "SELECT sr.review_text, sr.created_at, s.St_Username, s.St_Email, sr.sr_rating
        FROM system_reviews sr
        JOIN students s ON sr.St_id = s.St_id
        ORDER BY sr.created_at DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Feedback</title>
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
            display: flex;
            align-items: center;
            gap: 0.75rem;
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

        .feedback-text {
            max-width: 400px;
            white-space: pre-wrap;
            word-break: break-word;
        }

        .rating-stars {
            display: flex;
            gap: 0.25rem;
        }

        .rating-stars i {
            font-size: 1.1rem;
        }

        .student-info {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .student-name {
            font-weight: 600;
            color: var(--dark-color);
        }

        .student-email {
            font-size: 0.85rem;
            color: var(--secondary-color);
        }

        .date-badge {
            background-color: #f8f9fc;
            color: var(--secondary-color);
            padding: 0.5rem 1rem;
            border-radius: 50rem;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .no-feedback {
            text-align: center;
            padding: 3rem;
            color: var(--secondary-color);
            font-size: 1.1rem;
        }

        .no-feedback i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--secondary-color);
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

            .feedback-text {
                max-width: 200px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">
                <i class="bi bi-chat-square-text-fill" style="color: var(--primary-color);"></i>
                Student Feedback
            </h1>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Feedback Overview</h2>
            </div>
            <div class="card-body p-0">
                <?php if ($result && $result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Feedback</th>
                                    <th>Rating</th>
                                    <th>Date Submitted</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="student-info">
                                                <span class="student-name">
                                                    <i class="bi bi-person-circle me-2" style="color: var(--primary-color);"></i>
                                                    <?= htmlspecialchars($row['St_Username']) ?>
                                                </span>
                                                <span class="student-email">
                                                    <i class="bi bi-envelope me-2"></i>
                                                    <?= htmlspecialchars($row['St_Email']) ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="feedback-text">
                                                <?= nl2br(htmlspecialchars($row['review_text'])) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="rating-stars">
                                                <?= displayRating($row['sr_rating']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="date-badge">
                                                <i class="bi bi-calendar3"></i>
                                                <?= date('M d, Y', strtotime($row['created_at'])) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="no-feedback">
                        <i class="bi bi-chat-square-text"></i>
                        <p>No feedback submitted yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
