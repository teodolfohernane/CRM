<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

// Check if message_id is provided
if (!isset($_POST['message_id'])) {
    echo json_encode(['success' => false, 'error' => 'Message ID is required']);
    exit();
}

$message_id = $_POST['message_id'];
$admin_id = $_SESSION['admin_id'];

try {
    // First verify that the message belongs to the current user
    $stmt = $conn->prepare("SELECT * FROM chat_messages WHERE id = ? AND user_id = ?");
    $stmt->execute([$message_id, $admin_id]);
    $message = $stmt->fetch();

    if (!$message) {
        echo json_encode(['success' => false, 'error' => 'Message not found or you do not have permission to delete it']);
        exit();
    }

    // Delete the message
    $stmt = $conn->prepare("DELETE FROM chat_messages WHERE id = ? AND user_id = ?");
    $stmt->execute([$message_id, $admin_id]);

    // Also delete any reactions associated with this message
    $stmt = $conn->prepare("DELETE FROM message_reactions WHERE message_id = ?");
    $stmt->execute([$message_id]);

    // If there was an attachment, you might want to delete the file as well
    if ($message['attachment_path']) {
        $file_path = '../' . $message['attachment_path'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?> 