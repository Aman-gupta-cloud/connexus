<?php
// ==============================
// DATABASE CONNECTION FILE
// ==============================

// Server details
$servername = "localhost";
$username   = "root";
$password   = "";
$database   = "testdb"; // change later if your DB name is different
$port       = 3307; // since you changed MySQL port

// Create connection
$conn = new mysqli($servername, $username, $password, $database, $port);

// Check connection
if ($conn->connect_error) {
    die("❌ Connection failed: " . $conn->connect_error);
} else {
    echo "✅ Database connected successfully!";
}
?>
