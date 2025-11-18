<?php
session_start();
include 'db.php';

// Redirect to login if not logged in
if (!isset($_SESSION['teacher_id'])) {
    header("Location: tea_login.html");
    exit;
}

$teacher_name = $_SESSION['teacher_name'] ?? 'Teacher';
$teacher_dept = $_SESSION['teacher_dept'] ?? 'Department';

// Example query for notifications (to integrate later)
// $teacher_id = $_SESSION['teacher_id'];
// $query = "SELECT * FROM notifications WHERE teacher_id='$teacher_id' ORDER BY created_at DESC";
// $result = mysqli_query($conn, $query);
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Notifications — Smart Student Hub</title>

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

    .notification-item {
      border-left: 4px solid var(--accent1);
      padding: 0.75rem 1rem;
      border-radius: 10px;
      background: #fff;
      margin-bottom: 0.75rem;
      transition: all 0.2s ease;
    }
    .notification-item:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }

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
          <h2 class="mb-0">Notifications</h2>
          <div class="small-muted ms-2">Latest updates for you</div>
        </div>
      </div>

      <section id="notifications-section">
  <div class="card card-rounded p-3">
    <h5 class="mb-0">Notifications</h5>
    <div class="small-muted mb-2">Messages from students and system updates</div>

    <?php
    $teacher_id = $_SESSION['teacher_id'];
    $sql = "
    SELECT n.title, n.message, n.created_at, s.fullname AS sender_name
    FROM notifications n
    LEFT JOIN stu_signup_page s ON n.student_id = s.id
    WHERE n.teacher_id = ? AND n.sender_type = 'student'
    ORDER BY n.created_at DESC
";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            echo "
            <div class='notification-item'>
                <div class='fw-semibold'>" . htmlspecialchars($row['title']) . "</div>
                <div>" . htmlspecialchars($row['message']) . "</div>
                <small class='text-muted'>From " . htmlspecialchars($row['sender_name'] ?? 'System') . " — " . htmlspecialchars($row['created_at']) . "</small>
            </div>
            ";
        }
    } else {
        echo "<div class='alert alert-info'>No notifications yet.</div>";
    }
    $stmt->close();
    ?>
  </div>
</section>

      <div class="card card-rounded p-3 mb-4">
  <h5 class="mb-3">Send Notification</h5>
  <form id="notifyForm" method="POST" action="send_notification.php">
    <div class="mb-3">
      <label class="form-label fw-semibold">Select Recipient</label>
      <select name="receiver" class="form-select" required>
        <option value="all">All Students</option>
        <?php
          $teacher_id = $_SESSION['teacher_id'];
          $res = $conn->query("SELECT id, fullname, rollno FROM stu_signup_page WHERE teacher_id=$teacher_id");
          while ($stu = $res->fetch_assoc()) {
            echo "<option value='{$stu['id']}'>{$stu['fullname']} ({$stu['rollno']})</option>";
          }
        ?>
      </select>
    </div>

    <div class="mb-3">
      <label class="form-label fw-semibold">Title</label>
      <input type="text" name="title" class="form-control" placeholder="Enter title..." required>
    </div>

    <div class="mb-3">
      <label class="form-label fw-semibold">Message</label>
      <textarea name="message" class="form-control" rows="3" placeholder="Enter your message..." required></textarea>
    </div>

    <button type="submit" class="btn btn-primary">Send Notification</button>
  </form>
</div>

    </main>
  </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.sidebar .nav-link').forEach(link => link.classList.remove('active'));
  document.querySelector('.sidebar .nav-link[href="notifications.php"]').classList.add('active');
  loadNotifications();
});

function loadNotifications() {
  // Example notifications (replace with DB or AJAX)
  const notifications = [
    { title: "New student joined", msg: "A new student has been added to your section.", time: "2 mins ago" },
    { title: "Certificate Pending", msg: "2 certificates awaiting verification.", time: "1 hour ago" },
    { title: "System Update", msg: "Dashboard updated with new features.", time: "Yesterday" }
  ];

  const container = document.getElementById("notificationContainer");
  container.innerHTML = notifications.map(n => `
    <div class="notification-item">
      <div class="fw-semibold">${n.title}</div>
      <div class="text-muted small">${n.msg}</div>
      <div class="small text-secondary"><i class="bi bi-clock me-1"></i>${n.time}</div>
    </div>
  `).join('');
}

function toggleSidebar() {
  const sidebar = document.querySelector('.sidebar');
  sidebar.style.display = sidebar.style.display === 'none' ? 'block' : 'none';
}
</script>

</body>
</html>
