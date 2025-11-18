<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'db.php';

// ✅ Get teacher_id safely
$teacher_id = isset($_GET['teacher_id']) ? (int)$_GET['teacher_id'] : 0;
if ($teacher_id <= 0) {
    echo json_encode(['error' => 'Invalid teacher ID']);
    exit;
}

// ✅ Initialize response
$response = [
    'counts' => [
        'academic' => 0,
        'cocurricular_approved' => 0,
        'extra' => 0
    ],
    'avg_cgpa' => null,
    'top_students' => [],
    'recent_activities' => [],
    'months' => [],
    'monthly_approvals' => []
];

// ✅ Fetch all students under this teacher
$students_query = $conn->prepare("SELECT id, fullname FROM stu_signup_page WHERE teacher_id = ?");
$students_query->bind_param("i", $teacher_id);
$students_query->execute();
$res_students = $students_query->get_result();
$students = [];
while ($s = $res_students->fetch_assoc()) {
    $students[$s['id']] = $s['fullname'];
}
$students_query->close();

// ✅ Stop early if no students
if (empty($students)) {
    echo json_encode($response);
    exit;
}

$student_ids = implode(',', array_map('intval', array_keys($students)));

// --- Academic Activities Count ---
$q = "SELECT COUNT(*) AS cnt FROM academic_activities WHERE student_id IN ($student_ids)";
$res = $conn->query($q);
$response['counts']['academic'] = ($res && $r = $res->fetch_assoc()) ? (int)$r['cnt'] : 0;

// --- Co-Curricular Approved Count ---
$q = "SELECT COUNT(*) AS cnt FROM co_curricular_activities WHERE status = 'Approved' AND student_id IN ($student_ids)";
$res = $conn->query($q);
$response['counts']['cocurricular_approved'] = ($res && $r = $res->fetch_assoc()) ? (int)$r['cnt'] : 0;

// --- Extra Curricular Count ---
$q = "SELECT COUNT(*) AS cnt FROM extra_curricular_activities WHERE student_id IN ($student_ids)";
$res = $conn->query($q);
$response['counts']['extra'] = ($res && $r = $res->fetch_assoc()) ? (int)$r['cnt'] : 0;

// --- Average CGPA ---
$q = "SELECT AVG(cgpa) AS avg_cgpa FROM academic_activities WHERE student_id IN ($student_ids)";
$res = $conn->query($q);
$response['avg_cgpa'] = ($res && $r = $res->fetch_assoc()) ? round((float)$r['avg_cgpa'], 2) : null;

// --- Top 5 Students (by max CGPA) ---
$q = "SELECT s.id, s.fullname, MAX(a.cgpa) AS max_cgpa
      FROM stu_signup_page s
      JOIN academic_activities a ON s.id = a.student_id
      WHERE s.teacher_id = ?
      GROUP BY s.id
      ORDER BY max_cgpa DESC
      LIMIT 5";
$stmt = $conn->prepare($q);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $response['top_students'][] = [
        'id' => $row['id'],
        'fullname' => $row['fullname'],
        'max_cgpa' => (float)$row['max_cgpa']
    ];
}
$stmt->close();

// --- Recent Activities (latest 10 from all tables) ---
$q_recent = "
    (SELECT 'Academic' AS type_label, a.student_id, a.mini_project_title AS title, a.created_at, NULL AS status
     FROM academic_activities a
     WHERE a.student_id IN ($student_ids))
    UNION ALL
    (SELECT 'Co-Curricular' AS type_label, c.student_id, c.title AS title, c.created_at, c.status
     FROM co_curricular_activities c
     WHERE c.student_id IN ($student_ids))
    UNION ALL
    (SELECT 'Extra-Curricular' AS type_label, e.student_id, e.description AS title, e.created_at, NULL AS status
     FROM extra_curricular_activities e
     WHERE e.student_id IN ($student_ids))
    ORDER BY created_at DESC
    LIMIT 10
";
$res_recent = $conn->query($q_recent);
if ($res_recent) {
    while ($r = $res_recent->fetch_assoc()) {
        $r['student_name'] = $students[$r['student_id']] ?? 'Unknown';
        $response['recent_activities'][] = $r;
    }
}

// --- Monthly Approval Trend (for co-curricular approved only) ---
$q = "SELECT DATE_FORMAT(created_at, '%b %Y') AS month, COUNT(*) AS cnt
      FROM co_curricular_activities
      WHERE status = 'Approved' AND student_id IN ($student_ids)
      GROUP BY DATE_FORMAT(created_at, '%Y-%m')
      ORDER BY MIN(created_at)";
$res = $conn->query($q);
$months = $values = [];
if ($res) {
    while ($r = $res->fetch_assoc()) {
        $months[] = $r['month'];
        $values[] = (int)$r['cnt'];
    }
}
$response['months'] = $months;
$response['monthly_approvals'] = $values;

// ✅ Output JSON safely
echo json_encode($response);
?>
