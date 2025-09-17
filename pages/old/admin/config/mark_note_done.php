<?php
session_start();
require_once 'db_connect.php';

// Only allow admin or safety users
if (!isset($_SESSION['user_type']) || !in_array($_SESSION['user_type'], ['admin', 'safety'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit();
}

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
if (empty($data['note_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Note ID required']);
    exit();
}

// Get user_id from session
$user_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null);
if (!$user_id) {
    echo json_encode(['status' => 'error', 'message' => 'User ID not found in session']);
    exit();
}

try {
    // Update only if the note belongs to the user
    $stmt = $conn->prepare("UPDATE tblusernotes SET status = 'completed' WHERE id = ? AND user_id = ?");
    $stmt->execute([$data['note_id'], $user_id]);
    if ($stmt->rowCount() > 0) {
        echo json_encode(['status' => 'success', 'message' => 'Note marked as done']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Note not found or not yours']);
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
} 