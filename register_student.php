<?php
require_once "config/db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $plainPassword = $_POST['password'] ?? '';

    // Validate name
    if ($name == "" || strlen($name) > 100) {

        $message = "Please enter a valid student name.";

    // Validate email
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";

    // Validate password
    } elseif (strlen($plainPassword) < 8) {

        $message = "Password must contain at least 8 characters.";

    } else {

        // Check whether email already exists
        $check = $conn->prepare(
            "SELECT student_id FROM students WHERE email = ?"
        );

        $check->bind_param("s", $email);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $message = "This email is already registered!";

        } else {

            // Hash password
            $password = password_hash(
                $plainPassword,
                PASSWORD_DEFAULT
            );

            // Insert student
            $stmt = $conn->prepare(
                "INSERT INTO students (name, email, password)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param("sss", $name, $email, $password);

            if ($stmt->execute()) {

                $message = "Student registered successfully!";

            } else {

                $message = "Unable to register. Please try again.";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Registration</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<h1>Academic Tracker</h1>

<h2>Student Registration Form</h2>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">

    <label>Student Name:</label>

    <input type="text"
           name="name"
           maxlength="100"
           required>

    <label>Email:</label>

    <input type="email"
           name="email"
           required>

    <label>Password:</label>

    <input type="password"
           name="password"
           minlength="8"
           required>

    <button type="submit" name="register">
        Register Student
    </button>

</form>

<p>Already have an account? <a href="login.php">Login here</a></p>

<script src="script.js"></script>

</body>
</html>