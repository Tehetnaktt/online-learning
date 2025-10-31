<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../admin_login.php");
    exit;
}
require_once '../dbconnection.php';

// Fetch all payments with user and course info
$sql = "SELECT p.Pa_id, p.Pa_user_id, p.Pa_course_id, p.Pa_amount, p.Pa_method, p.Pa_status, p.Pa_date, 
               s.St_FirstName, s.St_LastName, c.Co_ClassName
        FROM payments p
        LEFT JOIN students s ON p.Pa_user_id = s.St_id
        LEFT JOIN courses c ON p.Pa_course_id = c.Co_id
        ORDER BY p.Pa_date DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payments - Admin</title>
    <link href="../../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f8f9fa;
        }
        .payments-container {
            max-width: 1100px;
            height: 100%;
            margin: 2rem auto;
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0,0,0,0.08);
            padding: 2rem 2.5rem;
        }
        .payments-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .payments-header h2 {
            color: #800080;
            margin: 0;
            font-weight: 700;
        }
        .table {
            background: #fff;
            border-radius: 10px;
            overflow: hidden;
        }
        .table th {
            background: #f3e6ff;
            color: #800080;
            font-weight: 600;
            border-bottom: 2px solid #d1aaff;
        }
        .table td {
            vertical-align: middle;
        }
        .status-badge {
            padding: 0.4em 1em;
            border-radius: 12px;
            font-size: 0.95em;
            font-weight: 500;
            display: inline-block;
        }
        .status-success {
            background: #e6ffed;
            color: #207544;
            border: 1px solid #b2f2c8;
        }
        .status-failed {
            background: #fff0f0;
            color: #b30000;
            border: 1px solid #ffb3b3;
        }
        .status-pending {
            background: #f3e6ff;
            color: #800080;
            border: 1px solid #d1aaff;
        }
        .bi {
            vertical-align: -.125em;
            margin-right: 4px;
        }
    </style>
</head>
<body>
<div class="payments-container">
    <div class="payments-header">
        <i class="bi bi-credit-card-2-front-fill" style="font-size:2rem;color:#800080;"></i>
        <h2>Payments</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Course</th>
                    <th>Amount (ETB)</th>
                    <th>Method</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['Pa_id']); ?></td>
                        <td>
                            <i class="bi bi-person-circle"></i>
                            <?php echo htmlspecialchars($row['St_FirstName'] . ' ' . $row['St_LastName']); ?>
                        </td>
                        <td>
                            <i class="bi bi-journal-bookmark"></i>
                            <?php echo htmlspecialchars($row['Co_ClassName']); ?>
                        </td>
                        <td><i class="bi bi-currency-exchange"></i> <?php echo number_format($row['Pa_amount'], 2); ?></td>
                        <td><i class="bi bi-wallet2"></i> <?php echo ucfirst(htmlspecialchars($row['Pa_method'])); ?></td>
                        <td>
                            <?php
                                $status = strtolower($row['Pa_status']);
                                $badgeClass = $status === 'success' ? 'status-success' : ($status === 'pending' ? 'status-pending' : 'status-failed');
                            ?>
                            <span class="status-badge <?php echo $badgeClass; ?>">
                                <?php echo ucfirst($status); ?>
                            </span>
                        </td>
                        <td><i class="bi bi-calendar-event"></i> <?php echo date('M d, Y H:i', strtotime($row['Pa_date'])); ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" class="text-center">No payments found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html> 