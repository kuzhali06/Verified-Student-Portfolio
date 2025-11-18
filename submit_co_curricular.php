<?php
session_start();
include 'db.php';

if (!isset($_SESSION['student_id'])) {
    echo "Session expired. Please login again.";
    exit;
}

$student_id = $_SESSION['student_id'];
$type = $_POST['type'] ?? '';
$title = $_POST['title'] ?? '';
$organization = $_POST['organization'] ?? '';
$level = $_POST['level'] ?? '';
$date = $_POST['date'] ?? '';
$description = $_POST['description'] ?? '';

$proof_file = null;
if (!empty($_FILES['proof_file']['name'])) {
    $targetDir = "uploads/co_curricular/";
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
    $proof_file = $targetDir . basename($_FILES["proof_file"]["name"]);
    move_uploaded_file($_FILES["proof_file"]["tmp_name"], $proof_file);
}

$sql = "INSERT INTO co_curricular_activities 
(student_id, type, title, organization, level, date, description, proof_file)
VALUES (?,?,?,?,?,?,?,?)";

$stmt = $conn->prepare($sql);
$stmt->bind_param("isssssss", $student_id, $type, $title, $organization, $level, $date, $description, $proof_file);

if ($stmt->execute()) {
    echo "success";
} else {
    echo "error: " . $conn->error;
}
?>
