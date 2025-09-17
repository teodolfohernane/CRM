<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in and is admin or safety
if (!isset($_SESSION['user_type']) || !in_array($_SESSION['user_type'], ['admin', 'safety'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit();
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!$data || !isset($data['noteId'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid data format']);
        exit();
    }

    // Get user_id from session
    $user_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null);
    if (!$user_id) {
        echo json_encode(['status' => 'error', 'message' => 'User ID not found in session']);
        exit();
    }

    try {
        // Soft delete the note in tblusernotes
        $stmt = $conn->prepare("UPDATE tblusernotes SET status = 'deleted' WHERE id = ? AND user_id = ?");
        $stmt->execute([$data['noteId'], $user_id]);

        if ($stmt->rowCount() > 0) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Note deleted successfully'
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Note not found or you do not have permission to delete it'
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}