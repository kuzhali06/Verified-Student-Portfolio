<?php
session_start();
include 'db.php';

if (!isset($_SESSION['teacher_id'])) {
    header("Location: tea_login.html");
    exit;
}

$teacher_id = $_SESSION['teacher_id'];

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

// Fetch students linked to this teacher
$students_query = $conn->prepare("
    SELECT id, fullname, rollno, section, year 
    FROM stu_signup_page 
    WHERE teacher_id = ?
");
$students_query->bind_param("i", $teacher_id);
$students_query->execute();
$students_result = $students_query->get_result();
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Students — Smart Student Hub</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root {
      --accent1: #4A90E2;
      --accent2: #7B61FF;
      --muted: #6c757d;
      --card-radius: 14px;
    }
    html, body { height: 100%; }
    body {
      font-family: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
      background: linear-gradient(180deg, #f3f6ff 0%, #ffffff 100%);
      color: #222;
      margin: 0;
      padding: 0;
    }
    .sidebar {
      min-height: 100vh;
      background: linear-gradient(180deg, var(--accent2), var(--accent1));
      color: white;
      padding: 1.25rem;
      border-radius: 0 18px 18px 0;
    }
    .logo { font-weight: 700; font-size: 1.15rem; letter-spacing: 0.2px; }
    .nav-link { color: rgba(255,255,255,0.95); border-radius: 10px; }
    .nav-link.active { background: rgba(255,255,255,0.08); box-shadow: inset 0 0 0 1px rgba(255,255,255,0.03); }
    .small-muted { color: var(--muted); font-size: .9rem; }
    .card-rounded { border-radius: var(--card-radius); box-shadow: 0 6px 20px rgba(18,38,63,0.06); }
    .profile-pic { width: 72px; height: 72px; object-fit: cover; border-radius: 12px; }
    @media (max-width:991px){ .sidebar{ display:none; } .app-grid{ padding: 1rem; } }
  </style>
</head>
<body>
<div class="container-fluid">
  <div class="row g-0">
    <!-- SIDEBAR -->
    <aside class="col-12 col-lg-3 sidebar d-flex flex-column">
      <div class="mb-4 d-flex align-items-center gap-3">
        <div class="logo">
          <i class="bi bi-mortarboard me-2"></i> Smart Student Hub
        </div>
      </div>

      <div class="mb-4 d-flex gap-3">
        <img src="<?= $_SESSION['teacher_profile_pic'] ?? 'https://via.placeholder.com/88'; ?>" alt="Profile" class="profile-pic shadow-sm">
        <div>
          <div class="small-muted">Welcome</div>
          <div class="fs-6 fw-bold"><?= htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher'); ?></div>
          <div class="small-muted"><?= htmlspecialchars($_SESSION['teacher_dept'] ?? 'Department'); ?></div>
        </div>
      </div>

      <nav class="nav flex-column mb-3">
        <a class="nav-link" href="tea_dash.php"><i class="bi bi-speedometer2 me-2"></i> Overview</a>
        <a class="nav-link" href="tea_verify.php"><i class="bi bi-file-earmark-check me-2"></i> Verify Certificates</a>
        <a class="nav-link active" href="tea_students.php"><i class="bi bi-people me-2"></i> Student Manager</a>
        <a class="nav-link" href="tea_reports.php"><i class="bi bi-graph-up me-2"></i> Analytics & Reports</a>
        <a class="nav-link" href="tea_profile.php"><i class="bi bi-person-circle me-2"></i> Profile & Settings</a>
        <a class="nav-link mb-2" href="tea_notifications.php" data-panel="profile"><i class="bi bi-person-circle me-2"></i> Notifications</a>
      </nav>

      <div class="mt-auto">
        <button class="btn btn-light w-100 mb-2" onclick="location.reload()">
          <i class="bi bi-arrow-clockwise me-2"></i> Refresh
        </button>
      </div>
    </aside>

    <!-- MAIN CONTENT -->
        <!-- MAIN CONTENT -->
    <main class="col p-4 app-grid">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="d-flex align-items-center gap-3">
          <button class="btn btn-outline-secondary d-lg-none" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
          <h2 class="mb-0 fw-bold text-gradient">Students</h2>
          <div class="small-muted ms-2">Manage and view your assigned students</div>
        </div>

        <!-- Search bar -->
        <div class="position-relative">
          <input id="searchInput" type="text" class="form-control ps-5 rounded-pill shadow-sm" placeholder="Search student...">
          <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
        </div>
      </div>

      <!-- STUDENTS TABLE -->
      <section id="students-section">
        <div class="card card-rounded p-4 mb-4 bg-white border-0 shadow-sm student-card">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-semibold mb-0"><i class="bi bi-people me-2 text-primary"></i> Your Students</h5>
            <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">
              <?= $students_result->num_rows; ?> total
            </span>
          </div>

          <div class="table-responsive">
            <table class="table table-hover align-middle">
              <thead class="table-light">
                <tr>
                  <th>ID</th>
                  <th>Name</th>
                  <th>Roll No</th>
                  <th>Section</th>
                  <th>Year</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="studentTable">
                <?php if ($students_result->num_rows > 0): ?>
                    <?php while ($s = $students_result->fetch_assoc()): ?>
                        <tr class="fade-in">
                          <td><span class="fw-medium text-muted"><?= htmlspecialchars($s['id']); ?></span></td>
                          <td class="fw-semibold"><?= htmlspecialchars($s['fullname']); ?></td>
                          <td><?= htmlspecialchars($s['rollno']); ?></td>
                          <td><span class="badge bg-info-subtle text-info"><?= htmlspecialchars($s['section']); ?></span></td>
                          <td><?= htmlspecialchars($s['year']); ?></td>
                          <td>
                            <a href="view_student.php?id=<?= $s['id']; ?>" 
                               class="btn btn-sm btn-outline-primary rounded-pill px-3">
                               <i class="bi bi-eye"></i> View
                            </a>
                          </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No students linked to you yet.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </main>

    <style>
      .text-gradient {
        background: linear-gradient(90deg, var(--accent1), var(--accent2));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
      }
      .student-card {
        backdrop-filter: blur(12px);
        transition: all 0.3s ease;
      }
      .student-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.06);
      }
      #searchInput {
        width: 220px;
        transition: all 0.3s ease;
      }
      #searchInput:focus {
        width: 280px;
        box-shadow: 0 0 0 0.2rem rgba(74,144,226,0.25);
      }
      .fade-in {
        animation: fadeIn 0.5s ease forwards;
        opacity: 0;
      }
      @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
      }
    </style>

    <script>
      // Search Filter
      document.getElementById('searchInput').addEventListener('keyup', function() {
        const filter = this.value.toLowerCase();
        const rows = document.querySelectorAll('#studentTable tr');
        rows.forEach(row => {
          const text = row.textContent.toLowerCase();
          row.style.display = text.includes(filter) ? '' : 'none';
        });
      });
    </script>

  </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function viewStudent(id) {
  alert("Viewing details for student ID: " + id);
}
function toggleSidebar() {
  const sidebar = document.querySelector('.sidebar');
  sidebar.style.display = sidebar.style.display === 'none' ? 'block' : 'none';
}
</script>
</body>
</html>
