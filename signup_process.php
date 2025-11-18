<?php
require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Collect form data
    $fullName = $_POST['fullName'];
    $designation = $_POST['designation'];
    $college = $_POST['college'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $contact = $_POST['contact'];
    $department = $_POST['department'];
    $section = $_POST['section'];
    $year = $_POST['year'];

    
    // Password hashing
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Handle file upload
    $targetDir = "uploads/";
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $profilePhotoName = basename($_FILES["profile_photo"]["name"]);
    $targetFilePath = $targetDir . time() . "_" . $profilePhotoName;

    if (move_uploaded_file($_FILES["profile_photo"]["tmp_name"], $targetFilePath)) {
        // Insert data into database
        $stmt = $conn->prepare("INSERT INTO tea_signup_page 
            (fullName, designation, college, email, password, contact, department, section, year, profile_photo)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->bind_param("ssssssssss", $fullName, $designation, $college, $email, $hashedPassword, $contact, $department, $section, $year, $targetFilePath);

        if ($stmt->execute()) {
            echo "<script>alert('Sign up successful!'); window.location.href='tea_login.html';</script>";
        } else {
            echo "<script>alert('Error: Email already exists or invalid data.'); window.history.back();</script>";
        }

        $stmt->close();
    } else {
        echo "<script>alert('Error uploading profile photo.'); window.history.back();</script>";
    }

    $conn->close();
}
?>