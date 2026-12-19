<?php
session_start();
include "config/db.php";

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = (int)$_SESSION['student_id'];
$message = "";

// Delete subject
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete'])) {

    $id = (int)$_POST['delete'];

    try {

        $conn->begin_transaction();

        // Get semester before deleting subject
        $check = $conn->prepare(
            "SELECT semester FROM semester_results
             WHERE id = ? AND student_id = ?"
        );

        $check->bind_param("ii", $id, $student_id);
        $check->execute();

        $record = $check->get_result()->fetch_assoc();
        $check->close();

        if ($record) {

            $semester = (int)$record['semester'];

            // Delete subject
            $stmt = $conn->prepare(
                "DELETE FROM semester_results
                 WHERE id = ? AND student_id = ?"
            );

            $stmt->bind_param("ii", $id, $student_id);
            $stmt->execute();

            // Recalculate SGPA for remaining subjects
            $calculate = $conn->prepare(
                "SELECT SUM(credits * grade_point) AS total_points,
                        SUM(credits) AS total_credits
                 FROM semester_results
                 WHERE student_id = ? AND semester = ?"
            );

            $calculate->bind_param("ii", $student_id, $semester);
            $calculate->execute();

            $data = $calculate->get_result()->fetch_assoc();

            $calculate->close();
            $stmt->close();

            if ($data['total_credits'] > 0) {

                $newSGPA = round(
                    $data['total_points'] / $data['total_credits'],
                    2
                );

                // Update SGPA for all remaining subjects
                $update = $conn->prepare(
                    "UPDATE semester_results
                     SET sgpa = ?
                     WHERE student_id = ? AND semester = ?"
                );

                $update->bind_param(
                    "dii",
                    $newSGPA,
                    $student_id,
                    $semester
                );

                $update->execute();
                $update->close();

            }

            $conn->commit();

            $message = "Subject deleted and SGPA updated successfully!";

        } else {

            $conn->rollback();
            $message = "Subject not found.";
        }

    } catch (Throwable $e) {

        $conn->rollback();
        $message = "Unable to delete subject. Please try again.";
    }
}

// Fetch subjects
$stmt = $conn->prepare(
    "SELECT * FROM semester_results
     WHERE student_id = ?
     ORDER BY semester, id"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Subjects</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<h1>Academic Tracker</h1>

<h2>Manage My Subjects</h2>

<p>View and manage your academic subject records.</p>

<p><?php echo htmlspecialchars($message); ?></p>

<table>

<tr>
    <th>Semester</th>
    <th>Subject Name</th>
    <th>Credits</th>
    <th>Grade Points</th>
    <th>Action</th>
</tr>

<?php if ($result->num_rows > 0): ?>

<?php while ($row = $result->fetch_assoc()): ?>

<tr>
    <td><?php echo $row['semester']; ?></td>

    <td><?php echo htmlspecialchars($row['subject_name']); ?></td>

    <td><?php echo $row['credits']; ?></td>

    <td><?php echo $row['grade_point']; ?></td>

    <td>
        <form method="POST"
              onsubmit="return confirm('Are you sure you want to delete this subject?');">

            <button type="submit"
                    name="delete"
                    value="<?php echo $row['id']; ?>">
                Delete
            </button>

        </form>
    </td>
</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
    <td colspan="5">No subjects found.</td>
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