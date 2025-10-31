<?php
session_start();
require_once 'dbconnection.php';

// Allow logged-in students, instructors, and admins
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['student', 'instructor', 'admin'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$message = "";

// Fetch user info based on role
if ($user_role === 'student') {
    $stmt = $conn->prepare("SELECT * FROM students WHERE St_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    // Set profile fields
    $profile_img = $user['St_ProfileImage'] ?? '';
    $name = $user['St_FirstName'] ?? '';
    $email = $user['St_Email'] ?? '';
    $id_val = $user['St_id'] ?? '';
} elseif ($user_role === 'instructor') {
    $stmt = $conn->prepare("SELECT * FROM instructors WHERE In_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    // Set profile fields for instructor
    $profile_img = ''; // Default empty for instructors
    $name = $user['In_FirstName'] ?? '';
    $email = $user['In_Email'] ?? '';
    $id_val = $user['In_id'] ?? '';
} else {
    // Admin profile
    $stmt = $conn->prepare("SELECT * FROM admins WHERE Ad_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    // Set profile fields for admin
    $profile_img = ''; // Default empty for admin
    $name = $user['firstname'] ?? '';
    $email = $user['email'] ?? '';
    $id_val = $user['Ad_id'] ?? '';
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = "";
    
    // Handle image upload
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/uploads/profile_images/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ext, $allowed)) {
            $new_filename = $user_role . '_' . $user_id . '_' . time() . '.' . $ext;
            $upload_path = $upload_dir . $new_filename;
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                $profile_img = 'uploads/profile_images/' . $new_filename;
                
                // Update profile image in database
                if ($user_role === 'student') {
                    $stmt = $conn->prepare("UPDATE students SET St_ProfileImage = ? WHERE St_id = ?");
                    $stmt->bind_param("si", $profile_img, $user_id);
                } elseif ($user_role === 'instructor') {
                    $stmt = $conn->prepare("UPDATE instructors SET In_Profile = ? WHERE In_id = ?");
                    $stmt->bind_param("si", $profile_img, $user_id);
                } else {
                    $stmt = $conn->prepare("UPDATE admins SET profile_image = ? WHERE Ad_id = ?");
                    $stmt->bind_param("si", $profile_img, $user_id);
                }
                
                if ($stmt->execute()) {
                    $message = "<span style='color:green;'>✅ Profile updated successfully!</span>";
                } else {
                    $message = "<span style='color:red;'>❌ Error updating profile: " . $stmt->error . "</span>";
                }
                $stmt->close();
            } else {
                $message = "<span style='color:red;'>❌ Failed to upload image.</span>";
            }
        } else {
            $message = "<span style='color:red;'>❌ Invalid image format.</span>";
        }
    }

    // Handle profile update
    if (isset($_POST['update_profile'])) {
        if ($user_role === 'admin') {
            $firstname = trim($_POST['firstname']);
            $lastname = trim($_POST['lastname']);
            $email = trim($_POST['email']);
            $phone = trim($_POST['phone']);
            $username = trim($_POST['username']);

            $stmt = $conn->prepare("UPDATE admins SET firstname = ?, lastname = ?, email = ?, phone = ?, username = ? WHERE Ad_id = ?");
            $stmt->bind_param("sssssi", $firstname, $lastname, $email, $phone, $username, $user_id);
            
            if ($stmt->execute()) {
                $message = "<span style='color:green;'>✅ Profile updated successfully!</span>";
                // Update session username
                $_SESSION['username'] = $username;
                // Refresh admin data
                $stmt = $conn->prepare("SELECT * FROM admins WHERE Ad_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                $name = $user['firstname'] ?? '';
                $email = $user['email'] ?? '';
            } else {
                $message = "<span style='color:red;'>❌ Error updating profile: " . $stmt->error . "</span>";
            }
            $stmt->close();
        } elseif ($user_role === 'student') {
            $firstname = trim($_POST['firstname']);
            $lastname = trim($_POST['lastname']);
            $email = trim($_POST['email']);
            $phone = trim($_POST['phone']);
            $username = trim($_POST['username']);

            $stmt = $conn->prepare("UPDATE students SET St_FirstName = ?, St_LastName = ?, St_Email = ?, St_PhoneNumber = ?, St_Username = ? WHERE St_id = ?");
            $stmt->bind_param("sssssi", $firstname, $lastname, $email, $phone, $username, $user_id);
            
            if ($stmt->execute()) {
                $message = "<span style='color:green;'>✅ Profile updated successfully!</span>";
                // Update session username
                $_SESSION['username'] = $username;
                // Refresh student data
                $stmt = $conn->prepare("SELECT * FROM students WHERE St_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                $name = ($user['St_FirstName'] ?? '') . ' ' . ($user['St_LastName'] ?? '');
                $email = $user['St_Email'] ?? '';
            } else {
                $message = "<span style='color:red;'>❌ Error updating profile: " . $stmt->error . "</span>";
            }
            $stmt->close();
        } elseif ($user_role === 'instructor') {
            $firstname = trim($_POST['firstname']);
            $lastname = trim($_POST['lastname']);
            $email = trim($_POST['email']);
            $phone = trim($_POST['phone']);
            $specialization = trim($_POST['specialization']);
            $username = trim($_POST['username']);

            $stmt = $conn->prepare("UPDATE instructors SET In_FirstName = ?, In_LastName = ?, In_Email = ?, In_PhoneNumber = ?, In_Specialization = ?, In_Username = ? WHERE In_id = ?");
            $stmt->bind_param("ssssssi", $firstname, $lastname, $email, $phone, $specialization, $username, $user_id);
            
            if ($stmt->execute()) {
                $message = "<span style='color:green;'>✅ Profile updated successfully!</span>";
                // Update session username
                $_SESSION['username'] = $username;
                // Refresh instructor data
                $stmt = $conn->prepare("SELECT * FROM instructors WHERE In_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                $name = ($user['In_FirstName'] ?? '') . ' ' . ($user['In_LastName'] ?? '');
                $email = $user['In_Email'] ?? '';
            } else {
                $message = "<span style='color:red;'>❌ Error updating profile: " . $stmt->error . "</span>";
            }
            $stmt->close();
        }
    }
}

// Handle review submission (students only)
if (isset($_POST['system_review']) && $user_role === 'student') {
    $review = trim($_POST['system_review']);
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 5;
    $stmt = $conn->prepare("INSERT INTO system_reviews (St_id, review_text, sr_rating, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param("isi", $user_id, $review, $rating);
    $message = "<span style='color:green;'>✅ Thank you for your review!</span>";
    $stmt->execute();
    $stmt->close();
}

// Fallbacks
$profile_img = !empty($profile_img) ? $profile_img : '../assets/img/download.jpg';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - <?= ucfirst($user_role) ?></title>
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 20px;
        }

        /* Profile Container */
        .profile-container {
            display: flex;
            gap: 2rem;
            margin-top: 1rem;
        }

        /* Left Side - Profile Info */
        .profile-info {
            flex: 1;
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .profile-title {
            color: #2c3e50;
            font-size: 1.8rem;
            margin-bottom: 2rem;
        }

        .profile-image-container {
            width: 200px;
            height: 200px;
            margin: 0 auto 2rem;
            position: relative;
            text-align: center;
        }

        .profile-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid #6C5CE7;
        }

        .info-list {
            text-align: center;
            margin-top: 2rem;
        }

        .info-item {
            margin-bottom: 1.5rem;
        }

        .info-row {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin-bottom: 1.5rem;
        }

        .info-col {
            flex: 1;
            max-width: 200px;
        }

        .info-label {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
        }

        .info-value {
            color: #2c3e50;
            font-weight: 600;
            font-size: 1.2rem;
        }

        /* Right Side - Edit Form */
        .edit-profile {
            flex: 1;
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 0.5rem;
            display: block;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #6C5CE7;
            box-shadow: 0 0 0 0.2rem rgba(108, 92, 231, 0.25);
        }

        .file-upload {
            display: block;
            width: 100%;
            padding: 1rem;
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .file-upload:hover {
            border-color: #6C5CE7;
            background: #f0f0ff;
        }

        .btn-update {
            background: #6C5CE7;
            color: white;
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .btn-update:hover {
            background: #5849c4;
            transform: translateY(-2px);
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="profile-container">
        <!-- Left Side - Profile Info -->
        <div class="profile-info">
            <h1 class="profile-title">My Profile</h1>
            <div class="profile-image-container">
                <img src="<?= htmlspecialchars($profile_img) ?>" class="profile-img" alt="Profile Image">
            </div>
            <div class="info-list">
                <div class="info-item">
                    <div class="info-value"><?= ucfirst($user_role) ?></div>
                </div>
                <div class="info-item">
                    <div class="info-value"><?= htmlspecialchars($name) ?></div>
                </div>
                <div class="info-row">
                    <div class="info-col">
                        <div class="info-label">Username</div>
                        <div class="info-value"><?= htmlspecialchars($_SESSION['username']) ?></div>
                    </div>
                    <div class="info-col">
                        <div class="info-label"><?= ucfirst($user_role) ?> ID</div>
                        <div class="info-value"><?= htmlspecialchars($id_val) ?></div>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-label">Email</div>
                    <div class="info-value"><?= htmlspecialchars($email) ?></div>
                </div>
            </div>
        </div>

        <!-- Right Side - Edit Form -->
        <div class="edit-profile">
            <h2 class="profile-title">Edit Profile</h2>
            <?php if ($message): ?>
                <div class="alert alert-info"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <?php if ($user_role === 'admin'): ?>
                    <div class="form-group">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">First Name</label>
                        <input type="text" class="form-control" name="firstname" value="<?php echo htmlspecialchars($user['firstname'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name</label>
                        <input type="text" class="form-control" name="lastname" value="<?php echo htmlspecialchars($user['lastname'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                <?php elseif ($user_role === 'student'): ?>
                    <div class="form-group">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" value="<?php echo htmlspecialchars($user['St_Username'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">First Name</label>
                        <input type="text" class="form-control" name="firstname" value="<?php echo htmlspecialchars($user['St_FirstName'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name</label>
                        <input type="text" class="form-control" name="lastname" value="<?php echo htmlspecialchars($user['St_LastName'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['St_Email'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['St_PhoneNumber'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Profile Image</label>
                        <input type="file" class="form-control" name="profile_image" accept="image/*">
                    </div>
                <?php elseif ($user_role === 'instructor'): ?>
                    <div class="form-group">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" value="<?php echo htmlspecialchars($user['In_Username'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">First Name</label>
                        <input type="text" class="form-control" name="firstname" value="<?php echo htmlspecialchars($user['In_FirstName'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name</label>
                        <input type="text" class="form-control" name="lastname" value="<?php echo htmlspecialchars($user['In_LastName'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['In_Email'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['In_PhoneNumber'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Specialization</label>
                        <input type="text" class="form-control" name="specialization" value="<?php echo htmlspecialchars($user['In_Specialization'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Profile Image</label>
                        <input type="file" class="form-control" name="profile_image" accept="image/*">
                    </div>
                <?php endif; ?>
                
                <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
            </form>
        </div>
    </div>

    <?php if ($user_role === 'student'): ?>
        <div class="profile-form mt-4" id="reviewForm" style="display:none;">
            <h3 class="mb-4">Add a Review</h3>
            <form method="post">
                <div class="form-group">
                    <label class="form-label">Your Review</label>
                    <textarea name="system_review" class="form-control" rows="4" required></textarea>
                </div>
                <button type="submit" class="btn-update">
                    <i class="bi bi-send"></i>
                    Submit Review
                </button>
                <button type="button" class="btn btn-link" id="cancelReviewBtn">Cancel</button>
            </form>
        </div>
        <script>
            document.getElementById('showReviewBtn').onclick = function() {
                document.getElementById('profileForm').style.display = 'none';
                document.getElementById('reviewForm').style.display = 'block';
            };
            document.getElementById('cancelReviewBtn').onclick = function() {
                document.getElementById('reviewForm').style.display = 'none';
                document.getElementById('profileForm').style.display = 'block';
            };
        </script>
    <?php endif; ?>
</body>
</html>
