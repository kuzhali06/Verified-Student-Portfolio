<?php
include 'db.php';
session_start();

if (!isset($_SESSION['teacher_id'])) {
    echo "Unauthorized";
    exit;
}

$id = $_POST['id'] ?? '';
$status = $_POST['status'] ?? '';

if (!$id || !$status) {
    echo "Invalid request";
    exit;
}

$stmt = $conn->prepare("UPDATE co_curricular_activities SET status = ? WHERE id = ?");
$stmt->bind_param("si", $status, $id);

if ($stmt->execute()) {
    echo "success";
} else {
    echo "error: " . $conn->error;
}
$stmt->close();
?>
