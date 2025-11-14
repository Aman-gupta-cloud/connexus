<?php
session_start();
$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) {
    echo json_encode(["success" => false, "notifications" => []]);
    exit;
}

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) {
    echo json_encode(["success" => false, "notifications" => []]);
    exit;
}

// Default: return only unread notifications. Use ?all=1 to fetch all (including read)
$all = isset($_GET['all']) && $_GET['all'] == '1';

if ($all) {
    $stmt = $conn->prepare("SELECT id, message, is_read, created_at FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 50");
    $stmt->bind_param("i", $user_id);
} else {
    // unread only
    // If the column doesn't exist yet, this query will fail; handle gracefully
    $check = $conn->query("SHOW COLUMNS FROM notifications LIKE 'is_read'");
    if ($check && $check->num_rows > 0) {
        $stmt = $conn->prepare("SELECT id, message, is_read, created_at FROM notifications WHERE user_id=? AND is_read=0 ORDER BY id DESC LIMIT 50");
        $stmt->bind_param("i", $user_id);
    } else {
        // pre-is_read schema: return latest entries
        $stmt = $conn->prepare("SELECT id, message, created_at FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 50");
        $stmt->bind_param("i", $user_id);
    }
}

$stmt->execute();
$result = $stmt->get_result();

$notifications = [];
while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}

echo json_encode([
    "success" => true,
    "notifications" => $notifications
]);
$stmt->close();
$conn->close();
?>
