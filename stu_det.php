<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include 'db.php';

if (!$conn) {
    die("❌ Database connection not established!");
}

// Redirect to login if not logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: stu_login.html");
    exit;
}

$student_id = $_SESSION['student_id'];

// Fetch existing portfolio data
$portfolio_data = [
    'photo_path'        => '',
    'career_objective'  => '',
    'linkedin_link'     => '',
    'github_link'       => '',
    'website_link'      => '',
    'education'         => '',
    'technical_skills'  => '',
    'soft_skills'       => ''
];

$stmt = $conn->prepare("SELECT * FROM student_portfolios WHERE student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $portfolio_data = $result->fetch_assoc();
}
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Portfolio Details | Verified Student Portfolio</title>

  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

  <style>
    :root {
      --primary-color: #5B42F3; /* A vibrant purple */
      --secondary-color: #6A11CB; /* Darker purple for gradient */
      --accent-color: #F8B400; /* Bright yellow for highlights */
      --text-dark: #333;
      --text-light: #555;
      --bg-light: #f8f9fa;
      --card-bg: #fff;
      --border-color: #e0e0e0;
    }

    body {
      background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
      font-family: 'Poppins', sans-serif;
      color: var(--text-dark);
      padding: 40px 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .container {
      max-width: 900px;
      background: var(--card-bg);
      border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
      padding: 40px;
    }
    h2 {
      color: var(--primary-color);
      font-family: 'Montserrat', sans-serif;
      font-weight: 700;
      margin-bottom: 10px;
    }
    h5 {
      color: var(--primary-color);
      font-family: 'Montserrat', sans-serif;
      font-weight: 600;
      border-bottom: 2px solid var(--primary-color);
      padding-bottom: 8px;
      margin-bottom: 25px;
      display: inline-block;
    }
    label {
      font-weight: 500;
      margin-top: 10px;
      color: var(--text-light);
    }
    .form-control {
      border-radius: 10px;
      padding: 12px 15px;
      border: 1px solid var(--border-color);
      transition: all 0.3s ease;
    }
    .form-control:focus {
      border-color: var(--primary-color);
      box-shadow: 0 0 0 0.25rem rgba(91, 66, 243, 0.25); /* Primary color with transparency */
      background-color: var(--bg-light);
    }
    .input-group-text {
        background-color: var(--primary-color);
        color: #fff;
        border: 1px solid var(--primary-color);
        border-radius: 10px 0 0 10px !important;
        padding: 0.75rem 1rem;
    }
    .btn-custom {
      background-color: var(--primary-color);
      color: #fff;
      font-weight: 600;
      border-radius: 10px;
      padding: 12px 30px;
      transition: all 0.3s ease;
      border: none;
    }
    .btn-custom:hover {
      background-color: var(--secondary-color);
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }
    .photo-preview {
      width: 120px;
      height: 120px;
      border-radius: 50%;
      object-fit: cover;
      display: none;
      margin-top: 15px;
      border: 4px solid var(--accent-color);
      box-shadow: 0 0 15px rgba(0,0,0,0.1);
    }
    .form-section {
      background: var(--bg-light);
      border-radius: 15px;
      padding: 25px;
      margin-bottom: 30px;
      border: 1px solid var(--border-color);
      transition: all 0.3s ease;
    }
    .form-section:hover {
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        border-color: var(--primary-color);
    }
    .required::after {
      content: " *";
      color: var(--accent-color);
      margin-left: 4px;
    }
    .progress-bar {
        background-color: var(--accent-color);
        transition: width 0.6s ease;
    }
    .progress-container {
        margin-bottom: 30px;
        background-color: #e9ecef;
        border-radius: 10px;
        height: 10px;
        overflow: hidden;
    }
  </style>
</head>
<body>
  <div class="container">
    <h2 class="text-center mb-2">Create Your Verified Portfolio</h2>
    <p class="text-center text-muted mb-4">Showcase your skills and achievements to the world!</p>

    <div class="progress-container">
        <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" id="portfolio-progress"></div>
    </div>

    <form action="save_portfolio.php" method="POST" enctype="multipart/form-data">
      <div class="form-section">
        <h5><i class="fas fa-user-circle me-2"></i> Profile Information</h5>
        <div class="row g-3">
          <div class="col-md-6">
            <label for="photo" class="form-label required">Upload Profile Photo</label>
            <input type="file" class="form-control" name="photo" id="photo" accept="image/*">
            <?php if (!empty($portfolio_data['photo_path'])): ?>
              <div class="d-flex justify-content-center">
                <img src="<?= htmlspecialchars($portfolio_data['photo_path']) ?>" class="photo-preview" alt="Photo Preview" style="display:block;">
              </div>
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label for="career_objective" class="form-label required">Career Objective</label>
            <textarea class="form-control" name="career_objective" id="career_objective" rows="4" required><?= htmlspecialchars($portfolio_data['career_objective']) ?></textarea>
          </div>
        </div>
      </div>

      <!-- Links -->
      <div class="form-section">
        <h5><i class="fas fa-link me-2"></i> Online Profiles</h5>
        <div class="row g-3">
          <div class="col-md-6">
            <label for="linkedin" class="form-label required">LinkedIn Profile Link</label>
            <input type="url" class="form-control" name="linkedin_link" id="linkedin" value="<?= htmlspecialchars($portfolio_data['linkedin_link']) ?>" required>
          </div>
          <div class="col-md-6">
            <label for="github" class="form-label required">GitHub Profile Link</label>
            <input type="url" class="form-control" name="github_link" id="github" value="<?= htmlspecialchars($portfolio_data['github_link']) ?>" required>
          </div>
        </div>
        <div class="row mt-3">
          <div class="col-md-12">
            <label for="website" class="form-label">Personal Website (Optional)</label>
            <input type="url" class="form-control" name="website_link" id="website" value="<?= htmlspecialchars($portfolio_data['website_link']) ?>">
          </div>
        </div>
      </div>

      <!-- Education -->
      <div class="form-section">
        <h5><i class="fas fa-graduation-cap me-2"></i> Educational Background</h5>
        <textarea class="form-control" name="education" rows="4" required><?= htmlspecialchars($portfolio_data['education']) ?></textarea>
      </div>

      <!-- Skills -->
      <div class="form-section">
        <h5><i class="fas fa-tools me-2"></i> Skills</h5>
        <div class="row g-3">
          <div class="col-md-6">
            <label for="technical" class="form-label required">Technical Skills</label>
            <input type="text" class="form-control" name="technical_skills" id="technical" value="<?= htmlspecialchars($portfolio_data['technical_skills']) ?>" required>
          </div>
          <div class="col-md-6">
            <label for="soft" class="form-label required">Soft Skills</label>
            <input type="text" class="form-control" name="soft_skills" id="soft" value="<?= htmlspecialchars($portfolio_data['soft_skills']) ?>" required>
          </div>
        </div>
      </div>

      <div class="text-center mt-5">
        <button type="submit" class="btn btn-custom">
            <i class="fas fa-save me-2"></i> Save Portfolio
        </button>
      </div>
    </form>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    document.getElementById('photo').addEventListener('change', function(event) {
      const [file] = event.target.files;
      if (file) {
        const preview = document.querySelector('.photo-preview');
        preview.src = URL.createObjectURL(file);
        preview.style.display = 'block';
      }
    });
  </script>
</body>
</html>
