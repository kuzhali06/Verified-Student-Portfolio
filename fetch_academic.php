<?php
session_start();
include 'db.php';
if (!isset($_SESSION['student_id'])) exit;

$student_id = $_SESSION['student_id'];
$result = mysqli_query($conn, "SELECT * FROM academic_activities WHERE student_id='$student_id' ORDER BY id DESC");

if (mysqli_num_rows($result) === 0) {
    echo "<p class='text-muted'>No academic details added yet.</p>";
    exit;
}

echo "<table class='table table-bordered table-sm align-middle'>
<thead class='table-light'>
<tr>
<th>Semester</th><th>GPA</th><th>CGPA</th><th>Mini Project</th><th>Research Papers</th><th>Courses & Awards</th>
</tr></thead><tbody>";

while($row = mysqli_fetch_assoc($result)){
    echo "<tr>
        <td>{$row['semester']}</td>
        <td>{$row['gpa']}</td>
        <td>{$row['cgpa']}</td>
        <td><a href='{$row['miniproject_link']}' target='_blank'>{$row['mini_project_title']}</a></td>
        <td>{$row['research_papers']}</td>
        <td>{$row['curriculum_courses']}</td>
    </tr>";
}
echo "</tbody></table>";
?>
