<?php
session_start();
require_once '../dbconnection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ./login.php");
    exit();
}

$student_id = $_SESSION['user_id'];

// Fetch enrolled courses with progress information
$stmt = $conn->prepare("
    SELECT 
        c.Co_id, 
        c.Co_ClassName, 
        c.Co_Description,
        COUNT(DISTINCT cm.Mat_id) as total_modules,
        COUNT(DISTINCT qs.Mat_id) as completed_modules,
        COUNT(DISTINCT a.As_id) as total_assignments,
        COUNT(DISTINCT sa.As_id) as submitted_assignments
    FROM courses c 
    JOIN enrollments e ON c.Co_id = e.Co_id 
    LEFT JOIN course_materials cm ON c.Co_id = cm.Co_id
    LEFT JOIN quiz_submissions qs ON c.Co_id = qs.Co_id AND qs.St_id = e.St_id
    LEFT JOIN assignments a ON c.Co_id = a.Co_id
    LEFT JOIN submitted_assignments sa ON a.As_id = sa.As_id AND sa.St_id = e.St_id
    WHERE e.St_id = ?
    GROUP BY c.Co_id, c.Co_ClassName, c.Co_Description
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$courses = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Check which courses have a final exam with questions
$courses_with_exam = [];
$courses_exam_status = []; // Track exam status for each course
if (!empty($courses)) {
    $course_ids = array_column($courses, 'Co_id');
    $course_placeholders = implode(',', array_fill(0, count($course_ids), '?'));
    
    $exam_stmt = $conn->prepare("
        SELECT DISTINCT e.Co_id
        FROM exams e
        JOIN exam_questions eq ON e.Exam_id = eq.Exam_id
        WHERE e.Co_id IN ($course_placeholders)
    ");
    
    // Dynamically bind parameters
    $types = str_repeat('i', count($course_ids));
    $exam_stmt->bind_param($types, ...$course_ids);
    $exam_stmt->execute();
    $exam_result = $exam_stmt->get_result();
    while($row = $exam_result->fetch_assoc()) {
        $courses_with_exam[] = $row['Co_id'];
    }
    $exam_stmt->close();
    
    // Check exam status for each course (if student has taken it)
    if (!empty($courses_with_exam)) {
        $exam_status_stmt = $conn->prepare("
            SELECT es.Co_id, es.Grade, es.Score_Percentage
            FROM exam_submissions es
            WHERE es.St_id = ? AND es.Co_id IN ($course_placeholders)
        ");
        $exam_status_stmt->bind_param("i" . $types, $student_id, ...$course_ids);
        $exam_status_stmt->execute();
        $status_result = $exam_status_stmt->get_result();
        while($row = $status_result->fetch_assoc()) {
            $courses_exam_status[$row['Co_id']] = [
                'grade' => $row['Grade'],
                'score' => $row['Score_Percentage']
            ];
        }
        $exam_status_stmt->close();
    }
}

// Fetch unseen feedback count for each course
$stmt = $conn->prepare("
    SELECT a.Co_id, COUNT(*) as unseen_count
    FROM submitted_assignments sa
    JOIN assignments a ON sa.As_id = a.As_id
    WHERE sa.St_id = ? 
    AND sa.Sa_Feedback_Seen = 0 
    AND sa.Sa_Feedback IS NOT NULL 
    AND sa.Sa_Feedback != ''
    GROUP BY a.Co_id
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$unseen_feedback = [];
while ($row = $result->fetch_assoc()) {
    $unseen_feedback[$row['Co_id']] = $row['unseen_count'];
}
$stmt->close();

// Fetch approved certificates for notification
$certificate_stmt = $conn->prepare("
    SELECT c.*, co.Co_ClassName, co.Co_id
    FROM certificates c
    JOIN courses co ON c.Co_id = co.Co_id
    WHERE c.St_id = ? AND c.Cert_Status = 'Approved'
    ORDER BY c.issue_date DESC
");
$certificate_stmt->bind_param("i", $student_id);
$certificate_stmt->execute();
$approved_certificates = $certificate_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$certificate_stmt->close();

// Function to check if student has approved certificate for a specific course
function hasApprovedCertificate($approved_certificates, $course_id) {
    foreach ($approved_certificates as $cert) {
        if ($cert['Co_id'] == $course_id) {
            return $cert;
        }
    }
    return false;
}

// --- Fetch all journals for this student ---
$journals = [];
$stmt = $conn->prepare("SELECT j.id, j.title, j.updated_at, j.content, j.course_id, j.material_id, c.Co_ClassName, cm.Mat_Module FROM journals j JOIN courses c ON j.course_id = c.Co_id JOIN course_materials cm ON j.material_id = cm.Mat_id WHERE j.student_id = ? ORDER BY j.updated_at DESC");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $journals[] = $row;
}
$stmt->close();

// Handle journal deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_journal_id'])) {
    $delete_id = intval($_POST['delete_journal_id']);
    $stmt = $conn->prepare("DELETE FROM journals WHERE id = ? AND student_id = ?");
    $stmt->bind_param("ii", $delete_id, $student_id);
    $stmt->execute();
    $stmt->close();
    // Optionally, add a success message
    echo '<script>window.location.reload();</script>';
    exit();
}

// Handle journal update (edit from modal)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['journal_action']) && $_POST['journal_action'] === 'save') {
    $title = trim($_POST['journal_title']);
    $content = trim($_POST['journal_content']);
    // Find the journal id by matching title, course_id, and material_id (or pass id as hidden input for more robust solution)
    if (isset($_POST['journal_id'])) {
        $journal_id = intval($_POST['journal_id']);
        if (!empty($title) && !empty($content)) {
            $stmt = $conn->prepare("UPDATE journals SET title=?, content=?, updated_at=NOW() WHERE id=? AND student_id=?");
            $stmt->bind_param("ssii", $title, $content, $journal_id, $student_id);
            $stmt->execute();
            $stmt->close();
            echo '<script>window.location.reload();</script>';
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Dashboard</title>
    <link href="../../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/main.css" rel="stylesheet">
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

        .dark-theme .settings-content {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
        }

        .dark-theme .course-details {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
        }

        .dark-theme .course-details-header {
            border-bottom: 1px solid var(--border-color);
        }

        .dark-theme .progress-details {
            background: var(--bg-color);
        }

        .dark-theme .progress-item {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
        }

        .dark-theme .progress-label {
            color: var(--text-color);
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
        @media (max-width: 991.98px) {
            .hamburger {
                display: inline-flex;
                position: static;
                margin-right: 1rem;
            }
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
        }

        .sidebar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 0;
            position: relative;
        }

        .sidebar-logo {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-color);
            text-align: center;
            width: 100%;
            padding: 0 1rem;
        }

        .close-sidebar {
            display: none;
            background: none;
            border: none;
            color: var(--primary-color);
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
            transition: all 0.3s ease;
            position: absolute;
            right: 0.5rem;
            top: -0.5rem;
            z-index: 1;
        }

        .close-sidebar:hover {
            color: var(--secondary-color);
            transform: scale(1.1);
        }

        @media (max-width: 991.98px) {
            .close-sidebar {
                display: block;
            }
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

        .settings-toggle {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .settings-content {
            display: none;
            padding: 0.5rem 0;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-top: 0.5rem;
        }

        .settings-dropdown.active .settings-content {
            display: block;
        }

        .settings-link {
            display: flex;
            align-items: center;
            padding: 0.8rem 1.5rem;
            color: #333;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .settings-link:hover {
            background: #f8f9fa;
            color: var(--primary-color);
        }

        .settings-link i {
            margin-right: 0.8rem;
            font-size: 1.1rem;
        }

        .theme-toggle {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.8rem 1.5rem;
        }

        .theme-toggle > div {
            display: flex;
            align-items: center;
        }

        .theme-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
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

        /* Dark theme styles */
        .dark-theme .settings-content {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
        }

        .dark-theme .settings-link {
            color: var(--text-color);
        }

        .dark-theme .settings-link:hover {
            background: var(--bg-color);
            color: var(--primary-color);
        }

        .dark-theme .slider {
            background-color: #666;
        }

        .dark-theme .slider:before {
            background-color: #fff;
        }

        /* Main Content Styles */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 2rem;
            width: calc(100% - var(--sidebar-width));
            min-width: 0;
        }

        .content-section {
            display: none;
        }

        .content-section.active {
            display: block;
        }

        /* Course Details Section */
        .course-details {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .course-details-header {
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 1rem;
            margin-bottom: 2rem;
        }

        .course-details-header h2 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .course-features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
        }

        .progress-details {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1.5rem;
            margin-top: 2rem;
        }

        .progress-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding: 0.5rem;
            background: white;
            border-radius: 8px;
        }

        .progress-label {
            color: #666;
            font-weight: 500;
        }

        .progress-value {
            font-weight: 600;
        }

        .progress-complete {
            color: #2ecc71;
        }

        .progress-incomplete {
            color: #e74c3c;
        }

        .btn-take-exam {
            background: #2ecc71;
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1rem;
            transition: all 0.3s;
        }

        .btn-take-exam:hover {
            background: #27ae60;
            transform: translateY(-2px);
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
        }

        .welcome-text {
            flex: 1;
        }

        .welcome-text h1 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .welcome-illustration {
            width: 200px;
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
        }

        .stat-card h3 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        /* Course List Styles */
        .course-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .btn-take-course {
            background: var(--primary-color);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-take-course:hover {
            background: var(--secondary-color);
            color: white;
        }

        /* Course Item Styles */
        .course-item {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s;
        }

        .course-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .course-header {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }

        .course-info {
            flex: 1;
        }

        .course-title {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .course-description {
            color: #666;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }

        .progress-container {
            width: 150px;
            margin-left: 1rem;
        }

        .progress-bar {
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--primary-color);
            border-radius: 4px;
        }

        .course-features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #dee2e6;
            display: none; /* Hide by default */
        }

        .course-features.show {
            display: grid;
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .btn-more-info {
            color: var(--primary-color);
            background: transparent;
            border: 1px solid var(--primary-color);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .btn-more-info:hover {
            background: var(--primary-color);
            color: white;
        }

        .btn-more-info i {
            transition: transform 0.3s;
        }

        .btn-more-info.active i {
            transform: rotate(180deg);
        }

        .feature-item {
            color: #666;
            text-decoration: none;
            padding: 0.8rem 1rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            transition: all 0.3s;
            white-space: nowrap;
            background: white;
            flex: 1;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .feature-item:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        .feature-item i {
            font-size: 1.1rem;
        }

        .notification-badge {
            background: #ff4757;
            color: white;
            padding: 0.2rem 0.5rem;
            border-radius: 10px;
            font-size: 0.8rem;
            margin-left: 0.5rem;
        }

        .star-rating {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            gap: 0.3rem;
            margin: 1rem 0;
        }

        .star-rating input {
            display: none;
        }

        .star-rating label {
            cursor: pointer;
            font-size: 1.5rem;
            color: #ddd;
            transition: color 0.2s ease;
        }

        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: #ffd700;
        }

        @media (max-width: 767.98px) {
            .course-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            .progress-container {
                width: 100%;
                margin-left: 0;
                margin-top: 1rem;
            }
            .course-item {
                padding: 1rem;
            }
            .course-features,
            .course-features.show,
            .course-features-grid {
                grid-template-columns: 1fr !important;
                gap: 0.5rem !important;
            }
            .feature-item {
                width: 100%;
                box-sizing: border-box;
                font-size: 1rem;
                padding: 0.7rem 0.7rem;
             }
            .btn-more-info {
                width: 100%;
                justify-content: center;
            }
        }

        /* Back to Home Button Styles */
        .back-to-dashboard {
            position: fixed;
            top: 1rem;
            right: 1rem;
            z-index: 1000;
            display: none;
        }

        .back-to-dashboard.show {
            display: block;
        }

        .back-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .back-btn:hover {
            background: var(--secondary-color);
        }

        .back-btn i {
            font-size: 1.2rem;
        }

        @media (max-width: 991.98px) {
            .back-to-dashboard {
                right: 1rem;
            }
        }

        /* Content Frame Styles */
        .content-frame {
            display: none;
            width: 100%;
            border: none;
            transition: all 0.3s;
        }

        .content-frame.active {
            display: block;
        }

        .main-content.iframe-active {
            padding: 4rem 2rem 2rem;
        }

        /* Add these styles to your existing CSS */
        .star-rating {
            display: inline-flex;
            flex-direction: row-reverse;
            gap: 0.3rem;
            --stroke: #666;
            --fill: #ffc73a;
        }

        .star-rating input {
            appearance: unset;
            -webkit-appearance: none;
            -moz-appearance: unset;
            width: 1.5em;
            height: 1.5em;
            overflow: hidden;
            position: relative;
            cursor: pointer;
        }

        .star-rating input::before {
            content: "★";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            font-size: 1.5em;
            color: var(--stroke);
            transition: color 0.2s ease;
        }

        .star-rating input:checked::before,
        .star-rating input:hover::before,
        .star-rating input:hover ~ input::before {
            color: var(--fill);
        }

        .feedback-form {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .feedback-form .form-group {
            margin-bottom: 1.5rem;
        }

        .feedback-form label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #333;
        }

        .feedback-form textarea {
            width: 100%;
            padding: 1rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            resize: vertical;
            transition: border-color 0.3s ease;
        }

        .feedback-form textarea:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 2px rgba(108, 92, 231, 0.1);
        }

        .feedback-form .btn-primary {
            background: var(--primary-color);
            color: white;
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .feedback-form .btn-primary:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }

        /* Dark theme styles for the review form */
        .dark-theme .feedback-form {
            background: var(--card-bg);
        }

        .dark-theme .feedback-form label {
            color: var(--text-color);
        }

        .dark-theme .feedback-form textarea {
            background: var(--bg-color);
            border-color: var(--border-color);
            color: var(--text-color);
        }

        .dark-theme .feedback-form textarea:focus {
            border-color: var(--primary-color);
        }

        .dark-theme .star-rating input::before {
            color: #666;
        }

        .dark-theme .star-rating input:checked::before,
        .dark-theme .star-rating input:hover::before,
        .dark-theme .star-rating input:hover ~ input::before {
            color: var(--fill);
        }

        /* Add these styles to your existing CSS */
        .sidebar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 0;
            position: relative;
        }

        .close-sidebar {
            display: none;
            background: none;
            border: none;
            color: var(--primary-color);
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
            transition: all 0.3s ease;
            position: absolute;
            right: -20px;
            top: -35px;
            z-index: 1;
        }

        .close-sidebar:hover {
            color: var(--secondary-color);
            transform: scale(1.1);
        }

        @media (max-width: 991.98px) {
            .close-sidebar {
                display: block;
            }
        }

        /* Dark theme styles for close button */
        .dark-theme .close-sidebar {
            color: var(--primary-color);
        }

        .dark-theme .close-sidebar:hover {
            color: var(--secondary-color);
        }
    </style>
</head>
<body>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <div class="dashboard-container">
        <!-- Back to Home Button -->
        <div id="backToDashboard" class="back-to-dashboard">
            <button class="back-btn" onclick="returnToHome()">
                <i class="bi bi-house-fill"></i>
                Back to Home
            </button>
        </div>

        <!-- Sidebar -->
        <div class="sidebar" id="sidebarMenu">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <i class="bi bi-mortarboard-fill me-2"></i>
                    STAY EDU
                </div>
                <button class="close-sidebar d-lg-none" onclick="closeSidebar()">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <nav>
                <div class="nav-item">
                    <a href="#" class="nav-link" onclick="showSection('dashboard')">
                        <i class="bi bi-speedometer2"></i>
                        Dashboard
                    </a>
                </div>
                <div class="nav-item">
                    <a href="#" class="nav-link" onclick="showSection('courses')">
                        <i class="bi bi-book"></i>
                        My Courses
                    </a>
                </div>
                <div class="nav-item">
                    <a href="#" class="nav-link" onclick="showSection('journals')">
                        <i class="bi bi-journal-text"></i>
                        My Notes
                    </a>
                </div>
                <div class="nav-item">
                    <a href="#" class="nav-link" onclick="showSection('review')">
                        <i class="bi bi-star"></i>
                        Write Review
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

        <!-- Main Content -->
        <div class="main-content position-relative">
            <button class="hamburger d-block d-lg-none" id="sidebarToggle" style="position: absolute; top: 0.1rem; left: 1rem; background: none; border: none; box-shadow: none; padding: 0; margin: 0; display: inline-flex; align-items: center;">
                <i class="bi bi-list" style="font-size: 2rem; color: var(--primary-color);"></i>
            </button>

            <!-- Back to Dashboard Button -->
            <button id="backToDashboard" class="back-btn" onclick="showSection('dashboard')" style="display: none;">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </button>

            <!-- Content Frame -->
            <iframe id="content-frame" style="display: none; width: 100%; height: calc(100vh - 60px); border: none;"></iframe>

            <!-- Dashboard Content -->
            <div id="dashboardContent" class="show">
                <!-- Dashboard Section -->
                <div id="dashboard-section" class="content-section active">
                    <!-- Welcome Section -->
                    <div class="welcome-section position-relative">
                        <div class="welcome-text" style="margin-top: 0.5rem;">
                            <h1>Welcome back, <?= htmlspecialchars($_SESSION['username']) ?>!</h1>
                            <p>Track your progress and continue learning</p>
                        </div>
                        <img src="../../assets/img/education635.logowik.com.webp" alt="Welcome" class="welcome-illustration">
                    </div>

                    <!-- Certificate Notification Section -->
                    <?php if (!empty($approved_certificates)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 15px; margin-bottom: 2rem; border: none; background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-award-fill me-3" style="font-size: 2rem; color: #28a745;"></i>
                                <div class="flex-grow-1">
                                    <h5 class="alert-heading mb-2">
                                        <i class="bi bi-check-circle-fill me-2"></i>
                                        Congratulations! You have approved certificates!
                                    </h5>
                                    <p class="mb-3">You have successfully completed courses and earned certificates. Click below to download them.</p>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php foreach ($approved_certificates as $cert): ?>
                                            <a href="../download_my_certificate.php?course_id=<?= $cert['Co_id'] ?>" 
                                               class="btn btn-success btn-sm">
                                                <i class="bi bi-download me-1"></i>
                                                Download <?= htmlspecialchars($cert['Co_ClassName']) ?> Certificate
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Stats Section -->
                    <div class="stats-container">
                        <div class="stat-card">
                            <h3>Active Courses</h3>
                            <p><?= count($courses) ?></p>
                        </div>
                        <div class="stat-card">
                            <h3>Completed</h3>
                            <p><?= array_reduce($courses, function($carry, $course) {
                                $total_items = $course['total_modules'] + $course['total_assignments'];
                                $completed_items = $course['completed_modules'] + $course['submitted_assignments'];
                                return $carry + ($total_items > 0 && ($completed_items / $total_items) == 1 ? 1 : 0);
                            }, 0) ?></p>
                        </div>
                    </div>

                    <!-- Course Overview Section -->
                    <div class="section-header">
                        <h2>My Courses</h2>
                        <a href="../../courses.php" class="btn-take-course">
                            <i class="bi bi-plus-circle"></i> Take a Course
                        </a>
                    </div>

                    <div class="course-section">
                        <?php if (empty($courses)): ?>
                            <p>You haven't enrolled in any courses yet.</p>
                        <?php else: ?>
                            <?php foreach ($courses as $course): ?>
                                <div class="course-item">
                                    <div class="course-header">
                                        <div class="course-info">
                                            <a href="../course_materials_view.php?course_id=<?php echo $course['Co_id']; ?>" class="course-title">
                                                <?= htmlspecialchars($course['Co_ClassName']) ?>
                                            </a>
                                            <p class="course-description"><?= htmlspecialchars($course['Co_Description']) ?></p>
                                            <button class="btn-more-info" onclick="showCourseDetails('<?= $course['Co_id'] ?>')">
                                                <span>More Information</span>
                                                <i class="bi bi-chevron-right"></i>
                                            </button>
                                        </div>
                                        <div class="progress-container">
                                            <?php 
                                            $total_items = $course['total_modules'] + $course['total_assignments'];
                                            $completed_items = $course['completed_modules'] + $course['submitted_assignments'];
                                            $progress = $total_items > 0 ? ($completed_items / $total_items) * 100 : 0;
                                            $progress = round($progress, 1);
                                            ?>
                                            <div class="progress-bar">
                                                <div class="progress-fill" style="width: <?= $progress ?>%"></div>
                                            </div>
                                            <div class="progress-text">
                                                Progress: <?= $progress ?>%
                                            </div>
                                        </div>
                                    </div>

                                    <div id="features-<?= $course['Co_id'] ?>" class="course-features">
                                        <a href="../course_materials_view.php?course_id=<?= $course['Co_id'] ?>" class="feature-item">
                                            <i class="bi bi-book"></i>
                                            Course Materials
                                        </a>
                                        
                                        <a href="../view_assignments.php?course_id=<?= $course['Co_id'] ?>" class="feature-item">
                                            <i class="bi bi-pencil-square"></i>
                                            Assignments
                                        </a>
                                        
                                        <a href="../submit_work.php?course_id=<?= $course['Co_id'] ?>" class="feature-item">
                                            <i class="bi bi-upload"></i>
                                            Submit Work
                                        </a>
                                        
                                        <a href="../view_feedback.php?course_id=<?= $course['Co_id'] ?>" class="feature-item">
                                            <i class="bi bi-chat-dots"></i>
                                            View Feedback
                                            <?php if (isset($unseen_feedback[$course['Co_id']]) && $unseen_feedback[$course['Co_id']] > 0): ?>
                                                <span class="notification-badge"><?= $unseen_feedback[$course['Co_id']] ?></span>
                                            <?php endif; ?>
                                        </a>

                                        <a href="../forum.php?course_id=<?= $course['Co_id'] ?>" class="feature-item">
                                            <i class="bi bi-people"></i>
                                            Join Forum
                                        </a>
                                        
                                        <?php 
                                        $certificate = hasApprovedCertificate($approved_certificates, $course['Co_id']);
                                        if ($certificate): 
                                        ?>
                                            <a href="../download_my_certificate.php?course_id=<?= $course['Co_id'] ?>" class="feature-item" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white;">
                                                <i class="bi bi-award-fill"></i>
                                                Download Certificate
                                            </a>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (in_array($course['Co_id'], $courses_with_exam)): ?>
                                        <?php if (isset($courses_exam_status[$course['Co_id']])): ?>
                                            <!-- Student has taken the exam -->
                                            <?php if ($courses_exam_status[$course['Co_id']]['grade'] === 'Pass'): ?>
                                                <div class="alert alert-success mt-3 mb-0">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                    <strong>Completed the Exam</strong> - Score: <?= round($courses_exam_status[$course['Co_id']]['score'], 1) ?>%
                                                </div>
                                            <?php else: ?>
                                                <div class="alert alert-warning mt-3 mb-0">
                                                    <i class="bi bi-exclamation-triangle-fill"></i>
                                                    <strong>Failed the Exam</strong> - Score: <?= round($courses_exam_status[$course['Co_id']]['score'], 1) ?>%
                                                    <br><small>You can retake the exam by clicking below.</small>
                                                </div>
                                                <a href="../take_exam.php?course_id=<?= $course['Co_id'] ?>" class="btn btn-warning mt-2">
                                                    <i class="bi bi-arrow-clockwise"></i> Retake Exam
                                                </a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <!-- Student hasn't taken the exam yet -->
                                            <a href="../take_exam.php?course_id=<?= $course['Co_id'] ?>" class="btn btn-success mt-3">
                                                <i class="bi bi-pencil-square"></i> Take Final Exam
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Courses Section -->
                <div id="courses-section" class="content-section">
                    <div class="section-header">
                        <h2>My Courses</h2>
                    </div>
                    <?php foreach ($courses as $course): ?>
                        <div class="course-details" id="course-<?= $course['Co_id'] ?>">
                            <div class="course-details-header">
                                <h2><?= htmlspecialchars($course['Co_ClassName']) ?></h2>
                                <p><?= htmlspecialchars($course['Co_Description']) ?></p>
                            </div>

                            <div class="course-features-grid">
                                <a href="../course_materials_view.php?course_id=<?= $course['Co_id'] ?>" class="feature-item">
                                    <i class="bi bi-book"></i>
                                    Course Materials
                                </a>
                                
                                <a href="../view_assignments.php?course_id=<?= $course['Co_id'] ?>" class="feature-item">
                                    <i class="bi bi-pencil-square"></i>
                                    Assignments
                                </a>
                                
                                <a href="../submit_work.php?course_id=<?= $course['Co_id'] ?>" class="feature-item">
                                    <i class="bi bi-upload"></i>
                                    Submit Work
                                </a>
                                
                                <a href="../view_feedback.php?course_id=<?= $course['Co_id'] ?>" class="feature-item">
                                    <i class="bi bi-chat-dots"></i>
                                    View Feedback
                                    <?php if (isset($unseen_feedback[$course['Co_id']]) && $unseen_feedback[$course['Co_id']] > 0): ?>
                                        <span class="notification-badge"><?= $unseen_feedback[$course['Co_id']] ?></span>
                                    <?php endif; ?>
                                </a>

                                <a href="../forum.php?course_id=<?= $course['Co_id'] ?>" class="feature-item">
                                    <i class="bi bi-people"></i>
                                    Join Forum
                                </a>
                                
                                <?php 
                                $certificate = hasApprovedCertificate($approved_certificates, $course['Co_id']);
                                if ($certificate): 
                                ?>
                                    <a href="../download_my_certificate.php?course_id=<?= $course['Co_id'] ?>" class="feature-item" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white;">
                                        <i class="bi bi-award-fill"></i>
                                        Download Certificate
                                    </a>
                                <?php endif; ?>
                            </div>

                            <div class="progress-details">
                                <h3>Overall Progress</h3>
                                <?php 
                                $total_items = $course['total_modules'] + $course['total_assignments'];
                                $completed_items = $course['completed_modules'] + $course['submitted_assignments'];
                                $progress = $total_items > 0 ? ($completed_items / $total_items) * 100 : 0;
                                $progress = round($progress, 1);
                                ?>
                                <div class="progress-bar" style="margin: 1rem 0;">
                                    <div class="progress-fill" style="width: <?= $progress ?>%"></div>
                                </div>
                                <div class="progress-item">
                                    <span class="progress-label">Modules</span>
                                    <span class="progress-value <?= $course['completed_modules'] == $course['total_modules'] ? 'progress-complete' : 'progress-incomplete' ?>">
                                        <?= $course['completed_modules'] ?>/<?= $course['total_modules'] ?>
                                    </span>
                                </div>
                                <div class="progress-item">
                                    <span class="progress-label">Assignments</span>
                                    <span class="progress-value <?= $course['submitted_assignments'] == $course['total_assignments'] ? 'progress-complete' : 'progress-incomplete' ?>">
                                        <?= $course['submitted_assignments'] ?>/<?= $course['total_assignments'] ?>
                                    </span>
                                </div>
                                <?php if ($progress == 100): ?>
                                    <?php if (in_array($course['Co_id'], $courses_with_exam)): ?>
                                        <?php if (isset($courses_exam_status[$course['Co_id']])): ?>
                                            <!-- Student has taken the exam -->
                                            <?php if ($courses_exam_status[$course['Co_id']]['grade'] === 'Pass'): ?>
                                                <div class="alert alert-success mt-3 mb-0">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                    <strong>Completed the Exam</strong> - Score: <?= round($courses_exam_status[$course['Co_id']]['score'], 1) ?>%
                                                </div>
                                            <?php else: ?>
                                                <div class="alert alert-warning mt-3 mb-0">
                                                    <i class="bi bi-exclamation-triangle-fill"></i>
                                                    <strong>Failed the Exam</strong> - Score: <?= round($courses_exam_status[$course['Co_id']]['score'], 1) ?>%
                                                    <br><small>You can retake the exam by clicking below.</small>
                                                </div>
                                                <a href="../take_exam.php?course_id=<?= $course['Co_id'] ?>" class="btn btn-warning mt-2">
                                                    <i class="bi bi-arrow-clockwise"></i> Retake Exam
                                                </a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <!-- Student hasn't taken the exam yet -->
                                            <a href="../take_exam.php?course_id=<?= $course['Co_id'] ?>" class="btn btn-success mt-3">
                                                <i class="bi bi-pencil-square"></i> Take Final Exam
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Review Section -->
                <div id="review-section" class="content-section">
                    <div class="welcome-section">
                        <div class="welcome-text">
                            <h1>Write a Review</h1>
                            <p>Share your experience with our learning platform</p>
                        </div>
                        <img src="../../assets/img/education635.logowik.com.webp" alt="Review" class="welcome-illustration">
                    </div>

                    <div class="course-section">
                        <form method="POST" action="../profile.php" class="feedback-form">
                            <div class="form-group">
                                <label>Rating:</label>
                                <div class="star-rating">
                                    <input type="radio" id="star5" name="rating" value="5" required />
                                    <label for="star5" title="5 stars"><i class="bi bi-star-fill"></i></label>
                                    <input type="radio" id="star4" name="rating" value="4" />
                                    <label for="star4" title="4 stars"><i class="bi bi-star-fill"></i></label>
                                    <input type="radio" id="star3" name="rating" value="3" />
                                    <label for="star3" title="3 stars"><i class="bi bi-star-fill"></i></label>
                                    <input type="radio" id="star2" name="rating" value="2" />
                                    <label for="star2" title="2 stars"><i class="bi bi-star-fill"></i></label>
                                    <input type="radio" id="star1" name="rating" value="1" />
                                    <label for="star1" title="1 star"><i class="bi bi-star-fill"></i></label>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="system_review">Your Review:</label>
                                <textarea name="system_review" id="system_review" class="form-control" rows="6" required 
                                    placeholder="Share your thoughts about the platform, courses, and overall learning experience..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send"></i>
                                Submit Review
                            </button>
                        </form>
                    </div>
                </div>

                <!-- My Journals Section -->
                <div id="journals-section" class="content-section" style="display:none;">
                    <div class="container mt-5">
                        <h3 class="mb-3"><i class="bi bi-journal-text"></i> My notes </h3>
                        <?php if (empty($journals)): ?>
                            <div class="alert alert-info">You have not created any notes yet. Start taking notes in your course materials!</div>
                        <?php else: ?>
                            <div class="row g-4" style="display: flex; flex-wrap: wrap; gap: 1.5rem;">
                                <?php foreach ($journals as $j): ?>
                                    <div style="flex: 1 1 320px; min-width: 320px; max-width: 100%; display: flex;" data-note-id="<?= $j['id'] ?>">
                                        <div class="card shadow-sm h-100 w-100" style="border-radius: 16px; min-height: 180px;">
                                            <div class="card-body d-flex flex-column">
                                                <div class="d-flex align-items-center mb-2">
                                                    <i class="bi bi-journal-text me-2" style="font-size: 1.3rem; color: #6C5CE7;"></i>
                                                    <span class="fw-bold" style="font-size: 1.1rem; color: #6C5CE7;">
                                                        <?= htmlspecialchars($j['title']) ?>
                                                    </span>
                                                </div>
                                                <div class="mb-1 text-muted" style="font-size: 0.95rem;">
                                                    <i class="bi bi-book me-1"></i> <?= htmlspecialchars($j['Co_ClassName']) ?>
                                                    <span class="ms-2"><i class="bi bi-collection me-1"></i> <?= htmlspecialchars($j['Mat_Module']) ?></span>
                                                </div>
                                                <div class="mb-2 note-content-preview" style="font-size: 0.98rem; color: #444; min-height: 60px;">
                                                    <?= nl2br(htmlspecialchars(mb_strimwidth($j['content'], 0, 120, '...'))) ?>
                                                </div>
                                                <div class="mt-auto d-flex justify-content-between align-items-center">
                                                    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#viewJournalModal<?= $j['id'] ?>">
                                                        <i class="bi bi-eye"></i> View/Edit
                                                    </button>
                                                    <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteJournalModal<?= $j['id'] ?>">
                                                        <i class="bi bi-trash"></i> Delete
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Journal Modal -->
                                    <div class="modal fade" id="viewJournalModal<?= $j['id'] ?>" tabindex="-1" aria-labelledby="journalModalLabel<?= $j['id'] ?>" aria-hidden="true">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <form method="post" action="../course_materials_view.php?course_id=<?= $j['course_id'] ?>&module=<?= $j['material_id'] ?>" class="edit-note-form" data-note-id="<?= $j['id'] ?>">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="journalModalLabel<?= $j['id'] ?>">Note: <?= htmlspecialchars($j['title']) ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <input type="hidden" name="journal_action" value="save">
                                                        <input type="hidden" name="journal_title" value="<?= htmlspecialchars($j['title']) ?>">
                                                        <input type="hidden" name="journal_id" value="<?= $j['id'] ?>">
                                                        <input type="hidden" name="material_id" value="<?= $j['material_id'] ?>">
                                                        <input type="hidden" name="course_id" value="<?= $j['course_id'] ?>">
                                                        <div class="mb-3">
                                                            <label class="form-label">Content</label>
                                                            <textarea class="form-control" name="journal_content" rows="8" required><?= htmlspecialchars($j['content']) ?></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <a href="../course_materials_view.php?course_id=<?= $j['course_id'] ?>&module=<?= $j['material_id'] ?>" class="btn btn-secondary">Go to Material</a>
                                                        <button type="submit" class="btn btn-primary">Save Changes</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Delete Journal Modal -->
                                    <div class="modal fade" id="deleteJournalModal<?= $j['id'] ?>" tabindex="-1" aria-labelledby="deleteJournalLabel<?= $j['id'] ?>" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form method="post">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="deleteJournalLabel<?= $j['id'] ?>">Delete Note</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        Are you sure you want to delete the note <strong><?= htmlspecialchars($j['title']) ?></strong>?
                                                    </div>
                                                    <div class="modal-footer">
                                                        <input type="hidden" name="delete_journal_id" value="<?= $j['id'] ?>">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-danger">Delete</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
        function showSection(sectionId) {
            const sections = document.querySelectorAll('.content-section');
            const backToDashboard = document.getElementById('backToDashboard');
            const dashboardContent = document.getElementById('dashboardContent');
            const contentFrame = document.getElementById('content-frame');
            const sidebar = document.getElementById('sidebarMenu');
            const overlay = document.querySelector('.sidebar-overlay');
            
            // Hide all sections first
            sections.forEach(section => {
                section.style.display = 'none';
                section.classList.remove('active');
            });
            
            // Show the selected section
            const selectedSection = document.getElementById(sectionId + '-section');
            if (selectedSection) {
                selectedSection.style.display = 'block';
                selectedSection.classList.add('active');
            }
            
            // Show dashboard content and hide iframe
            if (dashboardContent) {
                dashboardContent.classList.add('show');
            }
            if (contentFrame) {
                contentFrame.style.display = 'none';
                contentFrame.classList.remove('active');
            }
            
            // Show back button for all sections except dashboard
            if (backToDashboard) {
                if (sectionId === 'dashboard') {
                    backToDashboard.classList.remove('show');
                } else {
                    backToDashboard.classList.add('show');
                }
            }

            // Update active state in navigation
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
            });
            const activeLink = document.querySelector(`.nav-link[onclick="showSection('${sectionId}')"]`);
            if (activeLink) {
                activeLink.classList.add('active');
            }

            // Hide sidebar on mobile when a section is clicked
            if (window.innerWidth <= 991.98) {
                if (sidebar) {
                    sidebar.classList.remove('show');
                }
                if (overlay) {
                    overlay.style.display = 'none';
                }
            }
        }

        function showCourseDetails(courseId) {
            showSection('courses');
            // Scroll to the specific course if needed
            const courseElement = document.getElementById('course-' + courseId);
            if (courseElement) {
                courseElement.scrollIntoView({ behavior: 'smooth' });
            }
        }

        // Hamburger menu toggle
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebarMenu = document.getElementById('sidebarMenu');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        sidebarToggle.addEventListener('click', function() {
            sidebarMenu.classList.toggle('show');
            sidebarOverlay.classList.toggle('active');
        });
        sidebarOverlay.addEventListener('click', function() {
            sidebarMenu.classList.remove('show');
            sidebarOverlay.classList.remove('active');
        });

        // Initialize the dashboard view
        document.addEventListener('DOMContentLoaded', function() {
            showSection('dashboard');
        });

        // Function to toggle settings dropdown
        function toggleSettings(event) {
            event.preventDefault();
            const settingsDropdown = document.querySelector('.settings-dropdown');
            settingsDropdown.classList.toggle('active');
        }

        // Function to toggle theme
        function toggleTheme() {
            document.body.classList.toggle('dark-theme');
            const isDark = document.body.classList.contains('dark-theme');
            localStorage.setItem('darkTheme', isDark);
        }

        // Check for saved theme preference
        document.addEventListener('DOMContentLoaded', function() {
            const darkTheme = localStorage.getItem('darkTheme') === 'true';
            if (darkTheme) {
                document.body.classList.add('dark-theme');
                document.getElementById('themeToggle').checked = true;
            }
        });

        // Function to return to home
        function returnToHome() {
            window.location.href = '../../index.php';
        }

        // Function to navigate to edit profile
        function navigateToEditProfile() {
            const dashboardContent = document.getElementById('dashboardContent');
            const backToDashboard = document.getElementById('backToDashboard');
            const contentFrame = document.getElementById('content-frame');
            const sidebar = document.getElementById('sidebarMenu');
            const overlay = document.querySelector('.sidebar-overlay');
            
            if (dashboardContent && backToDashboard && contentFrame) {
                // Hide dashboard content
                dashboardContent.classList.remove('show');
                
                // Show back button
                backToDashboard.classList.add('show');
                
                // Load edit profile page in iframe
                contentFrame.style.display = 'block';
                contentFrame.src = '../profile.php';
                contentFrame.classList.add('active');

                // Hide sidebar on mobile
                if (window.innerWidth <= 991.98) {
                    if (sidebar) {
                        sidebar.classList.remove('show');
                    }
                    if (overlay) {
                        overlay.style.display = 'none';
                    }
                }
            }
        }

        // Function to navigate to change password
        function navigateToChangePassword() {
            const dashboardContent = document.getElementById('dashboardContent');
            const backToDashboard = document.getElementById('backToDashboard');
            const contentFrame = document.getElementById('content-frame');
            const sidebar = document.getElementById('sidebarMenu');
            const overlay = document.querySelector('.sidebar-overlay');
            
            if (dashboardContent && backToDashboard && contentFrame) {
                // Hide dashboard content
                dashboardContent.classList.remove('show');
                
                // Show back button
                backToDashboard.classList.add('show');
                
                // Load change password page in iframe
                contentFrame.style.display = 'block';
                contentFrame.src = '../change_password.php';
                contentFrame.classList.add('active');

                // Hide sidebar on mobile
                if (window.innerWidth <= 991.98) {
                    if (sidebar) {
                        sidebar.classList.remove('show');
                    }
                    if (overlay) {
                        overlay.style.display = 'none';
                    }
                }
            }
        }

        // Close settings dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const settingsDropdown = document.querySelector('.settings-dropdown');
            const settingsToggle = document.querySelector('.settings-toggle');
            
            if (!settingsDropdown.contains(event.target) && !settingsToggle.contains(event.target)) {
                settingsDropdown.classList.remove('active');
            }
        });

        // Add this function to handle sidebar closing
        function closeSidebar() {
            const sidebar = document.getElementById('sidebarMenu');
            const overlay = document.querySelector('.sidebar-overlay');
            
            if (sidebar) {
                sidebar.classList.remove('show');
            }
            if (overlay) {
                overlay.style.display = 'none';
            }
        }

        // Update the existing toggleSidebar function to use the new closeSidebar function
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebarMenu');
            const overlay = document.querySelector('.sidebar-overlay');
            
            if (sidebar) {
                sidebar.classList.toggle('show');
            }
            if (overlay) {
                overlay.style.display = sidebar.classList.contains('show') ? 'block' : 'none';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Attach AJAX handler to all note edit modals
            document.querySelectorAll('.edit-note-form').forEach(function(form) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const modal = form.closest('.modal');
                    const formData = new FormData(form);
                    fetch(form.action, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => {
                        if (response.ok) {
                            // Update the note card content in place
                            const noteId = form.querySelector('input[name="journal_id"]').value;
                            const newContent = form.querySelector('textarea[name="journal_content"]').value;
                            // Update preview in card
                            const card = document.querySelector(`[data-note-id="${noteId}"] .note-content-preview`);
                            if (card) card.textContent = newContent.length > 120 ? newContent.substring(0, 120) + '...' : newContent;
                            // Close modal
                            const modalInstance = bootstrap.Modal.getInstance(modal);
                            if (modalInstance) modalInstance.hide();
                        } else {
                            alert('Failed to update note.');
                        }
                    })
                    .catch(() => alert('Failed to update note.'));
                });
            });
        });
    </script>
</body>
</html>
