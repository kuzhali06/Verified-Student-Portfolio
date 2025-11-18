<?php
include 'db.php';
session_start();

if (!isset($_SESSION['teacher_id'])) {
    header("Location: tea_login.html");
    exit;
}

$teacher_id = $_SESSION['teacher_id'];
$title = $_POST['title'];
$message = $_POST['message'];
$audience = $_POST['audience']; // 'all' or 'individual'
$student_id = isset($_POST['student_id']) ? $_POST['student_id'] : null;

// Insert notification (add sender_type = 'teacher')
if ($audience == 'individual' && $student_id) {
    $sql = "INSERT INTO notifications (teacher_id, student_id, title, message, sender_type, audience, created_at)
            VALUES (?, ?, ?, ?, 'teacher', 'individual', NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiss", $teacher_id, $student_id, $title, $message);
} else {
    $sql = "INSERT INTO notifications (teacher_id, title, message, sender_type, audience, created_at)
            VALUES (?, ?, ?, 'teacher', 'all', NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $teacher_id, $title, $message);
}

if ($stmt->execute()) {
    echo "<script>alert('Notification sent successfully!'); window.location.href='tea_notifications.php';</script>";
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
