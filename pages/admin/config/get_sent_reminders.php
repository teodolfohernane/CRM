<?php
session_start();
require_once 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_type']) || !in_array($_SESSION['user_type'], ['admin', 'safety'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit();
}

$sender_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null);
if (!$sender_id) {
    echo json_encode(['status' => 'error', 'message' => 'User ID not found in session']);
    exit();
}

try {
    $stmt = $conn->prepare("SELECT r.*, u.name as driver_name FROM tblreminders r JOIN tbluser u ON r.recipient_id = u.id WHERE r.sender = ? ORDER BY r.created_at DESC");
    $stmt->execute([$sender_id]);
    $reminders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['status' => 'success', 'reminders' => $reminders]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
} 