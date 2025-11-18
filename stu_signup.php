<?php
session_start();  // Start session for auto-login
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database config
$host = 'localhost';
$db   = 'mini_project';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("❌ DB Connection Failed: " . $e->getMessage());
}

// Get student form data
$fullname   = $_POST['fullname'] ?? '';
$rollno     = $_POST['rollno'] ?? '';
$college    = $_POST['college'] ?? '';
$email      = $_POST['email'] ?? '';
$password   = $_POST['password'] ?? '';
$contact    = $_POST['contact'] ?? '';
$department = $_POST['department'] ?? '';
$year       = $_POST['year'] ?? '';
$section    = $_POST['section'] ?? '';

// Hash password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Step 1: Check if a teacher exists with same department, year, and section
$checkTeacher = $pdo->prepare("
    SELECT * FROM tea_signup_page 
    WHERE department = ? AND year = ? AND section = ?
");
$checkTeacher->execute([$department, $year, $section]);
$teacher = $checkTeacher->fetch();

if (!$teacher) {
    echo "<script>
        alert('❌ No teacher found for your department, year, and section. Please try again later.');
        window.history.back();
    </script>";
    exit;
}

// Step 2: Force student college to match teacher college
$college = $teacher['college'];

// Step 3: Check for duplicate email or roll number
$checkDuplicate = $pdo->prepare("
    SELECT * FROM stu_signup_page WHERE email = ? OR rollno = ?
");
$checkDuplicate->execute([$email, $rollno]);
$existing = $checkDuplicate->fetch();

if ($existing) {
    echo "<script>
        alert('⚠️ Email or Roll Number already exists.');
        window.history.back();
    </script>";
    exit;
}

// Step 4: Insert new student with teacher_id
$sql = "INSERT INTO stu_signup_page 
(fullname, rollno, college, email, password, contact, department, year, section, teacher_id)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $fullname, $rollno, $college, $email, $hashedPassword,
        $contact, $department, $year, $section, $teacher['id']
    ]);

    // Auto-login: store student info in session
    $_SESSION['student_id']    = $pdo->lastInsertId();
    $_SESSION['student_name']  = $fullname;
    $_SESSION['student_email'] = $email;

    echo "<script>
        alert('✅ Signup successful! You are linked to your teacher.');
        window.location.href = 'stu_det.php';
    </script>";

} catch (PDOException $e) {
    echo "<script>alert('❌ Signup failed: " . addslashes($e->getMessage()) . "');</script>";
}

?>
