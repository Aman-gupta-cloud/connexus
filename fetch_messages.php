<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit;
}

$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) {
    echo json_encode([]);
    exit;
}

$user_id = $_SESSION['user_id'];
$chat_with = intval($_GET['chat_with']);

$stmt = $conn->prepare("
    SELECT m.*, u.name AS sender_name 
    FROM messages m 
    JOIN users u ON m.sender_id = u.id 
    WHERE (m.sender_id = ? AND m.receiver_id = ?) 
       OR (m.sender_id = ? AND m.receiver_id = ?)
    ORDER BY m.created_at ASC
");
$stmt->bind_param("iiii", $user_id, $chat_with, $chat_with, $user_id);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

echo json_encode($messages);
?>
