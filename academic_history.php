<?php
session_start();
include "config/db.php";

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];

$sql = "SELECT * FROM semester_results
        WHERE student_id = ?
        ORDER BY semester, id";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Academic History</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<h1>Academic Tracker</h1>

<h2>My Academic History</h2>

<p>View all your previously saved academic results.</p>

<table>

    <tr>
        <th>Semester</th>
        <th>Subject</th>
        <th>Credits</th>
        <th>Grade Points</th>
        <th>SGPA</th>
    </tr>

    <?php if ($result->num_rows > 0): ?>

        <?php while ($row = $result->fetch_assoc()): ?>

        <tr>
            <td>Semester <?php echo $row['semester']; ?></td>

            <td><?php echo htmlspecialchars($row['subject_name']); ?></td>

            <td><?php echo $row['credits']; ?></td>

            <td><?php echo number_format((float)$row['grade_point'], 2); ?></td>

            <td><?php echo number_format((float)$row['sgpa'], 2); ?></td>
        </tr>

        <?php endwhile; ?>

    <?php else: ?>

        <tr>
            <td colspan="5">No academic records found. Calculate your SGPA first.</td>
        </tr>

    <?php endif; ?>

</table>

<br>

<a href="dashboard.php">Back to Dashboard</a>

<script src="script.js"></script>

</body>
</html>

<?php
$stmt->close();
?>