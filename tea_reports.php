<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include 'db.php'; // Database connection

if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.html");
    exit;
}

$teacher_id = (int) $_SESSION['teacher_id'];

// Fetch teacher details
$stmt = $conn->prepare("SELECT fullName, department, profile_photo FROM tea_signup_page WHERE id = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $teacher_data = $result->fetch_assoc();
    $_SESSION['teacher_name'] = $teacher_data['fullName'];
    $_SESSION['teacher_dept'] = $teacher_data['department'];
    $_SESSION['teacher_profile_pic'] = $teacher_data['profile_photo'];
}
$stmt->close();

// ---------------------------
// FETCH TOP 3 STUDENTS
// ---------------------------
$query_top = "
    SELECT s.id, s.fullname, a.cgpa, p.photo_path
    FROM academic_activities a
    INNER JOIN stu_signup_page s ON a.student_id = s.id
    LEFT JOIN student_portfolios p ON s.id = p.student_id
    WHERE s.teacher_id = ?
    GROUP BY s.id
    ORDER BY a.cgpa DESC
    LIMIT 3
";
$stmt_top = $conn->prepare($query_top);
$stmt_top->bind_param("i", $teacher_id);
$stmt_top->execute();
$top_students = $stmt_top->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_top->close();

// ---------------------------
// FETCH ALL STUDENTS
// ---------------------------
$query_all = "
    SELECT s.id, s.fullname, p.photo_path
    FROM stu_signup_page s
    LEFT JOIN student_portfolios p ON s.id = p.student_id
    WHERE s.teacher_id = ?
    ORDER BY s.fullname ASC
