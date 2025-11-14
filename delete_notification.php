<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'DB connection failed']);
    exit;
}

$user_id = $_SESSION['user_id'];
$nid = intval($_POST['id'] ?? 0);
if ($nid <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid id']);
    $conn->close();
    exit;
}

$stmt = $conn->prepare("DELETE FROM notifications WHERE id=? AND user_id=?");
$stmt->bind_param('ii', $nid, $user_id);
$ok = $stmt->execute();
$stmt->close();
$conn->close();

echo json_encode(['success' => $ok]);
