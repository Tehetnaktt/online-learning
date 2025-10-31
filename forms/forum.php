<?php
require_once 'dbconnection.php';
session_start();
$role = $_SESSION['role'] ?? '';
$user_id = $_SESSION['user_id'] ?? 0;
$filter_course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
if ($role === 'student') {
    // Get course_ids the student is enrolled in
    $stmt = $conn->prepare("SELECT Co_id FROM enrollments WHERE St_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result_courses = $stmt->get_result();
    $course_ids = array();
    while ($row = $result_courses->fetch_assoc()) {
        $course_ids[] = $row['Co_id'];
    }
    $stmt->close();
    if (count($course_ids) > 0) {
        $in = implode(',', array_fill(0, count($course_ids), '?'));
        $types = str_repeat('i', count($course_ids));
        $sql = "SELECT forum_topics.*, students.St_FirstName, courses.Co_ClassName, instructors.In_FirstName FROM forum_topics JOIN students ON forum_topics.student_id = students.St_id JOIN courses ON forum_topics.course_id = courses.Co_id JOIN instructors ON courses.In_id = instructors.In_id WHERE forum_topics.course_id IN ($in)";
        if ($filter_course_id) {
            $sql .= " AND forum_topics.course_id = ?";
            $types .= 'i';
            $course_ids[] = $filter_course_id;
        }
        $sql .= " ORDER BY forum_topics.created_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$course_ids);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = new ArrayObject(); // No courses, no topics
    }
} elseif ($role === 'instructor') {
    // Get course_ids the instructor teaches
    $stmt = $conn->prepare("SELECT Co_id FROM courses WHERE In_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result_courses = $stmt->get_result();
    $course_ids = array();
    while ($row = $result_courses->fetch_assoc()) {
        $course_ids[] = $row['Co_id'];
    }
    $stmt->close();
    if (count($course_ids) > 0) {
        $in = implode(',', array_fill(0, count($course_ids), '?'));
        $types = str_repeat('i', count($course_ids));
        $sql = "SELECT forum_topics.*, students.St_FirstName, courses.Co_ClassName, instructors.In_FirstName FROM forum_topics JOIN students ON forum_topics.student_id = students.St_id JOIN courses ON forum_topics.course_id = courses.Co_id JOIN instructors ON courses.In_id = instructors.In_id WHERE forum_topics.course_id IN ($in)";
        if ($filter_course_id) {
            $sql .= " AND forum_topics.course_id = ?";
            $types .= 'i';
            $course_ids[] = $filter_course_id;
        }
        $sql .= " ORDER BY forum_topics.created_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$course_ids);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = new ArrayObject(); // No courses, no topics
    }
} else {
    // Admin or not logged in: show nothing or all
    $sql = "SELECT forum_topics.*, students.St_FirstName, courses.Co_ClassName, instructors.In_FirstName FROM forum_topics JOIN students ON forum_topics.student_id = students.St_id JOIN courses ON forum_topics.course_id = courses.Co_id JOIN instructors ON courses.In_id = instructors.In_id";
    if ($filter_course_id) {
        $sql .= " WHERE forum_topics.course_id = $filter_course_id";
    }
    $sql .= " ORDER BY forum_topics.created_at DESC";
    $result = $conn->query($sql);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Discussion Forum</title>
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 20px;
        }

        /* Header Section */
        .forum-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .header-content {
            flex: 1;
        }

        .header-content h1 {
            color: #2c3e50;
            margin: 0;
            font-size: 1.8rem;
            margin-bottom: 0.3rem;
        }

        .header-content p {
            color: #666;
            margin: 0;
            font-size: 1rem;
        }

        .header-illustration {
            width: 150px;
            height: 150px;
            object-fit: contain;
            margin-left: 2rem;
        }

        /* Forum Container */
        .forum-container {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .topic-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .topic-item {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .topic-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .topic-link {
            color: #2c3e50;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1rem;
            display: block;
            margin-bottom: 0.5rem;
        }

        .topic-link:hover {
            color: #6C5CE7;
        }

        .topic-meta {
            color: #666;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .topic-meta i {
            color: #6C5CE7;
        }

        .action-buttons {
            margin-bottom: 1.5rem;
            display: flex;
            gap: 1rem;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: #3498db;
            color: white;
            padding: 0.8rem 1.2rem;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-back:hover {
            background: #2980b9;
            transform: translateY(-2px);
            color: white;
        }

        .btn-new {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: #6C5CE7;
            color: white;
            padding: 0.8rem 1.2rem;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-new:hover {
            background: #5849c4;
            transform: translateY(-2px);
            color: white;
        }

        .no-topics {
            text-align: center;
            padding: 2rem;
            color: #666;
            font-style: italic;
        }
    </style>
</head>
<body>
    <!-- Header Section -->
    <div class="forum-header">
        <div class="header-content">
            <h1>Discussion Forum</h1>
        </div>
    </div>

    <div class="forum-container">
        <div class="action-buttons">
            <?php if ($role === 'instructor'): ?>
                <a href="forum_new.php" class="btn-new">
                    <i class="bi bi-plus-lg"></i>
                    New Topic
                </a>
            <?php endif; ?>
        </div>

        <ul class="topic-list">
            <?php if ($result && $result instanceof mysqli_result && $result->num_rows > 0):
                while($row = $result->fetch_assoc()): ?>
                    <li class="topic-item">
                        <a href="forum_topic.php?id=<?= $row['id'] ?>" class="topic-link">
                            <?= htmlspecialchars($row['title']) ?>
                        </a>
                        <div class="topic-meta">
                            <span><i class="bi bi-book"></i> <?= htmlspecialchars($row['Co_ClassName']) ?></span>
                            <span><i class="bi bi-person"></i> <?= htmlspecialchars($row['In_FirstName'] ?? $row['St_FirstName']) ?></span>
                            <span><i class="bi bi-clock"></i> <?= $row['created_at'] ?></span>
                        </div>
                    </li>
                <?php endwhile;
            else: ?>
                <div class="no-topics">
                    <i class="bi bi-chat-square-dots" style="font-size: 2rem; color: #6C5CE7; display: block; margin-bottom: 1rem;"></i>
                    No topics found.
                </div>
            <?php endif; ?>
        </ul>
    </div>

    <?php if ($filter_course_id): ?>
        <a href="forum.php" class="btn-back">
            <i class="bi bi-arrow-left"></i>
            Back to All Forums
        </a>
    <?php endif; ?>
</body>
</html> 