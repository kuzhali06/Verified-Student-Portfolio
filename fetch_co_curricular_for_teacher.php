<?php
session_start();
include 'db.php';

if (!isset($_SESSION['teacher_id'])) {
    http_response_code(403);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$sql = "SELECT 
            c.id, 
            s.fullname AS student_name, 
            s.rollno, 
            c.type, 
            c.title, 
            c.organization, 
            c.level, 
            c.date, 
            c.description, 
            c.proof_file, 
            c.status
        FROM co_curricular_activities c
        JOIN stu_signup_page s ON c.student_id = s.id
        WHERE c.status = 'Pending'
        ORDER BY c.created_at DESC";

$result = $conn->query($sql);

$activities = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $activities[] = $row;
    }
}

header('Content-Type: application/json');
echo json_encode($activities);
?>
