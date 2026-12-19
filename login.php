<?php
session_start();
include 'config/db.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";

    } elseif ($password == "") {

        $message = "Please enter your password.";

    } else {

        // Check student details
        $stmt = $conn->prepare(
            "SELECT student_id, name, password
             FROM students
             WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows == 1) {

            $student = $result->fetch_assoc();

            if (password_verify($password, $student['password'])) {

                // Regenerate session ID
                session_regenerate_id(true);

                $_SESSION['student_id'] = $student['student_id'];
                $_SESSION['student_name'] = $student['name'];

                header("Location: dashboard.php");
                exit();

            } else {

                $message = "Invalid email or password!";
            }

        } else {

            $message = "Invalid email or password!";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Login</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<h1>Academic Tracker</h1>

<h2>Student Login</h2>

<form method="POST">

    <label>Email:</label>

    <input type="email"
           name="email"
           required>

    <label>Password:</label>

    <input type="password"
           name="password"
           required>

    <button type="submit">Login</button>

</form>

<p><?php echo htmlspecialchars($message); ?></p>

<p>Don't have an account?
<a href="register_student.php">Register here</a></p>

<script src="script.js"></script>

</body>
</html>