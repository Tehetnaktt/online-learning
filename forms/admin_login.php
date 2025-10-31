<?php
session_start();
require_once 'dbconnection.php';

$message = '';

// Get the referrer URL for the close button
$referrer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '../index.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM admins WHERE Ad_Username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($admin = $result->fetch_assoc()) {
        if (password_verify($password, $admin['Ad_Password'])) {
            $_SESSION['user_id'] = $admin['Ad_id'];
            $_SESSION['username'] = $admin['Ad_Username'];
            $_SESSION['role'] = 'admin';
            header("Location: admin_dashboard.php");
            exit();
        } else {
            $message = "❌ Invalid password.";
        }
    } else {
        $message = "❌ Admin not found.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>Admin Login | STAY</title>

    <!-- Favicons -->
    <link href="../assets/img/education635.logowik.com.webp" rel="icon">
    <link href="../assets/img/education635.logowik.com.webp" rel="apple-touch-icon">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,300;1,400;1,500;1,600;1,700;1,800&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Raleway:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">

    <!-- Vendor CSS Files -->
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/vendor/aos/aos.css" rel="stylesheet">
    <link href="../assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
    <link href="../assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">

    <!-- Template Main CSS File -->
    <link href="../assets/css/main.css" rel="stylesheet">

    <style>
        .error-message {
            color: #dc3545;
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            background-color: rgba(220, 53, 69, 0.1);
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container-fluid min-vh-100 d-flex align-items-center justify-content-center" style="background: #f8f9fa;">
        <div class="row w-100" style="max-width: 900px; min-height: 500px; box-shadow: 0 8px 32px rgba(60,60,120,0.08); border-radius: 24px; overflow: hidden; background: #fff;">
            <div class="col-md-6 d-none d-md-flex align-items-center justify-content-center p-0" style="background: #f6f6ff;">
                <img src="../assets/img/pic/illu1.jpg" alt="Admin sign in illustration" style="width: 100%; height: 100%; object-fit: cover; display: block;">
            </div>
            <div class="col-md-6 d-flex align-items-center justify-content-center p-4">
                <div class="w-100" style="max-width: 350px;">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2 class="fw-bold" style="font-size: 2.2rem; color: #23235b; margin: 0;">Admin Login</h2>
                        <a href="<?php echo htmlspecialchars($referrer); ?>" class="btn-close" style="text-decoration: none; color: #666; font-size: 1.5rem; line-height: 1;">&times;</a>
                    </div>
                    <?php if (!empty($message)) echo "<div class='error-message mb-3'>$message</div>"; ?>
            <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Enter your username" required>
                </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                        </div>
                        <button type="submit" class="btn w-100 mb-3" style="background: linear-gradient(90deg, #7f6fff 0%, #5f4fd6 100%); color: #fff; font-weight: 600; font-size: 1.1rem; border-radius: 8px; padding: 12px 0; box-shadow: 0 2px 8px rgba(127,111,255,0.08);">Sign in</button>
                    </form>
                    <div class="text-center mt-2">
                        <span style="color: #888; font-size: 0.97rem;">Back to <a href="<?php echo htmlspecialchars($referrer); ?>" style="color: #7f6fff; text-decoration: underline;">Home</a></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Vendor JS Files -->
    <script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/vendor/aos/aos.js"></script>
    <script src="../assets/vendor/glightbox/js/glightbox.min.js"></script>
    <script src="../assets/vendor/swiper/swiper-bundle.min.js"></script>

    <!-- Template Main JS File -->
    <script src="../assets/js/main.js"></script>
</body>
</html>
