<?php
session_start();
include "config/db.php";

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$cgpa = 0;
$totalCredits = 0;
$totalPoints = 0;

$sql = "SELECT semester, SUM(credits * grade_point) AS points,
        SUM(credits) AS credits
        FROM semester_results
        WHERE student_id = ?
        GROUP BY semester
        ORDER BY semester";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $totalPoints += $row['points'];
    $totalCredits += $row['credits'];
}

if ($totalCredits > 0) {
    $cgpa = round($totalPoints / $totalCredits, 2);
}

$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>CGPA Calculator</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<h1>Academic Tracker</h1>

<h2>CGPA Calculator</h2>

<p>Check your overall academic performance across semesters.</p>

<div class="dashboard-card">

    <h3>Your Overall CGPA</h3>

    <h1><?php echo $cgpa; ?></h1>

    <p>Out of 10.00</p>

</div>

<div class="dashboard-card">

    <h3>Total Credits</h3>

    <h1><?php echo $totalCredits; ?></h1>

</div>

<?php if ($totalCredits == 0): ?>

    <p>No academic results found. Please calculate your SGPA first.</p>

<?php endif; ?>

<br>

<a href="dashboard.php">Back to Dashboard</a>

<script src="script.js"></script>

</body>
</html>