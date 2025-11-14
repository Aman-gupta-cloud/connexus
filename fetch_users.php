<?php
session_start();
header('Content-Type: application/json');

// Redirect if not logged in
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    echo json_encode([]);
    exit;
}

$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) {
    echo json_encode([]);
    exit;
}

$logged_in_id = $_SESSION['user_id'];
$result = $conn->query("SELECT id, name FROM users WHERE id != $logged_in_id ORDER BY name ASC");

$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

echo json_encode($users);
?>
