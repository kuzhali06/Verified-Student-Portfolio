<?php
session_start();
include 'db.php';

if (!isset($_SESSION['student_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$student_id = $_SESSION['student_id'];
$activity_name = $_POST['activity_name'] ?? '';
$activity_type = $_POST['activity_type'] ?? '';
$event_date = $_POST['event_date'] ?? '';
$description = $_POST['description'] ?? '';
$proof_path = '';

// Handle file upload
if (isset($_FILES['proof_file']) && $_FILES['proof_file']['error'] === UPLOAD_ERR_OK) {
    $targetDir = "uploads/";
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

    $fileName = basename($_FILES['proof_file']['name']);
    $targetFile = $targetDir . time() . "_" . $fileName;

    if (move_uploaded_file($_FILES['proof_file']['tmp_name'], $targetFile)) {
        $proof_path = $targetFile;
    } else {
        echo json_encode(['success' => false, 'message' => 'File upload failed']);
        exit;
    }
}

$stmt = $conn->prepare("INSERT INTO student_activities (student_id, activity_name, activity_type, event_date, proof_file, description) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isssss", $student_id, $activity_name, $activity_type, $event_date, $proof_path, $description);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Activity uploaded successfully!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
