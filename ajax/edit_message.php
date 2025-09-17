<?php
session_start();
require_once '../config/db_connect.php';

header('Content-Type: application/json');

$response = ['success' => false, 'error' => ''];

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    $response['error'] = 'Unauthorized access.';
    echo json_encode($response);
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Check if it's an AJAX request and necessary data is provided
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message_id']) && isset($_POST['message_content'])) {
    $message_id = $_POST['message_id'];
    $new_message_content = trim($_POST['message_content']);

    if (empty($new_message_content)) {
        $response['error'] = 'Message content cannot be empty.';
        echo json_encode($response);
        exit();
    }

    try {
        // Update the message in the database, but only if the current admin is the sender
        $stmt = $conn->prepare("UPDATE chat_messages SET message = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$new_message_content, $message_id, $admin_id]);

        if ($stmt->rowCount() > 0) {
            $response['success'] = true;
        } else {
            $response['error'] = 'No changes made, message not found, or you are not the sender.';
        }

    } catch (PDOException $e) {
        $response['error'] = 'Database error: ' . $e->getMessage();
    }
} else {
    $response['error'] = 'Invalid request.';
}

echo json_encode($response);
?> 