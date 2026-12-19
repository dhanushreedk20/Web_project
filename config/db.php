<?php
$host = "localhost";
$user = "root";
$password = "";
$database = "academic_tracker";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>