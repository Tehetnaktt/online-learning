<?php
session_start();
require_once '../dbconnection.php';

// Optional: Check if user is admin (add your own logic here)
// if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
//     header('Location: ../../login.php');
//     exit();
// }

$sql = "SELECT * FROM contact_messages ORDER BY submitted_at DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - View Contact Messages</title>
    <link href="../../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f6fa;
        }
        .card {
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(44,62,80,0.07);
            border: none;
        }
        .table thead th {
            vertical-align: middle;
        }
        .table td, .table th {
            vertical-align: middle;
        }
        .table td {
            background: #fff;
        }
        .table th {
            background: #f8f9fa;
        }
        .header-icon {
            color: #6C5CE7;
            font-size: 2rem;
            vertical-align: middle;
            margin-right: 10px;
        }
        .desc {
            color: #888;
            font-size: 1rem;
            margin-bottom: 1.5rem;
        }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-11">
            <div class="card p-4">
                <h2 class="mb-1"><i class="bi bi-envelope-paper-fill header-icon"></i>Contact Messages</h2>
                <div class="desc mb-3">All queries submitted via the website contact form are listed below. Click an email to reply directly.</div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col"><i class="bi bi-person-fill"></i> Name</th>
                                <th scope="col"><i class="bi bi-envelope-fill"></i> Email</th>
                                <th scope="col"><i class="bi bi-chat-left-text"></i> Subject</th>
                                <th scope="col"><i class="bi bi-card-text"></i> Message</th>
                                <th scope="col"><i class="bi bi-clock-history"></i> Submitted</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['id']); ?></td>
                                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                                    <td><a href="mailto:<?php echo htmlspecialchars($row['email']); ?>" class="text-decoration-none"><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($row['email']); ?></a></td>
                                    <td><strong><?php echo htmlspecialchars($row['subject']); ?></strong></td>
                                    <td style="max-width: 300px; white-space: pre-line;"><?php echo nl2br(htmlspecialchars($row['message'])); ?></td>
                                    <td><span class="badge bg-light text-dark"><?php echo htmlspecialchars($row['submitted_at']); ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center">No messages found.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html> 