<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    header("Location: ../login.php");
    exit;
}

require_once '../dbconnection.php';

// Initialize stats array
$stats = ['courses' => 0, 'students' => 0, 'enrollments' => 0];

try {
    // Get total courses count for this instructor
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM courses WHERE In_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $stats['courses'] = $stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();

    // Get total students count (unique students enrolled in instructor's courses)
    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT e.St_id) as count 
        FROM enrollments e 
        JOIN courses c ON e.Co_id = c.Co_id 
        WHERE c.In_id = ?
    ");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $stats['students'] = $stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();

    // Get total enrollments count
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM enrollments e 
        JOIN courses c ON e.Co_id = c.Co_id 
        WHERE c.In_id = ?
    ");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $stats['enrollments'] = $stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();
} catch (Exception $e) {
    error_log("Stats error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Instructor Dashboard</title>
    <link href="../../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/main.css" rel="stylesheet">
    <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 250px;
            --primary-color: #6C5CE7;
            --secondary-color: #a29bfe;
        }

        /* Dark Theme Variables */
        .dark-theme {
            --bg-color: #1a1a1a;
            --text-color: #ffffff;
            --card-bg: #2d2d2d;
            --border-color: #404040;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
            transition: background-color 0.3s, color 0.3s;
        }

        .dark-theme body {
            background-color: var(--bg-color);
            color: var(--text-color);
        }

        .dark-theme .sidebar {
            background: var(--card-bg);
            border-right: 1px solid var(--border-color);
        }

        .dark-theme .nav-link {
            color: var(--text-color);
        }

        .dark-theme .nav-link:hover, 
        .dark-theme .nav-link.active {
            background: var(--primary-color);
            color: white;
        }

        .dark-theme .welcome-section,
        .dark-theme .stat-card,
        .dark-theme .content-frame {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
        }

        .dark-theme .welcome-text h1 {
            color: var(--primary-color);
        }

        .dark-theme .welcome-text p {
            color: var(--text-color);
        }

        .dark-theme .stat-card h3 {
            color: var(--text-color);
        }

        .dark-theme .settings-link {
            color: var(--text-color);
        }

        .dark-theme .top-nav {
            background: var(--card-bg);
            border-bottom: 1px solid var(--border-color);
        }

        .dark-theme .back-btn {
            background: var(--primary-color);
            color: white;
        }

        .dark-theme .back-btn:hover {
            background: var(--secondary-color);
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
            display: flex;
            flex-direction: column;
        }

        .sidebar.hide {
            left: -260px;
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.3);
            z-index: 1040;
        }

        .sidebar-overlay.active {
            display: block;
        }

        .hamburger {
            display: none;
            cursor: pointer;
            background: none;
            border: none;
            box-shadow: none;
            padding: 0;
            margin-right: 1rem;
            align-items: center;
        }

        .hamburger i {
            font-size: 2rem;
            color: var(--primary-color);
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

        .sidebar nav {
            flex: 1;
            overflow-y: auto;
            padding-right: 5px;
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
            background: var(--secondary-color);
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
            white-space: nowrap;
        }

        .nav-link i {
            margin-right: 10px;
            font-size: 1.2rem;
        }

        .nav-link:hover, .nav-link.active {
            background: var(--primary-color);
            color: white;
        }

        /* Settings Dropdown Styles */
        .settings-dropdown {
            position: relative;
        }

        .settings-content {
            display: none;
            padding-left: 1rem;
            margin-top: 0.5rem;
        }

        .settings-dropdown.active .settings-content {
            display: block;
        }

        .settings-link {
            color: #666;
            padding: 0.6rem 1rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 0.9rem;
        }

        .settings-link:hover {
            background: var(--primary-color);
            color: white;
        }

        .settings-link i {
            margin-right: 10px;
            font-size: 1rem;
        }

        .settings-toggle {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
        }

        .settings-toggle i.bi-chevron-down {
            transition: transform 0.3s;
        }

        .settings-dropdown.active .settings-toggle i.bi-chevron-down {
            transform: rotate(180deg);
        }

        /* Theme Toggle Switch */
        .theme-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
            margin-left: 10px;
        }

        .theme-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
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

        .slider:before {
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

        input:checked + .slider {
            background-color: var(--primary-color);
        }

        input:checked + .slider:before {
            transform: translateX(26px);
        }

        /* Main Content Styles */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 2rem;
            width: calc(100% - var(--sidebar-width));
            min-width: 0;
            max-width: none;
            overflow-x: hidden;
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
            display: none;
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

        .welcome-section {
            display: flex;
            flex-direction: row;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 2rem;
            padding: 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: relative;
        }

        .welcome-text {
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

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }

        .stat-card h3 {
            color: #666;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }

        .stat-card p {
            color: var(--primary-color);
            font-size: 2rem;
            font-weight: bold;
            margin: 0;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .feature-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .feature-card:hover {
            transform: translateY(-5px);
        }

        .feature-card a {
            text-decoration: none;
            color: #333;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .feature-card i {
            font-size: 1.5rem;
            color: var(--primary-color);
        }

        .feature-card h3 {
            margin: 0;
            font-size: 1.1rem;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .btn-add-course {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--primary-color);
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-add-course:hover {
            background: var(--secondary-color);
            color: white;
            transform: translateY(-2px);
        }

        .course-section {
            margin-top: 2rem;
        }

        .no-courses {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .no-courses p {
            color: #666;
            margin-bottom: 1.5rem;
        }

        .course-item {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .course-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1.5rem;
        }

        .course-info {
            flex: 1;
        }

        .course-title {
            color: var(--primary-color);
            margin: 0 0 0.5rem 0;
            font-size: 1.25rem;
        }

        .course-description {
            color: #666;
            margin: 0;
            font-size: 0.9rem;
        }

        .course-stats {
            display: flex;
            gap: 1.5rem;
        }

        .stat {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #666;
        }

        .stat i {
            color: var(--primary-color);
        }

        .course-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .action-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            text-decoration: none;
            color: #666;
            background: #f8f9fa;
            transition: all 0.3s;
        }

        .action-btn:hover {
            background: var(--primary-color);
            color: white;
        }

        .action-btn i {
            font-size: 1rem;
        }

        /* Back to Dashboard Button */
        .back-to-dashboard {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 999;
            display: none;
        }

        .back-to-dashboard.show {
            display: block;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--primary-color);
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            cursor: pointer;
            border: none;
        }

        .back-btn:hover {
            background: var(--secondary-color);
            color: white;
            transform: translateY(-2px);
        }

        .back-btn i {
            font-size: 16px;
        }

        /* Sidebar Close Button */
        .sidebar-close {
            display: none;
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            background: none;
            border: none;
            color: var(--primary-color);
            font-size: 1.25rem;
            cursor: pointer;
            padding: 0.25rem;
            z-index: 1060;
            transition: all 0.3s;
            line-height: 1;
        }

        .sidebar-close:hover {
            color: var(--secondary-color);
            transform: rotate(90deg);
        }

        @media (max-width: 991.98px) {
            .sidebar {
                left: -260px;
            }
            .sidebar.show {
                left: 0;
            }
            .main-content {
                margin-left: 0 !important;
                width: 100vw !important;
                padding: 1rem 0.5rem;
                max-width: 100vw;
            }
            .dashboard-container {
                width: 100vw;
            }
            .hamburger {
                display: inline-flex;
                position: absolute;
                top: 0.1rem;
                left: 1rem;
            }
            .back-to-dashboard {
                right: 20px;
            }
            .sidebar-close {
                display: block;
            }
        }

        @media (max-width: 767.98px) {
            .welcome-section {
                flex-direction: column;
                align-items: flex-start;
                padding: 1rem;
            }
            .welcome-text {
                margin-top: 2.5rem;
            }
            .welcome-illustration {
                margin-left: 0;
                margin-top: 1.5rem;
            }
            .stats-container {
                grid-template-columns: 1fr !important;
                gap: 1rem !important;
            }
            .feature-grid {
                grid-template-columns: 1fr !important;
                gap: 1rem !important;
            }
            .course-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            .course-stats {
                flex-direction: column;
                gap: 0.7rem;
                margin-top: 1rem;
            }
            .course-item {
                padding: 1rem;
            }
            .course-actions {
                flex-direction: column;
                gap: 0.7rem;
            }
            .action-btn {
                width: 100%;
                justify-content: center;
            }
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
            <a href="../logout.php" class="logout-btn">
                <i class="bi bi-box-arrow-right"></i>
                Logout
            </a>
        </div>
    </div>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay"></div>

        <!-- Sidebar -->
        <div class="sidebar" id="sidebarMenu">
        <button class="sidebar-close" onclick="toggleSidebar()">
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
                <a href="#" class="nav-link" onclick="loadPage('../upload_course_material.php')">
                    <i class="bi bi-upload"></i>
                        Upload Course
                    </a>
                </div>
                <div class="nav-item">
                <a href="#" class="nav-link" onclick="loadPage('../manage_courses.php')">
                    <i class="bi bi-gear"></i>
                    Manage Courses
                </a>
                </div>
                <div class="nav-item">
                <a href="#" class="nav-link" onclick="loadPage('../view_enrollments.php')">
                        <i class="bi bi-people"></i>
                    View Enrollments
                </a>
                </div>
                <div class="nav-item">
                <a href="#" class="nav-link" onclick="loadPage('../upload_assignment.php')">
                    <i class="bi bi-graph-up"></i>
                    Upload Assignment
                </a>
                </div>
                <div class="nav-item">
                <a href="#" class="nav-link" onclick="loadPage('../upload_exam.php')">
                    <i class="bi bi-chat-left-text"></i>
                    Upload Exam
                </a>
                </div>
                <div class="nav-item">
                <a href="#" class="nav-link" onclick="loadPage('../review_submissions.php')">
                        <i class="bi bi-check-circle"></i>
                    Review Submissions
                </a>
                </div>
                <div class="nav-item">
                <a href="#" class="nav-link" onclick="loadPage('../forum.php')">
                        <i class="bi bi-chat-dots"></i>
                    Course Forums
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
                        <a href="#" class="settings-link" onclick="loadPage('../../forms/profile.php')">
                            <i class="bi bi-person-fill"></i>
                            Edit Profile
                        </a>
                        <a href="#" class="settings-link" onclick="loadPage('../../forms/change_password.php')">
                            <i class="bi bi-key-fill"></i>
                            Change Password
                        </a>
                        <div class="settings-link" style="display: flex; align-items: center; justify-content: space-between;">
                            <div style="display: flex; align-items: center;">
                                <i class="bi bi-moon-fill"></i>
                                Dark Mode
                            </div>
                            <label class="theme-switch">
                                <input type="checkbox" id="themeToggle" onchange="toggleTheme()">
                                <span class="slider"></span>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="nav-item">
                <a href="../logout.php" class="nav-link">
                        <i class="bi bi-box-arrow-right"></i>
                        Logout
                    </a>
                </div>
            </nav>
        </div>

    <div class="dashboard-container">
        <!-- Back to Home Button -->
        <div id="backToDashboard" class="back-to-dashboard">
            <button class="back-btn" onclick="returnToHome()">
                <i class="bi bi-house-fill"></i>
                Back to Home
            </button>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Dashboard-specific content -->
            <div id="dashboardContent" class="dashboard-only show">
            <!-- Welcome Section -->
            <div class="welcome-section">
                <div class="welcome-text">
                    <h1>Welcome back, <?= htmlspecialchars($_SESSION['username']) ?>!</h1>
                        <p>Manage your courses and students</p>
                </div>
                <img src="../../assets/img/education635.logowik.com.webp" alt="Welcome" class="welcome-illustration">
            </div>

            <!-- Stats Section -->
            <div class="stats-container">
                <div class="stat-card">
                        <h3>Total Courses</h3>
                        <p><?= $stats['courses'] ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Students</h3>
                        <p><?= $stats['students'] ?></p>
                </div>
                <div class="stat-card">
                        <h3>Active Enrollments</h3>
                        <p><?= $stats['enrollments'] ?></p>
                </div>
            </div>
            </div>

            <!-- Dynamic Content -->
            <iframe id="content-frame" class="content-frame" src="" frameborder="0"></iframe>
        </div>
    </div>

    <script src="../../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
        // Function to return to home
        function returnToHome() {
            window.location.href = '../../index.php';
        }

        // Function to load pages into the iframe
        function loadPage(page) {
            const contentFrame = document.getElementById('content-frame');
            const dashboardContent = document.getElementById('dashboardContent');
            const mainContent = document.querySelector('.main-content');
            const backToDashboard = document.getElementById('backToDashboard');
            const sidebar = document.getElementById('sidebarMenu');
            const overlay = document.querySelector('.sidebar-overlay');
            
            // Update active state in navigation
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
            });
            
            // Hide sidebar on mobile when a link is clicked
            if (window.innerWidth <= 991.98) {
                sidebar.classList.remove('show');
                overlay.style.display = 'none';
            }
            
            // Show/hide dashboard content based on page
            if (page === '') {
                dashboardContent.classList.add('show');
                contentFrame.style.display = 'none';
                mainContent.classList.remove('iframe-active');
                contentFrame.classList.remove('active');
                backToDashboard.classList.remove('show');
            } else {
                dashboardContent.classList.remove('show');
                contentFrame.style.display = 'block';
                contentFrame.src = page;
                mainContent.classList.add('iframe-active');
                contentFrame.classList.add('active');
                backToDashboard.classList.add('show');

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
            
            sidebar.classList.toggle('show');
            if (sidebar.classList.contains('show')) {
                overlay.style.display = 'block';
            } else {
                overlay.style.display = 'none';
            }
        }

        // Add event listener for hamburger menu
        document.addEventListener('DOMContentLoaded', function() {
            const hamburgerBtn = document.getElementById('sidebarToggle');
            if (hamburgerBtn) {
                hamburgerBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    toggleSidebar();
        });
            }
        });

        // Close sidebar when clicking outside
        document.querySelector('.sidebar-overlay').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebarMenu');
            sidebar.classList.remove('show');
            this.style.display = 'none';
        });

        // Handle window resize
        window.addEventListener('resize', function() {
            const sidebar = document.getElementById('sidebarMenu');
            const overlay = document.querySelector('.sidebar-overlay');
            
            if (window.innerWidth > 768) {
                sidebar.classList.remove('show');
                overlay.style.display = 'none';
            }
        });

        // Function to toggle settings dropdown
        function toggleSettings(event) {
            event.preventDefault();
            const settingsDropdown = event.target.closest('.settings-dropdown');
            settingsDropdown.classList.toggle('active');
        }

        // Function to toggle theme
        function toggleTheme() {
            const body = document.body;
            const isDark = body.classList.toggle('dark-theme');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        }

        // Check for saved theme preference
        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('theme');
            const themeToggle = document.getElementById('themeToggle');
            
            if (savedTheme === 'dark') {
                document.body.classList.add('dark-theme');
                themeToggle.checked = true;
            }
        });
    </script>
</body>
</html>
