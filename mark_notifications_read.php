<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'DB connection failed']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Accept either POST 'ids' (JSON array or comma-separated) or 'all'=1 to mark all unread as read
$raw = $_POST['ids'] ?? null;
$markAll = isset($_POST['all']) && $_POST['all'] == '1';

if ($markAll) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND is_read=0");
    $stmt->bind_param('i', $user_id);
    $ok = $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => $ok]);
    $conn->close();
    exit;
}

if (!$raw) {
    echo json_encode(['success' => false, 'error' => 'No ids provided']);
    $conn->close();
    exit;
}

// Normalize ids
$ids = [];
if ($raw[0] === '[' || $raw[0] === '{') {
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) $ids = $decoded;
} else {
    $parts = array_map('trim', explode(',', $raw));
    foreach ($parts as $p) if ($p !== '') $ids[] = intval($p);
}

if (empty($ids)) {
    echo json_encode(['success' => false, 'error' => 'No valid ids']);
    $conn->close();
    exit;
}

$okAll = true;
$stmt = $conn->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND id=?");
foreach ($ids as $nid) {
    $stmt->bind_param('ii', $user_id, $nid);
    $res = $stmt->execute();
    if (!$res) $okAll = false;
}
$stmt->close();
$conn->close();

echo json_encode(['success' => $okAll]);
