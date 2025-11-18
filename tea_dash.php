<?php
session_start();
include 'db.php'; // as you confirmed

// ---------- Simple JSON endpoint for live counts ----------
if (isset($_GET['action']) && $_GET['action'] === 'counts') {
    header('Content-Type: application/json; charset=utf-8');
    if (!isset($_SESSION['teacher_id'])) {
        echo json_encode(['error' => 'unauthenticated']);
        exit;
    }
    $teacher_id = intval($_SESSION['teacher_id']);

    $sql = "
      SELECT
        SUM(CASE WHEN cca.status = 'Pending' THEN 1 ELSE 0 END) AS pending_count,
        SUM(CASE WHEN cca.status = 'Approved' THEN 1 ELSE 0 END) AS approved_count,
        SUM(CASE WHEN cca.status = 'Rejected' THEN 1 ELSE 0 END) AS rejected_count
      FROM co_curricular_activities cca
      JOIN stu_signup_page s ON cca.student_id = s.id
      WHERE s.teacher_id = ?
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Ensure numeric
    $pending = (int) ($res['pending_count'] ?? 0);
    $approved = (int) ($res['approved_count'] ?? 0);
    $rejected = (int) ($res['rejected_count'] ?? 0);

    echo json_encode([
        'pending' => $pending,
        'approved' => $approved,
        'rejected' => $rejected
    ]);
    exit;
}
// ---------- End JSON endpoint ----------

// If here, render full page.
if (!isset($_SESSION['teacher_id'])) {
    header("Location: tea_login.html");
    exit;
}
$teacher_id = intval($_SESSION['teacher_id']);

