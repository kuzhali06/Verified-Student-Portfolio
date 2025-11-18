<?php
// update_certificate_status.php
// POST: id (certificate id), status (approved|rejected|pending)
// Returns text 'success' or an error message.

session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'method_not_allowed';
    exit;
}
if (!isset($_SESSION['teacher_id'])) {
    http_response_code(403);
    echo 'not_logged_in';
    exit;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$status = isset($_POST['status']) ? trim(strtolower($_POST['status'])) : '';

$allowed = ['approved','rejected','pending'];
if (!$id || !in_array($status, $allowed, true)) {
    http_response_code(400);
    echo 'invalid_input';
    exit;
}

// Optional: verify that this certificate belongs to a student of this teacher
$teacherId = (int) $_SESSION['teacher_id'];
$stmt = $conn->prepare("
  SELECT c.id FROM certificates c
  JOIN stu_signup_page s ON s.id = c.student_id
  WHERE c.id = ? AND s.teacher_id = ?
");
$stmt->bind_param("ii", $id, $teacherId);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    echo 'forbidden';
    exit;
}
$stmt->close();

// Update status
$u = $conn->prepare("UPDATE certificates SET status = ? WHERE id = ?");
$u->bind_param("si", $status, $id);
if ($u->execute()) {
    echo 'success';
} else {
    http_response_code(500);
    echo 'db_error';
}
$u->close();
