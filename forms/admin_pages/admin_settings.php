<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../admin_login.php");
    exit;
}

require_once '../dbconnection.php';

// Handle footer content update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_footer'])) {
    $address = $_POST['address'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $facebook = $_POST['facebook'] ?? '';
    $twitter = $_POST['twitter'] ?? '';
    $instagram = $_POST['instagram'] ?? '';
    $linkedin = $_POST['linkedin'] ?? '';

    $sql = "UPDATE footer_settings SET 
            address = ?, 
            phone = ?, 
            email = ?, 
            facebook = ?, 
            twitter = ?, 
            instagram = ?, 
            linkedin = ? 
            WHERE id = 1";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssss", $address, $phone, $email, $facebook, $twitter, $instagram, $linkedin);
    
    if ($stmt->execute()) {
        $success_message = "Footer content updated successfully!";
    } else {
        $error_message = "Error updating footer content: " . $conn->error;
    }
    $stmt->close();
}

// Handle home page update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_home'])) {
    // Handle hero image upload
    $hero_image = $home_settings['hero_image'] ?? ''; // Keep existing image by default
    if (isset($_FILES['hero_image']) && $_FILES['hero_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../../uploads/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_extension = strtolower(pathinfo($_FILES['hero_image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array($file_extension, $allowed_extensions)) {
            $error_message = "Invalid file type. Only JPG, JPEG, PNG & GIF files are allowed.";
        } else {
            $new_filename = 'hero_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;

            if (move_uploaded_file($_FILES['hero_image']['tmp_name'], $upload_path)) {
                $hero_image = 'uploads/' . $new_filename;
            } else {
                $error_message = "Failed to upload hero image.";
            }
        }
    }

    // Handle about image upload
    $about_image = $home_settings['about_image'] ?? ''; // Keep existing image by default
    if (isset($_FILES['about_image']) && $_FILES['about_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../../uploads/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_extension = strtolower(pathinfo($_FILES['about_image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array($file_extension, $allowed_extensions)) {
            $error_message = "Invalid file type. Only JPG, JPEG, PNG & GIF files are allowed.";
        } else {
            $new_filename = 'about_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;

            if (move_uploaded_file($_FILES['about_image']['tmp_name'], $upload_path)) {
                $about_image = 'uploads/' . $new_filename;
            } else {
                $error_message = "Failed to upload about image.";
            }
        }
    }

    // Handle about points
    $about_points = [];
    if (!empty($_POST['about_points'])) {
        foreach ($_POST['about_points'] as $point) {
            if (!empty(trim($point))) {
                $about_points[] = trim($point);
            }
        }
    }
    $about_points_json = json_encode($about_points);

    // Handle category data
    $categories = $_POST['categories'] ?? [];
    $category_icons = $_POST['category_icons'] ?? [];
    $category_colors = $_POST['category_colors'] ?? [];
    $category_data = [];
    for ($i = 0; $i < count($categories); $i++) {
        if (!empty($categories[$i])) {
            $category_data[] = [
                'name' => $categories[$i],
                'icon' => $category_icons[$i] ?? 'bi-laptop',
                'color' => $category_colors[$i] ?? '#ffbb2c'
            ];
        }
    }
    $categories_json = json_encode($category_data);

    // Handle Why Us section data
    $why_us_icons = $_POST['why_us_icons'] ?? [];
    $why_us_titles = $_POST['why_us_titles'] ?? [];
    $why_us_descriptions = $_POST['why_us_descriptions'] ?? [];
    $why_us_data = [];
    for ($i = 0; $i < count($why_us_titles); $i++) {
        if (!empty($why_us_titles[$i])) {
            $why_us_data[] = [
                'icon' => $why_us_icons[$i] ?? 'bi-book',
                'title' => $why_us_titles[$i],
                'description' => $why_us_descriptions[$i]
            ];
        }
    }
    $why_us_json = json_encode($why_us_data);
    
    // First, check if the row exists
    $check_sql = "SELECT id FROM home_settings WHERE id = 1";
    $result = $conn->query($check_sql);
    
    // Prepare variables for binding
    $hero_title = $_POST['hero_title'] ?? '';
    $hero_text = $_POST['hero_text'] ?? '';
    $about_title = $_POST['about_title'] ?? '';
    $about_text = $_POST['about_text'] ?? '';
    $about_subtitle = $_POST['about_subtitle'] ?? '';

    if ($result->num_rows == 0) {
        $insert_sql = "INSERT INTO home_settings (id, hero_title, hero_text, hero_image, about_title, about_text, about_subtitle, about_points, categories, why_us, about_image) 
                      VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("sssssssssss", 
            $hero_title,
            $hero_text,
            $hero_image,
            $about_title,
            $about_text,
            $about_subtitle,
            $about_points_json,
            $categories_json,
            $why_us_json,
            $about_image
        );
    } else {
        $update_sql = "UPDATE home_settings SET 
                      hero_title = ?, 
                      hero_text = ?, 
                      hero_image = ?, 
                      about_title = ?, 
                      about_text = ?, 
                      about_subtitle = ?, 
                      about_points = ?, 
                      categories = ?, 
                      why_us = ?, 
                      about_image = ? 
                      WHERE id = 1";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("ssssssssss", 
            $hero_title,
            $hero_text,
            $hero_image,
            $about_title,
            $about_text,
            $about_subtitle,
            $about_points_json,
            $categories_json,
            $why_us_json,
            $about_image
        );
    }

    if ($stmt->execute()) {
        $success_message = "Home page settings updated successfully!";
        header("Location: " . $_SERVER['PHP_SELF'] . "?success=1");
        exit();
    } else {
        $error_message = "Error updating home page settings: " . $conn->error;
    }
    $stmt->close();
}

