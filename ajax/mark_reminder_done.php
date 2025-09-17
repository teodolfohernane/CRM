<?php
session_start();
require_once '../config/db_connect.php';

// Check if any user is logged in
$recipient_id = null;
if (isset($_SESSION['user_id'])) {
    $recipient_id = $_SESSION['user_id'];
} elseif (isset($_SESSION['admin_id'])) {
    $recipient_id = $_SESSION['admin_id'];
} elseif (isset($_SESSION['driver_id'])) {
    $recipient_id = $_SESSION['driver_id'];
}
if (!$recipient_id) {
    echo json_encode(['status' => 'error', 'message' => 'Not authorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$user_id = $recipient_id;
$reminder_id = $_POST['reminder_id'] ?? null;

if (!$reminder_id) {
    echo json_encode(['status' => 'error', 'message' => 'Reminder ID is required']);
    exit;
}

try {
    // Verify the reminder belongs to this user and update its status
    $stmt = $conn->prepare("
        UPDATE tblreminders 
        SET status = 'completed', updated_at = CURRENT_TIMESTAMP 
        WHERE id = ? AND recipient_id = ?
    ");

    $result = $stmt->execute([$reminder_id, $user_id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['status' => 'success', 'message' => 'Reminder marked as completed']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Reminder not found or already completed']);
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
