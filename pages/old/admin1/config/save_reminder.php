<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authorized']);
    exit;
}

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid data']);
    exit;
}

// Validate required fields
$required_fields = ['content', 'datetime', 'priority', 'recipient_id', 'sender_id'];
foreach ($required_fields as $field) {
    if (!isset($data[$field]) || empty($data[$field])) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required field: ' . $field]);
        exit;
    }
}

try {
    // Insert reminder into database
    $stmt = $conn->prepare("INSERT INTO tblreminders (content, reminder_datetime, priority_level, recipient_id, sender, sender_type, status, created_at) VALUES (?, ?, ?, ?, ?, 'admin', 'pending', NOW())");

    $stmt->execute([
        $data['content'],
        $data['datetime'],
        $data['priority'],
        $data['recipient_id'],
        $data['sender_id']
    ]);

    echo json_encode([
        'status' => 'success',
        'message' => 'Reminder sent successfully'
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
