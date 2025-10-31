<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}
require_once '../dbconnection.php';

if (!isset($_GET['id'])) {
    header("Location: manage_courses.php");
    exit;
}

$courseId = intval($_GET['id']);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and update course data
    $title = $conn->real_escape_string($_POST['Co_ClassName']);
    $description = $conn->real_escape_string($_POST['Co_Description']);
    $duration = $conn->real_escape_string($_POST['Co_Duration']);
    $category = $conn->real_escape_string($_POST['Co_Category']);
    $instructorId = intval($_POST['In_id']); // Assume instructor dropdown

    $updateSql = "UPDATE courses SET
        Co_ClassName = '$title',
        Co_Description = '$description',
        Co_Duration = '$duration',
        Co_Category = '$category',
        In_id = $instructorId
        WHERE Co_id = $courseId";

    if ($conn->query($updateSql)) {
        $success = "Course updated successfully.";
    } else {
        $error = "Error updating course: " . $conn->error;
    }
}

// Fetch course info to pre-fill the form
$sql = "SELECT * FROM courses WHERE Co_id = $courseId";
$result = $conn->query($sql);
if ($result->num_rows !== 1) {
    header("Location: manage_courses.php");
    exit;
}
$course = $result->fetch_assoc();

// Fetch instructors for dropdown
$instructorsRes = $conn->query("SELECT In_id, In_FirstName, In_LastName FROM instructors ORDER BY In_FirstName");
?>

<!DOCTYPE html>
<html>
<head><title>Edit Course</title></head>
<body>
<h2>Edit Course</h2>

<?php if ($error): ?>
    <p style="color:red"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
<?php if ($success): ?>
    <p style="color:green"><?= htmlspecialchars($success) ?></p>
<?php endif; ?>

<form method="post">
    <label>Course Title:<br>
        <input type="text" name="Co_ClassName" value="<?= htmlspecialchars($course['Co_ClassName']) ?>" required>
    </label><br><br>

    <label>Description:<br>
        <textarea name="Co_Description" rows="4" cols="50" required><?= htmlspecialchars($course['Co_Description']) ?></textarea>
    </label><br><br>

    <label>Duration:<br>
        <input type="text" name="Co_Duration" value="<?= htmlspecialchars($course['Co_Duration']) ?>" required>
    </label><br><br>

    <label>Category:<br>
        <input type="text" name="Co_Category" value="<?= htmlspecialchars($course['Co_Category']) ?>" required>
    </label><br><br>

    <label>Instructor:<br>
        <select name="In_id" required>
            <option value="">-- Select Instructor --</option>
            <?php while ($inst = $instructorsRes->fetch_assoc()): ?>
                <option value="<?= $inst['In_id'] ?>" <?= ($inst['In_id'] == $course['In_id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($inst['In_FirstName'] . ' ' . $inst['In_LastName']) ?>
                </option>
            <?php endwhile; ?>
        </select>
    </label><br><br>

    <button type="submit">Update Course</button>
    <a href="manage_courses.php">Cancel</a>
</form>
</body>
</html>
