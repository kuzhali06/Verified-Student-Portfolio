<?php
session_start();

// Database connection
include 'db.php'; // Include the centralized DB connection

// When the login form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    // Check if email exists
    $sql = "SELECT id, fullName, email, designation, college, department, year, section, password, profile_photo, contact FROM tea_signup_page WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    // If user found
    if ($result->num_rows === 1) {
        $teacherData = $result->fetch_assoc();
        // Verify password
        if (password_verify($password, $teacherData["password"])) {
            // Create session for teacher
            $_SESSION["teacher_logged_in"] = true;
            $_SESSION["teacher_id"] = $teacherData["id"];
            $_SESSION["teacher_email"] = $teacherData["email"];
            $_SESSION["teacher_name"] = $teacherData["fullName"];
            // Store all necessary teacher data in session for easy access
            $_SESSION["teacher_data"] = [
                'id' => $teacherData['id'],
                'name' => $teacherData['fullName'],
                'email' => $teacherData['email'],
                'desig' => $teacherData['designation'],
                'college' => $teacherData['college'],
                'department' => $teacherData['department'],
                'year' => $teacherData['year'], // Added teacher's year
                'section' => $teacherData['section'], // Added teacher's section
                'profilePic' => $teacherData['profile_photo'],
                'contact' => $teacherData['contact']
            ];

            // Redirect to the PHP dashboard page
            echo "<script>
                    alert('✅ Login successful!');
                    window.location.href = 'tea_dash.php'; // CHANGED TO .php
                  </script>";
        } else {
            echo "<script>
                    alert('❌ Incorrect password. Please try again.');
                    window.history.back();
                  </script>";
        }
    } else {
        echo "<script>
                alert('❌ Email not found. Please sign up first.');
                window.location.href = 'tea_signup.html';
              </script>";
    }

    $stmt->close();
    $conn->close();
}
?>
