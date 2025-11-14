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

$post_id = intval($_POST['post_id']);
$comment = trim($_POST['comment']);
$user_id = $_SESSION['user_id'];

// fetch username using prepared statement
$stmt_user = $conn->prepare("SELECT name FROM users WHERE id=?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$user_result = $stmt_user->get_result()->fetch_assoc();
$user = $user_result ? htmlspecialchars($user_result['name']) : 'Unknown User';
$stmt_user->close();

// insert comment
$stmt = $conn->prepare("INSERT INTO comments(post_id,user_id,comment) VALUES(?,?,?)");
$stmt->bind_param("iis",$post_id,$user_id,$comment);
$stmt->execute();
$stmt->close();

// Create notification for post owner
$stmt_owner = $conn->prepare("SELECT user_id FROM posts WHERE post_id=?");
$stmt_owner->bind_param("i", $post_id);
$stmt_owner->execute();
$post_owner = $stmt_owner->get_result()->fetch_assoc()['user_id'];
$stmt_owner->close();

if($post_owner != $user_id){
    $notif_msg = htmlspecialchars($user) . " commented on your post!";
    $stmt_notif = $conn->prepare("INSERT INTO notifications(user_id,message,is_read) VALUES(?,?,0)");
    $stmt_notif->bind_param("is",$post_owner,$notif_msg);
    $stmt_notif->execute();
    $stmt_notif->close();
}

echo json_encode(['success'=>true,'user_name'=>$user,'comment'=>htmlspecialchars($comment)]);
