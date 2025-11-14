<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_logged_in']) || !isset($_SESSION['user_email'])) {
    echo json_encode(['success'=>false]); exit;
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

// Check if user already liked
$stmt_check = $conn->prepare("SELECT 1 FROM likes WHERE post_id=? AND user_id=?");
$stmt_check->bind_param("ii",$post_id,$user_id);
$stmt_check->execute();
$stmt_check->store_result();

if($stmt_check->num_rows > 0){
    // User already liked -> unlike
    $stmt_check->close();
    $stmt_del = $conn->prepare("DELETE FROM likes WHERE post_id=? AND user_id=?");
    $stmt_del->bind_param("ii",$post_id,$user_id);
    $stmt_del->execute();
    $stmt_del->close();
    $liked = false;
} else {
    // Like post
    $stmt_check->close();
    $stmt_insert = $conn->prepare("INSERT INTO likes (post_id,user_id) VALUES (?,?)");
    $stmt_insert->bind_param("ii",$post_id,$user_id);
    $stmt_insert->execute();
    $stmt_insert->close();
    $liked = true;

    // Optional: Add notification to post owner
    $stmt_owner = $conn->prepare("SELECT user_id FROM posts WHERE post_id=?");
    $stmt_owner->bind_param("i",$post_id);
    $stmt_owner->execute();
    $post_owner = $stmt_owner->get_result()->fetch_assoc()['user_id'];
    $stmt_owner->close();

    if($post_owner != $user_id){
        $message = htmlspecialchars($user_result['name']) . " liked your post!";
        $stmt_notif = $conn->prepare("INSERT INTO notifications (user_id,message) VALUES (?,?)");
        $stmt_notif->bind_param("is",$post_owner,$message);
        $stmt_notif->execute();
        $stmt_notif->close();
    }
}

// Count likes
$stmt_count = $conn->prepare("SELECT COUNT(*) as cnt FROM likes WHERE post_id=?");
$stmt_count->bind_param("i",$post_id);
$stmt_count->execute();
$count = $stmt_count->get_result()->fetch_assoc()['cnt'];
$stmt_count->close();

$conn->close();
echo json_encode(['success'=>true,'liked'=>$liked,'count'=>$count]);
?>
