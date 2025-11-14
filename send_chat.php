<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if (!isset($_POST['receiver_id'], $_POST['message'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

$sender_id = $_SESSION['user_id'];
$receiver_id = intval($_POST['receiver_id']);
$message = trim($_POST['message']);

if ($message === '') {
    echo json_encode(['success' => false, 'message' => 'Empty message']);
    exit;
}

$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

$stmt = $conn->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message, created_at) VALUES (?, ?, ?, NOW())");
$stmt->bind_param("iis", $sender_id, $receiver_id, $message);
$success = $stmt->execute();
$stmt->close();

if ($success) {
    // Get sender name for notification
    $nameStmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
    $nameStmt->bind_param("i", $sender_id);
    $nameStmt->execute();
    $nameRes = $nameStmt->get_result()->fetch_assoc();
    $senderName = htmlspecialchars($nameRes['name'] ?? "Someone");
    $nameStmt->close();

    // Create notification for receiver
    $notifMsg = "$senderName sent you a chat message: " . htmlspecialchars(substr($message, 0, 40));
    if (strlen($message) > 40) $notifMsg .= "...";
    
    $notifStmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    $notifStmt->bind_param("is", $receiver_id, $notifMsg);
    $notifStmt->execute();
    $notifStmt->close();
}

echo json_encode(['success' => $success]);
?>
