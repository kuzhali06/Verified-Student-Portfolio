<?php
include 'db.php';
session_start();

if (!isset($_SESSION['teacher_id'])) {
    echo "unauthorized";
    exit;
}

$id = $_POST['id'] ?? 0;
$status = $_POST['status'] ?? '';

if ($id && in_array($status, ['Approved', 'Rejected'])) {
    $stmt = $conn->prepare("UPDATE co_curricular_activities SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    echo $stmt->execute() ? "success" : "error";
} else {
    echo "invalid";
}
?>
