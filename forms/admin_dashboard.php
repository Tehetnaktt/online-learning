<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

require_once './dbconnection.php';

$stats = ['students' => 0, 'courses' => 0, 'instructors' => 0];
try {
    $res = $conn->query("SELECT COUNT(*) as count FROM students");
    $stats['students'] = $res->fetch_assoc()['count'];

    $res = $conn->query("SELECT COUNT(*) as count FROM courses");
    $stats['courses'] = $res->fetch_assoc()['count'];

    $res = $conn->query("SELECT COUNT(*) as count FROM instructors");
    $stats['instructors'] = $res->fetch_assoc()['count'];
} catch (Exception $e) {
    error_log("Stats error: " . $e->getMessage());
}

$reviews = [];
try {
    $sql = "SELECT sr.id, sr.review_text, sr.created_at, s.St_FirstName
            FROM system_reviews sr
            JOIN students s ON sr.St_id = s.id
            ORDER BY sr.created_at DESC
            LIMIT 5";
    $result = $conn->query($sql);
    while ($row = $result->fetch_assoc()) {
        $reviews[] = $row;
    }
} catch (Exception $e) {
    error_log("Reviews error: " . $e->getMessage());
}

// Add this before the HTML to get the pending review count
$pending_count = 0;
$pending_result = $conn->query("SELECT COUNT(*) as cnt FROM courses WHERE Co_Status='Pending Review'");
if ($pending_result) {
    $row = $pending_result->fetch_assoc();
    $pending_count = $row['cnt'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/main.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 250px;
            --primary-color: #6C5CE7;
            --secondary-color: #a29bfe;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
            width: 100vw;
        }

        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            background: white;
            padding: 2rem 1rem;
            position: fixed;
            height: 100vh;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1050;
            transition: left 0.3s;
            left: 0;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }

        .close-sidebar {
            display: none;
            position: absolute;
            right: 0;
            top: 0;
            background: none;
            border: none;
            color: var(--primary-color);
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
            transition: all 0.3s ease;
            z-index: 1060;
        }

        .close-sidebar:hover {
            transform: scale(1.1);
            color: #4a3fd1;
        }

        .dark-theme .close-sidebar {
            color: #fff;
        }

        .dark-theme .close-sidebar:hover {
            color: var(--primary-color);
        }

        @media (max-width: 991.98px) {
            .close-sidebar {
                display: block;
            }
            .sidebar {
                left: -260px;
            }
            .sidebar.show {
                left: 0;
            }
            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 1rem;
                max-width: 100%;
            }
            .dashboard-container {
                width: 100%;
            }
            .content-frame {
                width: 100%;
                min-width: 100%;
            }
        }

        .sidebar-logo {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 2rem;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            flex-shrink: 0;
        }

        .sidebar-logo i {
            font-size: 1.75rem;
        }

        .sidebar nav {
            flex: 1;
            overflow-y: auto;
            padding-right: 0.5rem;
        }

        .sidebar nav::-webkit-scrollbar {
            width: 5px;
        }

        .sidebar nav::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .sidebar nav::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 10px;
        }

        .sidebar nav::-webkit-scrollbar-thumb:hover {
            background: #4a3fd1;
        }

        .dark-theme .sidebar nav::-webkit-scrollbar-track {
            background: #1a1a1a;
        }

        .dark-theme .sidebar nav::-webkit-scrollbar-thumb {
            background: var(--primary-color);
        }

        .nav-item {
            margin-bottom: 0.5rem;
        }

        .nav-link {
            color: #666;
            padding: 0.8rem 1rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            text-decoration: none;
            transition: all 0.3s;
        }

        .nav-link i {
            margin-right: 10px;
            font-size: 1.25rem;
            width: 24px;
            text-align: center;
            transition: transform 0.2s;
        }

        .nav-link:hover, .nav-link.active {
            background: var(--primary-color);
            color: white;
        }

        .nav-link:hover i {
            transform: scale(1.1);
        }

        /* Settings Dropdown Styles */
        .settings-dropdown {
            position: relative;
        }

        .settings-toggle {
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .settings-toggle i.bi-chevron-down {
            transition: transform 0.3s ease;
        }

        .settings-dropdown.active .settings-toggle i.bi-chevron-down {
            transform: rotate(180deg);
        }

        /* Toggle Switch Styles */
        .theme-toggle {
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
        }

        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 24px;
        }

        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked + .toggle-slider {
            background-color: var(--primary-color);
        }

        input:checked + .toggle-slider:before {
            transform: translateX(26px);
        }

        .dark-theme .toggle-slider {
            background-color: #4a4a4a;
        }

        .dark-theme .toggle-slider:before {
            background-color: #fff;
        }

        .settings-content {
            display: none;
            position: absolute;
            left: 0;
            top: 100%;
            background: white;
            width: 100%;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-radius: 8px;
            padding: 0.5rem 0;
            z-index: 1060;
            margin-top: 5px;
        }

        .settings-dropdown.active .settings-content {
            display: block;
        }

        .settings-link {
            padding: 0.8rem 1rem;
            display: flex;
            align-items: center;
            color: #666;
            text-decoration: none;
            transition: all 0.3s;
            white-space: nowrap;
        }

        .settings-link:hover {
            background: var(--primary-color);
            color: white;
        }

        .settings-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        @media (max-width: 991.98px) {
            .settings-content {
                position: static;
                box-shadow: none;
                background: transparent;
                padding-left: 2rem;
                margin-top: 0;
                width: auto;
            }
        }

        /* Dark Theme Styles */
        .dark-theme {
            background-color: #1a1a1a;
            color: #fff;
        }

        .dark-theme .sidebar {
            background: #2d2d2d;
        }

        .dark-theme .nav-link {
            color: #fff;
        }

        .dark-theme .settings-content {
            background: #2d2d2d;
        }

        .dark-theme .settings-link {
            color: #fff;
        }

        .dark-theme .settings-link:hover {
            background: var(--primary-color);
        }

        /* Main Content Styles */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 2rem;
            width: calc(100% - var(--sidebar-width));
            min-width: 0;
            max-width: none;
            overflow-x: hidden;
            position: relative;
        }

        /* Back to Home Button */
        .back-to-home {
            position: absolute;
            top: 1rem;
            right: 1rem;
            z-index: 1000;
            display: none;
        }

        .back-to-home.show {
            display: block;
        }

        .back-to-home .btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .back-to-home .btn:hover {
            background-color: #4a3fd1;
            transform: translateY(-2px);
        }

        .dark-theme .back-to-home .btn {
            background-color: #4a3fd1;
        }

        .dark-theme .back-to-home .btn:hover {
            background-color: #6C5CE7;
        }

        /* Welcome Section */
        .welcome-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: relative;
        }

        .welcome-text {
            flex: 1;
            margin-top: 2.5rem;
        }

        .welcome-text h1 {
            color: var(--primary-color);
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .welcome-text p {
            color: #666;
            font-size: 1.1rem;
        }

        .welcome-illustration {
            max-width: 200px;
            height: auto;
            margin-left: 2rem;
        }

        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card h3 {
            color: #666;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }

        .stat-card p {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-color);
            margin: 0;
        }

        /* Content Frame */
        .content-frame {
            background: white;
            border-radius: 15px;
            padding: 0;
            margin-top: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            height: calc(100vh - 100px);
            border: none;
            width: 100%;
            min-width: 100%;
            max-width: none;
            overflow-y: auto;
        }

        /* Dashboard-specific styles */
        .dashboard-only {
            display: none;
        }

        .dashboard-only.show {
            display: block;
        }

        /* Adjust main content padding when iframe is shown */
        .main-content.iframe-active {
            padding-top: 1rem;
            
        }

        /* Ensure iframe content is properly sized */
        .content-frame.active {
            margin-top: 50px;
            height: calc(100vh - 80px);
        }

        /* Top Navigation Styles */
        .top-nav {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            margin-bottom: 5px;
            height: 60px;
            background: var(--primary-color);
            display: flex;
            align-items: center;
            padding: 0 20px;
            z-index: 1000;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .sidebar-toggle {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            padding: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sidebar-toggle:hover {
            color: var(--secondary-color);
        }

        .user-info {
            margin-left: auto;
        }

        .logout-btn {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 6px 10px;
            border-radius: 4px;
            transition: all 0.3s ease;
            font-size: 14px;
            white-space: nowrap;
            margin-bottom: 5px;
        }

        .logout-btn:hover {
            color: var(--secondary-color);
            background: rgba(255, 255, 255, 0.1);
        }

        /* Adjust main content padding for top nav */
        .main-content {
            padding-top: 80px;
        }
    </style>
</head>
<body>
    <!-- Top Navigation -->
    <div class="top-nav">
        <button id="sidebarToggle" class="sidebar-toggle">
            <i class="bi bi-list"></i>
        </button>
        <div class="user-info">
    
            <a href="logout.php" class="logout-btn">
                <i class="bi bi-box-arrow-right"></i>
                Logout
            </a>
        </div>
    </div>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay"></div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebarMenu">
        <button class="close-sidebar" id="closeSidebar" onclick="toggleSidebar()">
            <i class="bi bi-x-lg"></i>
        </button>
        <div class="sidebar-logo">
            <i class="bi bi-mortarboard-fill me-2"></i>
            STAY EDU
        </div>
        <nav>
            <div class="nav-item">
                <a href="#" class="nav-link active" onclick="loadPage('')">
                    <i class="bi bi-house-door-fill"></i>
                    Dashboard
                </a>
            </div>
            <div class="nav-item">
                <a href="#" class="nav-link" onclick="loadPage('./admin_pages/add_new_admin.php')">
                    <i class="bi bi-person-badge-fill"></i>
                    Add New Admin
                </a>
            </div>
            <div class="nav-item">
                <a href="#" class="nav-link" onclick="loadPage('./admin_pages/admin_view_submissions.php')">
                    <i class="bi bi-file-earmark-check-fill"></i>
                    Submissions
                </a>
            </div>
            <div class="nav-item">
                <a href="#" class="nav-link" onclick="loadPage('./admin_pages/admin_view_messages.php')">
                    <i class="bi bi-envelope-fill"></i>
                    Messages
                </a>
            </div>
            <div class="nav-item">
                <a href="#" class="nav-link" onclick="loadPage('./admin_pages/admin_manage_instructors.php')">
                    <i class="bi bi-person-fill"></i>
                    Instructors
                </a>
            </div>
            <div class="nav-item">
                <a href="#" class="nav-link" onclick="loadPage('./admin_pages/admin_manage_students.php')">
                    <i class="bi bi-mortarboard-fill"></i>
                    Students
                </a>
            </div>
            <div class="nav-item">
                <a href="#" class="nav-link" onclick="loadPage('./admin_pages/admin_manage_courses.php')">
                    <i class="bi bi-journal-bookmark-fill"></i>
                    Courses
                    <?php if ($pending_count > 0): ?>
                        <span style="background:#a861da;color:white;font-size:0.85em;padding:2px 8px;border-radius:12px;margin-left:8px;vertical-align:middle;">+<?= $pending_count ?></span>
                    <?php endif; ?>
                </a>
            </div>
            <div class="nav-item">
                <a href="#" class="nav-link" onclick="loadPage('./admin_pages/admin_manage_certificates.php')">
                    <i class="bi bi-patch-check-fill"></i>
                    Certificates
                </a>
            </div>
            <div class="nav-item">
                <a href="#" class="nav-link" onclick="loadPage('./admin_pages/admin_settings.php')">
                    <i class="bi bi-gear-fill"></i>
                    Edit website contents
                </a>
            </div>
            <div class="nav-item">
                <a href="#" class="nav-link" onclick="loadPage('./admin_pages/students_feedback.php')">
                    <i class="bi bi-chat-left-text-fill"></i>
                    Feedback
                </a>
            </div>
            <div class="nav-item">
                <a href="#" class="nav-link" onclick="loadPage('./admin_pages/admin_payments.php')">
                    <i class="bi bi-credit-card-2-front-fill"></i>
                    Payments
                </a>
            </div>
            <div class="nav-item settings-dropdown">
                <a href="#" class="nav-link settings-toggle" onclick="toggleSettings(event)">
                    <div>
                        <i class="bi bi-gear-fill"></i>
                        Settings
                    </div>
                    <i class="bi bi-chevron-down"></i>
                </a>
                <div class="settings-content">
                    <a href="#" class="nav-link settings-link" onclick="navigateToEditProfile()">
                        <i class="bi bi-person-fill"></i>
                        Edit Profile
                    </a>
                    <a href="#" class="nav-link settings-link" onclick="navigateToChangePassword()">
                        <i class="bi bi-key-fill"></i>
                        Change Password
                    </a>
                    <div class="nav-link settings-link theme-toggle">
                        <div>
                            <i class="bi bi-moon-fill"></i>
                            Dark Mode
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" id="themeToggle" onchange="toggleTheme()">
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="nav-item">
                <a href="logout.php" class="nav-link">
                    <i class="bi bi-box-arrow-right"></i>
                    Logout
                </a>
            </div>
        </nav>
    </div>

    <div class="dashboard-container">
        <!-- Main Content -->
        <div class="main-content">
            <!-- Back to Home Button -->
            <div class="back-to-home" id="backToHome">
                <button class="btn" onclick="window.location.href='../index.php'">
                    <i class="bi bi-house-fill"></i>
                    Back to Home
                </button>
            </div>

            <!-- Dashboard-specific content -->
            <div id="dashboardContent" class="dashboard-only show">
                <!-- Welcome Section -->
                <div class="welcome-section">
                    <div class="welcome-text">
                        <h1>Welcome back, <?= htmlspecialchars($_SESSION['username']) ?>!</h1>
                        <p>Manage your learning platform</p>
                    </div>
                    <img src="../../assets/img/education635.logowik.com.webp" alt="Welcome" class="welcome-illustration">
                </div>

                <!-- Stats Section -->
                <div class="stats-container">
                    <div class="stat-card">
                        <h3>Total Students</h3>
                        <p><?= $stats['students'] ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Available Courses</h3>
                        <p><?= $stats['courses'] ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Active Instructors</h3>
                        <p><?= $stats['instructors'] ?></p>
                    </div>
                </div>
            </div>

            <!-- Dynamic Content -->
            <iframe id="content-frame" class="content-frame" src="" frameborder="0"></iframe>
        </div>
    </div>

    <script src="../../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
        // Function to load pages into the iframe
        function loadPage(page) {
            const contentFrame = document.getElementById('content-frame');
            const dashboardContent = document.getElementById('dashboardContent');
            const mainContent = document.querySelector('.main-content');
            const backToHome = document.getElementById('backToHome');
            
            // Update active state in navigation
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
            });
            event.target.closest('.nav-link').classList.add('active');

            // Hide sidebar on mobile when a link is clicked
            if (window.innerWidth <= 768) {
                document.getElementById('sidebarMenu').classList.remove('show');
                document.querySelector('.sidebar-overlay').style.display = 'none';
            }

            // Show/hide dashboard content based on page
            if (page === '') {
                dashboardContent.classList.add('show');
                contentFrame.style.display = 'none';
                mainContent.classList.remove('iframe-active');
                contentFrame.classList.remove('active');
                backToHome.classList.remove('show');
            } else {
                dashboardContent.classList.remove('show');
                contentFrame.style.display = 'block';
                contentFrame.src = page;
                mainContent.classList.add('iframe-active');
                contentFrame.classList.add('active');
                backToHome.classList.add('show');

                // Adjust iframe height after content loads
                contentFrame.onload = function() {
                    try {
                        // Try to get the content height
                        const height = contentFrame.contentWindow.document.body.scrollHeight;
                        if (height > 0) {
                            contentFrame.style.height = (height + 50) + 'px'; // Add some padding
                        }
                    } catch (e) {
                        console.log('Could not adjust iframe height:', e);
                    }
                };
            }
        }

        // Function to toggle sidebar
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebarMenu');
            const overlay = document.querySelector('.sidebar-overlay');
            
            sidebar.classList.remove('show');
            if (overlay) {
                overlay.style.display = 'none';
            }
        }

        // Add event listener for hamburger menu
        document.addEventListener('DOMContentLoaded', function() {
            const hamburgerBtn = document.getElementById('sidebarToggle');
            const closeSidebar = document.querySelector('.close-sidebar');
            const overlay = document.querySelector('.sidebar-overlay');

            if (hamburgerBtn) {
                hamburgerBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const sidebar = document.getElementById('sidebarMenu');
                    sidebar.classList.add('show');
                    if (overlay) {
                        overlay.style.display = 'block';
                    }
                });
            }
            if (closeSidebar) {
                closeSidebar.addEventListener('click', toggleSidebar);
            }
            if (overlay) {
                overlay.addEventListener('click', toggleSidebar);
            }
        });

        // Function to toggle settings dropdown
        function toggleSettings(event) {
            event.preventDefault();
            event.stopPropagation();
            const settingsDropdown = document.querySelector('.settings-dropdown');
            settingsDropdown.classList.toggle('active');
        }

        // Function to navigate to edit profile
        function navigateToEditProfile() {
            loadPage('./profile.php');
        }

        // Function to navigate to change password
        function navigateToChangePassword() {
            loadPage('./change_password.php');
        }

        // Function to toggle theme
        function toggleTheme() {
            document.body.classList.toggle('dark-theme');
            const isDarkMode = document.body.classList.contains('dark-theme');
            localStorage.setItem('darkMode', isDarkMode);
        }

        // Check for saved theme preference
        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('darkMode');
            const themeToggle = document.getElementById('themeToggle');
            
            if (savedTheme === 'true') {
                document.body.classList.add('dark-theme');
                themeToggle.checked = true;
            }

            // Close settings dropdown when clicking outside
            document.addEventListener('click', function(event) {
                const settingsDropdown = document.querySelector('.settings-dropdown');
                const settingsToggle = document.querySelector('.settings-toggle');
                
                if (settingsDropdown && !settingsDropdown.contains(event.target)) {
                    settingsDropdown.classList.remove('active');
                }
            });
        });
    </script>
</body>
</html>
