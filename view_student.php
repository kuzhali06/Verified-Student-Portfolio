<?php
session_start();
include 'db.php';

if (!isset($_SESSION['teacher_id'])) {
  header("Location: tea_login.html");
  exit;
}

if (!isset($_GET['id'])) {
  die("Student ID not provided.");
}

$student_id = intval($_GET['id']);

// Fetch student basic info
$student_stmt = $conn->prepare("SELECT fullname, rollno, section, year FROM stu_signup_page WHERE id = ?");
$student_stmt->bind_param("i", $student_id);
$student_stmt->execute();
$student_info = $student_stmt->get_result()->fetch_assoc();
$student_stmt->close();

// Fetch academic activities
$academic = $conn->prepare("SELECT * FROM academic_activities WHERE student_id = ?");
$academic->bind_param("i", $student_id);
$academic->execute();
$academic_result = $academic->get_result();
$academic->close();

// Fetch co-curricular activities
$co_curricular = $conn->prepare("SELECT * FROM co_curricular_activities WHERE student_id = ?");
$co_curricular->bind_param("i", $student_id);
$co_curricular->execute();
$co_curricular_result = $co_curricular->get_result();
$co_curricular->close();

// Fetch extra-curricular activities
$extra_curricular = $conn->prepare("SELECT * FROM extra_curricular_activities WHERE student_id = ?");
$extra_curricular->bind_param("i", $student_id);
$extra_curricular->execute();
$extra_curricular_result = $extra_curricular->get_result();
$extra_curricular->close();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($student_info['fullname']); ?> — Student Profile</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #eef2ff, #ffffff);
      font-family: 'Poppins', sans-serif;
      color: #333;
    }
    .profile-header {
      background: linear-gradient(120deg, #4A90E2, #7B61FF);
      color: white;
      border-radius: 15px;
      padding: 2rem;
      box-shadow: 0 6px 20px rgba(0,0,0,0.1);
    }
    .section-card {
      border-radius: 15px;
      box-shadow: 0 4px 16px rgba(0,0,0,0.08);
      border: none;
    }
    .accordion-button:not(.collapsed) {
      color: #4A90E2;
      background-color: #eef2ff;
      font-weight: 600;
    }
    table th {
      background: #f8f9fa;
    }
    .btn-back {
      border-radius: 8px;
      background-color: #4A90E2;
      color: white;
      font-weight: 500;
    }
    .btn-back:hover {
      background-color: #3c7cd9;
      color: white;
    }
    .proof-link {
      color: #4A90E2;
      text-decoration: none;
      font-weight: 500;
    }
    .proof-link:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>

<div class="container py-4">

  <!-- Back Button -->
  <a href="tea_students.php" class="btn btn-back mb-3">
    <i class="bi bi-arrow-left-circle me-1"></i> Back to Students
  </a>

  <!-- Student Header -->
  <div class="profile-header mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between">
    <div>
      <h3 class="mb-1"><?= htmlspecialchars($student_info['fullname']); ?></h3>
      <p class="mb-0">Roll No: <?= htmlspecialchars($student_info['rollno']); ?> | Section: <?= htmlspecialchars($student_info['section']); ?> | Year: <?= htmlspecialchars($student_info['year']); ?></p>
    </div>
    <div class="mt-3 mt-md-0">
      <i class="bi bi-person-badge" style="font-size: 3rem;"></i>
    </div>
  </div>

  <!-- Accordion Sections -->
  <div class="accordion" id="studentAccordion">

    <!-- Academic Activities -->
    <div class="accordion-item section-card mb-3">
      <h2 class="accordion-header" id="headingOne">
        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#academicCollapse" aria-expanded="true">
          <i class="bi bi-book me-2 text-primary"></i> Academic Activities
        </button>
      </h2>
      <div id="academicCollapse" class="accordion-collapse collapse show" data-bs-parent="#studentAccordion">
        <div class="accordion-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle">
              <thead class="table-light">
                <tr>
                  <th>Semester</th>
                  <th>GPA</th>
                  <th>CGPA</th>
                  <th>Mini Project</th>
                  <th>Research Papers</th>
                  <th>Courses</th>
                  <th>Proof</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($academic_result->num_rows > 0): ?>
                  <?php while ($row = $academic_result->fetch_assoc()): ?>
                    <tr>
                      <td><?= htmlspecialchars($row['semester']); ?></td>
                      <td><?= htmlspecialchars($row['gpa']); ?></td>
                      <td><?= htmlspecialchars($row['cgpa']); ?></td>
                      <td><?= htmlspecialchars($row['mini_project_title']); ?></td>
                      <td><?= htmlspecialchars($row['research_papers']); ?></td>
                      <td><?= htmlspecialchars($row['curriculum_courses']); ?></td>
                      <td>
                        <?php if ($row['proof_file']): ?>
                          <a href="<?= htmlspecialchars($row['proof_file']); ?>" target="_blank" class="proof-link">View</a>
                        <?php else: ?>—<?php endif; ?>
                      </td>
                    </tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr><td colspan="7" class="text-center text-muted">No academic records found.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Co-Curricular Activities -->
    <div class="accordion-item section-card mb-3">
      <h2 class="accordion-header" id="headingTwo">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#coCurricularCollapse">
          <i class="bi bi-award me-2 text-success"></i> Co-Curricular Activities
        </button>
      </h2>
      <div id="coCurricularCollapse" class="accordion-collapse collapse" data-bs-parent="#studentAccordion">
        <div class="accordion-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle">
              <thead class="table-light">
                <tr>
                  <th>Type</th>
                  <th>Title</th>
                  <th>Organization</th>
                  <th>Level</th>
                  <th>Date</th>
                  <th>Status</th>
                  <th>Proof</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($co_curricular_result->num_rows > 0): ?>
                  <?php while ($row = $co_curricular_result->fetch_assoc()): ?>
                    <tr>
                      <td><?= htmlspecialchars($row['type']); ?></td>
                      <td><?= htmlspecialchars($row['title']); ?></td>
                      <td><?= htmlspecialchars($row['organization']); ?></td>
                      <td><?= htmlspecialchars($row['level']); ?></td>
                      <td><?= htmlspecialchars($row['date']); ?></td>
                      <td>
                        <?php
                          $statusColor = [
                            'Approved' => 'text-success fw-semibold',
                            'Rejected' => 'text-danger fw-semibold',
                            'Pending' => 'text-warning fw-semibold'
                          ];
                        ?>
                        <span class="<?= $statusColor[$row['status']] ?? ''; ?>"><?= htmlspecialchars($row['status']); ?></span>
                      </td>
                      <td>
                        <?php if ($row['proof_file']): ?>
                          <a href="<?= htmlspecialchars($row['proof_file']); ?>" target="_blank" class="proof-link">View</a>
                        <?php else: ?>—<?php endif; ?>
                      </td>
                    </tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr><td colspan="7" class="text-center text-muted">No co-curricular records found.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Extra-Curricular Activities -->
    <div class="accordion-item section-card">
      <h2 class="accordion-header" id="headingThree">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#extraCurricularCollapse">
          <i class="bi bi-star me-2 text-warning"></i> Extra-Curricular Activities
        </button>
      </h2>
      <div id="extraCurricularCollapse" class="accordion-collapse collapse" data-bs-parent="#studentAccordion">
        <div class="accordion-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle">
              <thead class="table-light">
                <tr>
                  <th>Type</th>
                  <th>Date</th>
                  <th>Description</th>
                  <th>Achievements</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($extra_curricular_result->num_rows > 0): ?>
                  <?php while ($row = $extra_curricular_result->fetch_assoc()): ?>
                    <tr>
                      <td><?= htmlspecialchars($row['type']); ?></td>
                      <td><?= htmlspecialchars($row['date']); ?></td>
                      <td><?= htmlspecialchars($row['description']); ?></td>
                      <td><?= htmlspecialchars($row['achievements']); ?></td>
                    </tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr><td colspan="4" class="text-center text-muted">No extra-curricular records found.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

  </div><!-- /Accordion -->

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
