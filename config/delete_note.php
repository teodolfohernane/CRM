<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit();
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the POST data
    $data = json_decode(file_get_contents('php://input'), true);

    if (!$data || !isset($data['noteId'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid data format']);
        exit();
    }

    try {
        // Prepare the SQL statement to soft delete the note
        $stmt = $conn->prepare("UPDATE tblnotes SET status = 'deleted' WHERE id = ? AND admin_id = ?");

        // Execute with the values
        $stmt->execute([$data['noteId'], $_SESSION['admin_id']]);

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
