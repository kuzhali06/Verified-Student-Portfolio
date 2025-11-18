<?php
session_start();
include 'db.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: stu_login.html");
    exit;
}

$student_id = (int) $_SESSION['student_id'];

// Fetch student details
$sql_student = "
    SELECT s.fullname, s.rollno, s.college, s.department, s.year, s.section, t.fullName
    FROM stu_signup_page s
    LEFT JOIN tea_signup_page t ON s.teacher_id = t.id
    WHERE s.id = ?
";
$stmt = $conn->prepare($sql_student);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$res = $stmt->get_result();
$student = $res->fetch_assoc() ?: [];
$stmt->close();

// Define variables safely
$student_name    = $student['fullname']   ?? 'Student';
$student_roll    = $student['rollno']     ?? 'N/A';
$student_college = $student['college']    ?? 'Unknown';
$student_dept    = $student['department'] ?? '';
$student_year    = $student['year']       ?? '';
$student_section = $student['section']    ?? '';
$teacher_name    = $student['teacher_name'] ?? 'Unknown';

// Fetch notifications sent *by teachers* for this student
$sql_notif = "
    SELECT n.title, n.message, n.created_at, t.fullName AS sender
    FROM notifications n
    LEFT JOIN tea_signup_page t ON n.teacher_id = t.id
    WHERE 
        (n.audience = 'all' AND n.sender_type = 'teacher')
        OR (n.audience = 'individual' AND n.student_id = ? AND n.sender_type = 'teacher')
    ORDER BY n.created_at DESC
";

$sql_photo = "SELECT photo_path FROM student_portfolios WHERE student_id = ? LIMIT 1";
$stmt = $conn->prepare($sql_photo);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$res_photo = $stmt->get_result();
$row_photo = $res_photo->fetch_assoc();
$stmt->close();

$student_profile_pic = !empty($row_photo['photo_path']) 
    ? $row_photo['photo_path'] 
    : 'https://via.placeholder.com/72?text=No+Photo';  // fallback

