<?php
session_start();
include "config/db.php";

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$student_name = $_SESSION['student_name'];

$sql = "SELECT
        SUM(credits * grade_point) AS total_points,
        SUM(credits) AS total_credits,
        COUNT(DISTINCT semester) AS total_semesters
        FROM semester_results
        WHERE student_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();

$result = $stmt->get_result();
$data = $result->fetch_assoc();

$cgpa = 0;

if ($data['total_credits'] > 0) {
    $cgpa = round(
        $data['total_points'] / $data['total_credits'], 2
    );
}

$total_semesters = $data['total_semesters'] ?? 0;
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Academic Tracker Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<h1>Academic Tracker</h1>

<h2>Welcome, <?php echo htmlspecialchars($student_name); ?>!</h2>

<p>Track your academic journey and monitor your performance.</p>

<hr>

<h2>My Academic Overview</h2>

<div class="dashboard-card">
    <h3>Overall CGPA</h3>
    <h1><?php echo $cgpa; ?></h1>
</div>

<div class="dashboard-card">
    <h3>Semesters Completed</h3>
    <h1><?php echo $total_semesters; ?></h1>
</div>

<hr>

<h2>My Academic Details</h2>

<ul>
    <li><a href="calculate_sgpa.php">Calculate SGPA</a></li>

    <li><a href="calculate_cgpa.php">Calculate CGPA</a></li>

    <li><a href="manage_subjects.php">Manage Subjects</a></li>

    <li><a href="semester_performance.php">Semester Performance</a></li>

    <li><a href="academic_history.php">Academic History</a></li>
</ul>

<br>

<a href="logout.php">Logout</a>

<script src="script.js"></script>

</body>
</html>