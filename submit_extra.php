<?php
session_start();
include 'db.php';

if (!isset($_SESSION['student_id'])) {
    echo json_encode(["success" => false, "message" => "Not logged in"]);
    exit;
}

$student_id = $_SESSION['student_id'];
$type = $_POST['type'] ?? '';
$date = $_POST['date'] ?? '';
$description = $_POST['description'] ?? '';
$achievements = $_POST['achievements'] ?? '';

$sql = "INSERT INTO extra_curricular_activities (student_id, type, date, description, achievements)
        VALUES (?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("issss", $student_id, $type, $date, $description, $achievements);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Extra-curricular details saved successfully"]);
} else {
    echo json_encode(["success" => false, "message" => "Database error"]);
}
