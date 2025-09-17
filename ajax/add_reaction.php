<?php
session_start();
require_once '../config/db_connect.php';

header('Content-Type: application/json');

$response = ['success' => false, 'error' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_SESSION['admin_id'] ?? null;
    $messageId = filter_input(INPUT_POST, 'message_id', FILTER_VALIDATE_INT);
    $reactionType = trim($_POST['reaction_type'] ?? '');

    if ($userId === null) {
        $response['error'] = 'User not logged in.';
        echo json_encode($response);
        exit();
    }

    if ($messageId === false || $messageId === null || empty($reactionType)) {
        $response['error'] = 'Invalid message ID or reaction type.';
        echo json_encode($response);
        exit();
    }

    try {
        // Check if the user has already reacted to this message
        $stmt = $conn->prepare("SELECT id, reaction_type FROM chat_reactions WHERE message_id = ? AND user_id = ?");
        $stmt->execute([$messageId, $userId]);
        $existingReaction = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingReaction) {
            if ($existingReaction['reaction_type'] === $reactionType) {
                // User clicked the same reaction again, so remove it
                $stmt = $conn->prepare("DELETE FROM chat_reactions WHERE id = ?");
                $stmt->execute([$existingReaction['id']]);
                $response = ['success' => true, 'action' => 'removed', 'message' => 'Reaction removed.'];
            } else {
                // User changed their reaction, so update it
                $stmt = $conn->prepare("UPDATE chat_reactions SET reaction_type = ?, created_at = NOW() WHERE id = ?");
                $stmt->execute([$reactionType, $existingReaction['id']]);
                $response = ['success' => true, 'action' => 'updated', 'message' => 'Reaction updated.'];
            }
        } else {
            // Add a new reaction
            $stmt = $conn->prepare("INSERT INTO chat_reactions (message_id, user_id, reaction_type) VALUES (?, ?, ?)");
            $stmt->execute([$messageId, $userId, $reactionType]);
            $response = ['success' => true, 'action' => 'added', 'message' => 'Reaction added.'];
        }

    } catch (PDOException $e) {
        $response['error'] = 'Database error: ' . $e->getMessage();
    }
} else {
    $response['error'] = 'Invalid request method.';
}

echo json_encode($response);
?> 