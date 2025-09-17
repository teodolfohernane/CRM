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
    // Get the POST data
    $data = json_decode(file_get_contents('php://input'), true);

    if (!$data) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid data format']);
        exit();
    }

    // Validate required fields
    if (empty($data['noteContent']) || empty($data['reminderTime']) || empty($data['timeUnit'])) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required']);
        exit();
    }

    try {
        // Determine user_id from session
        $user_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null);
        if (!$user_id) {
            echo json_encode(['status' => 'error', 'message' => 'User ID not found in session']);
            exit();
        }
        // Prepare the SQL statement for tblusernotes
        $stmt = $conn->prepare("INSERT INTO tblusernotes (user_id, content, reminder_time, time_unit) VALUES (?, ?, ?, ?)");
        // Execute with the values
        $stmt->execute([
            $user_id,
            $data['noteContent'],
            $data['reminderTime'],
            $data['timeUnit'] === 'hour' ? 'hours' : 'minutes'
        ]);
        // Get the ID of the inserted note
        $noteId = $conn->lastInsertId();
        echo json_encode([
            'status' => 'success',
            'message' => 'Note saved successfully',
            'note_id' => $noteId
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
