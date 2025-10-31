<?php
require_once 'dbconnection.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$reply_id = isset($_POST['reply_id']) ? intval($_POST['reply_id']) : 0;

if (!$reply_id) {
    echo json_encode(['success' => false, 'error' => 'No reply ID']);
    exit;
}

// Only allow delete if the user is the author
$stmt = $conn->prepare('DELETE FROM forum_replies WHERE id = ? AND student_id = ?');
$stmt->bind_param('ii', $reply_id, $user_id);
$stmt->execute();
if ($stmt->affected_rows > 0) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Not allowed or not found']);
}
$stmt->close(); 