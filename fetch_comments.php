<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    echo json_encode(['success'=>false,'message'=>'Not logged in']);
    exit;
}

$conn = new mysqli("localhost","root","","simpleform_db",3307);
if ($conn->connect_error) {
    echo json_encode(['success'=>false,'message'=>'DB error']);
    exit;
}

$post_id = intval($_GET['post_id']);

// Fetch all comments for this post
$stmt = $conn->prepare("SELECT c.comment, u.name, c.created_at FROM comments c 
                        JOIN users u ON c.user_id = u.id 
                        WHERE c.post_id = ? 
                        ORDER BY c.created_at ASC");
$stmt->bind_param("i", $post_id);
$stmt->execute();
$result = $stmt->get_result();
$comments = [];

while ($row = $result->fetch_assoc()) {
    $comments[] = [
        'user_name' => htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'),
        'comment' => htmlspecialchars($row['comment'], ENT_QUOTES, 'UTF-8'),
        'created_at' => $row['created_at'] ?? null
    ];
}

$stmt->close();
$conn->close();

echo json_encode(['success'=>true, 'comments'=>$comments]);
?>
