<?php
session_start();
include 'db.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: stu_login.html");
    exit;
}
$student_id = (int) $_SESSION['student_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: stu_portfolio.php");
    exit;
}

// sanitize inputs (basic)
$career_objective = trim($_POST['career_objective'] ?? '');
$linkedin = trim($_POST['linkedin_link'] ?? '');
$github = trim($_POST['github_link'] ?? '');
$website = trim($_POST['website_link'] ?? '');
$education = trim($_POST['education'] ?? '');
$technical_skills = trim($_POST['technical_skills'] ?? '');
$soft_skills = trim($_POST['soft_skills'] ?? '');

$uploadBase = __DIR__ . '/uploads/';
$profileDir = $uploadBase . 'profile_photos/';
if (!is_dir($profileDir)) mkdir($profileDir, 0755, true);

$photo_filename = null;
if (!empty($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
    $f = $_FILES['photo'];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['portfolio_error'] = "File upload error ({$f['error']}).";
        header("Location: stu_portfolio.php"); exit;
    }
    // validate size
    $maxSize = 2 * 1024 * 1024; // 2MB
    if ($f['size'] > $maxSize) {
        $_SESSION['portfolio_error'] = "Profile photo too large (max 2MB).";
        header("Location: stu_portfolio.php"); exit;
    }
    // validate mime
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $f['tmp_name']);
    finfo_close($finfo);
    $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
    if (!in_array($mime, $allowed)) {
        $_SESSION['portfolio_error'] = "Invalid image type. Use JPG/PNG/WebP/GIF.";
        header("Location: stu_portfolio.php"); exit;
    }
    // generate unique filename
    $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
    $photo_filename = 'profile_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $target = $profileDir . $photo_filename;
    if (!move_uploaded_file($f['tmp_name'], $target)) {
        $_SESSION['portfolio_error'] = "Failed to move uploaded file.";
        header("Location: stu_portfolio.php"); exit;
    }
    @chmod($target, 0644);
    // stored path should be web-relative
    $stored_photo_path = 'uploads/profile_photos/' . $photo_filename;
} else {
    $stored_photo_path = null;
}

// check existing
$sql = "SELECT id, photo_path FROM student_portfolios WHERE student_id = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc() ?: null;
$stmt->close();

try {
    if ($existing) {
        // if new photo uploaded, delete old file (if stored relative and exists)
        if ($stored_photo_path) {
            if (!empty($existing['photo_path'])) {
                $old = $existing['photo_path'];
                // convert if absolute
                $old_web = str_replace('\\','/',$old);
                // if starts with C: or drive letter, try to convert to relative as in display logic
                if (strpos($old_web, ':') !== false) {
                    // try to find /uploads/ in it
                    $pos = stripos($old_web, '/uploads/');
                    if ($pos !== false) $old_web = substr($old_web, $pos + 1);
                }
                $old_file = __DIR__ . '/' . $old_web;
                if (file_exists($old_file)) @unlink($old_file);
            }
        }

        // update
        if ($stored_photo_path) {
            $sqlU = "UPDATE student_portfolios SET photo_path = ?, career_objective = ?, linkedin_link = ?, github_link = ?, website_link = ?, education = ?, technical_skills = ?, soft_skills = ?, updated_at = CURRENT_TIMESTAMP WHERE student_id = ?";
            $stmt = $conn->prepare($sqlU);
            $stmt->bind_param("ssssssssi", $stored_photo_path, $career_objective, $linkedin, $github, $website, $education, $technical_skills, $soft_skills, $student_id);
        } else {
            $sqlU = "UPDATE student_portfolios SET career_objective = ?, linkedin_link = ?, github_link = ?, website_link = ?, education = ?, technical_skills = ?, soft_skills = ?, updated_at = CURRENT_TIMESTAMP WHERE student_id = ?";
            $stmt = $conn->prepare($sqlU);
            $stmt->bind_param("sssssssi", $career_objective, $linkedin, $github, $website, $education, $technical_skills, $soft_skills, $student_id);
        }
        $ok = $stmt->execute();
        $stmt->close();
    } else {
        // insert
        $sqlI = "INSERT INTO student_portfolios (student_id, photo_path, career_objective, linkedin_link, github_link, website_link, education, technical_skills, soft_skills, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
        $stmt = $conn->prepare($sqlI);
        $p_photo = $stored_photo_path ?: null;
        $stmt->bind_param("issssssss", $student_id, $p_photo, $career_objective, $linkedin, $github, $website, $education, $technical_skills, $soft_skills);
        $ok = $stmt->execute();
        $stmt->close();
    }

    if ($ok) {
        $_SESSION['portfolio_success'] = "Portfolio saved successfully.";
    } else {
        $_SESSION['portfolio_error'] = "Database error while saving portfolio.";
    }
} catch (Exception $e) {
    $_SESSION['portfolio_error'] = "Server error: " . $e->getMessage();
}

header("Location: stu_portfolio.php");
exit;
