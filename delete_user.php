<?php
// delete_user.php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin.php");
    exit;
}
$conn = new mysqli("localhost","root","","simpleform_db",3307);
if ($conn->connect_error) die("DB error: ".$conn->connect_error);

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}
$stmt->close();
$conn->close();
header("Location: admin_dashboard.php?msg=deleted");
exit;
?>
