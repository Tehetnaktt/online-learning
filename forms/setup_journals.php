<?php
require_once 'dbconnection.php';

// Create journals table
$sql = "
CREATE TABLE IF NOT EXISTS student_journals (
    Journal_id INT AUTO_INCREMENT PRIMARY KEY,
    St_id INT NOT NULL,
    Co_id INT NOT NULL,
    Mat_id INT,
    Journal_title VARCHAR(255) NOT NULL,
    Journal_content TEXT NOT NULL,
    Created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    Updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (St_id) REFERENCES students(St_id) ON DELETE CASCADE,
    FOREIGN KEY (Co_id) REFERENCES courses(Co_id) ON DELETE CASCADE,
    FOREIGN KEY (Mat_id) REFERENCES course_materials(Mat_id) ON DELETE SET NULL,
    INDEX idx_student_course (St_id, Co_id),
    INDEX idx_material (Mat_id)
)";

if ($conn->query($sql) === TRUE) {
    echo "✅ Journals table created successfully!<br>";
    echo "The personalized journal feature is now ready to use.<br>";
    echo "<br>Features added:<br>";
    echo "• Students can take notes while studying course materials<br>";
    echo "• Journal entries are linked to specific courses and modules<br>";
    echo "• Students can view and manage all their journals from the dashboard<br>";
    echo "• Journals can be created, edited, and deleted<br>";
    echo "<br><a href='dashboards/student_dashboard.php'>Go to Student Dashboard</a>";
} else {
    echo "❌ Error creating table: " . $conn->error;
}

$conn->close();
?> 