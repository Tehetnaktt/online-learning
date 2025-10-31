<?php
require_once 'dbconnection.php';

$message = '';
$success = false;

if (isset($_POST['submit'])) {
    $fname = trim($_POST['firstname']);
    $lname = trim($_POST['lastname']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = password_hash(trim($_POST['password']), PASSWORD_BCRYPT);
    $phone = trim($_POST['phone']);
    $gender = $_POST['gender'];
    $created_at = date("Y-m-d H:i:s");

    $sql = "INSERT INTO students (St_FirstName, St_LastName, St_Email, St_Username, St_Password, St_PhoneNumber, St_Gender, St_CreatedDate)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $message = "SQL error: " . $conn->error;
    } else {
        $stmt->bind_param("ssssssss", $fname, $lname, $email, $username, $password, $phone, $gender, $created_at);

        if ($stmt->execute()) {
            $message = "✅ Registration successful!";
            $success = true;
        } else {
            $message = "❌ Error: " . $stmt->error;
        }
        $stmt->close();
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Status</title>
    <style>
        .popup {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.2);
            text-align: center;
            z-index: 1000;
        }
        .popup.success {
            border: 2px solid #28a745;
        }
        .popup.error {
            border: 2px solid #dc3545;
        }
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 999;
        }
    </style>
</head>
<body>
    <?php if (!empty($message)): ?>
    <div class="overlay"></div>
    <div class="popup <?php echo $success ? 'success' : 'error'; ?>">
        <h3><?php echo $message; ?></h3>
        <?php if ($success): ?>
            <p>Redirecting to login page...</p>
        <?php endif; ?>
    </div>
    <script>
        <?php if ($success): ?>
        setTimeout(function() {
            window.location.href = 'login.php';
        }, 2000);
        <?php endif; ?>
    </script>
    <?php endif; ?>
</body>
</html>
