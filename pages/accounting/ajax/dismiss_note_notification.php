<?php
require_once __DIR__ . '/../../../config/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $note_id = $_POST['note_id'] ?? 0;
    $current_user_id = $_SESSION['user_id'];

    if ($note_id && $current_user_id) {
        try {
            $stmt = $conn->prepare(
                "UPDATE tblusernotes SET notification_status = 'dismissed' WHERE id = :note_id AND user_id = :user_id"
            );
            $stmt->execute([':note_id' => $note_id, ':user_id' => $current_user_id]);

            if ($stmt->rowCount() > 0) {
                $response['success'] = true;
                $response['message'] = 'Notification dismissed successfully.';
            } else {
                $response['message'] = 'Note not found or you do not have permission to dismiss it.';
            }
        } catch (PDOException $e) {
            $response['message'] = 'Database error: ' . $e->getMessage();
            error_log($response['message']);
        }
    } else {
        $response['message'] = 'Invalid request. Note ID is missing.';
    }
} else {
    $response['message'] = 'Unauthorized request.';
}

echo json_encode($response);
exit();
