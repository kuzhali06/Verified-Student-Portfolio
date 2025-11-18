<?php
session_start();
include 'db.php'; // Include your database connection file

// Redirect to login if student not logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: stu_login.html");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_id        = $_SESSION['student_id'];
    $career_objective  = $conn->real_escape_string($_POST['career_objective']);
    $linkedin_link     = $conn->real_escape_string($_POST['linkedin_link']);
    $github_link       = $conn->real_escape_string($_POST['github_link']);
    $website_link      = $conn->real_escape_string($_POST['website_link']);
    $education         = $conn->real_escape_string($_POST['education']);
    $technical_skills  = $conn->real_escape_string($_POST['technical_skills']);
    $soft_skills       = $conn->real_escape_string($_POST['soft_skills']);
    $photo_path        = ""; // Initialize photo path

    // 1. Handle Profile Photo Upload
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $target_dir    = "uploads/profile_photos/"; // Directory where photos will be stored
        $file_extension = pathinfo($_FILES["photo"]["name"], PATHINFO_EXTENSION);
        $new_file_name  = uniqid('profile_') . '.' . $file_extension; // Generate a unique name
        $target_file    = $target_dir . $new_file_name;
        $uploadOk       = 1;
        $imageFileType  = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Create uploads directory if it doesn't exist
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        // Check if image file is a actual image or fake image
        $check = getimagesize($_FILES["photo"]["tmp_name"]);
        if ($check !== false) {
            $uploadOk = 1;
        } else {
            $_SESSION['message'] = "File is not an image.";
            $uploadOk = 0;
        }

        // Check file size (e.g., max 5MB)
        if ($_FILES["photo"]["size"] > 5000000) {
            $_SESSION['message'] = "Sorry, your file is too large.";
            $uploadOk = 0;
        }

        // Allow certain file formats
        if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif" ) {
            $_SESSION['message'] = "Sorry, only JPG, JPEG, PNG & GIF files are allowed.";
            $uploadOk = 0;
        }

        // Check if $uploadOk is set to 0 by an error
        if ($uploadOk == 0) {
            header("Location: stu_det.php"); // Redirect back to form with error
            exit;
        } else {
            // If everything is ok, try to upload file
            if (move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file)) {
                $photo_path = $conn->real_escape_string($target_file);
            } else {
                $_SESSION['message'] = "Sorry, there was an error uploading your file.";
                header("Location: stu_det.php");
                exit;
            }
        }
    } else {
        // If no new photo is uploaded, we might want to keep the old one or set a default
        // For now, if no photo is uploaded, we'll stop, as it's a required field in your form
        $_SESSION['message'] = "Profile photo is required.";
        header("Location: stu_det.php");
        exit;
    }

    // Check if the student already has a portfolio
    $stmt_check = $conn->prepare("SELECT id FROM student_portfolios WHERE student_id = ?");
    $stmt_check->bind_param("i", $student_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows > 0) {
        // Portfolio exists, update it
        $stmt = $conn->prepare("UPDATE student_portfolios SET photo_path=?, career_objective=?, linkedin_link=?, github_link=?, website_link=?, education=?, technical_skills=?, soft_skills=? WHERE student_id=?");
        $stmt->bind_param("ssssssssi", $photo_path, $career_objective, $linkedin_link, $github_link, $website_link, $education, $technical_skills, $soft_skills, $student_id);
    } else {
        // No portfolio exists, insert new one
        $stmt = $conn->prepare("INSERT INTO student_portfolios (student_id, photo_path, career_objective, linkedin_link, github_link, website_link, education, technical_skills, soft_skills) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssssss", $student_id, $photo_path, $career_objective, $linkedin_link, $github_link, $website_link, $education, $technical_skills, $soft_skills);
    }

    if ($stmt->execute()) {
        $_SESSION['message'] = "Portfolio saved successfully!";
        header("Location: stu_dash.php"); // Redirect to a dashboard or success page
        exit;
    } else {
        $_SESSION['message'] = "Error saving portfolio: " . $stmt->error;
        header("Location: stu_det.php"); // Redirect back to form with error
        exit;
    }

    $stmt->close();
    $conn->close();
} else {
    // If accessed directly without POST request
    header("Location: stu_det.php");
    exit;
}
?>

