<?php
session_start();
include 'db.php';
if (!isset($_SESSION['student_id'])) exit;

$student_id = $_SESSION['student_id'];
$result = mysqli_query($conn, "SELECT * FROM extra_curricular_activities WHERE student_id='$student_id' ORDER BY id DESC");

if (mysqli_num_rows($result) === 0) {
    echo "<p class='text-muted'>No extra-curricular activities added yet.</p>";
    exit;
}

echo "<table class='table table-bordered table-sm align-middle'>
<thead class='table-light'>
<tr><th>Type</th><th>Date</th><th>Description</th><th>Achievements</th></tr></thead><tbody>";

while($row = mysqli_fetch_assoc($result)){
    echo "<tr>
        <td>{$row['type']}</td>
        <td>{$row['date']}</td>
        <td>{$row['description']}</td>
        <td>{$row['achievements']}</td>
    </tr>";
}
echo "</tbody></table>";
?>
