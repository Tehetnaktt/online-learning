<?php
session_start();
require_once 'dbconnection.php'; 

$message = '';

// Get the referrer URL for the close button
$referrer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '../index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    if ($role === 'student') {
        $table = "students";
        $usernameField = "St_Username";
        $emailField = "St_Email";
        $passwordField = "St_Password";
        $idField = "St_id";
    } elseif ($role === 'instructor') {
        $table = "instructors";
        $usernameField = "In_Username";
        $emailField = "In_Email";
        $passwordField = "In_Password";
        $idField = "In_id";
    } else {
        $message = "Invalid role selected.";
    }

    if (empty($message)) {
        $stmt = $conn->prepare("SELECT * FROM $table WHERE $emailField = ? OR $usernameField = ? LIMIT 1");
        $stmt->bind_param("ss", $login, $login);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user[$passwordField])) {
                $_SESSION['user_id'] = $user[$idField];
                $_SESSION['username'] = $user[$usernameField];
                $_SESSION['role'] = $role;
                if (isset($_SESSION['redirect_after_login'])) {
                    $redirect = $_SESSION['redirect_after_login'];
                    unset($_SESSION['redirect_after_login']);
                    header("Location: $redirect");
                    exit();
                } else {
                    header("Location: ../index.php");
                    exit();
                }
            } else {
                $message = "❌ Incorrect password.";
            }
        } else {
            $message = "❌ User not found.";
        }
        $stmt->close();
    }

    $conn->close();
}


if (isset($_SESSION['user_id']) && isset($_SESSION['username']) && isset($_SESSION['role'])) {
    header("Location: dashboards/" . $_SESSION['role'] . "_dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>Login | STAY</title>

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
        .login-section {
            position: relative;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: url('../assets/img/istockphoto-1401178943-612x612.jpg') center/cover no-repeat;
        }

        .login-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(8px);
        }

        .login-container {
            position: relative;
            background: rgba(255, 255, 255, 0.95);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 0 30px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 450px;
            margin: 20px;
        }

        .login-container h2 {
            color: var(--primary-color);
            text-align: center;
            margin-bottom: 30px;
            font-family: var(--heading-font);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--heading-color);
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            outline: none;
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            background-color: var(--primary-color);
            color: green;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .btn-login:hover {
            background-color: var(--primary-color-dark);
        }

        .error-message {
            color: #dc3545;
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            background-color: rgba(220, 53, 69, 0.1);
            border-radius: 5px;
        }

        .close-btn {
            position: absolute;
            top: 15px;
            right: 15px;
            background: none;
            border: none;
            font-size: 24px;
            color: var(--primary-color);
            cursor: pointer;
            padding: 5px;
            line-height: 1;
            transition: color 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .close-btn:hover {
            color: var(--primary-color-dark);
        }
    </style>
</head>
<body>
    <div class="container-fluid min-vh-100 d-flex align-items-center justify-content-center" style="background: #f8f9fa;">
        <div class="row w-100" style="max-width: 900px; min-height: 500px; box-shadow: 0 8px 32px rgba(60,60,120,0.08); border-radius: 24px; overflow: hidden; background: #fff;">
            <div class="col-md-6 d-none d-md-flex align-items-center justify-content-center p-0" style="background: #f6f6ff;">
                <img src="../assets/img/pic/illu4.jpg" alt="Sign in illustration" style="width: 100%; height: 100%; object-fit: cover; display: block;">
            </div>
            <div class="col-md-6 d-flex align-items-center justify-content-center p-4">
                <div class="w-100" style="max-width: 350px;">
                    <h2 class="mb-4 fw-bold" style="font-size: 2.2rem; color: #23235b;">Sign in</h2>
                    <?php if (!empty($message)) echo "<div class='error-message mb-3'>$message</div>"; ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-control" required>
                                <option value="student">Student</option>
                                <option value="instructor">Instructor</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email or Username</label>
                            <input type="text" name="login" class="form-control" placeholder="Enter your email or username" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                        </div>
                        <button type="submit" class="btn w-100 mb-3" style="background: linear-gradient(90deg, #7f6fff 0%, #5f4fd6 100%); color: #fff; font-weight: 600; font-size: 1.1rem; border-radius: 8px; padding: 12px 0; box-shadow: 0 2px 8px rgba(127,111,255,0.08);">Sign in</button>
                    </form>
                    <div class="text-center mt-2">
                        <span style="color: #888; font-size: 0.97rem;">Don't have an account? <a href="register.php" style="color: #7f6fff; text-decoration: underline;">Sign up</a></span>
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