";
$stmt_all = $conn->prepare($query_all);
$stmt_all->bind_param("i", $teacher_id);
$stmt_all->execute();
$all_students = $stmt_all->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_all->close();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Teacher Reports — Smart Student Hub</title>

  <!-- Bootstrap + Icons + Chart.js -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <style>
  :root {
    --accent1: #4A90E2;
    --accent2: #7B61FF;
    --sidebar-bg: linear-gradient(180deg, var(--accent2), var(--accent1));
    --sidebar-hover: rgba(255,255,255,0.15);
    --text-light: #ffffff;
    --bg-main: #f5f7fa;
  }

  body {
    font-family: "Inter", sans-serif;
    background-color: var(--bg-main);
    margin: 0;
  }

  .layout-container {
    display: flex;
    min-height: 100vh;
  }

  /* Sidebar */
  .sidebar {
    width: 250px;
    background: var(--sidebar-bg);
    color: var(--text-light);
    display: flex;
    flex-direction: column;
    padding: 1.5rem 1rem;
  }

  .sidebar .logo {
    font-size: 1.3rem;
    font-weight: 700;
    text-align: center;
    margin-bottom: 1.5rem;
  }

  /* Profile Box */
  .profile-box {
    display: flex;
    align-items: center;
    gap: 12px;
    background: rgba(255, 255, 255, 0.15);
    padding: 10px;
    border-radius: 10px;
    margin-bottom: 2rem;
  }

  .profile-pic {
    width: 55px;
    height: 55px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid white;
  }

  .profile-info {
    line-height: 1.2;
  }

  .profile-info .name {
    font-weight: 600;
    color: #fff;
    font-size: 0.95rem;
  }

  .profile-info .dept {
    font-size: 0.8rem;
    color: #dcdcdc;
  }

  .nav-link {
    color: var(--text-light);
    font-weight: 500;
    padding: 10px 15px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: all 0.2s ease;
    text-decoration: none;
  }

  .nav-link:hover {
    background-color: var(--sidebar-hover);
  }

  .nav-link.active {
    background-color: rgba(255,255,255,0.25);
    font-weight: 600;
  }

  .nav-link.text-danger:hover {
    background: rgba(255, 0, 0, 0.2);
  }

  /* Main Content */
  .main-content {
    flex-grow: 1;
    padding: 2rem;
    background-color: var(--bg-main);
    overflow-y: auto;
  }

  /* Cards */
  .top-card {
    border-radius: 15px;
    background: white;
    box-shadow: 0 4px 16px rgba(0,0,0,0.08);
    padding: 1.5rem;
    text-align: center;
    transition: transform 0.2s ease;
  }

  .top-card:hover { transform: translateY(-5px); }

  .top-rank {
    color: white;
    font-weight: 700;
    border-radius: 50%;
    width: 45px;
    height: 45px;
    line-height: 45px;
    margin: 0 auto 10px;
  }

  .rank-1 { background: #FFD700; color: black; }
  .rank-2 { background: #C0C0C0; color: black; }
  .rank-3 { background: #CD7F32; color: white; }

  .student-img {
    width: 80px;
    height: 80px;
    border-radius: 12px;
    object-fit: cover;
    margin-bottom: 10px;
  }

  .student-list-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 8px 12px;
    background: #fff;
    border-radius: 10px;
    margin-bottom: 8px;
    box-shadow: 0 1px 5px rgba(0,0,0,0.05);
    cursor: pointer;
    transition: background 0.2s;
  }

  .student-list-item:hover { background: #eef3ff; }

  #student-analytics {
    display: none;
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.08);
    padding: 1.5rem;
    margin-top: 2rem;
  }

  canvas { width: 100% !important; height: 400px !important; }
  </style>
</head>

<body>
<div class="layout-container">
  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="logo"><i class="bi bi-mortarboard me-2"></i>Smart Student Hub</div>

    <div class="profile-box">
      <img src="<?= htmlspecialchars($_SESSION['teacher_profile_pic'] ?? 'https://via.placeholder.com/80'); ?>" alt="Profile" class="profile-pic">
      <div class="profile-info">
        <div class="name"><?= htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher'); ?></div>
        <div class="dept"><?= htmlspecialchars($_SESSION['teacher_dept'] ?? 'Department'); ?></div>
      </div>
    </div>

    <nav class="nav flex-column">
      <a class="nav-link" href="tea_dash.php"><i class="bi bi-speedometer2"></i>Overview</a>
      <a class="nav-link" href="tea_verify.php"><i class="bi bi-check-circle"></i>Verify Certificates</a>
      <a class="nav-link" href="tea_students.php"><i class="bi bi-people"></i>Student Manager</a>
      <a class="nav-link active" href="#"><i class="bi bi-graph-up"></i>Reports</a>
      <a class="nav-link text-danger mt-3" href="tea_logout.php"><i class="bi bi-box-arrow-right"></i>Logout</a>
    </nav>
  </aside>

  <!-- Main Content -->
  <main class="main-content">
    <div class="container">
      <h3 class="fw-bold mb-4 text-primary"><i class="bi bi-trophy me-2 text-warning"></i>Top Performing Students</h3>

      <div class="row g-4">
        <?php if (!empty($top_students)) { foreach ($top_students as $index => $student) { ?>
          <div class="col-md-4">
            <div class="top-card">
              <div class="top-rank rank-<?= $index + 1 ?>">#<?= $index + 1 ?></div>
              <img src="<?= htmlspecialchars($student['photo_path'] ?? 'https://via.placeholder.com/100'); ?>" class="student-img">
              <h5><?= htmlspecialchars($student['fullname']); ?></h5>
              <p class="text-muted mb-0">CGPA: <b><?= number_format((float)$student['cgpa'], 2); ?></b></p>
            </div>
          </div>
        <?php } } else { ?>
          <div class="alert alert-info">No student performance data available yet.</div>
        <?php } ?>
      </div>

      <hr class="my-5">

      <h4 class="fw-bold mb-3 text-primary"><i class="bi bi-list-stars me-2"></i>All Students</h4>
      <?php foreach ($all_students as $stu) { ?>
        <div class="student-list-item" onclick="loadAnalytics(<?= $stu['id'] ?>, '<?= htmlspecialchars($stu['fullname']) ?>')">
          <img src="<?= htmlspecialchars($stu['photo_path'] ?? 'https://via.placeholder.com/60'); ?>" width="50" height="50" class="rounded-circle">
          <strong><?= htmlspecialchars($stu['fullname']); ?></strong>
        </div>
      <?php } ?>

      <!-- Analytics Display -->
      <div id="student-analytics">
        <h5 id="analytics-title" class="fw-bold mb-3"></h5>
        <div class="d-flex gap-2 mb-3">
          <button class="btn btn-outline-primary btn-sm" onclick="loadChart('month')">Month-wise</button>
          <button class="btn btn-outline-primary btn-sm" onclick="loadChart('semester')">Semester-wise</button>
          <button class="btn btn-outline-primary btn-sm" onclick="loadChart('year')">Year-wise</button>
        </div>
        <canvas id="analyticsChart"></canvas>
      </div>
    </div>
  </main>
</div>

<script>
let currentStudent = null;
let chartInstance = null;

function loadAnalytics(studentId, studentName) {
  currentStudent = studentId;
  document.getElementById('student-analytics').style.display = 'block';
  document.getElementById('analytics-title').textContent = "Performance Analytics for " + studentName;
  loadChart('semester'); // default
}

function loadChart(type) {
  if (!currentStudent) return;
  fetch(`tea_reports_data.php?student_id=${currentStudent}&type=${type}`)
    .then(res => res.json())
    .then(data => {
      const ctx = document.getElementById('analyticsChart').getContext('2d');
      if (chartInstance) chartInstance.destroy();
      chartInstance = new Chart(ctx, {
        type: 'line',
        data: {
          labels: data.labels,
          datasets: [{
            label: 'Performance',
            data: data.values,
            borderColor: '#4A90E2',
            fill: false,
            tension: 0.3
          }]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true, max: 10 } } }
      });
    })
    .catch(err => console.error("Error fetching chart data:", err));
}
</script>
</body>
</html>
