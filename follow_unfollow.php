<?php
session_start();
ini_set('display_errors', 0);
error_reporting(0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

header("Content-Type: application/json");

// ✅ Database connection
$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed."]);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "error" => "You must be logged in to follow users."]);
    exit;
}

if (!isset($_POST['following_id'])) {
    echo json_encode(["success" => false, "error" => "Missing following_id parameter."]);
    exit;
}

$follower_id = intval($_SESSION['user_id']);
$following_id = intval($_POST['following_id']);

// Check if already following
$stmt = $conn->prepare("SELECT * FROM follows WHERE follower_id = ? AND following_id = ?");
$stmt->bind_param("ii", $follower_id, $following_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Unfollow
    $del = $conn->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
    $del->bind_param("ii", $follower_id, $following_id);
    $del->execute();

    echo json_encode([
        "success" => true,
        "status" => "unfollowed",
        "message" => "Unfollowed successfully"
    ]);
} else {
    // Follow
    $add = $conn->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)");
    $add->bind_param("ii", $follower_id, $following_id);
    $add->execute();

    // Get follower name for notification
    $nameStmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
    $nameStmt->bind_param("i", $follower_id);
    $nameStmt->execute();
    $nameRes = $nameStmt->get_result()->fetch_assoc();
    $followerName = htmlspecialchars($nameRes['name'] ?? "Someone");

    // Send notification
    $msg = "$followerName started following you!";
    $notif = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    $notif->bind_param("is", $following_id, $msg);
    $notif->execute();

    echo json_encode([
        "success" => true,
        "status" => "followed",
        "message" => "Followed successfully"
    ]);
}
$conn->close();
?>