$stmt = $conn->prepare($sql_notif);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$res_notif = $stmt->get_result();
$notifications = $res_notif->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Notifications — Smart Student Hub</title>
    <!-- Same CSS and external JS includes as stu_dash.php -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.3.0/dist/chart.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <style>
        :root{
            --accent1: #4A90E2;
            --accent2: #7B61FF;
            --muted: #6c757d;
            --card-radius: 14px;
        }
        html,body { height:100%; }
        body {
            font-family: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
            background: linear-gradient(180deg,#f3f6ff 0%, #ffffff 100%);
            color:#222;
            margin:0;
            padding:0;
        }

        /* Sidebar */
        .sidebar {
            min-height:100vh;
            background: linear-gradient(180deg, var(--accent2), var(--accent1));
            color:white;
            padding:1.25rem;
            border-radius:0 18px 18px 0;
        }
        .logo { font-weight:700; font-size:1.15rem; letter-spacing:0.2px; }
        .nav-link { color:rgba(255,255,255,0.95); border-radius:10px; }
        .nav-link.active { background:rgba(255,255,255,0.08); box-shadow: inset 0 0 0 1px rgba(255,255,255,0.03); }
        .small-muted { color:var(--muted); font-size:.9rem; }

        /* cards */
        .card-rounded { border-radius: var(--card-radius); box-shadow: 0 6px 20px rgba(18,38,63,0.06); }

        .profile-pic { width:72px; height:72px; object-fit:cover; border-radius:12px; }

        .activity-file-thumb { max-width: 110px; max-height:70px; object-fit:cover; border-radius:6px; }
        .badge-status { font-size: .78rem; border-radius:8px; padding:.35rem .6rem; }

        .cert-thumb { width:86px; height:60px; object-fit:cover; border-radius:8px; border:1px solid #eee; }

        /* responsive tweaks */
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
                    <i class="bi bi-person-badge me-2"></i> Smart Student Hub
                </div>
            </div>

             <div class="mb-4 d-flex gap-3">
        <div>
          <div class="fs-6 fw-bold">Welcome</div>
          <div class="fs-6 fw-bold"><?= htmlspecialchars($student_name) ?></div>
          <div class="fs-6">Roll: <?= htmlspecialchars($student_roll) ?> </div>
        </div>
      </div>

            <nav class="nav flex-column mb-3">
                <a class="nav-link mb-2" href="stu_dash.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
                <a class="nav-link mb-2" href="stu_activities.php"><i class="bi bi-journal-text me-2"></i> Activities</a>
                <a class="nav-link mb-2" href="stu_portfolio.php"><i class="bi bi-briefcase me-2"></i> Portfolio</a>
                <a class="nav-link active mb-2" href="stu_notifications.php"><i class="bi bi-bell me-2"></i> Notifications <span id="notifBadge" class="badge bg-light text-primary ms-2">0</span></a>
                <a class="nav-link mb-2" href="#" data-bs-toggle="modal" data-bs-target="#settingsModal"><i class="bi bi-gear me-2"></i> Account Settings</a>
                <a class="nav-link mb-2 text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
            </nav>

            <div class="mt-auto">
                <button class="btn btn-light w-100 mb-2" data-bs-toggle="modal" data-bs-target="#uploadModal"><i class="bi bi-cloud-upload me-2"></i> Upload Activity</button>
                <button class="btn btn-outline-light w-100 mb-2" onclick="downloadPortfolioPDF()"><i class="bi bi-file-earmark-pdf me-2"></i> Download Portfolio</button>
                <button class="btn btn-outline-light w-100" onclick="init()"><i class="bi bi-arrow-clockwise me-2"></i> Refresh</button>
            </div>
        </aside>
        
        <main class="col-12 col-lg-9 p-4 app-grid">
                   

            <!-- NOTIFICATIONS CONTENT -->
            <section id="panel-notifications">
                <div class="card card-rounded p-3">
                    <h5 class="mb-0">Notifications</h5>
                    <div class="small-muted mb-2">Pending approvals and faculty responses</div>
                    <?php if (empty($notifications)): ?>
  <div class="alert alert-info">No notifications yet.</div>
<?php else: ?>
  <?php foreach ($notifications as $n): ?>
    <div class="list-group-item">
      <div class="fw-semibold"><?= htmlspecialchars($n['title']) ?></div>
      <div><?= htmlspecialchars($n['message']) ?></div>
      <small class="text-muted">By <?= htmlspecialchars($n['sender'] ?? 'System') ?> — <?= htmlspecialchars($n['created_at']) ?></small>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

                </div>
            </section>
            <!-- END NOTIFICATIONS CONTENT -->
<!-- SEND NOTIFICATION SECTION -->
<div class="card card-rounded p-3 mt-4">
  <h5 class="mb-3">Send Notification to Teacher</h5>
  <form method="POST" action="stu_send_notification.php">
    <div class="mb-3">
      <label class="form-label fw-semibold">Title</label>
      <input type="text" name="title" class="form-control" placeholder="Enter title..." required>
    </div>

    <div class="mb-3">
      <label class="form-label fw-semibold">Message</label>
      <textarea name="message" class="form-control" rows="3" placeholder="Enter your message..." required></textarea>
    </div>

    <button type="submit" class="btn btn-primary">
      <i class="bi bi-send me-2"></i>Send Notification
    </button>
  </form>
</div>

        </main>
    </div>
</div>

<?php include 'modals.php'; // Include the modals separately ?>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="global_student_scripts.js"></script>

<script>
    let originalProfilePic = null;

document.addEventListener('DOMContentLoaded', () => {
    // Save the profile picture initially
    const profilePic = document.getElementById('studentProfilePic');
    if (profilePic) originalProfilePic = profilePic.src;

    // Run init safely
    init().then(() => {
        renderNotifications();

        // Restore the image if JS removed it
        const pic = document.getElementById('studentProfilePic');
        if (pic && (!pic.src || pic.src.includes('undefined') || pic.src === '')) {
            pic.src = originalProfilePic;
        }

        // Highlight the correct nav link
        document.querySelectorAll('.sidebar .nav-link').forEach(link => link.classList.remove('active'));
        document.querySelector('.sidebar .nav-link[href="stu_notifications.php"]').classList.add('active');
    });
});
    document.addEventListener('DOMContentLoaded', () => {
        init().then(() => {
            renderNotifications();
            // Highlight the correct nav link for this page
            document.querySelectorAll('.sidebar .nav-link').forEach(link => link.classList.remove('active'));
            document.querySelector('.sidebar .nav-link[href="stu_notifications.php"]').classList.add('active');
        });
    });
    
function toggleStudentSelect(value) {
  document.getElementById('studentSelect').style.display = value === 'individual' ? 'block' : 'none';
}
    function remindFaculty(activityId) {
        alert('Reminder sent to faculty (demo). Implement backend endpoint to notify faculty.');
        // TODO: Implement actual AJAX call to backend to send reminder
    }
</script>

</body>
</html>