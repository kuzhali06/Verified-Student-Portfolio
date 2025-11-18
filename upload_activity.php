<?php
session_start();
header('Content-Type: application/json');
include 'db_connect.php';

if (!isset($_SESSION['student_id'])) {
    echo json_encode(["success" => false, "message" => "Not logged in"]);
    exit;
}

$student_id = $_SESSION['student_id'];
$activity_name = $_POST['activity_name'] ?? '';
$activity_type = $_POST['activity_type'] ?? '';
$event_date = $_POST['event_date'] ?? '';
$description = $_POST['description'] ?? '';
$status = 'pending';
$proof_file = null;

// Handle file upload if present
if (!empty($_FILES['proof_file']['name'])) {
    $target_dir = "uploads/";
    if (!is_dir($target_dir)) mkdir($target_dir);
    $filename = time() . "_" . basename($_FILES["proof_file"]["name"]);
    $target_file = $target_dir . $filename;

    if (move_uploaded_file($_FILES["proof_file"]["tmp_name"], $target_file)) {
        $proof_file = $target_file;
    } else {
        echo json_encode(["success" => false, "message" => "Error uploading file"]);
        exit;
    }
}

// Insert into DB
$stmt = $conn->prepare("INSERT INTO student_activities (student_id, activity_name, activity_type, event_date, description, proof_file, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("issssss", $student_id, $activity_name, $activity_type, $event_date, $description, $proof_file, $status);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Activity uploaded successfully"]);
} else {
    echo json_encode(["success" => false, "message" => "Database error: " . $conn->error]);
}

$stmt->close();
$conn->close();
?>
