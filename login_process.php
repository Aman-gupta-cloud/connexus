<?php
session_start();

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "simpleform_db";
$port = 3307;

// Connect to DB
$conn = new mysqli($servername, $username, $password, $dbname, $port);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Admin credentials in database (or static for now)
$admin_username = "admin";
$hashed_password = password_hash("admin123", PASSWORD_DEFAULT);

// Verify login
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = trim($_POST['username']);
    $pass = trim($_POST['password']);

    if ($user === $admin_username && password_verify($pass, $hashed_password)) {
        $_SESSION['admin_logged_in'] = true;
        header("Location: admin_dashboard.php");
        exit;
    } else {
        echo "<script>alert('Invalid username or password'); window.location.href='index.html';</script>";
    }
}

$conn->close();
?>
