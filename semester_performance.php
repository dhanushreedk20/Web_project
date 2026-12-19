<?php
session_start();
include "config/db.php";

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];

$sql = "SELECT semester, MAX(sgpa) AS sgpa,
        SUM(credits) AS credits
        FROM semester_results
        WHERE student_id = ?
        GROUP BY semester
        ORDER BY semester";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();

$result = $stmt->get_result();

$semesters = [];
$sgpas = [];

while ($row = $result->fetch_assoc()) {
    $semesters[] = "Semester " . $row['semester'];
    $sgpas[] = (float)$row['sgpa'];
}

$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Semester Performance</title>
    <link rel="stylesheet" href="style.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>

<h1>Academic Tracker</h1>
<h2>Semester Performance</h2>

<p>View your semester-wise academic performance.</p>

<?php if (count($semesters) > 0): ?>

    <div style="background:white; padding:25px; border-radius:15px; max-width:850px;">
        <h3>Semester vs SGPA Graph</h3>

        <canvas id="semesterChart"></canvas>
    </div>

    <script>
        const semesterLabels = <?php echo json_encode($semesters); ?>;
        const sgpaValues = <?php echo json_encode($sgpas); ?>;

        const ctx = document.getElementById('semesterChart');

        new Chart(ctx, {
            type: 'bar',

            data: {
                labels: semesterLabels,

                datasets: [{
                    label: 'SGPA',
                    data: sgpaValues,
                    backgroundColor: [
                        '#6366f1',
                        '#8b5cf6',
                        '#06b6d4',
                        '#10b981',
                        '#f59e0b',
                        '#ef4444',
                        '#ec4899',
                        '#14b8a6'
                    ],
                    borderRadius: 8
                }]
            },

            options: {
                responsive: true,

                scales: {
                    y: {
                        beginAtZero: true,
                        min: 0,
                        max: 10,
                        title: {
                            display: true,
                            text: 'SGPA (Out of 10)'
                        }
                    },

                    x: {
                        title: {
                            display: true,
                            text: 'Semester'
                        }
                    }
                }
            }
        });
    </script>

<?php else: ?>

    <p>No semester records found. Calculate your SGPA first.</p>

<?php endif; ?>

<br>

<a href="dashboard.php">Back to Dashboard</a>

<script src="script.js"></script>

</body>
</html>