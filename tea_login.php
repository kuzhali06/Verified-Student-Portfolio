<?php
session_start();
include 'db.php'; // make sure this connects to your "mini_project" DB

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    $stmt = $conn->prepare("SELECT fullName, password FROM tea_signup_page WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($fullName, $hashedPassword);
        $stmt->fetch();

        if (password_verify($password, $hashedPassword)) {
            $_SESSION["teacher_name"] = $fullName;
            $_SESSION["teacher_email"] = $email;

            // ✅ Redirect to teacher dashboard after login success
           header("Location: tea_dash.php");

            exit();
        } else {
            echo "<script>alert('Invalid password'); window.location='tea_login.html';</script>";
        }
    } else {
        echo "<script>alert('No account found with that email'); window.location='tea_login.html';</script>";
    }

    $stmt->close();
    $conn->close();
}
?>
