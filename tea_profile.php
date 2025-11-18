<?php
session_start();
include 'db.php';

// Redirect to login if not logged in
if (!isset($_SESSION['teacher_id'])) {
    header("Location: tea_login.html");
    exit;
}

$teacher_id = $_SESSION['teacher_id'];
$teacher_name = $_SESSION['teacher_name'] ?? 'Teacher';
$teacher_email = $_SESSION['teacher_email'] ?? 'teacher@example.com';
$teacher_dept = $_SESSION['teacher_dept'] ?? 'Department';
$teacher_phone = $_SESSION['teacher_phone'] ?? 'Not set';

// In future, you can fetch this from DB:
// $query = "SELECT * FROM teachers WHERE teacher_id='$teacher_id'";
// $result = mysqli_query($conn, $query);
// $teacher = mysqli_fetch_assoc($result);
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Profile — Smart Student Hub</title>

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

    .logo { font-weight: 700; font-size: 1.15rem; }
    .nav-link { color: rgba(255,255,255,0.95); border-radius: 10px; }
    .nav-link.active { background: rgba(255,255,255,0.1); }
    .small-muted { color: var(--muted); font-size: .9rem; }

    .card-rounded { border-radius: var(--card-radius); box-shadow: 0 6px 20px rgba(18,38,63,0.06); }

    .profile-pic { width:100px; height:100px; border-radius:50%; object-fit:cover; }

    @media (max-width:991px){
      .sidebar{ display:none; }
      .app-grid{ padding: 1rem; }
    }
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
        <img src="https://via.placeholder.com/88" alt="Profile" class="rounded shadow-sm" style="width:72px;height:72px;object-fit:cover;">
        <div>
          <div class="small-muted">Welcome</div>
          <div class="fs-6 fw-bold"><?= $teacher_name; ?></div>
          <div class="small-muted"><?= $teacher_dept; ?></div>
        </div>
      </div>

            <nav class="nav flex-column mb-3">
        <a class="nav-link active mb-2" href="tea_dash.php" data-panel="overview"><i class="bi bi-speedometer2 me-2"></i> Overview</a>
        <a class="nav-link mb-2" href="tea_verify.php" data-panel="verify"><i class="bi bi-file-earmark-check me-2"></i> Verify Certificates <span id="pendBadge" class="badge bg-light text-primary ms-2">0</span></a>
        <a class="nav-link mb-2" href="tea_students.php" data-panel="students"><i class="bi bi-people me-2"></i> Student Manager</a>
        <a class="nav-link mb-2" href="tea_mentor.php" data-panel="mentor"><i class="bi bi-chat-left-text me-2"></i> Mentoring</a>
        <a class="nav-link mb-2" href="tea_reports.php" data-panel="reports"><i class="bi bi-graph-up me-2"></i> Analytics & Reports</a>
        <a class="nav-link mb-2" href="tea_profile.php" data-panel="profile"><i class="bi bi-person-circle me-2"></i> Profile & Settings</a>
      </nav>
      <div class="mt-auto">
        <button class="btn btn-light w-100 mb-2" onclick="location.reload()">
          <i class="bi bi-arrow-clockwise me-2"></i> Refresh
        </button>
      </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="col p-4 app-grid">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="d-flex align-items-center gap-3">
          <button class="btn btn-outline-secondary d-lg-none" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
          <h2 class="mb-0">Profile</h2>
          <div class="small-muted ms-2">Manage your personal details</div>
        </div>
      </div>

      <!-- Profile Info -->
      <section id="profile-section" class="mb-4">
        <div class="card card-rounded p-4">
          <div class="d-flex align-items-center mb-4 gap-4">
            <img src="https://via.placeholder.com/100" alt="Profile Picture" class="profile-pic shadow-sm">
            <div>
              <h4 class="mb-1"><?= $teacher_name; ?></h4>
              <div class="text-muted"><?= $teacher_dept; ?></div>
              <div class="text-secondary small">ID: <?= $teacher_id; ?></div>
            </div>
          </div>

          <form id="profileForm">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-semibold">Full Name</label>
                <input type="text" class="form-control" name="name" value="<?= $teacher_name; ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Email</label>
                <input type="email" class="form-control" name="email" value="<?= $teacher_email; ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Department</label>
                <input type="text" class="form-control" name="dept" value="<?= $teacher_dept; ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Phone Number</label>
                <input type="text" class="form-control" name="phone" value="<?= $teacher_phone; ?>">
              </div>
              <div class="col-md-12">
                <label class="form-label fw-semibold">Bio / About</label>
                <textarea class="form-control" rows="3" name="bio" placeholder="Write a short bio about yourself..."></textarea>
              </div>
            </div>

            <div class="mt-4 text-end">
              <button type="button" class="btn btn-outline-secondary me-2" onclick="resetForm()">Reset</button>
              <button type="button" class="btn btn-primary" onclick="saveProfile()">Save Changes</button>
            </div>
          </form>
        </div>
      </section>

      <!-- Password Section -->
      <section id="password-section">
        <div class="card card-rounded p-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Change Password</h5>
            <button class="btn btn-outline-primary btn-sm" onclick="togglePasswordForm()">
              <i class="bi bi-key me-1"></i> Update
            </button>
          </div>

          <form id="passwordForm" style="display:none;">
            <div class="row g-3">
              <div class="col-md-4">
                <input type="password" class="form-control" placeholder="Current Password">
              </div>
              <div class="col-md-4">
                <input type="password" class="form-control" placeholder="New Password">
              </div>
              <div class="col-md-4">
                <input type="password" class="form-control" placeholder="Confirm New Password">
              </div>
            </div>
            <div class="text-end mt-3">
              <button type="button" class="btn btn-primary btn-sm">Save Password</button>
            </div>
          </form>
        </div>
      </section>
    </main>
  </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.sidebar .nav-link').forEach(link => link.classList.remove('active'));
  document.querySelector('.sidebar .nav-link[href="tea_profile.php"]').classList.add('active');
});

function toggleSidebar() {
  const sidebar = document.querySelector('.sidebar');
  sidebar.style.display = sidebar.style.display === 'none' ? 'block' : 'none';
}

function saveProfile() {
  alert('Profile saved successfully! (This can later connect to your backend update logic.)');
}

function resetForm() {
  document.getElementById('profileForm').reset();
}

function togglePasswordForm() {
  const form = document.getElementById('passwordForm');
  form.style.display = form.style.display === 'none' ? 'block' : 'none';
}
</script>

</body>
</html>
