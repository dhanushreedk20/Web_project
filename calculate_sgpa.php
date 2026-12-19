<?php
session_start();

include "config/db.php";

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$sgpa = null;
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $semester = filter_var($_POST['semester'] ?? null, FILTER_VALIDATE_INT);
    $credits = $_POST['credits'] ?? [];
    $points = $_POST['grade_points'] ?? [];
    $subjectNames = $_POST['subject_name'] ?? [];

    $student_id = (int)$_SESSION['student_id'];

    $totalCredits = 0;
    $totalPoints = 0;

    $valid = true;

    if ($semester === false || $semester < 1 || $semester > 8 ||
        !is_array($credits) ||
        !is_array($points) ||
        !is_array($subjectNames) ||
        count($credits) != 6 ||
        count($points) != 6 ||
        count($subjectNames) != 6) {

        $valid = false;
        $message = "Invalid subject or semester details.";
    }

    if ($valid) {

        for ($i = 0; $i < 6; $i++) {

            $credit = filter_var($credits[$i], FILTER_VALIDATE_FLOAT);
            $point = filter_var($points[$i], FILTER_VALIDATE_FLOAT);
            $subject = is_string($subjectNames[$i])
                ? trim($subjectNames[$i])
                : "";

            if ($subject == "" ||
                strlen($subject) > 100 ||
                $credit === false ||
                $point === false ||
                $credit < 0.5 ||
                $credit > 10 ||
                fmod($credit * 10, 5) != 0 ||
                $point < 0 ||
                $point > 10) {

                $valid = false;
                $message = "Please enter valid subject details.";
                break;
            }

            $totalCredits += $credit;
            $totalPoints += $credit * $point;
        }
    }

    // Check for duplicate semester

    if ($valid && $totalCredits > 0) {

        $check = $conn->prepare(
            "SELECT id FROM semester_results
             WHERE student_id = ? AND semester = ?
             LIMIT 1"
        );

        $check->bind_param("ii", $student_id, $semester);
        $check->execute();

        $existing = $check->get_result();

        if ($existing->num_rows > 0) {
            $valid = false;
            $message = "Results for this semester already exist!";
        }

        $check->close();
    }

    // Calculate SGPA and save results

    if ($valid && $totalCredits > 0) {

        $sgpa = round($totalPoints / $totalCredits, 2);

        try {

            $conn->begin_transaction();

            $stmt = $conn->prepare(
                "INSERT INTO semester_results
                (student_id, semester, subject_name, credits, grade_point, sgpa)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            for ($i = 0; $i < 6; $i++) {

                $subject = trim($subjectNames[$i]);
                $credit = (float)$credits[$i];
                $point = (float)$points[$i];

                $stmt->bind_param(
                    "iisddd",
                    $student_id,
                    $semester,
                    $subject,
                    $credit,
                    $point,
                    $sgpa
                );

                $stmt->execute();
            }

            $stmt->close();
            $conn->commit();

            $message = "Results saved successfully!";

        } catch (Throwable $e) {

            $conn->rollback();

            $sgpa = null;
            $message = "Unable to save results. Please try again.";
        }

    } elseif ($valid) {

        $message = "Please enter valid subject credits.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>SGPA Calculator</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<h1>Academic Tracker</h1>

<h2>SGPA Calculator</h2>

<p>Calculate your Semester Grade Point Average.</p>

<form method="POST">

    <h3>Enter Semester Details</h3>

    <label>Select Semester:</label>

    <select name="semester" required>
        <option value="">Select Semester</option>

        <?php for ($i = 1; $i <= 8; $i++): ?>
            <option value="<?php echo $i; ?>">
                Semester <?php echo $i; ?>
            </option>
        <?php endfor; ?>

    </select>

    <hr>

    <h3>Enter Subject Details</h3>

    <?php for ($i = 1; $i <= 6; $i++): ?>

        <h4>Subject <?php echo $i; ?></h4>

        <label>Subject Name:</label>

        <input type="text"
               name="subject_name[]"
               maxlength="100"
               required>

        <label>Subject Credits:</label>

        <input type="number"
               name="credits[]"
               min="0.5"
               max="10"
               step="0.5"
               required>

        <label>Grade Points:</label>

        <input type="number"
               name="grade_points[]"
               min="0"
               max="10"
               step="0.1"
               required>

        <hr>

    <?php endfor; ?>

    <button type="submit">Calculate SGPA</button>

</form>

<?php if ($sgpa !== null): ?>

    <div class="dashboard-card">
        <h3>Your SGPA</h3>
        <h1><?php echo $sgpa; ?></h1>
    </div>

<?php endif; ?>

<p><?php echo htmlspecialchars($message); ?></p>

<a href="dashboard.php">Back to Dashboard</a>

<script src="script.js"></script>

</body>
</html>