// Handle category update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_categories'])) {
    $categories = $_POST['categories'] ?? [];
    $category_icons = $_POST['category_icons'] ?? [];
    $category_colors = $_POST['category_colors'] ?? [];
    
    // Combine the data
    $category_data = [];
    for ($i = 0; $i < count($categories); $i++) {
        if (!empty($categories[$i])) {
            $category_data[] = [
                'name' => $categories[$i],
                'icon' => $category_icons[$i] ?? 'bi-laptop',
                'color' => $category_colors[$i] ?? '#ffbb2c'
            ];
        }
    }
    
    $categories_json = json_encode($category_data);
    
    // First, check if the row exists
    $check_sql = "SELECT id FROM home_settings WHERE id = 1";
    $result = $conn->query($check_sql);
    
    if ($result->num_rows == 0) {
        // If no row exists, insert one
        $insert_sql = "INSERT INTO home_settings (id, categories) VALUES (1, ?)";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("s", $categories_json);
    } else {
        // If row exists, update it
        $update_sql = "UPDATE home_settings SET categories = ? WHERE id = 1";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("s", $categories_json);
    }
    
    if ($stmt->execute()) {
        $success_message = "Categories updated successfully!";
    } else {
        $error_message = "Error updating categories: " . $conn->error;
    }
    $stmt->close();
}

// Handle Why Us section update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_why_us'])) {
    $why_us_icons = $_POST['why_us_icons'] ?? [];
    $why_us_titles = $_POST['why_us_titles'] ?? [];
    $why_us_descriptions = $_POST['why_us_descriptions'] ?? [];
    
    // Combine the data
    $why_us_data = [];
    for ($i = 0; $i < count($why_us_titles); $i++) {
        if (!empty($why_us_titles[$i])) {
            $why_us_data[] = [
                'icon' => $why_us_icons[$i] ?? 'bi-book',
                'title' => $why_us_titles[$i],
                'description' => $why_us_descriptions[$i]
            ];
        }
    }
    
    $why_us_json = json_encode($why_us_data);
    
    // First, check if the row exists
    $check_sql = "SELECT id FROM home_settings WHERE id = 1";
    $result = $conn->query($check_sql);
    
    if ($result->num_rows == 0) {
        // If no row exists, insert one
        $insert_sql = "INSERT INTO home_settings (id, why_us) VALUES (1, ?)";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("s", $why_us_json);
    } else {
        // If row exists, update it
        $update_sql = "UPDATE home_settings SET why_us = ? WHERE id = 1";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("s", $why_us_json);
    }
    
    if ($stmt->execute()) {
        $success_message = "Why Us section updated successfully!";
        // Refresh the page to show updated data
        header("Location: " . $_SERVER['PHP_SELF'] . "?success=1");
        exit();
    } else {
        $error_message = "Error updating Why Us section: " . $conn->error;
    }
    $stmt->close();
}

