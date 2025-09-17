<?php
session_start();
require_once '../config/db_connect.php';
header('Content-Type: application/json');

$response = ['success' => false, 'error' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $chatType = $_GET['type'] ?? '';
    $chatId = $_GET['id'] ?? null;
    $currentUserId = $_SESSION['admin_id'] ?? null;

    if ($currentUserId === null) {
        $response['error'] = 'User not logged in.';
        echo json_encode($response);
        exit();
    }

    try {
        $messages = [];
        $reactions = [];

        if ($chatType === 'group' && $chatId !== null) {
            // Fetch messages for a group chat
            $stmt = $conn->prepare("
                SELECT cm.*, ta.name as sender_name
                FROM chat_messages cm
                JOIN tbladmin ta ON cm.user_id = ta.id
                WHERE cm.group_id = ?
                ORDER BY cm.timestamp ASC
            ");
            $stmt->execute([$chatId]);
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch reactions for messages in this group
            $messageIds = array_column($messages, 'id');
            if (!empty($messageIds)) {
                $placeholders = implode(',', array_fill(0, count($messageIds), '?'));
                $reactStmt = $conn->prepare("SELECT message_id, reaction_type, COUNT(*) as count, GROUP_CONCAT(user_id) as user_ids FROM chat_reactions WHERE message_id IN ($placeholders) GROUP BY message_id, reaction_type");
                $reactStmt->execute($messageIds);
                while ($row = $reactStmt->fetch(PDO::FETCH_ASSOC)) {
                    $reactions[$row['message_id']][] = [
                        'type' => $row['reaction_type'],
                        'count' => $row['count'],
                        'user_ids' => array_map('intval', explode(',', $row['user_ids'])),
                        'reacted_by_me' => in_array($currentUserId, array_map('intval', explode(',', $row['user_ids'])))
                    ];
                }
            }

        } elseif ($chatType === 'user' && $chatId !== null) {
            // Fetch messages for a 1:1 chat (between current user and selected user)
            $stmt = $conn->prepare("
                SELECT cm.*, ta.name as sender_name
                FROM chat_messages cm
                JOIN tbladmin ta ON cm.user_id = ta.id
                WHERE (cm.user_id = ? AND cm.receiver_user_id = ?) 
                   OR (cm.user_id = ? AND cm.receiver_user_id = ?)
                ORDER BY cm.timestamp ASC
            ");
            $stmt->execute([$currentUserId, $chatId, $chatId, $currentUserId]);
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch reactions for messages in this 1:1 chat
            $messageIds = array_column($messages, 'id');
            if (!empty($messageIds)) {
                $placeholders = implode(',', array_fill(0, count($messageIds), '?'));
                $reactStmt = $conn->prepare("SELECT message_id, reaction_type, COUNT(*) as count, GROUP_CONCAT(user_id) as user_ids FROM chat_reactions WHERE message_id IN ($placeholders) GROUP BY message_id, reaction_type");
                $reactStmt->execute($messageIds);
                while ($row = $reactStmt->fetch(PDO::FETCH_ASSOC)) {
                    $reactions[$row['message_id']][] = [
                        'type' => $row['reaction_type'],
                        'count' => $row['count'],
                        'user_ids' => array_map('intval', explode(',', $row['user_ids'])),
                        'reacted_by_me' => in_array($currentUserId, array_map('intval', explode(',', $row['user_ids'])))
                    ];
                }
            }
        } else {
            $response['error'] = 'Invalid chat type or ID.';
            echo json_encode($response);
            exit();
        }

        // Append reactions to their respective messages
        foreach ($messages as &$message) {
            $message['reactions'] = $reactions[$message['id']] ?? [];
        }
        unset($message); // Unset the reference to prevent unintended side effects

        // Mark messages as read for the current user (if they are the receiver)
        // This logic can be refined for groups vs 1:1 later.
        if ($chatType === 'user' && $chatId !== null) {
             $updateStmt = $conn->prepare("UPDATE chat_messages SET is_read = 1 WHERE receiver_user_id = ? AND user_id = ? AND is_read = 0");
             $updateStmt->execute([$currentUserId, $chatId]);
        }

        $response = ['success' => true, 'messages' => $messages];

    } catch (PDOException $e) {
        $response['error'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?> 