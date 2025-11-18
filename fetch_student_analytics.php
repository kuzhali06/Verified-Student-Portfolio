<?php
include 'db.php';
header('Content-Type: application/json');

$student_id = (int)($_GET['student_id'] ?? 0);
if (!$student_id) {
  echo json_encode(['error' => 'Missing student_id']);
  exit;
}

// Monthly performance (count of approved co/extra)
$monthlyQuery = $conn->query("
  SELECT DATE_FORMAT(date, '%b') AS month, COUNT(*) AS total
  FROM co_curricular_activities
  WHERE student_id = $student_id AND status='Approved'
  GROUP BY MONTH(date)
  ORDER BY MONTH(date)
");
$months = [];
$monthly_scores = [];
while ($r = $monthlyQuery->fetch_assoc()) {
  $months[] = $r['month'];
  $monthly_scores[] = (int)$r['total'];
}

// Semester-wise (sample logic: Jan–Jun = Sem 1, Jul–Dec = Sem 2)
$semesters = ['Sem 1','Sem 2'];
$semester_scores = [0,0];
$semQuery = $conn->query("
  SELECT MONTH(date) AS m, COUNT(*) AS total FROM co_curricular_activities
  WHERE student_id=$student_id AND status='Approved' GROUP BY MONTH(date)
");
while ($r = $semQuery->fetch_assoc()) {
  $month = (int)$r['m'];
  if ($month >= 1 && $month <= 6) $semester_scores[0] += $r['total'];
  else $semester_scores[1] += $r['total'];
}

// Year-wise
$yearQuery = $conn->query("
  SELECT YEAR(date) AS year, COUNT(*) AS total
  FROM co_curricular_activities
  WHERE student_id=$student_id AND status='Approved'
  GROUP BY YEAR(date)
");
$years = [];
$yearly_scores = [];
while ($r = $yearQuery->fetch_assoc()) {
  $years[] = $r['year'];
  $yearly_scores[] = (int)$r['total'];
}

// Recent activities
$activities = [];
$resAct = $conn->query("
  SELECT title, 'Co-curricular' AS type, status, date FROM co_curricular_activities WHERE student_id=$student_id
  UNION
  SELECT event_name AS title, 'Extra-curricular' AS type, status, upload_date AS date FROM certificates WHERE student_id=$student_id
  ORDER BY date DESC LIMIT 10
");
while ($row = $resAct->fetch_assoc()) $activities[] = $row;

echo json_encode([
  'months' => $months,
  'monthly_scores' => $monthly_scores,
  'semesters' => $semesters,
  'semester_scores' => $semester_scores,
  'years' => $years,
  'yearly_scores' => $yearly_scores,
  'activities' => $activities
]);
?>
