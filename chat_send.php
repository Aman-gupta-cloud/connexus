<?php
session_start();
$conn = new mysqli("localhost","root","","simpleform_db",3307);
if($conn->connect_error) die("DB Error");

if(!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false]); exit; }

$user_id = $_SESSION['user_id'];
$message = trim($_POST['message'] ?? '');
if($message !== ''){
    $stmt = $conn->prepare("INSERT INTO chat_messages (user_id, message, created_at) VALUES (?,?,NOW())");
    $stmt->bind_param("is", $user_id, $message);
    $stmt->execute();
    $stmt->close();
}
echo json_encode(['success'=>true]);
?>
