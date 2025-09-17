<?php
session_start();
require_once '../../../config/db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['driver_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authorized']);
    exit;
}

$driver_id = $_SESSION['driver_id'];

try {
    $stmt = $conn->prepare("
        SELECT id, content, priority_level 
        FROM tblreminders 
        WHERE recipient_id = ? 
        AND status = 'pending' 
        AND reminder_datetime <= NOW()
        ORDER BY priority_level, reminder_datetime ASC
    ");
    $stmt->execute([$driver_id]);
    $reminders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['status' => 'success', 'reminders' => $reminders]);
} catch (PDOException $e) {
    error_log('Database Error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'An internal error occurred.']);
}