// Fetch teacher info for header/profile
$stmt = $conn->prepare("SELECT fullname, department, profile_photo FROM tea_signup_page WHERE id = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$teacher_row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$teacher_name = $teacher_row['fullname'] ?? 'Teacher';
$teacher_dept = $teacher_row['department'] ?? 'Department';
$photoPath = !empty($teacher_row['profile_photo']) ? htmlspecialchars($teacher_row['profile_photo']) : 'https://via.placeholder.com/88';

// Server-side initial counts (so page loads with numbers immediately)
$sql = "
  SELECT
    SUM(CASE WHEN cca.status = 'Pending' THEN 1 ELSE 0 END) AS pending_count,
    SUM(CASE WHEN cca.status = 'Approved' THEN 1 ELSE 0 END) AS approved_count,
    SUM(CASE WHEN cca.status = 'Rejected' THEN 1 ELSE 0 END) AS rejected_count
  FROM co_curricular_activities cca
  JOIN stu_signup_page s ON cca.student_id = s.id
  WHERE s.teacher_id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$stmt->close();

$pending_count = (int) ($res['pending_count'] ?? 0);
$approved_count = (int) ($res['approved_count'] ?? 0);
$rejected_count = (int) ($res['rejected_count'] ?? 0);

// (Optional) small sample of recent pending items to preview (for "pending for review" list)
$previewStmt = $conn->prepare("
  SELECT cca.id, cca.title, cca.organization, cca.date, cca.proof_file, s.fullname, s.rollno
  FROM co_curricular_activities cca
  JOIN stu_signup_page s ON cca.student_id = s.id
  WHERE s.teacher_id = ? AND cca.status = 'Pending'
  ORDER BY cca.created_at DESC
  LIMIT 6
");
$previewStmt->bind_param("i", $teacher_id);
$previewStmt->execute();
$previewResult = $previewStmt->get_result();
$pendingPreview = [];
while ($r = $previewResult->fetch_assoc()) {
    $pendingPreview[] = $r;
}
$previewStmt->close();

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Teacher Dashboard — Smart Student Hub</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    :root{
      --accent1: #4A90E2;
      --accent2: #7B61FF;
      --muted: #6c757d;
      --card-radius: 14px;
      --glass-bg: rgba(255,255,255,0.72);
      --glass-border: rgba(255,255,255,0.35);
    }
    html,body { height:100%; }
    body{
      font-family: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
      background: linear-gradient(180deg,#f3f6ff 0%, #ffffff 100%);
      color:#222;
      margin:0;
    }

    /* ---------- SIDEBAR (collapsible left) ---------- */
    .sidebar {
      position: fixed;
      left: 0;
      top: 0;
      bottom: 0;
      width: 76px; /* collapsed width */
      transition: width .28s ease, box-shadow .28s ease;
      z-index: 1020;
      padding: 1rem 0.6rem;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 1rem;
      backdrop-filter: blur(6px) saturate(120%);
      background: linear-gradient(180deg, rgba(123,97,255,0.95), rgba(74,144,226,0.95));
      border-top-right-radius: 18px;
      border-bottom-right-radius: 18px;
      box-shadow: 0 6px 30px rgba(74,144,226,0.12);
    }
    .sidebar.expanded { width: 240px; align-items: flex-start; padding-left: 1rem; padding-right:1rem; }
    .sidebar .brand { display:flex; gap:.6rem; align-items:center; color:white; font-weight:700; margin-left:4px; }
    .sidebar .brand i { font-size:1.25rem; opacity:0.95; }
    .sidebar .profile {
      width:100%;
      display:flex;
      gap:.75rem;
      align-items:center;
      opacity:0.98;
      padding:0.25rem;
      border-radius:10px;
    }
    .sidebar .profile img { width:44px; height:44px; object-fit:cover; border-radius:10px; border:2px solid rgba(255,255,255,0.12); }
    .sidebar .profile .meta { display:none; color:white; }
    .sidebar.expanded .profile .meta { display:block; }

    .sidebar nav { width:100%; display:flex; flex-direction:column; gap:6px; margin-top:6px; }
    .sidebar a.nav-item {
      color: rgba(255,255,255,0.95);
      display:flex;
      gap:.75rem;
      align-items:center;
      padding:.5rem;
      border-radius:10px;
      text-decoration:none;
      transition: background .18s ease, transform .12s ease;
    }
    .sidebar a.nav-item .icon { width:36px; text-align:center; font-size:1.15rem; }
    .sidebar a.nav-item .label { display:none; font-weight:600; }
    .sidebar.expanded a.nav-item .label { display:inline-block; }
    .sidebar a.nav-item:hover { background: rgba(255,255,255,0.06); transform: translateY(-2px); }
    .sidebar a.nav-item.active { background: rgba(255,255,255,0.08); box-shadow: inset 0 0 0 1px rgba(255,255,255,0.03); }

    .sidebar .badge-small { display:block; font-size:.72rem; background:rgba(255,255,255,0.12); color:white; padding:.18rem .5rem; border-radius:999px; }

    /* collapse hint for small screens */
    @media (max-width:991px) {
      .sidebar { left:0; top:0; width: 100%; height:auto; position:relative; flex-direction:row; align-items:center; padding:0.5rem; border-radius:0; }
      .sidebar.expanded { width:100%; }
    }

    /* ---------- MAIN ---------- */
    main.app {
      margin-left: 76px;
      padding: 2rem;
      transition: margin-left .28s ease;
    }
    main.app.shifted { margin-left: 240px; }

    .glass-card {
      background: var(--glass-bg);
      border: 1px solid var(--glass-border);
      border-radius: var(--card-radius);
      padding:1.25rem;
      box-shadow: 0 8px 30px rgba(18,38,63,0.06);
      backdrop-filter: blur(8px);
    }

    .hdr {
      display:flex;
      justify-content:space-between;
      align-items:center;
      gap:1rem;
      margin-bottom:1.25rem;
    }

    .title-gradient {
      background: linear-gradient(90deg,var(--accent1),var(--accent2));
      -webkit-background-clip:text;
      -webkit-text-fill-color:transparent;
      font-weight:700;
      font-size:1.4rem;
    }

    .stats-grid { display:grid; grid-template-columns: repeat(3,1fr); gap:1rem; margin-top:.5rem; }
    .stat-card { padding:1rem; display:flex; gap:1rem; align-items:center; }
    .stat-card .num { font-size:1.6rem; font-weight:700; }
    .stat-card .label { color:var(--muted); font-size:.9rem; }

    .pending-badge { font-weight:700; padding:.45rem .7rem; border-radius:999px; }

    /* pending list */
    .pending-list .list-item {
      display:flex; gap:.85rem; align-items:center; padding:.6rem; border-radius:10px;
      transition: transform .12s ease, box-shadow .12s ease;
    }
    .pending-list .list-item:hover { transform: translateY(-4px); box-shadow: 0 12px 30px rgba(18,38,63,0.06); }
    .cert-thumb { width:88px; height:62px; object-fit:cover; border-radius:8px; border:1px solid #eee; }

    /* small helpers */
    .muted { color:var(--muted); font-size:.9rem; }
    .btn-approve { background: linear-gradient(90deg,#36c26b,#2aa550); color:white; border:none; border-radius:999px; padding:.35rem .9rem; }
    .btn-reject { background: linear-gradient(90deg,#f25757,#d93333); color:white; border:none; border-radius:999px; padding:.35rem .9rem; }

    @media (max-width:768px) {
      .stats-grid { grid-template-columns: 1fr; }
      main.app { padding:1rem; margin-left:0; }
    }
  </style>
</head>
<body>

  <!-- SIDEBAR -->
  <aside id="sidebar" class="sidebar" title="Menu">
    <div class="brand" id="brand">
      <i class="bi bi-mortarboard-fill"></i>
      <div class="brand-text" style="display:none;">Smart Student Hub</div>
    </div>

    <div class="profile">
      <img src="<?= $photoPath ?>" alt="Profile">
      <div class="meta">
        <div style="font-weight:700; color:#fff;"><?= htmlspecialchars($teacher_name); ?></div>
        <div class="muted" style="font-size:.82rem; color:rgba(255,255,255,0.9);"><?= htmlspecialchars($teacher_dept); ?></div>
      </div>
    </div>

    <nav>
      <a class="nav-item active" href="tea_dash.php" data-panel="overview">
        <span class="icon"><i class="bi bi-speedometer2"></i></span>
        <span class="label">Overview</span>
      </a>
      <a class="nav-item" href="tea_verify.php" data-panel="verify">
        <span class="icon"><i class="bi bi-file-earmark-check"></i></span>
        <span class="label">Verify</span>
        <span style="margin-left:auto;" class="badge-small" id="sidePendingBadge"><?= $pending_count ?></span>
      </a>
      <a class="nav-item" href="tea_students.php" data-panel="students">
        <span class="icon"><i class="bi bi-people"></i></span>
        <span class="label">Students</span>
      </a>
      <a class="nav-item" href="tea_profile.php" data-panel="profile">
        <span class="icon"><i class="bi bi-person-circle"></i></span>
        <span class="label">Profile</span>
      </a>
      <a class="nav-item text-danger" href="tea_logout.php">
        <span class="icon"><i class="bi bi-box-arrow-right"></i></span>
        <span class="label">Logout</span>
      </a>
    </nav>

    <div style="margin-top:auto; width:100%; display:flex; flex-direction:column; gap:.5rem;">
      <button class="btn btn-sm btn-light" id="sidebarToggle" title="Expand / Collapse"><i class="bi bi-chevron-right"></i></button>
    </div>
  </aside>

  <!-- MAIN -->
  <main id="mainApp" class="app">
    <div class="hdr">
      <div>
        <div class="title-gradient">Welcome, <?= htmlspecialchars($teacher_name); ?></div>
        <div class="muted">Manage and verify student achievements</div>
      </div>
      <div style="display:flex; align-items:center; gap:1rem;">
        <div class="text-end">
          <div style="font-weight:700;"><?= htmlspecialchars($teacher_name); ?></div>
          <div class="muted" style="font-size:.88rem;"><?= htmlspecialchars($teacher_dept); ?></div>
        </div>
        <img src="<?= $photoPath ?>" alt="profile" style="width:46px;height:46px;border-radius:10px;object-fit:cover;margin-left:.5rem;">
      </div>
    </div>

    <!-- STATS -->
    <div class="glass-card">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
        <div>
          <div style="font-weight:700;">Certificate Overview</div>
          <div class="muted">Real-time summary for your students</div>
        </div>
        <div style="display:flex; gap:.5rem; align-items:center;">
          <div class="muted" style="font-size:.9rem;">Auto-refresh</div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="autoRefreshToggle" checked>
            <label class="form-check-label muted" for="autoRefreshToggle" style="font-size:.8rem;">On</label>
          </div>
        </div>
      </div>

      <div class="stats-grid">
        <div class="glass-card stat-card">
          <div>
            <div class="label">Pending</div>
            <div class="num text-warning" id="pendingNum"><?= $pending_count ?></div>
            <div class="muted" style="margin-top:.45rem;">Needs review</div>
          </div>
          <div style="margin-left:auto; font-size:1.6rem; color:#e6a23c;"><i class="bi bi-hourglass-split"></i></div>
        </div>

        <div class="glass-card stat-card">
          <div>
            <div class="label">Approved</div>
            <div class="num text-success" id="approvedNum"><?= $approved_count ?></div>
            <div class="muted" style="margin-top:.45rem;">Verified items</div>
          </div>
          <div style="margin-left:auto; font-size:1.6rem; color:#28a745;"><i class="bi bi-check-circle"></i></div>
        </div>

        <div class="glass-card stat-card">
          <div>
            <div class="label">Rejected</div>
            <div class="num text-danger" id="rejectedNum"><?= $rejected_count ?></div>
            <div class="muted" style="margin-top:.45rem;">Invalid / needs correction</div>
          </div>
          <div style="margin-left:auto; font-size:1.6rem; color:#dc3545;"><i class="bi bi-x-circle"></i></div>
        </div>
      </div>
    </div>

    <!-- PENDING PREVIEW -->
    <div style="height:18px;"></div>
    <div class="glass-card">
      <div style="display:flex; justify-content:space-between; align-items:center;">
        <div>
          <h5 class="mb-0">Pending for Review</h5>
          <div class="muted">Newest uploads awaiting your action</div>
        </div>
        <div>
          <a href="tea_verify.php" class="btn btn-sm btn-outline-primary">Open full verify panel</a>
        </div>
      </div>

      <div class="mt-3 pending-list">
        <?php if (empty($pendingPreview)): ?>
          <div class="muted p-3">No pending items right now.</div>
        <?php else: ?>
          <div class="row g-3">
            <?php foreach ($pendingPreview as $p): ?>
              <div class="col-md-6">
                <div class="list-item glass-card d-flex">
                  <img src="<?= htmlspecialchars($p['proof_file'] ?: 'https://via.placeholder.com/120x80') ?>" class="cert-thumb" alt="proof">
                  <div>
                    <div style="font-weight:700;"><?= htmlspecialchars($p['title'] ?: 'Untitled') ?></div>
                    <div class="muted"><?= htmlspecialchars($p['organization'] ?: '') ?> • <?= htmlspecialchars($p['rollno'] ?: '') ?></div>
                    <div style="margin-top:.5rem;">
                      <a href="view_co_curricular.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary me-1">Open</a>
                      <button class="btn btn-sm btn-approve" onclick="quickAction(<?= $p['id'] ?>,'Approved')"><i class="bi bi-check2"></i> Approve</button>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

  </main>

  <!-- notification preview (floating) -->
  <div id="notifPreview" style="position:fixed; right:20px; bottom:20px; z-index:1200;"></div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Sidebar behavior
    const sidebar = document.getElementById('sidebar');
    const mainApp = document.getElementById('mainApp');
    const sidebarToggle = document.getElementById('sidebarToggle');

    let expanded = false;
    // Expand on hover (desktop)
    sidebar.addEventListener('mouseenter', () => {
      if (window.innerWidth > 991) {
        sidebar.classList.add('expanded');
        mainApp.classList.add('shifted');
      }
    });
    sidebar.addEventListener('mouseleave', () => {
      if (window.innerWidth > 991) {
        if (!expanded) {
          sidebar.classList.remove('expanded');
          mainApp.classList.remove('shifted');
        }
      }
    });

    // Toggle collapse/expand on click (useful on mobile & to lock)
    sidebarToggle.addEventListener('click', () => {
      expanded = !sidebar.classList.contains('expanded');
      if (expanded) {
        sidebar.classList.add('expanded');
        mainApp.classList.add('shifted');
        sidebarToggle.innerHTML = '<i class="bi bi-chevron-left"></i>';
      } else {
        sidebar.classList.remove('expanded');
        mainApp.classList.remove('shifted');
        sidebarToggle.innerHTML = '<i class="bi bi-chevron-right"></i>';
      }
    });

    // ------------- Live counts polling -------------
    const pendingEl = document.getElementById('pendingNum');
    const approvedEl = document.getElementById('approvedNum');
    const rejectedEl = document.getElementById('rejectedNum');
    const sidePendingBadge = document.getElementById('sidePendingBadge');
    const autoRefreshToggle = document.getElementById('autoRefreshToggle');

    async function fetchCounts() {
      try {
        const res = await fetch(window.location.pathname + '?action=counts', { cache: 'no-store' });
        if (!res.ok) throw new Error('Network error');
        const json = await res.json();
        if (json && !json.error) {
          pendingEl.innerText = json.pending;
          approvedEl.innerText = json.approved;
          rejectedEl.innerText = json.rejected;
          sidePendingBadge.innerText = json.pending;
        }
      } catch (err) {
        console.warn('Could not fetch counts:', err);
      }
    }

    // Poll every 5 seconds (if toggle enabled)
    let pollInterval = null;
    function startPolling() {
      if (pollInterval) clearInterval(pollInterval);
      pollInterval = setInterval(() => {
        if (autoRefreshToggle.checked) fetchCounts();
      }, 5000);
    }
    autoRefreshToggle.addEventListener('change', () => {
      if (autoRefreshToggle.checked) startPolling();
      else if (pollInterval) clearInterval(pollInterval);
    });

    // initial start
    startPolling();

    // Quick action helper (calls simple server endpoint to update status)
    async function quickAction(id, status) {
      if (!confirm(`Mark item #${id} as ${status}?`)) return;
      try {
        const resp = await fetch('co_curricular_action.php', { // create this endpoint to accept id,status by POST
          method: 'POST',
          headers: {'Content-Type': 'application/x-www-form-urlencoded'},
          body: `id=${encodeURIComponent(id)}&status=${encodeURIComponent(status)}`
        });
        const txt = await resp.text();
        if (txt.trim() === 'success') {
          // refresh counts & UI
          fetchCounts();
          // Optionally remove the preview card - for simplicity, reload to reflect everything
          location.reload();
        } else {
          alert('Action failed: ' + txt);
        }
      } catch (err) {
        alert('Request failed: ' + err.message);
      }
    }

    // Safety: update counts on visibility change (so when teacher comes back to tab)
    document.addEventListener('visibilitychange', () => {
      if (!document.hidden) fetchCounts();
    });

  </script>
</body>
</html>
