<?php
session_start();
require_once '../config/db_connect.php';

$user_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? null;
$data = json_decode(file_get_contents('php://input'), true);

if ($user_id && $user_type && !empty($data['notification_id'])) {
    $stmt = $conn->prepare("UPDATE tbl_user_notifications SET is_read = 1 WHERE user_id = ? AND user_type = ? AND notification_id = ?");
    $stmt->execute([$user_id, $user_type, $data['notification_id']]);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Missing user or notification id']);
}