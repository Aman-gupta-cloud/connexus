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
$user_id = $_SESSION['user_id'];

// Check if already liked
$stmt = $conn->prepare("SELECT id FROM likes WHERE post_id=? AND user_id=?");
$stmt->bind_param("ii",$post_id,$user_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows > 0) {
    // unlike
    $stmt = $conn->prepare("DELETE FROM likes WHERE post_id=? AND user_id=?");
    $stmt->bind_param("ii",$post_id,$user_id);
    $stmt->execute();
    $status = 'unliked';
} else {
    // like
    $stmt = $conn->prepare("INSERT INTO likes(post_id,user_id) VALUES(?,?)");
    $stmt->bind_param("ii",$post_id,$user_id);
    $stmt->execute();
    $status = 'liked';
}

// get updated like count
$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM likes WHERE post_id=?");
$stmt->bind_param("i",$post_id);
$stmt->execute();
$like_count = $stmt->get_result()->fetch_assoc()['cnt'];

echo json_encode(['success'=>true,'status'=>$status,'like_count'=>$like_count]);
