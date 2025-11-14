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
$content = trim($_POST['content']);
$user_id = $_SESSION['user_id'];

// ensure user owns post
$stmt = $conn->prepare("UPDATE posts SET content=? WHERE post_id=? AND user_id=?");
$stmt->bind_param("sii",$content,$post_id,$user_id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo json_encode(['success'=>true,'content'=>$content]);
} else {
    echo json_encode(['success'=>false,'message'=>'Update failed']);
}
