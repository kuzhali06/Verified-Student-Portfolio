<?php
session_start();
include 'db.php';
if (!isset($_SESSION['student_id'])) exit;

$student_id = $_SESSION['student_id'];
$result = mysqli_query($conn, "SELECT * FROM co_curricular_activities WHERE student_id='$student_id' ORDER BY id DESC");

if (mysqli_num_rows($result) === 0) {
    echo "<p class='text-muted'>No co-curricular activities uploaded yet.</p>";
    exit;
}

echo "<table class='table table-bordered table-sm align-middle'>
<thead class='table-light'>
<tr>
<th>Type</th><th>Title</th><th>Organization</th><th>Level</th><th>Date</th><th>Proof</th><th>Description</th>
</tr></thead><tbody>";

while($row = mysqli_fetch_assoc($result)){
    $proof = $row['proof_file'] ? "<a href='{$row['proof_file']}' target='_blank'>View</a>" : "-";
    echo "<tr>
        <td>{$row['type']}</td>
        <td>{$row['title']}</td>
        <td>{$row['organization']}</td>
        <td>{$row['level']}</td>
        <td>{$row['date']}</td>
        <td>$proof</td>
        <td>{$row['description']}</td>
    </tr>";
}
echo "</tbody></table>";
?>
