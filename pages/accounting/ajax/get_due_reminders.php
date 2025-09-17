<?php
session_start();
require_once '../../../config/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Fetch pending reminders that are due (reminder_datetime is in the past)
    // and that have not had a notification sent yet, or the notification was sent more than 5 minutes ago
    $stmt = $conn->prepare("
        SELECT id, content, priority_level 
        FROM tblreminders 
        WHERE recipient_id = ? 
        AND status = 'pending' 
        AND reminder_datetime <= NOW()
        ORDER BY priority_level, reminder_datetime ASC
    ");
    $stmt->execute([$user_id]);
    $reminders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['status' => 'success', 'reminders' => $reminders]);
} catch (PDOException $e) {
    // It's better to log database errors than to expose them to the client.
    error_log('Database Error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'An internal error occurred.']);
}
