<?php
session_start();
$conn = new mysqli("localhost","root","","simpleform_db",3307);
if($conn->connect_error) die("DB Error");

$stmt = $conn->prepare("SELECT c.message, u.name AS user FROM chat_messages c JOIN users u ON c.user_id=u.id ORDER BY c.created_at ASC");
$stmt->execute();
$res = $stmt->get_result();
$messages = [];
while($row = $res->fetch_assoc()){
    $messages[] = $row;
}
$stmt->close();
echo json_encode($messages);
?>
