<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_logged_in']) || !isset($_SESSION['user_email'])) {
    echo json_encode(['success'=>false]); 
    exit;
}

$conn = new mysqli("localhost","root","","simpleform_db",3307);
if ($conn->connect_error) die(json_encode(['success'=>false]));

$user_email = $_SESSION['user_email'];
$user = $conn->prepare("SELECT id, name FROM users WHERE email=?");
$user->bind_param("s",$user_email);
$user->execute();
$user_result = $user->get_result()->fetch_assoc();
$user->close();

$user_id = $user_result['id'];
$post_id = intval($_POST['post_id']);
$comment = trim($_POST['comment']);
if($comment==="") die(json_encode(['success'=>false]));

// Insert comment
$stmt = $conn->prepare("INSERT INTO comments (post_id, user_id, comment) VALUES (?,?,?)");
$stmt->bind_param("iis",$post_id,$user_id,$comment);
$stmt->execute();
$stmt->close();

// Optional: Notify post owner
$stmt_owner = $conn->prepare("SELECT user_id FROM posts WHERE post_id=?");
$stmt_owner->bind_param("i",$post_id);
$stmt_owner->execute();
$post_owner = $stmt_owner->get_result()->fetch_assoc()['user_id'];
$stmt_owner->close();

if($post_owner != $user_id){
    $message = htmlspecialchars($user_result['name']) . " commented on your post!";
    $stmt_notif = $conn->prepare("INSERT INTO notifications (user_id,message) VALUES (?,?)");
    $stmt_notif->bind_param("is",$post_owner,$message);
    $stmt_notif->execute();
    $stmt_notif->close();
}

// Return the comment and user name
echo json_encode([
    'success' => true,
    'user_name' => htmlspecialchars($user_result['name']),
    'comment' => htmlspecialchars($comment)
]);
?>
