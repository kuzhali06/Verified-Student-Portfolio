<?php
session_start();
include 'db.php';

if (!isset($_SESSION['student_id'])) {
    echo "Session expired";
    exit;
}

$student_id = $_SESSION['student_id'];
$type = $_GET['type'] ?? '';

switch ($type) {
    case 'academic':
        $table = 'academic_activities';
        break;
    case 'co':
        $table = 'co_curricular_activities';
        break;
    case 'extra':
        $table = 'extra_curricular_activities';
        break;
    default:
        exit('Invalid type');
}

$sql = "SELECT * FROM $table WHERE student_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

header('Content-Type: application/json');
echo json_encode($data);
?>
