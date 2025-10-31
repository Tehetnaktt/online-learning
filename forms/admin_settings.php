<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}
require_once 'dbconnection.php';
$admin_id = $_SESSION['user_id'];
$result = $conn->query("SELECT * FROM admins WHERE Ad_id = $admin_id");
$admin = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head><title>Admin Settings</title></head>
<body>
<h2>⚙️ Admin Settings</h2>
<form action="update_admin_settings.php" method="POST">
    <label>Email:</label><br>
    <input type="email" name="email" value="<?= htmlspecialchars($admin['Ad_email']) ?>" required><br><br>
    <label>New Password:</label><br>
    <input type="password" name="password"><br><br>
    <input type="submit" value="Update">
</form>
<a href="admin_dashboard.php">⬅ Back to Dashboard</a>
</body>
</html>