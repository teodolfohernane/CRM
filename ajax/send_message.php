<?php
session_start();
require_once '../config/db_connect.php';

header('Content-Type: application/json');

$response = ['success' => false, 'error' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_SESSION['admin_id'] ?? null;
    $message = trim($_POST['message'] ?? '');
    $chatType = $_POST['chat_type'] ?? '';
    $chatId = $_POST['chat_id'] ?? null;
    
    $groupId = null;
    $receiverUserId = null;

    if ($chatType === 'group') {
        $groupId = $chatId;
    } elseif ($chatType === 'user') {
        $receiverUserId = $chatId;
    }

    if ($userId === null) {
        $response['error'] = 'User not logged in.';
        echo json_encode($response);
        exit();
    }

    if (empty($message) && !isset($_FILES['attachment'])) {
        $response['error'] = 'Message content or attachment is required.';
        echo json_encode($response);
        exit();
    }

    $attachmentPath = null;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['attachment'];
        $uploadDir = '../uploads/attachments/';
        
        // Ensure the upload directory exists
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true); // Create recursively with full permissions
        }

        $fileName = uniqid() . '_' . basename($file['name']);
        $targetFilePath = $uploadDir . $fileName;

        if (move_uploaded_file($file['tmp_name'], $targetFilePath)) {
            $attachmentPath = $targetFilePath;
        } else {
            $response['error'] = 'Failed to upload attachment.';
            echo json_encode($response);
            exit();
        }
    }

    try {
        $stmt = $conn->prepare("INSERT INTO chat_messages (user_id, group_id, receiver_user_id, message, attachment_path, timestamp) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$userId, $groupId, $receiverUserId, $message, $attachmentPath]);
        $response = ['success' => true, 'message' => 'Message sent!'];

    } catch (PDOException $e) {
        $response['error'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?> 