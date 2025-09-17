<?php
session_start();
require_once 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_type']) || !in_array($_SESSION['user_type'], ['admin', 'safety'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
if (empty($data['driver_id']) || empty($data['message']) || empty($data['reminder_datetime']) || empty($data['priority'])) {
    echo json_encode(['status' => 'error', 'message' => 'All fields are required']);
    exit();
}

$sender_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null);
$sender_type = $_SESSION['user_type'] === 'admin' ? 'admin' : 'user';

try {
    $stmt = $conn->prepare("INSERT INTO tblreminders (content, reminder_datetime, priority_level, recipient_id, sender, sender_type, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
    $stmt->execute([
        $data['message'],
        $data['reminder_datetime'],
        $data['priority'],
        $data['driver_id'],
        $sender_id,
        $sender_type
    ]);
    echo json_encode(['status' => 'success', 'message' => 'Reminder sent successfully']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
} 