// Fetch current settings
$footer_settings = [];
$result = $conn->query("SELECT * FROM footer_settings WHERE id = 1");
if ($result && $result->num_rows > 0) {
    $footer_settings = $result->fetch_assoc();
}

$home_settings = [];
$result = $conn->query("SELECT * FROM home_settings WHERE id = 1");
if ($result && $result->num_rows > 0) {
    $home_settings = $result->fetch_assoc();
    if (!empty($home_settings['about_points'])) {
        $home_settings['about_points'] = json_decode($home_settings['about_points'], true);
    }
    if (!empty($home_settings['categories'])) {
        $home_settings['categories'] = json_decode($home_settings['categories'], true);
    }
    if (!empty($home_settings['why_us'])) {
        $home_settings['why_us'] = json_decode($home_settings['why_us'], true);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Settings</title>
    <link href="../../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f4f6fa;
        }
        .content-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(44,62,80,0.07);
            padding: 2rem;
            margin-top: 2rem;
        }
        .section-header {
            color: #6C5CE7;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .form-group label {
            color: #6C5CE7;
            font-weight: 500;
        }
        .form-control, input[type="color"] {
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        .btn-edit-custom {
            background-color: #6C5CE7 !important;
            color: #fff !important;
            border: none;
            border-radius: 8px;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            margin-top: 1.5rem;
        }
        .btn-edit-custom:hover, .btn-edit-custom:focus {
            background-color: #4a3fd1 !important;
            color: #fff !important;
        }
        .add-point, .add-category, .add-item {
            background: #6C5CE7;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 0.5rem 1.2rem;
            margin-top: 0.5rem;
            margin-bottom: 1rem;
        }
        .add-point:hover, .add-category:hover, .add-item:hover {
            background: #4a3fd1;
        }
        .remove-point, .remove-category, .remove-item {
            background: #d63031;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 0.3rem 1rem;
            margin-left: 0.5rem;
        }
        .remove-point:hover, .remove-category:hover, .remove-item:hover {
            background: #b71c1c;
        }
        .form-section {
            margin-bottom: 2.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #eee;
        }
        @media (max-width: 768px) {
            .content-card {
                padding: 1rem;
            }
            .section-header {
                font-size: 1.2rem;
            }
        }
        .settings-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            border: 1px solid transparent;
            border-bottom: none;
            margin-right: 5px;
            border-radius: 4px 4px 0 0;
        }
        .tab.active {
            background: #fff;
            border-color: #ddd;
            border-bottom-color: #fff;
            margin-bottom: -1px;
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="url"],
        .form-group textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .form-group textarea {
            min-height: 100px;
        }
        .btn-save {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-save:hover {
            background: #0056b3;
        }
        .alert {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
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
        .current-image {
            max-width: 200px;
            margin: 10px 0;
        }
        .about-points {
            margin-bottom: 10px;
        }
        .about-points input {
            margin-bottom: 5px;
        }
        .add-point {
            background: #28a745;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            margin-bottom: 10px;
        }
        .remove-point {
            background: #dc3545;
            color: white;
            border: none;
            padding: 2px 8px;
            border-radius: 4px;
            cursor: pointer;
            margin-left: 5px;
        }
        .category-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 10px;
        }
        .category-item input {
            margin-bottom: 10px;
        }
        .color-preview {
            width: 30px;
            height: 30px;
            border-radius: 4px;
            display: inline-block;
            vertical-align: middle;
            margin-left: 10px;
            border: 1px solid #ddd;
        }
        .icon-preview {
            font-size: 20px;
            margin-left: 10px;
            vertical-align: middle;
        }
        .add-category {
            background: #28a745;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            margin-bottom: 20px;
        }
        .remove-category {
            background: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            margin-left: 10px;
        }
        /* New styles for sub-tabs */
        .sub-tabs {
            display: flex;
            margin-top: 20px;
            margin-bottom: 20px;
            border-bottom: 1px solid #eee;
            padding-left: 10px;
        }
        .sub-tab {
            padding: 8px 15px;
            cursor: pointer;
            border: 1px solid transparent;
            border-bottom: none;
            margin-right: 5px;
            border-radius: 4px 4px 0 0;
            font-size: 0.9em;
            color: #555;
        }
        .sub-tab.active {
            background: #f0f0f0;
            border-color: #eee;
            border-bottom-color: #f0f0f0;
            font-weight: bold;
            color: #333;
        }
        .sub-tab-content {
            display: none;
            padding: 20px 0;
        }
        .sub-tab-content.active {
            display: block;
        }
        .content-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(44,62,80,0.07);
            padding: 2rem;
        }
        .btn-edit-custom {
            background-color: #6C5CE7 !important;
            color: #fff !important;
            border: none;
        }
        .btn-edit-custom:hover, .btn-edit-custom:focus {
            background-color: #4a3fd1 !important;
            color: #fff !important;
        }
    </style>
    <script>
        function showTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Remove active class from all tabs
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabName + '-content').classList.add('active');
            
            // Add active class to selected tab
            document.querySelector(`[onclick="showTab('${tabName}')"]`).classList.add('active');
        }

        function addAboutPoint() {
            const container = document.getElementById('about-points-container');
            const newPoint = document.createElement('div');
            newPoint.className = 'point-item';
            newPoint.innerHTML = `
                <input type="text" name="about_points[]" class="form-control">
                <button type="button" class="remove-point" onclick="this.parentElement.remove()">Remove</button>
            `;
            container.appendChild(newPoint);
        }

        function addCategory() {
            const container = document.getElementById('categories-container');
            const categoryDiv = document.createElement('div');
            categoryDiv.className = 'category-item';
            categoryDiv.innerHTML = `
                <div class="form-group">
                    <label>Category Name:</label>
                    <input type="text" name="categories[]" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Icon Class (Bootstrap Icons):</label>
                    <input type="text" name="category_icons[]" class="form-control" value="bi-laptop" required>
                    <small>Example: bi-laptop, bi-book, bi-people</small>
                </div>
                <div class="form-group">
                    <label>Color:</label>
                    <input type="color" name="category_colors[]" class="form-control" value="#ffbb2c" required>
                </div>
                <button type="button" class="remove-category" onclick="this.parentElement.remove()">Remove Category</button>
            `;
            container.appendChild(categoryDiv);
        }

        function updateColorPreview(input) {
            const preview = input.parentElement.querySelector('.color-preview');
            if (preview) {
                preview.style.backgroundColor = input.value;
            }
        }

        function updateIconPreview(input) {
            const preview = input.parentElement.querySelector('.icon-preview');
            if (preview) {
                preview.className = 'bi ' + input.value + ' icon-preview';
            }
        }

        function addWhyUsItem() {
            const container = document.getElementById('why-us-container');
            const newItem = document.createElement('div');
            newItem.className = 'why-us-item';
            newItem.innerHTML = `
                <div class="form-group">
                    <label>Icon Class (Bootstrap Icons):</label>
                    <input type="text" name="why_us_icons[]" class="form-control" value="bi-book" required onchange="updateIconPreview(this)">
                    <small>Example: bi-book, bi-people, bi-clock</small>
                    <i class="bi bi-book icon-preview"></i>
                </div>
                <div class="form-group">
                    <label>Title:</label>
                    <input type="text" name="why_us_titles[]" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Description:</label>
                    <textarea name="why_us_descriptions[]" class="form-control" required></textarea>
                </div>
                <button type="button" class="remove-item" onclick="this.parentElement.remove()">Remove Item</button>
            `;
            container.appendChild(newItem);
        }

        // New function for sub-tabs
        function showSubTab(tabName) {
            document.querySelectorAll('.sub-tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.querySelectorAll('.sub-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            document.getElementById(tabName + '-sub-content').classList.add('active');
            document.querySelector(`[onclick="showSubTab('${tabName}')"]`).classList.add('active');
        }

        // Initial display of sub-tab
        document.addEventListener('DOMContentLoaded', () => {
            // Only show sub-tab if home-content is active
            if (document.getElementById('home-content').classList.contains('active')) {
                showSubTab('home');
            }
        });
    </script>
</head>
<body>
    <div class="container py-4">
        <div class="content-card">
            <h2 class="mb-4 section-header">
                <i class="bi bi-gear-fill"></i> Edit Website Content
            </h2>
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?php echo $error_message; ?></div>
            <?php endif; ?>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-section mb-4">
                    <h4 class="mb-3 section-header"><i class="bi bi-link-45deg"></i> Footer Settings</h4>
                    <div class="form-group">
                        <label for="address">Address:</label>
                        <input type="text" id="address" name="address" class="form-control" value="<?php echo htmlspecialchars($footer_settings['address'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number:</label>
                        <input type="text" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($footer_settings['phone'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($footer_settings['email'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="facebook">Facebook URL:</label>
                        <input type="url" id="facebook" name="facebook" class="form-control" value="<?php echo htmlspecialchars($footer_settings['facebook'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="twitter">Twitter URL:</label>
                        <input type="url" id="twitter" name="twitter" class="form-control" value="<?php echo htmlspecialchars($footer_settings['twitter'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="instagram">Instagram URL:</label>
                        <input type="url" id="instagram" name="instagram" class="form-control" value="<?php echo htmlspecialchars($footer_settings['instagram'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="linkedin">LinkedIn URL:</label>
                        <input type="url" id="linkedin" name="linkedin" class="form-control" value="<?php echo htmlspecialchars($footer_settings['linkedin'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-section mb-4">
                    <h4 class="mb-3 section-header"><i class="bi bi-house-door-fill"></i> Home Page Settings</h4>
                    <div class="sub-tabs">
                        <div class="sub-tab active" onclick="showSubTab('home')">General</div>
                        <div class="sub-tab" onclick="showSubTab('categories')">Categories</div>
                        <div class="sub-tab" onclick="showSubTab('why-us')">Why Us</div>
                    </div>
                    <div id="home-sub-content" class="sub-tab-content active">
                        <h5 class="section-header"><i class="bi bi-image"></i> Hero Section</h5>
                        <div class="form-group">
                            <label>Hero Title:</label>
                            <input type="text" name="hero_title" class="form-control" value="<?= htmlspecialchars($home_settings['hero_title'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Hero Text:</label>
                            <textarea name="hero_text" class="form-control"><?= htmlspecialchars($home_settings['hero_text'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Hero Image:</label>
                            <?php if (!empty($home_settings['hero_image'])): ?>
                                <div class="current-image">
                                    <img src="../../<?= htmlspecialchars($home_settings['hero_image']) ?>" alt="Current Hero Image" style="max-width: 200px; margin: 10px 0;">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="hero_image" class="form-control" accept="image/*">
                            <small>Leave empty to keep current image</small>
                        </div>
                        <h5 class="section-header"><i class="bi bi-info-circle"></i> About Section</h5>
                        <div class="form-group">
                            <label>About Title:</label>
                            <input type="text" name="about_title" class="form-control" value="<?= htmlspecialchars($home_settings['about_title'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>About Text:</label>
                            <textarea name="about_text" class="form-control"><?= htmlspecialchars($home_settings['about_text'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>About Subtitle:</label>
                            <input type="text" name="about_subtitle" class="form-control" value="<?= htmlspecialchars($home_settings['about_subtitle'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>About Points:</label>
                            <div id="about-points-container">
                                <?php 
                                if (!empty($home_settings['about_points'])) {
                                    foreach ($home_settings['about_points'] as $point) {
                                        echo '<div class="point-item">
                                            <input type="text" name="about_points[]" class="form-control" value="' . htmlspecialchars($point) . '">
                                            <button type="button" class="remove-point" onclick="this.parentElement.remove()">Remove</button>
                                        </div>';
                                    }
                                }
                                ?>
                            </div>
                            <button type="button" class="add-point" onclick="addAboutPoint()"><i class="bi bi-plus-circle"></i> Add Point</button>
                        </div>
                        <div class="form-group">
                            <label>About Image:</label>
                            <?php if (!empty($home_settings['about_image'])): ?>
                                <div class="current-image">
                                    <img src="../../<?= htmlspecialchars($home_settings['about_image']) ?>" alt="Current About Image" style="max-width: 200px; margin: 10px 0;">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="about_image" class="form-control" accept="image/*">
                            <small>Leave empty to keep current image</small>
                        </div>
                    </div>
                    <div id="categories-sub-content" class="sub-tab-content">
                        <h5 class="section-header"><i class="bi bi-tags"></i> Categories Section</h5>
                        <div id="categories-container">
                            <?php 
                            if (!empty($home_settings['categories'])) {
                                foreach ($home_settings['categories'] as $category) {
                                    echo '<div class="category-item">
                                        <div class="form-group">
                                            <label>Category Name:</label>
                                            <input type="text" name="categories[]" class="form-control" value="' . htmlspecialchars($category['name']) . '">
                                        </div>
                                        <div class="form-group">
                                            <label>Icon Class (Bootstrap Icons):</label>
                                            <input type="text" name="category_icons[]" class="form-control" value="' . htmlspecialchars($category['icon']) . '" onchange="updateIconPreview(this)">
                                            <small>Example: bi-laptop, bi-book, bi-people</small>
                                            <i class="bi ' . htmlspecialchars($category['icon']) . ' icon-preview"></i>
                                        </div>
                                        <div class="form-group">
                                            <label>Color:</label>
                                            <input type="color" name="category_colors[]" class="form-control" value="' . htmlspecialchars($category['color']) . '" onchange="updateColorPreview(this)">
                                            <div class="color-preview" style="background-color: ' . htmlspecialchars($category['color']) . '"></div>
                                        </div>
                                        <button type="button" class="remove-category" onclick="this.parentElement.remove()">Remove Category</button>
                                    </div>';
                                }
                            }
                            ?>
                        </div>
                        <button type="button" class="add-category" onclick="addCategory()"><i class="bi bi-plus-circle"></i> Add Category</button>
                    </div>
                    <div id="why-us-sub-content" class="sub-tab-content">
                        <h5 class="section-header"><i class="bi bi-star-fill"></i> Why Us Section</h5>
                        <div id="why-us-container">
                            <?php 
                            if (!empty($home_settings['why_us']) && is_array($home_settings['why_us'])) {
                                foreach ($home_settings['why_us'] as $index => $item) {
                                    echo '<div class="why-us-item">
                                        <div class="form-group">
                                            <label>Icon Class (Bootstrap Icons):</label>
                                            <input type="text" name="why_us_icons[]" class="form-control" value="' . htmlspecialchars($item['icon']) . '" onchange="updateIconPreview(this)">
                                            <small>Example: bi-book, bi-people, bi-clock</small>
                                            <i class="bi ' . htmlspecialchars($item['icon']) . ' icon-preview"></i>
                                        </div>
                                        <div class="form-group">
                                            <label>Title:</label>
                                            <input type="text" name="why_us_titles[]" class="form-control" value="' . htmlspecialchars($item['title']) . '">
                                        </div>
                                        <div class="form-group">
                                            <label>Description:</label>
                                            <textarea name="why_us_descriptions[]" class="form-control">' . htmlspecialchars($item['description']) . '</textarea>
                                        </div>
                                        <button type="button" class="remove-item" onclick="this.parentElement.remove()">Remove Item</button>
                                    </div>';
                                }
                            }
                            ?>
                        </div>
                        <button type="button" class="add-item" onclick="addWhyUsItem()"><i class="bi bi-plus-circle"></i> Add Why Us Item</button>
                    </div>
                </div>
                <button type="submit" name="update_home" class="btn btn-edit-custom">
                    <i class="bi bi-save"></i> Save Changes
                </button>
            </form>
        </div>
    </div>
</body>
</html> 